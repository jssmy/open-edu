<?php

namespace App\Modules\Scheduling\Application;

use App\Modules\Courses\Infrastructure\Models\Course;
use App\Modules\Enrollments\Domain\EnrollmentStatus;
use App\Modules\Enrollments\Infrastructure\Models\Enrollment;
use App\Modules\Progress\Domain\CourseProgress;
use App\Modules\Scheduling\Domain\OfferingStatus;
use App\Modules\Scheduling\Domain\SessionStatus;
use App\Modules\Scheduling\Infrastructure\Models\CourseOffering;
use App\Modules\Scheduling\Infrastructure\Models\CourseSession;
use App\Shared\RichText\RichTextDocumentValidator;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class GetStudentClasses
{
    /**
     * @return array{
     *     classes: list<array<string, mixed>>,
     *     available_courses: list<array<string, mixed>>,
     * }
     */
    public function __invoke(int $studentId, ?string $today = null): array
    {
        $todayDate = $today ?? now()->toDateString();

        $enrollments = Enrollment::query()
            ->where('student_id', $studentId)
            ->where('status', EnrollmentStatus::Active->value)
            ->whereHas('course', fn ($q) => $q->where('status', 'published'))
            ->with([
                'courseOffering.teachers' => fn ($q) => $q->select('users.id', 'users.name'),
                'courseOffering.sessions.classroom',
                'course.units.lessons' => fn ($q) => $q->where('is_archived', false),
                'course.teachers' => fn ($q) => $q->select('users.id', 'users.name'),
            ])
            ->get();

        $sortedClasses = [];
        $enrolledCourseOfferingMap = [];

        if ($enrollments->isNotEmpty()) {
            $courseIds = $enrollments->pluck('course_id')->unique()->values()->all();

            $counts = DB::table('units')
                ->join('lessons', 'lessons.unit_id', '=', 'units.id')
                ->leftJoin('lesson_progress', function (JoinClause $join) use ($studentId): void {
                    $join->on('lesson_progress.lesson_id', '=', 'lessons.id')
                        ->where('lesson_progress.student_id', $studentId);
                })
                ->whereIn('units.course_id', $courseIds)
                ->where('lessons.is_archived', false)
                ->groupBy('units.course_id')
                ->select('units.course_id')
                ->selectRaw('COUNT(lessons.id) AS total_lessons')
                ->selectRaw('COUNT(lesson_progress.lesson_id) AS completed_lessons')
                ->get()
                ->keyBy('course_id');

            $mappedClasses = $enrollments->map(function (Enrollment $enrollment) use ($counts, $todayDate, &$enrolledCourseOfferingMap): array {
                /** @var Course $course */
                $course = $enrollment->course;
                /** @var CourseOffering|null $offering */
                $offering = $enrollment->courseOffering;

                if ($offering !== null) {
                    $enrolledCourseOfferingMap[$course->id] = $offering->id;
                }

                $completedLessons = (int) ($counts->get($course->id)->completed_lessons ?? 0);
                $totalLessons = (int) ($counts->get($course->id)->total_lessons ?? 0);
                $courseProgress = new CourseProgress($completedLessons, $totalLessons);

                $startsOn = $offering?->starts_on?->toDateString();
                $endsOn = $offering?->ends_on?->toDateString();

                $effectiveStatus = 'in_progress';
                $canAccess = true;
                $isFinished = false;

                if ($startsOn !== null && $startsOn > $todayDate) {
                    $effectiveStatus = 'scheduled';
                    $canAccess = false;
                } elseif ($endsOn !== null && $endsOn < $todayDate) {
                    $effectiveStatus = 'finished';
                    $isFinished = true;
                }

                $teachers = $offering && $offering->teachers->isNotEmpty()
                    ? $offering->teachers->map(fn ($t) => ['id' => $t->id, 'name' => $t->name])->values()->all()
                    : $course->teachers->map(fn ($t) => ['id' => $t->id, 'name' => $t->name])->values()->all();

                $excerpt = Str::limit(trim(RichTextDocumentValidator::plainText($course->description)), 180);

                $now = new \DateTimeImmutable($todayDate);
                $sessions = $offering !== null
                    ? $offering->sessions
                        ->filter(fn (CourseSession $s): bool => $s->effectiveStatus($now) !== SessionStatus::Cancelled->value)
                        ->map(fn (CourseSession $s): array => [
                            'id' => $s->id,
                            'schedule_id' => $offering->id,
                            'course_id' => $course->id,
                            'course_name' => $course->name,
                            'title' => $s->title,
                            'session_date' => $s->session_date->toDateString(),
                            'day_of_week' => (int) $s->session_date->dayOfWeekIso,
                            'starts_at' => $s->starts_at,
                            'ends_at' => $s->ends_at,
                            'teacher_id' => $s->teacher_id,
                            'teacher_name' => $teachers[0]['name'] ?? '',
                            'classroom_name' => $s->classroom?->name,
                            'modality' => $offering->modality,
                        ])
                        ->values()
                        ->all()
                    : [];

                return [
                    'id' => $enrollment->id,
                    'enrollment_id' => $enrollment->id,
                    'offering_id' => $offering?->id,
                    'course_id' => $course->id,
                    'name' => $course->name,
                    'excerpt' => $excerpt !== '' ? $excerpt : 'Sin descripción.',
                    'cover_url' => $course->coverUrl(),
                    'units_count' => $course->units->count(),
                    'group_code' => $offering?->group_code ?? 'General',
                    'modality' => $offering?->modality ?? 'Virtual',
                    'starts_on' => $startsOn,
                    'ends_on' => $endsOn,
                    'teachers' => $teachers,
                    'status' => $effectiveStatus,
                    'can_access' => $canAccess,
                    'is_finished' => $isFinished,
                    'sessions' => $sessions,
                    'progress' => [
                        'completed_lessons' => $completedLessons,
                        'total_lessons' => $totalLessons,
                        'percentage' => $courseProgress->percentage(),
                    ],
                ];
            });

            $statusWeight = [
                'in_progress' => 0,
                'scheduled' => 1,
                'finished' => 2,
            ];

            $sortedClasses = $mappedClasses->sort(function (array $a, array $b) use ($statusWeight) {
                $weightA = $statusWeight[$a['status']] ?? 3;
                $weightB = $statusWeight[$b['status']] ?? 3;

                if ($weightA !== $weightB) {
                    return $weightA <=> $weightB;
                }

                if ($a['status'] === 'scheduled') {
                    return ($a['starts_on'] ?? '') <=> ($b['starts_on'] ?? '');
                }

                return strcmp($a['name'], $b['name']);
            })->values()->all();
        }

        $now = new \DateTimeImmutable($todayDate);
        $availableCourses = Course::query()
            ->where('status', 'published')
            ->forStudentAudience()
            ->whereHas('offerings', function ($query): void {
                $query->whereIn('status', [OfferingStatus::Published->value, OfferingStatus::InProgress->value]);
            })
            ->with([
                'units' => fn ($q) => $q->select(['id', 'course_id']),
                'teachers:id,name',
                'offerings' => fn ($q) => $q
                    ->whereIn('status', [OfferingStatus::Published->value, OfferingStatus::InProgress->value])
                    ->with(['teachers:id,name', 'sessions.classroom'])
                    ->orderBy('starts_on')
                    ->orderBy('group_code'),
            ])
            ->orderBy('name')
            ->get()
            ->map(function (Course $course) use ($todayDate, $now, $enrolledCourseOfferingMap): ?array {
                $enrollableOfferings = $course->offerings
                    ->filter(fn (CourseOffering $offering): bool => $offering->isEnrollable($todayDate))
                    ->map(fn (CourseOffering $offering): array => [
                        'id' => $offering->id,
                        'group_code' => $offering->group_code,
                        'starts_on' => $offering->starts_on?->toDateString(),
                        'ends_on' => $offering->ends_on?->toDateString(),
                        'modality' => $offering->modality,
                        'status' => $offering->effectiveStatus($todayDate),
                        'teacher_name' => $offering->teachers->pluck('name')->join(', '),
                        'is_enrolled' => ($enrolledCourseOfferingMap[$course->id] ?? null) === $offering->id,
                        'sessions' => $offering->sessions
                            ->filter(fn (CourseSession $s): bool => $s->effectiveStatus($now) !== SessionStatus::Cancelled->value)
                            ->map(fn (CourseSession $s): array => [
                                'id' => $s->id,
                                'session_date' => $s->session_date->toDateString(),
                                'starts_at' => $s->starts_at,
                                'ends_at' => $s->ends_at,
                                'classroom_name' => $s->classroom?->name,
                            ])
                            ->values()
                            ->all(),
                    ])
                    ->values()
                    ->all();

                if ($enrollableOfferings === []) {
                    return null;
                }

                $excerpt = Str::limit(trim(RichTextDocumentValidator::plainText($course->description)), 180);

                return [
                    'id' => $course->id,
                    'name' => $course->name,
                    'excerpt' => $excerpt !== '' ? $excerpt : 'Sin descripción.',
                    'cover_url' => $course->coverUrl(),
                    'units_count' => $course->units->count(),
                    'issues_certificate' => (bool) ($course->issues_certificate ?? false),
                    'teachers' => $course->teachers->map(fn ($t): array => [
                        'id' => $t->id,
                        'name' => $t->name,
                    ])->values()->all(),
                    'enrolled_offering_id' => $enrolledCourseOfferingMap[$course->id] ?? null,
                    'offerings' => $enrollableOfferings,
                ];
            })
            ->filter()
            ->values()
            ->all();

        return [
            'classes' => $sortedClasses,
            'available_courses' => $availableCourses,
        ];
    }
}
