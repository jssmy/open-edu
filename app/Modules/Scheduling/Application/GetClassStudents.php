<?php

namespace App\Modules\Scheduling\Application;

use App\Modules\Assessments\Infrastructure\Models\Assessment;
use App\Modules\Assessments\Infrastructure\Models\Attempt;
use App\Modules\Courses\Infrastructure\Models\Lesson;
use App\Modules\Enrollments\Infrastructure\Models\Enrollment;
use App\Modules\Scheduling\Infrastructure\Models\CourseOffering;
use Illuminate\Support\Facades\DB;

final class GetClassStudents
{
    /**
     * @return array{
     *   data: list<array{
     *     student_id: int,
     *     name: string,
     *     email: string,
     *     document_number: ?string,
     *     enrolled_at: ?string,
     *     progress_percentage: int,
     *     completed_assessments_count: int,
     *     published_assessments_count: int
     *   }>,
     *   meta: array{page: int, last_page: int, total: int, from: int, to: int},
     *   published_assessments_count: int
     * }
     */
    public function __invoke(CourseOffering $offering, string $search = ''): array
    {
        $trimmedSearch = trim($search);

        $paginator = Enrollment::query()
            ->where('enrollments.course_offering_id', $offering->id)
            ->whereNotNull('enrollments.student_id')
            ->join('students', 'students.id', '=', 'enrollments.student_id')
            ->join('users', 'users.id', '=', 'students.user_id')
            ->when($trimmedSearch !== '', function ($query) use ($trimmedSearch): void {
                $like = '%'.addcslashes($trimmedSearch, '%_\\').'%';
                $query->where(function ($sub) use ($like): void {
                    $sub->whereLike('users.name', $like, caseSensitive: false)
                        ->orWhereLike('users.email', $like, caseSensitive: false)
                        ->orWhereLike('students.identifier', $like, caseSensitive: false);
                });
            })
            ->orderBy('users.name')
            ->select([
                'enrollments.student_id',
                'enrollments.enrolled_at',
                'users.name as student_name',
                'users.email as student_email',
                'students.identifier as document_number',
            ])
            ->paginate(15)
            ->withQueryString();

        $rows = $paginator->getCollection();
        $studentIds = $rows->pluck('student_id')->map(fn ($id): int => (int) $id)->values()->all();

        $lessonIds = Lesson::query()
            ->where('is_archived', false)
            ->whereHas('unit', fn ($q) => $q->where('course_id', $offering->course_id))
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->all();
        $totalLessons = count($lessonIds);

        $completedLessonsByStudent = [];
        if ($studentIds !== [] && $lessonIds !== []) {
            $completedLessonsByStudent = DB::table('lesson_progress')
                ->whereIn('student_id', $studentIds)
                ->whereIn('lesson_id', $lessonIds)
                ->selectRaw('student_id, COUNT(DISTINCT lesson_id) as completed_count')
                ->groupBy('student_id')
                ->pluck('completed_count', 'student_id')
                ->map(fn ($count): int => (int) $count)
                ->all();
        }

        $publishedAssessmentIds = Assessment::query()
            ->where('course_id', $offering->course_id)
            ->where('is_published', true)
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->all();
        $publishedAssessmentsCount = count($publishedAssessmentIds);

        $completedAssessmentsByStudent = [];
        if ($studentIds !== [] && $publishedAssessmentIds !== []) {
            $completedAssessmentsByStudent = Attempt::query()
                ->whereIn('student_id', $studentIds)
                ->whereIn('assessment_id', $publishedAssessmentIds)
                ->whereIn('status', ['completed', 'submitted'])
                ->selectRaw('student_id, COUNT(DISTINCT assessment_id) as completed_count')
                ->groupBy('student_id')
                ->pluck('completed_count', 'student_id')
                ->map(fn ($count): int => (int) $count)
                ->all();
        }

        $data = $rows->map(function ($row) use (
            $totalLessons,
            $completedLessonsByStudent,
            $publishedAssessmentsCount,
            $completedAssessmentsByStudent,
        ): array {
            $studentId = (int) $row->student_id;
            $completedLessons = $completedLessonsByStudent[$studentId] ?? 0;
            $progressPercentage = $totalLessons > 0
                ? (int) round(($completedLessons / $totalLessons) * 100)
                : 0;

            return [
                'student_id' => $studentId,
                'name' => (string) $row->student_name,
                'email' => (string) $row->student_email,
                'document_number' => $row->document_number !== null ? (string) $row->document_number : null,
                'enrolled_at' => $row->enrolled_at !== null ? (string) $row->enrolled_at : null,
                'progress_percentage' => min(100, $progressPercentage),
                'completed_assessments_count' => $completedAssessmentsByStudent[$studentId] ?? 0,
                'published_assessments_count' => $publishedAssessmentsCount,
            ];
        })->values()->all();

        return [
            'data' => $data,
            'meta' => [
                'page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'total' => $paginator->total(),
                'from' => $paginator->firstItem() ?? 0,
                'to' => $paginator->lastItem() ?? 0,
            ],
            'published_assessments_count' => $publishedAssessmentsCount,
        ];
    }
}
