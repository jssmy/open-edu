<?php

use App\Modules\Courses\Infrastructure\Models\Course;
use App\Modules\Identity\Domain\Role;
use App\Modules\Scheduling\Domain\OfferingStatus;
use App\Modules\Scheduling\Infrastructure\Models\CourseOffering;
use App\Modules\Volunteering\Infrastructure\Persistence\SurveyAnswerModel;
use App\Modules\Volunteering\Infrastructure\Persistence\SurveyQuestionModel;
use App\Modules\Volunteering\Infrastructure\Persistence\VolunteerConstancyRequestModel;

it('permite al docente responder la encuesta de un curso programado finalizado y preserva copia histórica de la pregunta', function () {
    $admin = userWithRole(Role::Administrador);
    $teacher = userWithRole(Role::Docente);
    $course = Course::factory()->create(['name' => 'Matemática Solidaria', 'status' => 'published']);

    $offering = CourseOffering::factory()->create([
        'course_id' => $course->id,
        'group_code' => 'GRP-01',
        'starts_on' => now()->subMonths(2)->toDateString(),
        'ends_on' => now()->subDays(5)->toDateString(),
        'status' => OfferingStatus::Published->value,
    ]);
    $offering->teachers()->attach($teacher->id);

    $q1 = SurveyQuestionModel::query()->create([
        'prompt' => 'Pregunta original sobre la ONG',
        'type' => 'text',
        'options' => null,
        'is_required' => true,
        'is_active' => true,
        'sort_order' => 1,
    ]);

    $this->actingAs($teacher)
        ->get('/teacher/volunteering')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Teacher/Volunteering/Index')
            ->has('offerings', 1));

    $this->actingAs($teacher)
        ->post("/teacher/volunteering/offerings/{$offering->id}/survey", [
            'answers' => [
                $q1->id => 'Muy buena experiencia con la organización.',
            ],
        ])
        ->assertRedirect('/teacher/volunteering')
        ->assertSessionHas('survey_notice', true);

    $this->actingAs($teacher)
        ->get('/teacher/volunteering')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Teacher/Volunteering/Index')
            ->where('flash.survey_notice', true));

    $this->actingAs($teacher)
        ->get('/teacher/volunteering')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Teacher/Volunteering/Index')
            ->where('flash.survey_notice', false));

    expect(VolunteerConstancyRequestModel::query()->count())->toBe(1);

    // Admin edita y luego elimina la pregunta maestra
    $this->actingAs($admin)
        ->put("/admin/volunteering/questions/{$q1->id}", [
            'prompt' => 'Pregunta modificada en el futuro',
            'type' => 'text',
            'options' => null,
            'is_required' => true,
            'is_active' => true,
        ])
        ->assertRedirect();

    $this->actingAs($admin)
        ->delete("/admin/volunteering/questions/{$q1->id}")
        ->assertRedirect();

    $snapshot = SurveyAnswerModel::query()->firstOrFail();
    expect($snapshot->survey_question_id)->toBeNull()
        ->and($snapshot->question_prompt)->toBe('Pregunta original sobre la ONG')
        ->and($snapshot->answer_value['value'])->toBe('Muy buena experiencia con la organización.');

    // No permite emitir certificado de estudiante por el curso que solo dictó
    $this->actingAs($teacher)
        ->post("/courses/{$course->id}/certificate")
        ->assertForbidden();
});

it('bloquea encuesta cuando el curso programado aún no ha finalizado', function () {
    $teacher = userWithRole(Role::Docente);
    $course = Course::factory()->create(['status' => 'published']);

    $offering = CourseOffering::factory()->create([
        'course_id' => $course->id,
        'starts_on' => now()->subDays(2)->toDateString(),
        'ends_on' => now()->addDays(15)->toDateString(),
        'status' => OfferingStatus::InProgress->value,
    ]);
    $offering->teachers()->attach($teacher->id);

    $this->actingAs($teacher)
        ->get("/teacher/volunteering/offerings/{$offering->id}/survey")
        ->assertRedirect('/teacher/volunteering');
});
