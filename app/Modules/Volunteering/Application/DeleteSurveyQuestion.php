<?php

namespace App\Modules\Volunteering\Application;

use App\Modules\Volunteering\Domain\VolunteeringRepository;
use App\Shared\Audit\Auditor;
use DomainException;

final class DeleteSurveyQuestion
{
    public function __construct(
        private readonly VolunteeringRepository $repository,
        private readonly Auditor $auditor,
    ) {}

    public function __invoke(int $questionId, int $actorId): void
    {
        $question = $this->repository->findQuestion($questionId);
        if ($question === null) {
            throw new DomainException('La pregunta solicitada no existe.');
        }

        $this->repository->deleteQuestion($questionId);
        $this->repository->bumpSurveyVersion();

        $this->auditor->log('volunteering.question.deleted', $actorId, "volunteer_survey_question:{$questionId}");
    }
}
