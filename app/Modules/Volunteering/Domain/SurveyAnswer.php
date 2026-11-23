<?php

namespace App\Modules\Volunteering\Domain;

final class SurveyAnswer
{
    /**
     * @param  list<string>|null  $questionOptions
     * @param  string|int|list<string>  $answerValue
     */
    public function __construct(
        public readonly ?int $id,
        public readonly int $submissionId,
        public readonly ?int $surveyQuestionId,
        public readonly string $questionPrompt,
        public readonly QuestionType $questionType,
        public readonly ?array $questionOptions,
        public readonly bool $questionIsRequired,
        public readonly string|int|array $answerValue,
    ) {}
}
