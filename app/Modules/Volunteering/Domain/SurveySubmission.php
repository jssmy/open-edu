<?php

namespace App\Modules\Volunteering\Domain;

final class SurveySubmission
{
    /**
     * @param  list<SurveyAnswer>  $answers
     */
    public function __construct(
        public readonly ?int $id,
        public readonly int $teacherId,
        public readonly int $courseOfferingId,
        public readonly string $submittedAt,
        public readonly array $answers = [],
    ) {}
}
