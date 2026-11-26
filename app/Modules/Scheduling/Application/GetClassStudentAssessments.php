<?php

namespace App\Modules\Scheduling\Application;

use App\Modules\Assessments\Infrastructure\Models\Assessment;
use App\Modules\Assessments\Infrastructure\Models\Attempt;
use App\Modules\Courses\Infrastructure\Models\Lesson;
use App\Modules\Enrollments\Infrastructure\Models\Enrollment;
use App\Modules\Scheduling\Infrastructure\Models\CourseOffering;
use App\Modules\Students\Infrastructure\Models\Student;
use Illuminate\Support\Facades\DB;

final class GetClassStudentAssessments
{
    /**
     * @return array{
     *   student: array{
     *     id: int,
     *     name: string,
     *     email: string,
     *     document_number: ?string,
     *     enrolled_at: ?string,
     *     progress_percentage: int
     *   },
     *   assessments: list<array{
     *     id: int,
     *     title: string,
     *     total_score: int,
     *     passing_score: int,
     *     status: string,
     *     latest_completed_attempt: ?array{
     *       id: int,
     *       attempt_number: int,
     *       score: int,
     *       passed: bool,
     *       submitted_at: ?string
     *     },
     *     can_review: bool
     *   }>
     * }|null
     */
    public function __invoke(CourseOffering $offering, Student $student): ?array
    {
        $enrollment = Enrollment::query()
            ->where('course_offering_id', $offering->id)
            ->where('student_id', $student->id)
            ->first();

        if ($enrollment === null) {
            return null;
        }

        $student->loadMissing('user:id,name,email');

        $lessonIds = Lesson::query()
            ->where('is_archived', false)
            ->whereHas('unit', fn ($q) => $q->where('course_id', $offering->course_id))
            ->pluck('id')
            ->all();

        $totalLessons = count($lessonIds);
        $completedLessons = $totalLessons > 0
            ? DB::table('lesson_progress')
                ->where('student_id', $student->id)
                ->whereIn('lesson_id', $lessonIds)
                ->distinct('lesson_id')
                ->count('lesson_id')
            : 0;

        $progressPercentage = $totalLessons > 0
            ? min(100, (int) round(($completedLessons / $totalLessons) * 100))
            : 0;

        $assessments = Assessment::query()
            ->where('course_id', $offering->course_id)
            ->where('is_published', true)
            ->orderBy('id')
            ->get(['id', 'title', 'total_score', 'passing_score']);

        $assessmentIds = $assessments->pluck('id')->all();
        $attemptsByAssessment = $assessmentIds === []
            ? collect()
            : Attempt::query()
                ->where('student_id', $student->id)
                ->whereIn('assessment_id', $assessmentIds)
                ->orderByDesc('id')
                ->get()
                ->groupBy('assessment_id');

        $assessmentRows = $assessments->map(function (Assessment $assessment) use ($attemptsByAssessment): array {
            $attempts = $attemptsByAssessment->get($assessment->id, collect());
            $latestCompleted = $attempts->first(
                fn (Attempt $attempt): bool => in_array($attempt->status, ['completed', 'submitted'], true),
            );
            $hasInProgress = $attempts->contains(
                fn (Attempt $attempt): bool => $attempt->status === 'in_progress',
            );

            if ($latestCompleted !== null) {
                $status = 'completed';
            } elseif ($hasInProgress) {
                $status = 'in_progress';
            } else {
                $status = 'pending';
            }

            return [
                'id' => $assessment->id,
                'title' => $assessment->title,
                'total_score' => (int) $assessment->total_score,
                'passing_score' => (int) $assessment->passing_score,
                'status' => $status,
                'latest_completed_attempt' => $latestCompleted !== null ? [
                    'id' => $latestCompleted->id,
                    'attempt_number' => (int) $latestCompleted->attempt_number,
                    'score' => (int) $latestCompleted->score,
                    'passed' => (bool) $latestCompleted->passed,
                    'submitted_at' => $latestCompleted->submitted_at?->toDateTimeString(),
                ] : null,
                'can_review' => $latestCompleted !== null,
            ];
        })->values()->all();

        return [
            'student' => [
                'id' => $student->id,
                'name' => $student->user?->name ?? 'Estudiante',
                'email' => $student->user?->email ?? '',
                'document_number' => $student->identifier,
                'enrolled_at' => $enrollment->enrolled_at?->toDateString(),
                'progress_percentage' => $progressPercentage,
            ],
            'assessments' => $assessmentRows,
        ];
    }
}
