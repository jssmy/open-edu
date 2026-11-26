<?php

namespace App\Modules\Volunteering\Infrastructure;

use App\Modules\Scheduling\Domain\OfferingStatus;
use App\Modules\Scheduling\Domain\SessionStatus;
use App\Modules\Scheduling\Infrastructure\Models\CourseOffering;
use App\Modules\Volunteering\Domain\ConstancyPdfGenerator;
use App\Modules\Volunteering\Domain\ConstancyRequestStatus;
use App\Modules\Volunteering\Domain\QuestionType;
use App\Modules\Volunteering\Domain\SurveyQuestion;
use App\Modules\Volunteering\Domain\VolunteerConstancy;
use App\Modules\Volunteering\Domain\VolunteerConstancyRequest;
use App\Modules\Volunteering\Domain\VolunteeringRepository;
use App\Modules\Volunteering\Infrastructure\Persistence\SurveyAnswerModel;
use App\Modules\Volunteering\Infrastructure\Persistence\SurveyQuestionModel;
use App\Modules\Volunteering\Infrastructure\Persistence\SurveySubmissionModel;
use App\Modules\Volunteering\Infrastructure\Persistence\SurveyVersionModel;
use App\Modules\Volunteering\Infrastructure\Persistence\VolunteerConstancyModel;
use App\Modules\Volunteering\Infrastructure\Persistence\VolunteerConstancyRequestModel;
use Carbon\Carbon;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class EloquentVolunteeringRepository implements VolunteeringRepository
{
    public function listQuestions(bool $onlyActive = false): array
    {
        return SurveyQuestionModel::query()
            ->when($onlyActive, fn ($q) => $q->where('is_active', true))
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (SurveyQuestionModel $model) => $this->toQuestionEntity($model))
            ->all();
    }

    public function findQuestion(int $id): ?SurveyQuestion
    {
        $model = SurveyQuestionModel::query()->find($id);

        return $model ? $this->toQuestionEntity($model) : null;
    }

    public function saveQuestion(SurveyQuestion $question): SurveyQuestion
    {
        if ($question->id === null) {
            $nextOrder = ((int) SurveyQuestionModel::query()->max('sort_order')) + 1;
            $model = SurveyQuestionModel::query()->create([
                'prompt' => $question->prompt,
                'type' => $question->type->value,
                'options' => $question->options,
                'is_required' => $question->isRequired,
                'is_active' => $question->isActive,
                'sort_order' => $question->sortOrder > 0 ? $question->sortOrder : $nextOrder,
            ]);

            return $this->toQuestionEntity($model);
        }

        $model = SurveyQuestionModel::query()->findOrFail($question->id);
        $model->update([
            'prompt' => $question->prompt,
            'type' => $question->type->value,
            'options' => $question->options,
            'is_required' => $question->isRequired,
            'is_active' => $question->isActive,
            'sort_order' => $question->sortOrder,
        ]);

        return $this->toQuestionEntity($model->fresh());
    }

    public function reorderQuestions(array $orderedIds): void
    {
        DB::transaction(function () use ($orderedIds): void {
            foreach (array_values($orderedIds) as $index => $questionId) {
                SurveyQuestionModel::query()
                    ->whereKey($questionId)
                    ->update(['sort_order' => $index + 1]);
            }
        });
    }

    public function deleteQuestion(int $id): void
    {
        SurveyQuestionModel::query()->whereKey($id)->delete();
    }

    public function listTeacherFinishedOfferings(int $teacherId): array
    {
        $offerings = CourseOffering::query()
            ->with(['course.units.lessons' => fn ($q) => $q->where('is_archived', false), 'sessions'])
            ->whereHas('teachers', fn ($q) => $q->where('users.id', $teacherId))
            ->orderByDesc('ends_on')
            ->orderByDesc('id')
            ->get();

        $offeringIds = $offerings->pluck('id')->all();
        $progressByOffering = $offeringIds === []
            ? collect()
            : DB::table('lesson_progress')
                ->whereIn('course_offering_id', $offeringIds)
                ->whereNull('student_id')
                ->select(['course_offering_id', 'lesson_id'])
                ->get()
                ->groupBy('course_offering_id');

        $progressMeta = [];
        $eligibleOfferings = $offerings->filter(function (CourseOffering $offering) use ($progressByOffering, &$progressMeta): bool {
            $activeLessonIds = $offering->course?->units
                ->flatMap(fn ($unit) => $unit->lessons->pluck('id'))
                ->unique()
                ->values()
                ->all() ?? [];
            $totalLessons = count($activeLessonIds);
            $completedSet = $progressByOffering->get($offering->id, collect())->pluck('lesson_id')->flip();
            $completedLessons = count(array_filter($activeLessonIds, fn ($id): bool => $completedSet->has($id)));

            $isCompleted = $totalLessons > 0
                ? $completedLessons >= $totalLessons
                : $offering->effectiveStatus() === OfferingStatus::Finished->value;

            $progressMeta[$offering->id] = [
                'total_lessons' => $totalLessons,
                'completed_lessons' => $completedLessons,
            ];

            return $isCompleted;
        })->values();

        $eligibleIds = $eligibleOfferings->pluck('id')->all();

        $latestRequests = VolunteerConstancyRequestModel::query()
            ->with(['submission', 'constancy'])
            ->where('teacher_id', $teacherId)
            ->whereIn('course_offering_id', $eligibleIds)
            ->orderByDesc('id')
            ->get()
            ->unique('course_offering_id')
            ->keyBy('course_offering_id');

        return $eligibleOfferings->map(function (CourseOffering $offering) use ($latestRequests, $progressMeta): array {
            /** @var VolunteerConstancyRequestModel|null $request */
            $request = $latestRequests->get($offering->id);
            $meta = $progressMeta[$offering->id] ?? ['total_lessons' => 0, 'completed_lessons' => 0];

            return [
                'offering_id' => (int) $offering->id,
                'course_id' => (int) $offering->course_id,
                'course_name' => (string) ($offering->course?->name ?? 'Curso'),
                'group_code' => (string) $offering->group_code,
                'starts_on' => $offering->starts_on?->toDateString(),
                'ends_on' => $offering->ends_on?->toDateString(),
                'effective_status' => $offering->effectiveStatus(),
                'total_hours' => $this->calculateOfferingTotalHours($offering),
                'total_lessons' => $meta['total_lessons'],
                'completed_lessons' => $meta['completed_lessons'],
                'latest_request' => $request ? [
                    'id' => (int) $request->id,
                    'status' => (string) $request->status,
                    'rejection_reason' => $request->rejection_reason,
                    'submitted_at' => $request->submission?->submitted_at?->toIso8601String() ?? $request->created_at?->toIso8601String() ?? '',
                    'reviewed_at' => $request->reviewed_at?->toIso8601String(),
                    'constancy' => $request->constancy ? [
                        'id' => (int) $request->constancy->id,
                        'code' => (string) $request->constancy->code,
                        'total_hours' => (float) ($request->constancy->total_hours ?? 0),
                        'issued_at' => $request->constancy->issued_at->toIso8601String(),
                        'download_url' => route('volunteering.constancies.download', ['constancy' => $request->constancy->id], false),
                    ] : null,
                ] : null,
            ];
        })->all();
    }

    public function getOfferingContextForTeacher(int $courseOfferingId, int $teacherId): ?array
    {
        /** @var CourseOffering|null $offering */
        $offering = CourseOffering::query()
            ->with(['course.units.lessons' => fn ($q) => $q->where('is_archived', false), 'teachers'])
            ->find($courseOfferingId);
        if (! $offering) {
            return null;
        }

        $isAssigned = $offering->teachers->contains('id', $teacherId);
        $activeLessonIds = $offering->course?->units
            ->flatMap(fn ($unit) => $unit->lessons->pluck('id'))
            ->unique()
            ->values()
            ->all() ?? [];
        $totalLessons = count($activeLessonIds);
        $completedLessons = $totalLessons === 0
            ? 0
            : DB::table('lesson_progress')
                ->where('course_offering_id', $offering->id)
                ->whereNull('student_id')
                ->whereIn('lesson_id', $activeLessonIds)
                ->distinct('lesson_id')
                ->count('lesson_id');
        $isFinished = $totalLessons > 0
            ? $completedLessons >= $totalLessons
            : $offering->effectiveStatus() === OfferingStatus::Finished->value;
        $hasActiveOrApproved = VolunteerConstancyRequestModel::query()
            ->where('teacher_id', $teacherId)
            ->where('course_offering_id', $courseOfferingId)
            ->whereIn('status', [ConstancyRequestStatus::Pending->value, ConstancyRequestStatus::Approved->value])
            ->exists();

        return [
            'offering_id' => (int) $offering->id,
            'course_id' => (int) $offering->course_id,
            'course_name' => (string) ($offering->course?->name ?? 'Curso'),
            'group_code' => (string) $offering->group_code,
            'starts_on' => $offering->starts_on?->toDateString(),
            'ends_on' => $offering->ends_on?->toDateString(),
            'is_assigned_teacher' => $isAssigned,
            'is_finished' => $isFinished,
            'has_active_or_approved_request' => $hasActiveOrApproved,
        ];
    }

    public function submitSurveyAndCreateRequest(
        int $teacherId,
        int $courseOfferingId,
        array $answerSnapshots,
    ): VolunteerConstancyRequest {
        return DB::transaction(function () use ($teacherId, $courseOfferingId, $answerSnapshots): VolunteerConstancyRequest {
            $now = now();
            $currentVersion = $this->currentSurveyVersion();

            $submission = SurveySubmissionModel::query()->create([
                'teacher_id' => $teacherId,
                'course_offering_id' => $courseOfferingId,
                'survey_version' => $currentVersion,
                'submitted_at' => $now,
            ]);

            foreach ($answerSnapshots as $snapshot) {
                SurveyAnswerModel::query()->create([
                    'submission_id' => $submission->id,
                    'survey_question_id' => $snapshot['survey_question_id'],
                    'question_prompt' => $snapshot['question_prompt'],
                    'question_type' => $snapshot['question_type']->value,
                    'question_options' => $snapshot['question_options'],
                    'question_is_required' => $snapshot['question_is_required'],
                    'answer_value' => ['value' => $snapshot['answer_value']],
                ]);
            }

            $requestModel = VolunteerConstancyRequestModel::query()->create([
                'teacher_id' => $teacherId,
                'course_offering_id' => $courseOfferingId,
                'submission_id' => $submission->id,
                'status' => ConstancyRequestStatus::Pending->value,
            ]);

            return $this->toRequestEntity($requestModel);
        });
    }

    public function paginateConstancyRequests(?string $search, ?string $status, int $page = 1, int $perPage = 15): array
    {
        $query = VolunteerConstancyRequestModel::query()
            ->with(['teacher', 'offering.course', 'submission', 'constancy'])
            ->when($status !== null && $status !== '', fn ($q) => $q->where('status', $status))
            ->when($search !== null && trim($search) !== '', function ($q) use ($search): void {
                $term = '%'.addcslashes(trim($search), '%_\\').'%';
                $q->where(function ($sub) use ($term): void {
                    $sub->whereHas('teacher', fn ($tq) => $tq->whereLike('name', $term, caseSensitive: false)->orWhereLike('email', $term, caseSensitive: false))
                        ->orWhereHas('offering', fn ($oq) => $oq->whereLike('group_code', $term, caseSensitive: false)
                            ->orWhereHas('course', fn ($cq) => $cq->whereLike('name', $term, caseSensitive: false)));
                });
            })
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 WHEN status = 'rejected' THEN 1 ELSE 2 END")
            ->orderByDesc('id');

        $paginator = $query->paginate($perPage, ['*'], 'page', max(1, $page));

        return [
            'data' => collect($paginator->items())->map(fn (VolunteerConstancyRequestModel $model): array => [
                'id' => (int) $model->id,
                'status' => (string) $model->status,
                'teacher_id' => (int) $model->teacher_id,
                'teacher_name' => (string) ($model->teacher?->name ?? 'Docente'),
                'teacher_email' => (string) ($model->teacher?->email ?? ''),
                'course_offering_id' => (int) $model->course_offering_id,
                'course_name' => (string) ($model->offering?->course?->name ?? 'Curso'),
                'group_code' => (string) ($model->offering?->group_code ?? ''),
                'starts_on' => $model->offering?->starts_on?->toDateString(),
                'ends_on' => $model->offering?->ends_on?->toDateString(),
                'submitted_at' => $model->submission?->submitted_at?->toIso8601String() ?? $model->created_at?->toIso8601String() ?? '',
                'reviewed_at' => $model->reviewed_at?->toIso8601String(),
                'constancy_id' => $model->constancy?->id ? (int) $model->constancy->id : null,
                'constancy_code' => $model->constancy?->code,
            ])->all(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
            ],
        ];
    }

    public function findConstancyRequestDetail(int $requestId): ?array
    {
        /** @var VolunteerConstancyRequestModel|null $model */
        $model = VolunteerConstancyRequestModel::query()
            ->with(['teacher', 'offering.course', 'submission', 'reviewer', 'constancy'])
            ->find($requestId);

        if (! $model) {
            return null;
        }

        return [
            'id' => (int) $model->id,
            'status' => (string) $model->status,
            'rejection_reason' => $model->rejection_reason,
            'submitted_at' => $model->submission?->submitted_at?->toIso8601String() ?? $model->created_at?->toIso8601String() ?? '',
            'reviewed_at' => $model->reviewed_at?->toIso8601String(),
            'reviewer_name' => $model->reviewer?->name,
            'teacher' => [
                'id' => (int) $model->teacher_id,
                'name' => (string) ($model->teacher?->name ?? 'Docente'),
                'email' => (string) ($model->teacher?->email ?? ''),
            ],
            'offering' => [
                'id' => (int) $model->course_offering_id,
                'course_name' => (string) ($model->offering?->course?->name ?? 'Curso'),
                'group_code' => (string) ($model->offering?->group_code ?? ''),
                'starts_on' => $model->offering?->starts_on?->toDateString(),
                'ends_on' => $model->offering?->ends_on?->toDateString(),
                'total_hours' => $this->calculateOfferingTotalHours($model->offering),
            ],
            'constancy' => $model->constancy ? [
                'id' => (int) $model->constancy->id,
                'code' => (string) $model->constancy->code,
                'total_hours' => (float) ($model->constancy->total_hours ?? 0),
                'file_url' => (string) $model->constancy->file_url,
                'issued_at' => $model->constancy->issued_at->toIso8601String(),
            ] : null,
        ];
    }

    public function paginateAnonymousSurveyResponses(int $page = 1, int $perPage = 15): array
    {
        $paginator = SurveySubmissionModel::query()
            ->with('answers')
            ->orderByDesc('submitted_at')
            ->orderByDesc('id')
            ->paginate($perPage, ['id', 'survey_version', 'submitted_at'], 'page', max(1, $page));

        return [
            'data' => $paginator->getCollection()->map(fn (SurveySubmissionModel $submission): array => [
                'survey_version' => (string) ($submission->survey_version ?: (($submission->submitted_at?->format('dmY') ?? now()->format('dmY')).'-v1')),
                'submitted_at' => $submission->submitted_at?->toIso8601String() ?? '',
                'answers' => $submission->answers->map(fn (SurveyAnswerModel $answer): array => [
                    'id' => (int) $answer->id,
                    'question_prompt' => (string) $answer->question_prompt,
                    'question_type' => (string) $answer->question_type,
                    'answer_value' => $answer->answer_value['value'] ?? '',
                ])->all(),
            ])->all(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
            ],
        ];
    }

    public function bumpSurveyVersion(): string
    {
        return DB::transaction(function (): string {
            $now = now();
            $monthKey = $now->format('mY');
            $maxSeq = (int) (SurveyVersionModel::query()
                ->where('month_key', $monthKey)
                ->orderByDesc('sequence')
                ->lockForUpdate()
                ->value('sequence') ?? 0);
            $nextSeq = $maxSeq + 1;
            $versionCode = sprintf('%s-v%d', $now->format('dmY'), $nextSeq);

            SurveyVersionModel::query()->create([
                'version_code' => $versionCode,
                'month_key' => $monthKey,
                'sequence' => $nextSeq,
                'created_at' => $now,
            ]);

            return $versionCode;
        });
    }

    public function currentSurveyVersion(): string
    {
        $latest = SurveyVersionModel::query()->orderByDesc('id')->value('version_code');

        return is_string($latest) && $latest !== '' ? $latest : $this->bumpSurveyVersion();
    }

    public function exportAnonymousSurveyResponses(): array
    {
        $submissions = SurveySubmissionModel::query()
            ->with('answers')
            ->orderByDesc('submitted_at')
            ->orderByDesc('id')
            ->get();

        $rows = [];
        foreach ($submissions as $submission) {
            $version = (string) ($submission->survey_version ?: (($submission->submitted_at?->format('dmY') ?? now()->format('dmY')).'-v1'));
            $submittedAt = $submission->submitted_at?->format('Y-m-d H:i:s') ?? '';
            $submissionCode = 'ENC-'.str_pad((string) $submission->id, 5, '0', STR_PAD_LEFT);

            foreach ($submission->answers as $answer) {
                $val = $answer->answer_value['value'] ?? '';
                $answerText = is_array($val) ? implode(', ', $val) : (string) $val;

                $rows[] = [
                    'submission_code' => $submissionCode,
                    'survey_version' => $version,
                    'submitted_at' => $submittedAt,
                    'question_prompt' => (string) $answer->question_prompt,
                    'answer_text' => $answerText,
                ];
            }
        }

        return $rows;
    }

    public function approveConstancyRequest(int $requestId, int $reviewerId, ConstancyPdfGenerator $pdfGenerator): VolunteerConstancy
    {
        return DB::transaction(function () use ($requestId, $reviewerId, $pdfGenerator): VolunteerConstancy {
            /** @var VolunteerConstancyRequestModel $requestModel */
            $requestModel = VolunteerConstancyRequestModel::query()
                ->with(['teacher', 'offering.course', 'offering.sessions'])
                ->lockForUpdate()
                ->findOrFail($requestId);

            if ($requestModel->status !== ConstancyRequestStatus::Pending->value) {
                throw new DomainException('Solo se pueden aprobar solicitudes en estado pendiente.');
            }

            $issuedAt = now();
            $code = sprintf('VOL-%s-%s', $issuedAt->format('Y'), strtoupper(Str::random(6)));
            $totalHours = $this->calculateOfferingTotalHours($requestModel->offering);

            $fileUrl = $pdfGenerator->generateAndStore([
                'code' => $code,
                'teacher_name' => (string) ($requestModel->teacher?->name ?? 'Docente'),
                'course_name' => (string) ($requestModel->offering?->course?->name ?? 'Curso'),
                'starts_on' => $requestModel->offering?->starts_on?->format('d/m/Y'),
                'ends_on' => $requestModel->offering?->ends_on?->format('d/m/Y'),
                'total_hours' => $totalHours,
                'issued_date' => $issuedAt->format('d/m/Y'),
            ]);

            $requestModel->update([
                'status' => ConstancyRequestStatus::Approved->value,
                'reviewed_by' => $reviewerId,
                'reviewed_at' => $issuedAt,
                'rejection_reason' => null,
            ]);

            $constancyModel = VolunteerConstancyModel::query()->create([
                'request_id' => $requestModel->id,
                'teacher_id' => $requestModel->teacher_id,
                'course_offering_id' => $requestModel->course_offering_id,
                'code' => $code,
                'total_hours' => $totalHours,
                'file_url' => $fileUrl,
                'issued_at' => $issuedAt,
            ]);

            return $this->toConstancyEntity($constancyModel);
        });
    }

    public function rejectConstancyRequest(int $requestId, int $reviewerId, string $reason): VolunteerConstancyRequest
    {
        return DB::transaction(function () use ($requestId, $reviewerId, $reason): VolunteerConstancyRequest {
            /** @var VolunteerConstancyRequestModel $requestModel */
            $requestModel = VolunteerConstancyRequestModel::query()
                ->lockForUpdate()
                ->findOrFail($requestId);

            if ($requestModel->status !== ConstancyRequestStatus::Pending->value) {
                throw new DomainException('Solo se pueden rechazar solicitudes en estado pendiente.');
            }

            $requestModel->update([
                'status' => ConstancyRequestStatus::Rejected->value,
                'reviewed_by' => $reviewerId,
                'reviewed_at' => now(),
                'rejection_reason' => trim($reason),
            ]);

            return $this->toRequestEntity($requestModel->fresh());
        });
    }

    public function findConstancy(int $constancyId): ?VolunteerConstancy
    {
        $model = VolunteerConstancyModel::query()->find($constancyId);

        return $model ? $this->toConstancyEntity($model) : null;
    }

    private function toQuestionEntity(SurveyQuestionModel $model): SurveyQuestion
    {
        return new SurveyQuestion(
            id: (int) $model->id,
            prompt: (string) $model->prompt,
            type: QuestionType::from((string) $model->type),
            options: $model->options,
            isRequired: (bool) $model->is_required,
            isActive: (bool) $model->is_active,
            sortOrder: (int) $model->sort_order,
        );
    }

    private function toRequestEntity(VolunteerConstancyRequestModel $model): VolunteerConstancyRequest
    {
        return new VolunteerConstancyRequest(
            id: (int) $model->id,
            teacherId: (int) $model->teacher_id,
            courseOfferingId: (int) $model->course_offering_id,
            submissionId: (int) $model->submission_id,
            status: ConstancyRequestStatus::from((string) $model->status),
            reviewedBy: $model->reviewed_by !== null ? (int) $model->reviewed_by : null,
            reviewedAt: $model->reviewed_at?->toIso8601String(),
            rejectionReason: $model->rejection_reason,
        );
    }

    private function toConstancyEntity(VolunteerConstancyModel $model): VolunteerConstancy
    {
        return new VolunteerConstancy(
            id: (int) $model->id,
            requestId: (int) $model->request_id,
            teacherId: (int) $model->teacher_id,
            courseOfferingId: (int) $model->course_offering_id,
            code: (string) $model->code,
            fileUrl: (string) $model->file_url,
            issuedAt: $model->issued_at->toIso8601String(),
            totalHours: (float) ($model->total_hours ?? 0),
        );
    }

    private function calculateOfferingTotalHours(?CourseOffering $offering): float
    {
        if ($offering === null) {
            return 0.0;
        }

        $offering->loadMissing('sessions');
        $totalMinutes = 0;

        foreach ($offering->sessions as $session) {
            if ($session->status === SessionStatus::Cancelled->value) {
                continue;
            }

            $start = Carbon::parse((string) $session->starts_at);
            $end = Carbon::parse((string) $session->ends_at);
            if ($end->greaterThan($start)) {
                $totalMinutes += $start->diffInMinutes($end);
            }
        }

        return round($totalMinutes / 60, 2);
    }
}
