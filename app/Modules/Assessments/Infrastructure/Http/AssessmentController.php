<?php

namespace App\Modules\Assessments\Infrastructure\Http;

use App\Http\Controllers\Controller;
use App\Modules\Assessments\Application\CreateAssessment;
use App\Modules\Assessments\Application\DeleteAssessment;
use App\Modules\Assessments\Application\FinalizeAssessment;
use App\Modules\Assessments\Application\GetResults;
use App\Modules\Assessments\Application\PublishAssessment;
use App\Modules\Assessments\Application\StartAttempt;
use App\Modules\Assessments\Application\SubmitAttempt;
use App\Modules\Assessments\Application\UpdateAssessment;
use App\Modules\Assessments\Domain\AssessmentRepository;
use App\Modules\Assessments\Infrastructure\Http\Requests\SaveAssessmentRequest;
use App\Modules\Assessments\Infrastructure\Http\Requests\SubmitAttemptRequest;
use App\Modules\Assessments\Infrastructure\Models\Assessment;
use App\Modules\Courses\Infrastructure\Models\Course;
use App\Modules\Enrollments\Infrastructure\Models\Enrollment;
use App\Modules\Students\Infrastructure\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class AssessmentController extends Controller
{
    public function create(Course $course): Response
    {
        Gate::authorize('manageAssessment', $course);

        return Inertia::render('Assessments/Edit', [
            'course' => ['id' => $course->id, 'name' => $course->name],
            'assessment' => null,
        ]);
    }

    public function edit(Assessment $assessment): Response
    {
        Gate::authorize('manageAssessment', $assessment->course);
        $assessment->load('questions.choices');

        return Inertia::render('Assessments/Edit', [
            'course' => ['id' => $assessment->course_id, 'name' => $assessment->course->name],
            'assessment' => [
                'id' => $assessment->id,
                'title' => $assessment->title,
                'instructions' => $assessment->instructions,
                'max_attempts' => $assessment->max_attempts,
                'passing_score' => $assessment->passing_score,
                'is_published' => $assessment->is_published,
                'lock_version' => $assessment->lock_version,
                'questions' => $assessment->questions->map(fn ($question): array => [
                    'id' => $question->id,
                    'statement' => $question->statement,
                    'points' => $question->points,
                    'choices' => $question->choices->map(fn ($choice): array => [
                        'id' => $choice->id,
                        'text' => $choice->text,
                        'is_correct' => $choice->is_correct,
                    ])->all(),
                ])->all(),
            ],
        ]);
    }

    public function store(
        SaveAssessmentRequest $request,
        Course $course,
        CreateAssessment $create,
    ): RedirectResponse {
        $assessmentId = $create($course->id, $request->validated());

        return to_route('assessments.edit', $assessmentId)->with('success', 'Evaluación creada.');
    }

    public function update(
        SaveAssessmentRequest $request,
        Assessment $assessment,
        UpdateAssessment $update,
    ): RedirectResponse {
        $attributes = $request->validated();
        $expectedVersion = (int) $attributes['lock_version'];
        unset($attributes['lock_version']);
        $update($assessment->id, $expectedVersion, $attributes);

        return to_route('assessments.edit', $assessment)->with('success', 'Evaluación actualizada.');
    }

    public function destroy(Assessment $assessment, DeleteAssessment $delete): RedirectResponse
    {
        Gate::authorize('manageAssessment', $assessment->course);
        $courseId = $assessment->course_id;
        $delete($assessment->id);

        return to_route('courses.show', $courseId)->with('success', 'Evaluación eliminada.');
    }

    public function publish(Assessment $assessment, PublishAssessment $publish): RedirectResponse
    {
        Gate::authorize('manageAssessment', $assessment->course);
        $publish($assessment->id);

        return back()->with('success', 'Evaluación publicada.');
    }

    public function take(Request $request, Assessment $assessment, StartAttempt $start): Response
    {
        Gate::authorize('take', $assessment);
        $user = $request->user();
        $student = Student::query()->where('user_id', $user->id)->first();
        $attempt = $start($assessment->id, $student?->id, $user->id);
        $assessment->load(['questions.choices', 'course:id,name']);

        $isStudent = $user->hasRole('estudiante');

        return Inertia::render('Assessments/Take', [
            'assessment' => [
                'id' => $assessment->id,
                'course_id' => $assessment->course_id,
                'course_name' => $assessment->course?->name,
                'title' => $assessment->title,
                'instructions' => $assessment->instructions,
                'total_score' => $assessment->total_score,
                'attempt_number' => $attempt['attempt_number'],
                'questions' => $assessment->questions->map(fn ($question): array => [
                    'id' => $question->id,
                    'statement' => $question->statement,
                    'points' => $question->points,
                    'choices' => $question->choices->map(fn ($choice): array => [
                        'id' => $choice->id,
                        'text' => $choice->text,
                    ])->all(),
                ])->all(),
            ],
            'backCourseUrl' => "/my/courses/{$assessment->course_id}",
            'backListUrl' => $isStudent ? '/my/classes' : '/courses',
            'backListLabel' => $isStudent ? 'Volver a mis clases' : 'Volver a mis cursos',
        ]);
    }

    public function submit(
        SubmitAttemptRequest $request,
        Assessment $assessment,
        SubmitAttempt $submit,
    ): RedirectResponse {
        $user = $request->user();
        $student = Student::query()->where('user_id', $user->id)->first();
        $answers = array_map(
            fn (int|string $choiceId): int => (int) $choiceId,
            $request->validated('answers'),
        );
        $submit($assessment->id, $student?->id, $answers, $user->id);

        return to_route('assessments.results', $assessment)->with('success', 'Evaluación enviada.');
    }

    public function finalize(
        Request $request,
        Assessment $assessment,
        FinalizeAssessment $finalize,
    ): RedirectResponse {
        Gate::authorize('finalize', $assessment);
        $user = $request->user();
        $student = Student::query()->where('user_id', $user->id)->first();
        $finalize($assessment->id, $student?->id, $user->id);

        return back()->with('success', 'Examen finalizado correctamente.');
    }

    public function results(
        Request $request,
        Assessment $assessment,
        GetResults $getResults,
        AssessmentRepository $assessments,
    ): Response {
        Gate::authorize('viewResults', $assessment);
        $assessment->load(['questions', 'course:id,name,status,deleted_at']);
        $user = $request->user();
        $isStudent = $user->hasRole('estudiante');
        $student = $isStudent
            ? Student::query()->where('user_id', $user->id)->firstOrFail()
            : null;
        $studentId = $student?->id;

        $isEnrolledTeacher = ! $isStudent
            && $user->hasRole('docente')
            && Enrollment::query()
                ->where('user_id', $user->id)
                ->where('course_id', $assessment->course_id)
                ->exists();
        $participantUserId = $isEnrolledTeacher ? $user->id : null;

        $data = $getResults->forAssessment($assessment->id, $studentId, $participantUserId);

        $hasInProgressAttempt = false;
        $canTake = false;
        $summary = [
            'attempts_used' => 0,
            'max_attempts' => $assessment->max_attempts,
            'has_in_progress' => false,
            'is_finalized' => false,
        ];

        if ($student !== null || $participantUserId !== null) {
            $summary = $assessments->participantAttemptSummary($assessment->id, $studentId, $participantUserId);
            $hasInProgressAttempt = $summary['has_in_progress'];
            $canTake = Gate::forUser($user)->allows('take', $assessment);
        }

        $canFinalize = ($student !== null || $participantUserId !== null)
            && $summary['attempts_used'] >= 1
            && ! $summary['is_finalized']
            && ! $hasInProgressAttempt
            && Gate::forUser($user)->allows('finalize', $assessment);

        $canManage = Gate::forUser($user)->allows('manageAssessment', $assessment->course);

        return Inertia::render('Assessments/Results', [
            'assessment' => [
                'id' => $assessment->id,
                'course_id' => $assessment->course_id,
                'course_name' => $assessment->course?->name,
                'title' => $assessment->title,
                'instructions' => $assessment->instructions,
                'total_score' => $assessment->total_score,
                'questions' => $assessment->questions->map(fn ($question): array => [
                    'id' => $question->id,
                    'statement' => $question->statement,
                ])->all(),
            ],
            'canManage' => $canManage,
            'isStudent' => $isStudent || $isEnrolledTeacher,
            'backCourseUrl' => "/my/courses/{$assessment->course_id}",
            'backListUrl' => $isStudent ? '/my/classes' : '/courses',
            'backListLabel' => $isStudent ? 'Volver a mis clases' : 'Volver a mis cursos',
            'hasInProgressAttempt' => $hasInProgressAttempt,
            'canTake' => $canTake,
            'isFinalized' => $summary['is_finalized'],
            'canFinalize' => $canFinalize,
            'attemptsUsed' => $summary['attempts_used'],
            'maxAttempts' => $summary['max_attempts'],
            ...$data,
        ]);
    }

    public function myResults(Request $request, GetResults $getResults): Response
    {
        Gate::authorize('study');
        $student = Student::query()->where('user_id', $request->user()->id)->firstOrFail();

        $allResults = $getResults->forStudent($student->id);
        $perPage = 10;
        $page = max(1, (int) $request->integer('page', 1));
        $paginator = new LengthAwarePaginator(
            array_slice($allResults, ($page - 1) * $perPage, $perPage),
            count($allResults),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()],
        );

        return Inertia::render('Assessments/Results', [
            'assessment' => null,
            'result' => null,
            'results' => array_values($paginator->items()),
            'meta' => [
                'page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'total' => $paginator->total(),
                'from' => (int) $paginator->firstItem(),
                'to' => (int) $paginator->lastItem(),
            ],
            'canManage' => false,
            'isStudent' => true,
            'backCourseUrl' => null,
            'backListUrl' => '/my/classes',
            'backListLabel' => 'Volver a mis clases',
        ]);
    }

    public function review(Request $request, Assessment $assessment, AssessmentRepository $assessments): Response
    {
        Gate::authorize('viewResults', $assessment);

        $assessment->load([
            'questions.choices',
            'course:id,name,status,deleted_at',
        ]);

        $user = $request->user();
        $isStudent = $user->hasRole('estudiante');
        $isEnrolledTeacher = ! $isStudent
            && $user->hasRole('docente')
            && Enrollment::query()
                ->where('user_id', $user->id)
                ->where('course_id', $assessment->course_id)
                ->exists();

        if ($isStudent) {
            $student = Student::query()->where('user_id', $user->id)->firstOrFail();
        } else {
            $studentId = $request->integer('student_id') ?: null;
            $student = $studentId ? Student::query()->find($studentId) : null;
        }

        $latestAttempt = null;
        $studentAnswers = [];

        if ($student !== null) {
            $latestAttempt = $assessment->attempts()
                ->where('student_id', $student->id)
                ->with('answers')
                ->latest('id')
                ->first();
        } elseif ($isEnrolledTeacher) {
            $latestAttempt = $assessment->attempts()
                ->where('user_id', $user->id)
                ->with('answers')
                ->latest('id')
                ->first();
        }

        if ($latestAttempt) {
            foreach ($latestAttempt->answers as $ans) {
                $studentAnswers[$ans->question_id] = $ans->choice_id;
            }
        }

        $isLearner = $isStudent || $isEnrolledTeacher;
        $participantStudentId = $student?->id;
        $participantUserId = $isEnrolledTeacher ? $user->id : null;
        $summary = ($participantStudentId !== null || $participantUserId !== null)
            ? $assessments->participantAttemptSummary($assessment->id, $participantStudentId, $participantUserId)
            : [
                'attempts_used' => 0,
                'max_attempts' => $assessment->max_attempts,
                'has_in_progress' => false,
                'is_finalized' => false,
            ];

        $isCompleted = in_array($latestAttempt?->status, ['completed', 'submitted'], true);
        $canViewQuestions = ! $isLearner || $summary['is_finalized'];

        $questionsData = $canViewQuestions
            ? $assessment->questions->map(function ($question) use ($studentAnswers, $isCompleted): array {
                $selectedChoiceId = $studentAnswers[$question->id] ?? null;
                $selectedChoice = $question->choices->firstWhere('id', $selectedChoiceId);
                $isCorrect = $selectedChoice ? (bool) $selectedChoice->is_correct : false;

                return [
                    'id' => $question->id,
                    'statement' => $question->statement,
                    'points' => $question->points,
                    'choices' => $question->choices->map(fn ($choice): array => [
                        'id' => $choice->id,
                        'text' => $choice->text,
                        'is_correct' => $isCompleted ? (bool) $choice->is_correct : null,
                    ])->all(),
                    'student_answer' => $selectedChoiceId !== null ? [
                        'choice_id' => $selectedChoiceId,
                        'is_correct' => $isCompleted ? $isCorrect : null,
                    ] : null,
                ];
            })->all()
            : [];

        $canFinalize = $isLearner
            && $summary['attempts_used'] >= 1
            && ! $summary['is_finalized']
            && ! $summary['has_in_progress']
            && Gate::forUser($user)->allows('finalize', $assessment);

        return Inertia::render('Assessments/Review', [
            'assessment' => [
                'id' => $assessment->id,
                'course_id' => $assessment->course_id,
                'title' => $assessment->title,
                'instructions' => $assessment->instructions,
                'total_score' => $assessment->total_score,
                'passing_score' => $assessment->passing_score,
                'course_name' => $assessment->course?->name,
            ],
            'student' => $student ? [
                'id' => $student->id,
                'name' => $student->user?->name ?? 'Estudiante',
                'email' => $student->user?->email,
            ] : ($isEnrolledTeacher ? [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ] : null),
            'attempt' => $latestAttempt ? [
                'id' => $latestAttempt->id,
                'attempt_number' => $latestAttempt->attempt_number,
                'status' => $latestAttempt->status,
                'score' => $latestAttempt->score,
                'passed' => $latestAttempt->passed,
                'started_at' => (string) $latestAttempt->started_at,
                'submitted_at' => $latestAttempt->submitted_at ? (string) $latestAttempt->submitted_at : null,
            ] : null,
            'questions' => $questionsData,
            'isStudent' => $isLearner,
            'canContinue' => $isLearner && $latestAttempt?->status === 'in_progress',
            'isFinalized' => $summary['is_finalized'],
            'canFinalize' => $canFinalize,
            'attemptsUsed' => $summary['attempts_used'],
            'maxAttempts' => $summary['max_attempts'],
            'backCourseUrl' => "/my/courses/{$assessment->course_id}",
            'backListUrl' => $isStudent ? '/my/classes' : '/courses',
            'backListLabel' => $isStudent ? 'Volver a mis clases' : 'Volver a mis cursos',
        ]);
    }
}
