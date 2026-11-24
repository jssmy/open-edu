<?php

namespace App\Modules\Volunteering\Infrastructure\Http;

use App\Http\Controllers\Controller;
use App\Modules\Volunteering\Application\ListSurveyQuestions;
use App\Modules\Volunteering\Application\ListTeacherFinishedOfferings;
use App\Modules\Volunteering\Application\SubmitVolunteerSurvey;
use App\Modules\Volunteering\Domain\SurveyQuestion;
use App\Modules\Volunteering\Domain\VolunteeringRepository;
use App\Modules\Volunteering\Infrastructure\Http\Requests\SubmitVolunteerSurveyRequest;
use App\Modules\Volunteering\Infrastructure\VolunteerConstancyPdfGenerator;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class TeacherVolunteeringController extends Controller
{
    public function index(Request $request, ListTeacherFinishedOfferings $listOfferings): Response
    {
        return Inertia::render('Teacher/Volunteering/Index', [
            'offerings' => $listOfferings((int) $request->user()->id),
        ]);
    }

    public function survey(
        int $courseOffering,
        Request $request,
        VolunteeringRepository $repository,
        ListSurveyQuestions $listQuestions,
    ): Response|RedirectResponse {
        $teacherId = (int) $request->user()->id;
        $context = $repository->getOfferingContextForTeacher($courseOffering, $teacherId);

        if ($context === null || ! $context['is_assigned_teacher']) {
            abort(403);
        }

        if (! $context['is_finished']) {
            return redirect()->route('teacher.volunteering.index')
                ->with('error', 'El curso programado aún no ha finalizado.');
        }

        if ($context['has_active_or_approved_request']) {
            return redirect()->route('teacher.volunteering.index')
                ->with('error', 'Ya existe una solicitud pendiente o aprobada para este curso programado.');
        }

        $questions = array_map(
            static fn (SurveyQuestion $q): array => [
                'id' => $q->id,
                'prompt' => $q->prompt,
                'type' => $q->type->value,
                'options' => $q->options ?? [],
                'is_required' => $q->isRequired,
            ],
            $listQuestions(onlyActive: true),
        );

        return Inertia::render('Teacher/Volunteering/SurveyForm', [
            'offering' => [
                'id' => $context['offering_id'],
                'course_name' => $context['course_name'],
                'group_code' => $context['group_code'],
                'starts_on' => $context['starts_on'],
                'ends_on' => $context['ends_on'],
            ],
            'questions' => $questions,
        ]);
    }

    public function submit(
        int $courseOffering,
        SubmitVolunteerSurveyRequest $request,
        SubmitVolunteerSurvey $submitSurvey,
    ): RedirectResponse {
        try {
            $submitSurvey(
                courseOfferingId: $courseOffering,
                teacherId: (int) $request->user()->id,
                rawAnswers: (array) $request->validated('answers'),
            );
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['answers' => $e->getMessage()]);
        } catch (DomainException $e) {
            return redirect()->route('teacher.volunteering.index')->with('error', $e->getMessage());
        }

        return redirect()->route('teacher.volunteering.index')
            ->with('success', 'Encuesta enviada correctamente. Tu solicitud de constancia de voluntariado ha sido registrada.')
            ->with('survey_notice', true);
    }

    public function download(int $constancy, Request $request, VolunteeringRepository $repository): BinaryFileResponse
    {
        $record = $repository->findConstancy($constancy);
        abort_if($record === null, 404);

        $user = $request->user();
        $isOwner = $record->teacherId === (int) $user->id;
        $isAdmin = $user->can('volunteering.manage');

        abort_unless($isOwner || $isAdmin, 403);

        $storagePath = VolunteerConstancyPdfGenerator::resolveStoragePath($record->fileUrl);
        $disk = Storage::disk('local');
        abort_unless($disk->exists($storagePath), 404);

        return response()->download($disk->path($storagePath), "{$record->code}.pdf", [
            'Content-Type' => 'application/pdf',
        ]);
    }
}
