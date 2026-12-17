<?php

use App\Modules\Assessments\Infrastructure\Models\Assessment;
use App\Modules\Courses\Infrastructure\Models\Course;
use App\Modules\Courses\Infrastructure\Models\Lesson;
use App\Modules\Courses\Infrastructure\Models\Unit;
use App\Modules\Enrollments\Domain\EnrollmentStatus;
use App\Modules\Enrollments\Infrastructure\Models\Enrollment;
use App\Modules\Identity\Domain\Role;
use App\Modules\Students\Infrastructure\Models\Student;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

function createEnrolledStudentWithAssessment(int $maxAttempts = 3, bool $withLesson = false): array
{
    $user = userWithRole(Role::Estudiante, ['must_change_password' => false]);
    $student = Student::factory()->create(['user_id' => $user->id]);
    $course = Course::factory()->create([
        'status' => 'published',
        'issues_certificate' => true,
    ]);
    Enrollment::query()->create([
        'student_id' => $student->id,
        'course_id' => $course->id,
        'status' => EnrollmentStatus::Active,
        'enrolled_at' => now(),
    ]);

    if ($withLesson) {
        $unit = Unit::query()->create([
            'course_id' => $course->id,
            'title' => 'Unidad 1',
            'position' => 1,
        ]);
        $lesson = Lesson::query()->create([
            'unit_id' => $unit->id,
            'title' => 'Lección 1',
            'position' => 1,
            'content_type' => 'text',
            'content' => richTextDocument('Contenido'),
        ]);
        DB::table('lesson_progress')->insert([
            'student_id' => $student->id,
            'lesson_id' => $lesson->id,
            'completed_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    $assessment = Assessment::query()->create([
        'course_id' => $course->id,
        'title' => 'Examen de prueba',
        'max_attempts' => $maxAttempts,
        'passing_score' => 2,
        'total_score' => 2,
        'is_published' => true,
    ]);
    $question = $assessment->questions()->create([
        'statement' => richTextDocument('Pregunta 1'),
        'points' => 2,
        'position' => 1,
    ]);
    $correctChoice = $question->choices()->create([
        'text' => 'Correcta',
        'is_correct' => true,
    ]);
    $wrongChoice = $question->choices()->create([
        'text' => 'Incorrecta',
        'is_correct' => false,
    ]);

    return [$user, $student, $course, $assessment, $question, $correctChoice, $wrongChoice];
}

it('allows a student to finalize an exam voluntarily on attempt 1 and blocks further attempts', function () {
    [$user, $student, , $assessment, $question, $correctChoice] = createEnrolledStudentWithAssessment(3);

    $this->actingAs($user)->get("/assessments/{$assessment->id}/take")->assertOk();
    $this->actingAs($user)->post("/assessments/{$assessment->id}/attempts", [
        'answers' => [$question->id => $correctChoice->id],
    ])->assertRedirect("/assessments/{$assessment->id}/results");

    $this->actingAs($user)->get("/assessments/{$assessment->id}/results")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Assessments/Results')
            ->where('canTake', true)
            ->where('isFinalized', false)
            ->where('canFinalize', true)
            ->where('attemptsUsed', 1)
            ->where('maxAttempts', 3));

    $this->actingAs($user)->get("/assessments/{$assessment->id}/review")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Assessments/Review')
            ->where('isFinalized', false)
            ->where('canFinalize', true)
            ->where('attemptsUsed', 1)
            ->where('maxAttempts', 3)
            ->where('questions', []));

    $this->actingAs($user)
        ->from("/assessments/{$assessment->id}/results")
        ->post("/assessments/{$assessment->id}/finalize")
        ->assertRedirect("/assessments/{$assessment->id}/results")
        ->assertSessionHas('success');

    $this->assertDatabaseHas('assessment_finalizations', [
        'assessment_id' => $assessment->id,
        'student_id' => $student->id,
    ]);

    // Idempotent second call does not duplicate or error
    $this->actingAs($user)
        ->post("/assessments/{$assessment->id}/finalize")
        ->assertRedirect();
    $this->assertDatabaseCount('assessment_finalizations', 1);

    $this->actingAs($user)->get("/assessments/{$assessment->id}/results")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Assessments/Results')
            ->where('canTake', false)
            ->where('isFinalized', true)
            ->where('canFinalize', false));

    $this->actingAs($user)->get("/assessments/{$assessment->id}/take")->assertForbidden();
    $this->actingAs($user)->post("/assessments/{$assessment->id}/attempts", [
        'answers' => [$question->id => $correctChoice->id],
    ])->assertForbidden();

    $this->actingAs($user)->get("/assessments/{$assessment->id}/review")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Assessments/Review')
            ->where('isFinalized', true)
            ->has('questions', 1)
            ->where('questions.0.student_answer.choice_id', $correctChoice->id)
            ->where('questions.0.student_answer.is_correct', true));
});

it('keeps marked answers hidden on take and review before finalization while preserving teacher review access', function () {
    [$user, $student, $course, $assessment, $question, $correctChoice] = createEnrolledStudentWithAssessment(2);
    $teacher = userWithRole(Role::Docente, ['must_change_password' => false]);
    $course->teachers()->attach($teacher->id);

    // Attempt 1 submitted, exam not finalized yet
    $this->actingAs($user)->get("/assessments/{$assessment->id}/take")->assertOk();
    $this->actingAs($user)->post("/assessments/{$assessment->id}/attempts", [
        'answers' => [$question->id => $correctChoice->id],
    ])->assertRedirect("/assessments/{$assessment->id}/results");

    // Student cannot see marked answers in review before finalizing
    $this->actingAs($user)->get("/assessments/{$assessment->id}/review")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Assessments/Review')
            ->where('isFinalized', false)
            ->where('questions', []));

    // Teacher reviewing the student still sees marked answers even before student finalizes
    $this->actingAs($teacher)->get("/assessments/{$assessment->id}/review?student_id={$student->id}")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Assessments/Review')
            ->where('isStudent', false)
            ->has('questions', 1)
            ->where('questions.0.student_answer.choice_id', $correctChoice->id)
            ->where('questions.0.student_answer.is_correct', true));

    // Starting / reloading attempt 2 in take starts clean with no previous answers
    $this->actingAs($user)->get("/assessments/{$assessment->id}/take")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Assessments/Take')
            ->where('assessment.attempt_number', 2)
            ->has('assessment.questions', 1)
            ->missing('assessment.questions.0.student_answer')
            ->missing('assessment.questions.0.choices.0.is_correct'));
});

it('rejects early finalization when no submitted attempt exists or when an attempt is in progress', function () {
    [$user, , , $assessment, $question, $correctChoice] = createEnrolledStudentWithAssessment(3);

    // 0 attempts
    $this->actingAs($user)
        ->from("/assessments/{$assessment->id}/results")
        ->post("/assessments/{$assessment->id}/finalize")
        ->assertRedirect("/assessments/{$assessment->id}/results")
        ->assertSessionHasErrors('assessment');

    // Submit attempt 1, then start attempt 2 (in_progress)
    $this->actingAs($user)->get("/assessments/{$assessment->id}/take")->assertOk();
    $this->actingAs($user)->post("/assessments/{$assessment->id}/attempts", [
        'answers' => [$question->id => $correctChoice->id],
    ]);
    $this->actingAs($user)->get("/assessments/{$assessment->id}/take")->assertOk();

    $this->actingAs($user)
        ->from("/assessments/{$assessment->id}/results")
        ->post("/assessments/{$assessment->id}/finalize")
        ->assertRedirect("/assessments/{$assessment->id}/results")
        ->assertSessionHasErrors('assessment');

    $this->assertDatabaseCount('assessment_finalizations', 0);
});

it('preserves remaining attempts if not finalized and auto-finalizes when max attempts are exhausted', function () {
    [$user, , , $assessment, $question, $correctChoice, $wrongChoice] = createEnrolledStudentWithAssessment(2);

    $this->actingAs($user)->get("/assessments/{$assessment->id}/take")->assertOk();
    $this->actingAs($user)->post("/assessments/{$assessment->id}/attempts", [
        'answers' => [$question->id => $wrongChoice->id],
    ])->assertRedirect("/assessments/{$assessment->id}/results");

    // Attempt 2 remains available
    $this->actingAs($user)->get("/assessments/{$assessment->id}/take")->assertOk();
    $this->actingAs($user)->post("/assessments/{$assessment->id}/attempts", [
        'answers' => [$question->id => $correctChoice->id],
    ])->assertRedirect("/assessments/{$assessment->id}/results");

    // Auto-finalized after exhausting max_attempts
    $this->actingAs($user)->get("/assessments/{$assessment->id}/results")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Assessments/Results')
            ->where('canTake', false)
            ->where('isFinalized', true)
            ->where('canFinalize', false)
            ->where('attemptsUsed', 2)
            ->where('maxAttempts', 2));

    $this->actingAs($user)->get("/assessments/{$assessment->id}/take")->assertForbidden();
});

it('auto-finalizes single-attempt exams and gates course certificate eligibility until finalized', function () {
    [$user, , $course, $assessment, $question, $correctChoice] = createEnrolledStudentWithAssessment(3, true);

    $this->actingAs($user)->get("/assessments/{$assessment->id}/take")->assertOk();
    $this->actingAs($user)->post("/assessments/{$assessment->id}/attempts", [
        'answers' => [$question->id => $correctChoice->id],
    ]);

    // Before finalization: passed attempt 1, but still has attempts left -> not finalized yet
    $this->actingAs($user)->get("/my/courses/{$course->id}")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Study/CourseViewer')
            ->where('course.all_assessments_passed', false)
            ->where('course.can_claim_certificate', false)
            ->where('course.assessments.0.is_finalized', false)
            ->where('course.assessments.0.can_take', true));

    // After early finalization: exam is finalized -> certificate is claimable
    $this->actingAs($user)->post("/assessments/{$assessment->id}/finalize");

    $this->actingAs($user)->get("/my/courses/{$course->id}")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Study/CourseViewer')
            ->where('course.all_assessments_passed', true)
            ->where('course.can_claim_certificate', true)
            ->where('course.assessments.0.is_finalized', true)
            ->where('course.assessments.0.can_take', false));
});

it('auto-finalizes single-attempt exams without showing manual finalize button', function () {
    [$user, , $course, $assessment, $question, $correctChoice] = createEnrolledStudentWithAssessment(1, true);

    $this->actingAs($user)->get("/assessments/{$assessment->id}/take")->assertOk();
    $this->actingAs($user)->post("/assessments/{$assessment->id}/attempts", [
        'answers' => [$question->id => $correctChoice->id],
    ])->assertRedirect("/assessments/{$assessment->id}/results");

    $this->actingAs($user)->get("/assessments/{$assessment->id}/results")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Assessments/Results')
            ->where('canTake', false)
            ->where('isFinalized', true)
            ->where('canFinalize', false)
            ->where('attemptsUsed', 1)
            ->where('maxAttempts', 1));

    $this->actingAs($user)->get("/my/courses/{$course->id}")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Study/CourseViewer')
            ->where('course.all_assessments_passed', true)
            ->where('course.can_claim_certificate', true)
            ->where('course.assessments.0.is_finalized', true)
            ->where('course.assessments.0.can_take', false));
});

it('uses the latest submitted attempt to determine consolidated pass status for certificate eligibility', function () {
    [$user, , $course, $assessment, $question, $correctChoice, $wrongChoice] = createEnrolledStudentWithAssessment(3, true);

    // Attempt 1: pass
    $this->actingAs($user)->get("/assessments/{$assessment->id}/take")->assertOk();
    $this->actingAs($user)->post("/assessments/{$assessment->id}/attempts", [
        'answers' => [$question->id => $correctChoice->id],
    ]);

    // Attempt 2: fail
    $this->actingAs($user)->get("/assessments/{$assessment->id}/take")->assertOk();
    $this->actingAs($user)->post("/assessments/{$assessment->id}/attempts", [
        'answers' => [$question->id => $wrongChoice->id],
    ]);

    // Finalize early: latest submitted attempt failed, so certificate must remain ineligible
    $this->actingAs($user)->post("/assessments/{$assessment->id}/finalize");

    $this->actingAs($user)->get("/my/courses/{$course->id}")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Study/CourseViewer')
            ->where('course.all_assessments_passed', false)
            ->where('course.can_claim_certificate', false)
            ->where('course.assessments.0.is_finalized', true));
});
