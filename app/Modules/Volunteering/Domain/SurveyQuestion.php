<?php

namespace App\Modules\Volunteering\Domain;

final class SurveyQuestion
{
    /**
     * @param  list<string>|null  $options
     */
    public function __construct(
        public readonly ?int $id,
        public string $prompt,
        public QuestionType $type,
        public ?array $options,
        public bool $isRequired,
        public bool $isActive,
        public int $sortOrder,
    ) {}
}
