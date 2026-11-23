<?php

namespace App\Modules\Volunteering\Application;

use App\Modules\Volunteering\Domain\VolunteeringRepository;

final class ListTeacherFinishedOfferings
{
    public function __construct(
        private readonly VolunteeringRepository $repository,
    ) {}

    /**
     * @return list<array<string, mixed>>
     */
    public function __invoke(int $teacherId): array
    {
        return $this->repository->listTeacherFinishedOfferings($teacherId);
    }
}
