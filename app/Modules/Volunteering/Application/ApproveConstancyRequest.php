<?php

namespace App\Modules\Volunteering\Application;

use App\Modules\Volunteering\Domain\ConstancyPdfGenerator;
use App\Modules\Volunteering\Domain\VolunteerConstancy;
use App\Modules\Volunteering\Domain\VolunteeringRepository;
use App\Shared\Audit\Auditor;

final class ApproveConstancyRequest
{
    public function __construct(
        private readonly VolunteeringRepository $repository,
        private readonly ConstancyPdfGenerator $pdfGenerator,
        private readonly Auditor $auditor,
    ) {}

    public function __invoke(int $requestId, int $reviewerId): VolunteerConstancy
    {
        $constancy = $this->repository->approveConstancyRequest($requestId, $reviewerId, $this->pdfGenerator);

        $this->auditor->log('volunteering.constancy.approved', $reviewerId, "volunteer_constancy:{$constancy->id}", [
            'request_id' => $requestId,
            'teacher_id' => $constancy->teacherId,
            'course_offering_id' => $constancy->courseOfferingId,
            'code' => $constancy->code,
        ]);

        return $constancy;
    }
}
