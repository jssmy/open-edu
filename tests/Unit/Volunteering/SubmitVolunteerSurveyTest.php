<?php

use App\Modules\Volunteering\Application\SubmitVolunteerSurvey;
use App\Modules\Volunteering\Domain\ConstancyPdfGenerator;
use App\Modules\Volunteering\Domain\ConstancyRequestStatus;
use App\Modules\Volunteering\Domain\QuestionType;
use App\Modules\Volunteering\Domain\SurveyQuestion;
use App\Modules\Volunteering\Domain\VolunteerConstancy;
use App\Modules\Volunteering\Domain\VolunteerConstancyRequest;
use App\Modules\Volunteering\Domain\VolunteeringRepository;
use App\Shared\Audit\Auditor;

final class FakeVolunteeringRepository implements VolunteeringRepository
{
    /** @var list<SurveyQuestion> */
    public array $questions = [];

    /** @var array<string, mixed>|null */
    public ?array $offeringContext = null;

    /** @var list<array<string, mixed>> */
    public array $capturedSnapshots = [];

    public function listQuestions(bool $onlyActive = false): array
    {
        return $this->questions;
    }

    public function findQuestion(int $id): ?SurveyQuestion
    {
        return null;
    }

    public function saveQuestion(SurveyQuestion $question): SurveyQuestion
    {
        return $question;
    }

    public function reorderQuestions(array $orderedIds): void {}

    public function deleteQuestion(int $id): void {}

    public function listTeacherFinishedOfferings(int $teacherId): array
    {
        return [];
    }

    public function getOfferingContextForTeacher(int $courseOfferingId, int $teacherId): ?array
    {
        return $this->offeringContext;
    }

    public function submitSurveyAndCreateRequest(
        int $teacherId,
        int $courseOfferingId,
        array $answerSnapshots,
    ): VolunteerConstancyRequest {
        $this->capturedSnapshots = $answerSnapshots;

        return new VolunteerConstancyRequest(
            id: 99,
            teacherId: $teacherId,
            courseOfferingId: $courseOfferingId,
            submissionId: 50,
            status: ConstancyRequestStatus::Pending,
        );
    }

    public function paginateConstancyRequests(?string $search, ?string $status, int $page = 1, int $perPage = 15): array
    {
        return ['data' => [], 'meta' => []];
    }

    public function findConstancyRequestDetail(int $requestId): ?array
    {
        return null;
    }

    public function approveConstancyRequest(int $requestId, int $reviewerId, ConstancyPdfGenerator $pdfGenerator): VolunteerConstancy
    {
        throw new BadMethodCallException('Not used in unit test');
    }

    public function rejectConstancyRequest(int $requestId, int $reviewerId, string $reason): VolunteerConstancyRequest
    {
        throw new BadMethodCallException('Not used in unit test');
    }

    public function findConstancy(int $constancyId): ?VolunteerConstancy
    {
        return null;
    }
}

final class NullAuditor implements Auditor
{
    public function log(string $event, ?int $userId = null, ?string $subject = null, array $metadata = []): void {}
}

it('rechaza envío si el curso programado no ha finalizado', function () {
    $repo = new FakeVolunteeringRepository;
    $repo->offeringContext = [
        'offering_id' => 1,
        'course_id' => 10,
        'course_name' => 'Curso',
        'group_code' => 'GRP-01',
        'starts_on' => '2026-11-01',
        'ends_on' => '2026-11-30',
        'is_assigned_teacher' => true,
        'is_finished' => false,
        'has_active_or_approved_request' => false,
    ];

    $useCase = new SubmitVolunteerSurvey($repo, new NullAuditor);

    expect(fn () => $useCase(1, 5, []))->toThrow(DomainException::class, 'haya finalizado');
});

it('rechaza envío duplicado si ya existe solicitud pendiente o aprobada', function () {
    $repo = new FakeVolunteeringRepository;
    $repo->offeringContext = [
        'offering_id' => 1,
        'course_id' => 10,
        'course_name' => 'Curso',
        'group_code' => 'GRP-01',
        'starts_on' => '2026-10-01',
        'ends_on' => '2026-10-30',
        'is_assigned_teacher' => true,
        'is_finished' => true,
        'has_active_or_approved_request' => true,
    ];

    $useCase = new SubmitVolunteerSurvey($repo, new NullAuditor);

    expect(fn () => $useCase(1, 5, []))->toThrow(DomainException::class, 'pendiente o aprobada');
});

it('valida preguntas obligatorias y guarda snapshots inmutables', function () {
    $repo = new FakeVolunteeringRepository;
    $repo->offeringContext = [
        'offering_id' => 1,
        'course_id' => 10,
        'course_name' => 'Curso',
        'group_code' => 'GRP-01',
        'starts_on' => '2026-10-01',
        'ends_on' => '2026-10-30',
        'is_assigned_teacher' => true,
        'is_finished' => true,
        'has_active_or_approved_request' => false,
    ];
    $repo->questions = [
        new SurveyQuestion(1, 'Calificación ONG', QuestionType::Rating, null, true, true, 1),
        new SurveyQuestion(2, 'Comentarios', QuestionType::Text, null, false, true, 2),
    ];

    $useCase = new SubmitVolunteerSurvey($repo, new NullAuditor);

    expect(fn () => $useCase(1, 5, [1 => 9]))->toThrow(InvalidArgumentException::class, 'entre 1 y 5');

    $request = $useCase(1, 5, [1 => 5, 2 => 'Excelente equipo']);

    expect($request->status)->toBe(ConstancyRequestStatus::Pending)
        ->and($repo->capturedSnapshots)->toHaveCount(2)
        ->and($repo->capturedSnapshots[0]['question_prompt'])->toBe('Calificación ONG')
        ->and($repo->capturedSnapshots[0]['answer_value'])->toBe(5);
});
