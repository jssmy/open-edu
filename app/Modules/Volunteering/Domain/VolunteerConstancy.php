<?php

namespace App\Modules\Volunteering\Domain;

final class VolunteerConstancy
{
    public function __construct(
        public readonly ?int $id,
        public readonly int $requestId,
        public readonly int $teacherId,
        public readonly int $courseOfferingId,
        public readonly string $code,
        public readonly string $fileUrl,
        public readonly string $issuedAt,
        public readonly float $totalHours = 0.0,
    ) {}
}
