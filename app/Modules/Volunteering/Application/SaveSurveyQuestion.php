<?php

namespace App\Modules\Volunteering\Application;

use App\Modules\Volunteering\Domain\QuestionType;
use App\Modules\Volunteering\Domain\SurveyQuestion;
use App\Modules\Volunteering\Domain\VolunteeringRepository;
use App\Shared\Audit\Auditor;
use InvalidArgumentException;

final class SaveSurveyQuestion
{
    public function __construct(
        private readonly VolunteeringRepository $repository,
        private readonly Auditor $auditor,
    ) {}

    /**
     * @param  list<string>|null  $options
     */
    public function __invoke(
        ?int $questionId,
        string $prompt,
        QuestionType $type,
        ?array $options,
        bool $isRequired,
        bool $isActive,
        int $actorId,
    ): SurveyQuestion {
        $cleanPrompt = trim($prompt);
        if (mb_strlen($cleanPrompt) < 5) {
            throw new InvalidArgumentException('El enunciado de la pregunta debe tener al menos 5 caracteres.');
        }

        $normalizedOptions = null;
        if ($type->requiresOptions()) {
            $normalizedOptions = array_values(array_filter(
                array_map(static fn (string $opt): string => trim($opt), $options ?? []),
                static fn (string $opt): bool => $opt !== '',
            ));

            if (count($normalizedOptions) < 2) {
                throw new InvalidArgumentException('Las preguntas de selección requieren al menos 2 opciones válidas.');
            }
        }

        $existing = $questionId !== null ? $this->repository->findQuestion($questionId) : null;
        if ($questionId !== null && $existing === null) {
            throw new InvalidArgumentException('La pregunta solicitada no existe.');
        }

        $entity = new SurveyQuestion(
            id: $questionId,
            prompt: $cleanPrompt,
            type: $type,
            options: $normalizedOptions,
            isRequired: $isRequired,
            isActive: $isActive,
            sortOrder: $existing?->sortOrder ?? 0,
        );

        $saved = $this->repository->saveQuestion($entity);
        $this->repository->bumpSurveyVersion();

        $this->auditor->log(
            $questionId === null ? 'volunteering.question.created' : 'volunteering.question.updated',
            $actorId,
            "volunteer_survey_question:{$saved->id}",
            ['type' => $saved->type->value, 'is_active' => $saved->isActive],
        );

        return $saved;
    }
}
