<?php

namespace App\Modules\Assessments\Application;

use App\Modules\Assessments\Domain\AssessmentRepository;

final class FinalizeAssessment
{
    public function __construct(private readonly AssessmentRepository $assessments) {}

    public function __invoke(int $assessmentId, ?int $studentId, ?int $userId = null): void
    {
        $this->assessments->finalizeForParticipant($assessmentId, $studentId, $userId);
    }
}
