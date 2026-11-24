<?php

use App\Modules\Assessments\Infrastructure\Models\Assessment;
use App\Modules\Assessments\Infrastructure\Models\Attempt;
use App\Modules\Assessments\Infrastructure\Models\AttemptAnswer;
use App\Modules\Courses\Infrastructure\Models\Course;
use App\Modules\Identity\Domain\Role;
use App\Modules\Students\Infrastructure\Models\Student;

it('creates an assessment with its questions and publishes it for an assigned teacher', function () {
    $teacher = userWithRole(Role::Docente);
    $course = Course::factory()->create(['status' => 'published']);
    $course->teachers()->attach($teacher);

    $this->actingAs($teacher)->post("/courses/{$course->id}/assessments", [
        'title' => 'Evaluación de biología',
        'max_attempts' => 2,
        'passing_score' => 3,
        'questions' => [
            [
                'statement' => '¿Qué estudia la biología?',
                'points' => 3,
                'choices' => [
                    ['text' => 'Los seres vivos', 'is_correct' => true],
                    ['text' => 'Los minerales', 'is_correct' => false],
                ],
            ],
        ],
    ])->assertRedirect();

    $assessment = Assessment::query()->sole();

    $this->assertDatabaseHas('assessments', [
        'id' => $assessment->id,
        'course_id' => $course->id,
        'title' => 'Evaluación de biología',
        'max_attempts' => 2,
        'passing_score' => 3,
        'total_score' => 3,
        'is_published' => false,
    ]);
    $this->assertDatabaseCount('questions', 1);
    $this->assertDatabaseCount('choices', 2);

    $this->actingAs($teacher)->patch("/assessments/{$assessment->id}/publish")
        ->assertRedirect();

    expect($assessment->fresh()->is_published)->toBeTrue();
});

it('rejects publishing an assessment without a valid question', function () {
    $manager = userWithRole(Role::GestorDeCursos);
    $course = Course::factory()->create();
    $assessment = Assessment::query()->create([
        'course_id' => $course->id,
        'title' => 'Evaluación vacía',
        'max_attempts' => 1,
        'passing_score' => 0,
        'total_score' => 0,
        'is_published' => false,
    ]);

    $this->actingAs($manager)->patch("/assessments/{$assessment->id}/publish")
        ->assertSessionHasErrors('questions');

    expect($assessment->fresh()->is_published)->toBeFalse();
});

it('forbids students from managing assessments', function () {
    $student = userWithRole(Role::Estudiante);
    $course = Course::factory()->create();

    $this->actingAs($student)->post("/courses/{$course->id}/assessments", [])
        ->assertForbidden();
});

it('hides assessment management for a teacher who is not assigned to the course', function () {
    $teacher = userWithRole(Role::Docente);
    $course = Course::factory()->create();

    $this->actingAs($teacher)->post("/courses/{$course->id}/assessments", [])
        ->assertNotFound();

    $this->assertDatabaseCount('assessments', 0);
});

it('rejects editing a published assessment', function () {
    $teacher = userWithRole(Role::Docente);
    $course = Course::factory()->create(['status' => 'published']);
    $course->teachers()->attach($teacher);

    $this->actingAs($teacher)->post("/courses/{$course->id}/assessments", [
        'title' => 'Examen original',
        'max_attempts' => 1,
        'passing_score' => 2,
        'questions' => [
            [
                'statement' => 'Pregunta 1',
                'points' => 2,
                'choices' => [
                    ['text' => 'Opción A', 'is_correct' => true],
                    ['text' => 'Opción B', 'is_correct' => false],
                ],
            ],
        ],
    ])->assertRedirect();

    $assessment = Assessment::query()->sole();
    $this->actingAs($teacher)->patch("/assessments/{$assessment->id}/publish")->assertRedirect();

    $assessment->refresh();
    expect($assessment->is_published)->toBeTrue();

    $this->actingAs($teacher)->put("/assessments/{$assessment->id}", [
        'title' => 'Examen alterado',
        'max_attempts' => 3,
        'passing_score' => 1,
        'lock_version' => $assessment->lock_version,
        'questions' => [
            [
                'statement' => 'Pregunta alterada',
                'points' => 2,
                'choices' => [
                    ['text' => 'Opción A', 'is_correct' => true],
                    ['text' => 'Opción B', 'is_correct' => false],
                ],
            ],
        ],
    ])->assertSessionHasErrors('assessment');

    $assessment->refresh();
    expect($assessment->title)->toBe('Examen original');
    expect($assessment->is_published)->toBeTrue();
});

it('deletes an assessment along with its recorded attempts and answers', function () {
    $teacher = userWithRole(Role::Docente);
    $course = Course::factory()->create(['status' => 'published']);
    $course->teachers()->attach($teacher);

    $this->actingAs($teacher)->post("/courses/{$course->id}/assessments", [
        'title' => 'Examen con intentos',
        'max_attempts' => 2,
        'passing_score' => 2,
        'questions' => [
            [
                'statement' => 'Pregunta 1',
                'points' => 2,
                'choices' => [
                    ['text' => 'Correcta', 'is_correct' => true],
                    ['text' => 'Incorrecta', 'is_correct' => false],
                ],
            ],
        ],
    ])->assertRedirect();

    $assessment = Assessment::query()->with('questions.choices')->sole();
    $this->actingAs($teacher)->patch("/assessments/{$assessment->id}/publish")->assertRedirect();

    $studentUser = userWithRole(Role::Estudiante);
    $student = Student::factory()->create(['user_id' => $studentUser->id]);
    $question = $assessment->questions->firstOrFail();
    $choice = $question->choices->firstOrFail();

    $attempt = Attempt::query()->create([
        'assessment_id' => $assessment->id,
        'student_id' => $student->id,
        'attempt_number' => 1,
        'score' => 2,
        'passed' => true,
        'status' => 'submitted',
        'started_at' => now()->subMinutes(5),
        'submitted_at' => now(),
    ]);

    AttemptAnswer::query()->create([
        'attempt_id' => $attempt->id,
        'question_id' => $question->id,
        'choice_id' => $choice->id,
    ]);

    $this->actingAs($studentUser)->delete("/assessments/{$assessment->id}")->assertForbidden();

    $this->actingAs($teacher)->delete("/assessments/{$assessment->id}")
        ->assertRedirect("/courses/{$course->id}");

    $this->assertDatabaseMissing('assessments', ['id' => $assessment->id]);
    $this->assertDatabaseMissing('attempts', ['id' => $attempt->id]);
    $this->assertDatabaseCount('attempt_answers', 0);
});
