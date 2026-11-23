<?php

namespace App\Modules\Volunteering\Application;

use App\Modules\Volunteering\Domain\VolunteeringRepository;

final class ListConstancyRequests
{
    public function __construct(
        private readonly VolunteeringRepository $repository,
    ) {}

    /**
     * @return array{data: list<array<string, mixed>>, meta: array<string, mixed>}
     */
    public function __invoke(?string $search = null, ?string $status = null, int $page = 1, int $perPage = 15): array
    {
        return $this->repository->paginateConstancyRequests($search, $status, $page, $perPage);
    }
}
