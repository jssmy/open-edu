<?php

namespace App\Modules\Volunteering\Application;

use App\Modules\Volunteering\Domain\VolunteeringRepository;

final class ListAnonymousSurveyResponses
{
    public function __construct(
        private readonly VolunteeringRepository $repository,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(int $page = 1, int $perPage = 15): array
    {
        return $this->repository->paginateAnonymousSurveyResponses($page, $perPage);
    }
}
