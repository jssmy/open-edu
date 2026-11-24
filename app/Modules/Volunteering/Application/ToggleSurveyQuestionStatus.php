<?php

namespace App\Modules\Volunteering\Application;

use App\Modules\Volunteering\Domain\SurveyQuestion;
use App\Modules\Volunteering\Domain\VolunteeringRepository;
use App\Shared\Audit\Auditor;
use DomainException;

final class ToggleSurveyQuestionStatus
{
    public function __construct(
        private readonly VolunteeringRepository $repository,
        private readonly Auditor $auditor,
    ) {}

    public function __invoke(int $questionId, int $actorId): SurveyQuestion
    {
        $question = $this->repository->findQuestion($questionId);
        if ($question === null) {
            throw new DomainException('La pregunta solicitada no existe.');
        }

        $question->isActive = ! $question->isActive;
        $saved = $this->repository->saveQuestion($question);
        $this->repository->bumpSurveyVersion();

        $this->auditor->log('volunteering.question.toggled', $actorId, "volunteer_survey_question:{$saved->id}", [
            'is_active' => $saved->isActive,
        ]);

        return $saved;
    }
}
