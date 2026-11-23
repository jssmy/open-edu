<?php

namespace App\Modules\Volunteering\Application;

use App\Modules\Volunteering\Domain\VolunteeringRepository;

final class GetConstancyRequestDetail
{
    public function __construct(
        private readonly VolunteeringRepository $repository,
    ) {}

    /**
     * @return array<string, mixed>|null
     */
    public function __invoke(int $requestId): ?array
    {
        return $this->repository->findConstancyRequestDetail($requestId);
    }
}
