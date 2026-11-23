<?php

namespace App\Modules\Volunteering\Application;

use App\Modules\Volunteering\Domain\VolunteerConstancyRequest;
use App\Modules\Volunteering\Domain\VolunteeringRepository;
use App\Shared\Audit\Auditor;
use InvalidArgumentException;

final class RejectConstancyRequest
{
    public function __construct(
        private readonly VolunteeringRepository $repository,
        private readonly Auditor $auditor,
    ) {}

    public function __invoke(int $requestId, int $reviewerId, string $reason): VolunteerConstancyRequest
    {
        $cleanReason = trim($reason);
        if (mb_strlen($cleanReason) < 5) {
            throw new InvalidArgumentException('Debes indicar un motivo de rechazo de al menos 5 caracteres.');
        }

        $rejected = $this->repository->rejectConstancyRequest($requestId, $reviewerId, $cleanReason);

        $this->auditor->log('volunteering.constancy.rejected', $reviewerId, "volunteer_constancy_request:{$rejected->id}", [
            'teacher_id' => $rejected->teacherId,
            'course_offering_id' => $rejected->courseOfferingId,
            'rejection_reason' => $cleanReason,
        ]);

        return $rejected;
    }
}
