<?php

namespace App\Modules\Volunteering\Application;

use App\Modules\Volunteering\Domain\VolunteeringRepository;
use App\Shared\Audit\Auditor;

final class ReorderSurveyQuestions
{
    public function __construct(
        private readonly VolunteeringRepository $repository,
        private readonly Auditor $auditor,
    ) {}

    /**
     * @param  list<int>  $orderedIds
     */
    public function __invoke(array $orderedIds, int $actorId): void
    {
        $this->repository->reorderQuestions($orderedIds);
        $this->repository->bumpSurveyVersion();

        $this->auditor->log('volunteering.question.reordered', $actorId, 'volunteer_survey_questions', [
            'ordered_ids' => $orderedIds,
        ]);
    }
}
