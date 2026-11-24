<?php

namespace App\Modules\Volunteering\Application;

use App\Modules\Volunteering\Domain\QuestionType;
use App\Modules\Volunteering\Domain\SurveyQuestion;
use App\Modules\Volunteering\Domain\VolunteerConstancyRequest;
use App\Modules\Volunteering\Domain\VolunteeringRepository;
use App\Shared\Audit\Auditor;
use DomainException;
use InvalidArgumentException;

final class SubmitVolunteerSurvey
{
    public function __construct(
        private readonly VolunteeringRepository $repository,
        private readonly Auditor $auditor,
    ) {}

    /**
     * @param  array<int|string, mixed>  $rawAnswers  Map of question_id => answer_value
     */
    public function __invoke(int $courseOfferingId, int $teacherId, array $rawAnswers): VolunteerConstancyRequest
    {
        $context = $this->repository->getOfferingContextForTeacher($courseOfferingId, $teacherId);

        if ($context === null || ! $context['is_assigned_teacher']) {
            throw new DomainException('No tienes asignación docente en el curso programado seleccionado.');
        }

        if (! $context['is_finished']) {
            throw new DomainException('Solo puedes responder la encuesta cuando hayas completado todas las unidades del taller asignado.');
        }

        if ($context['has_active_or_approved_request']) {
            throw new DomainException('Ya existe una solicitud pendiente o aprobada para este curso programado.');
        }

        $activeQuestions = $this->repository->listQuestions(onlyActive: true);
        if ($activeQuestions === []) {
            throw new DomainException('Aún no hay preguntas activas configuradas para la encuesta.');
        }

        $snapshots = [];
        foreach ($activeQuestions as $question) {
            $raw = $rawAnswers[$question->id] ?? $rawAnswers[(string) $question->id] ?? null;
            $normalized = $this->validateAndNormalizeAnswer($question, $raw);

            if ($normalized === null) {
                continue;
            }

            $snapshots[] = [
                'survey_question_id' => (int) $question->id,
                'question_prompt' => $question->prompt,
                'question_type' => $question->type,
                'question_options' => $question->options,
                'question_is_required' => $question->isRequired,
                'answer_value' => $normalized,
            ];
        }

        $request = $this->repository->submitSurveyAndCreateRequest($teacherId, $courseOfferingId, $snapshots);

        $this->auditor->log('volunteering.survey.submitted', $teacherId, "volunteer_constancy_request:{$request->id}", [
            'course_offering_id' => $courseOfferingId,
            'submission_id' => $request->submissionId,
        ]);

        return $request;
    }

    /**
     * @return string|int|list<string>|null
     */
    private function validateAndNormalizeAnswer(SurveyQuestion $question, mixed $raw): string|int|array|null
    {
        return match ($question->type) {
            QuestionType::Text => $this->normalizeText($question, $raw),
            QuestionType::Rating => $this->normalizeRating($question, $raw),
            QuestionType::SingleChoice => $this->normalizeSingleChoice($question, $raw),
            QuestionType::MultipleChoice => $this->normalizeMultipleChoice($question, $raw),
        };
    }

    private function normalizeText(SurveyQuestion $question, mixed $raw): ?string
    {
        $value = is_string($raw) ? trim($raw) : '';
        if ($value === '') {
            if ($question->isRequired) {
                throw new InvalidArgumentException("Debes responder la pregunta: {$question->prompt}");
            }

            return null;
        }

        return $value;
    }

    private function normalizeRating(SurveyQuestion $question, mixed $raw): ?int
    {
        if ($raw === null || $raw === '') {
            if ($question->isRequired) {
                throw new InvalidArgumentException("Debes seleccionar una valoración para: {$question->prompt}");
            }

            return null;
        }

        $rating = is_numeric($raw) ? (int) $raw : 0;
        if ($rating < 1 || $rating > 5) {
            throw new InvalidArgumentException("La valoración debe estar entre 1 y 5 en: {$question->prompt}");
        }

        return $rating;
    }

    private function normalizeSingleChoice(SurveyQuestion $question, mixed $raw): ?string
    {
        $value = is_string($raw) ? trim($raw) : '';
        if ($value === '') {
            if ($question->isRequired) {
                throw new InvalidArgumentException("Debes elegir una opción en: {$question->prompt}");
            }

            return null;
        }

        $allowed = $question->options ?? [];
        if (! in_array($value, $allowed, true)) {
            throw new InvalidArgumentException("La opción seleccionada no es válida en: {$question->prompt}");
        }

        return $value;
    }

    /**
     * @return list<string>|null
     */
    private function normalizeMultipleChoice(SurveyQuestion $question, mixed $raw): ?array
    {
        $values = is_array($raw)
            ? array_values(array_unique(array_filter(array_map(static fn (mixed $v): string => is_string($v) ? trim($v) : '', $raw), static fn (string $v): bool => $v !== '')))
            : [];

        if ($values === []) {
            if ($question->isRequired) {
                throw new InvalidArgumentException("Debes seleccionar al menos una opción en: {$question->prompt}");
            }

            return null;
        }

        $allowed = $question->options ?? [];
        foreach ($values as $item) {
            if (! in_array($item, $allowed, true)) {
                throw new InvalidArgumentException("Una de las opciones seleccionadas no es válida en: {$question->prompt}");
            }
        }

        return $values;
    }
}
