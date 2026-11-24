<?php

namespace App\Modules\Volunteering\Infrastructure\Http;

use App\Http\Controllers\Controller;
use App\Modules\Volunteering\Application\DeleteSurveyQuestion;
use App\Modules\Volunteering\Application\ListAnonymousSurveyResponses;
use App\Modules\Volunteering\Application\ListSurveyQuestions;
use App\Modules\Volunteering\Application\ReorderSurveyQuestions;
use App\Modules\Volunteering\Application\SaveSurveyQuestion;
use App\Modules\Volunteering\Application\ToggleSurveyQuestionStatus;
use App\Modules\Volunteering\Domain\QuestionType;
use App\Modules\Volunteering\Domain\SurveyQuestion;
use App\Modules\Volunteering\Domain\VolunteeringRepository;
use App\Modules\Volunteering\Infrastructure\Http\Requests\ReorderSurveyQuestionsRequest;
use App\Modules\Volunteering\Infrastructure\Http\Requests\SaveSurveyQuestionRequest;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminSurveyQuestionController extends Controller
{
    public function index(ListSurveyQuestions $listQuestions): Response
    {
        $questions = array_map(
            static fn (SurveyQuestion $q): array => [
                'id' => $q->id,
                'prompt' => $q->prompt,
                'type' => $q->type->value,
                'type_label' => $q->type->label(),
                'options' => $q->options ?? [],
                'is_required' => $q->isRequired,
                'is_active' => $q->isActive,
                'sort_order' => $q->sortOrder,
            ],
            $listQuestions(onlyActive: false),
        );

        $questionTypes = array_map(
            static fn (QuestionType $type): array => [
                'value' => $type->value,
                'label' => $type->label(),
                'requires_options' => $type->requiresOptions(),
            ],
            QuestionType::cases(),
        );

        return Inertia::render('Admin/Volunteering/SurveyQuestions', [
            'questions' => $questions,
            'questionTypes' => $questionTypes,
        ]);
    }

    public function responses(Request $request, ListAnonymousSurveyResponses $listResponses): Response
    {
        $page = max(1, (int) $request->integer('page', 1));
        $result = $listResponses(page: $page);

        return Inertia::render('Admin/Volunteering/SurveyResponses', [
            'submissions' => $result['data'],
            'meta' => $result['meta'],
        ]);
    }

    public function export(VolunteeringRepository $repository): StreamedResponse
    {
        $rows = $repository->exportAnonymousSurveyResponses();

        return response()->streamDownload(function () use ($rows): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            // BOM UTF-8 para compatibilidad con Excel
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['codigo_envio', 'version_encuesta', 'fecha_envio', 'pregunta', 'respuesta']);

            foreach ($rows as $row) {
                fputcsv($handle, [
                    $row['submission_code'],
                    $row['survey_version'],
                    $row['submitted_at'],
                    $row['question_prompt'],
                    $row['answer_text'],
                ]);
            }

            fclose($handle);
        }, 'encuesta-ong-respuestas.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function store(SaveSurveyQuestionRequest $request, SaveSurveyQuestion $saveQuestion): RedirectResponse
    {
        try {
            $saveQuestion(
                questionId: null,
                prompt: (string) $request->validated('prompt'),
                type: QuestionType::from((string) $request->validated('type')),
                options: $request->validated('options'),
                isRequired: (bool) $request->validated('is_required'),
                isActive: (bool) $request->validated('is_active'),
                actorId: (int) $request->user()->id,
            );
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['prompt' => $e->getMessage()]);
        }

        return back()->with('success', 'Pregunta de encuesta creada correctamente.');
    }

    public function update(int $question, SaveSurveyQuestionRequest $request, SaveSurveyQuestion $saveQuestion): RedirectResponse
    {
        try {
            $saveQuestion(
                questionId: $question,
                prompt: (string) $request->validated('prompt'),
                type: QuestionType::from((string) $request->validated('type')),
                options: $request->validated('options'),
                isRequired: (bool) $request->validated('is_required'),
                isActive: (bool) $request->validated('is_active'),
                actorId: (int) $request->user()->id,
            );
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['prompt' => $e->getMessage()]);
        }

        return back()->with('success', 'Pregunta actualizada correctamente.');
    }

    public function reorder(ReorderSurveyQuestionsRequest $request, ReorderSurveyQuestions $reorder): RedirectResponse
    {
        /** @var list<int> $ids */
        $ids = array_map('intval', $request->validated('ordered_ids'));
        $reorder($ids, (int) $request->user()->id);

        return back()->with('success', 'Orden de preguntas actualizado.');
    }

    public function toggle(int $question, Request $request, ToggleSurveyQuestionStatus $toggle): RedirectResponse
    {
        try {
            $toggle($question, (int) $request->user()->id);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Estado de la pregunta actualizado.');
    }

    public function destroy(int $question, Request $request, DeleteSurveyQuestion $deleteQuestion): RedirectResponse
    {
        try {
            $deleteQuestion($question, (int) $request->user()->id);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Pregunta eliminada del catálogo.');
    }
}
