<?php

namespace App\Modules\Volunteering\Application;

use App\Modules\Volunteering\Domain\SurveyQuestion;
use App\Modules\Volunteering\Domain\VolunteeringRepository;

final class ListSurveyQuestions
{
    public function __construct(
        private readonly VolunteeringRepository $repository,
    ) {}

    /**
     * @return list<SurveyQuestion>
     */
    public function __invoke(bool $onlyActive = false): array
    {
        return $this->repository->listQuestions($onlyActive);
    }
}
