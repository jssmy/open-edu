<?php

namespace App\Modules\Volunteering\Domain;

final class VolunteerConstancyRequest
{
    public function __construct(
        public readonly ?int $id,
        public readonly int $teacherId,
        public readonly int $courseOfferingId,
        public readonly int $submissionId,
        public ConstancyRequestStatus $status,
        public ?int $reviewedBy = null,
        public ?string $reviewedAt = null,
        public ?string $rejectionReason = null,
    ) {}
}
