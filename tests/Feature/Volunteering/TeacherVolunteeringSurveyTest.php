<?php

use App\Modules\Courses\Infrastructure\Models\Course;
use App\Modules\Courses\Infrastructure\Models\Lesson;
use App\Modules\Courses\Infrastructure\Models\Unit;
use App\Modules\Identity\Domain\Role;
use App\Modules\Progress\Infrastructure\Models\Certificate;
use App\Modules\Scheduling\Domain\OfferingStatus;
use App\Modules\Scheduling\Infrastructure\Models\CourseOffering;
use App\Modules\Volunteering\Infrastructure\Persistence\SurveyAnswerModel;
use App\Modules\Volunteering\Infrastructure\Persistence\SurveyQuestionModel;
use App\Modules\Volunteering\Infrastructure\Persistence\VolunteerConstancyModel;
use App\Modules\Volunteering\Infrastructure\Persistence\VolunteerConstancyRequestModel;
use Illuminate\Support\Facades\Storage;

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

it('habilita encuesta y constancia de voluntariado sin excepciones al completar el 100% de unidades incluso si el curso no emite certificado', function () {
    Storage::fake('local');
    $admin = userWithRole(Role::Administrador);
    $teacher = userWithRole(Role::Docente);

    $course = Course::factory()->published()->create([
        'name' => 'Taller Comunitario Sin Certificado',
        'target_role' => 'estudiante',
        'issues_certificate' => false,
    ]);
    $unit1 = Unit::factory()->create(['course_id' => $course->id, 'position' => 1]);
    $unit2 = Unit::factory()->create(['course_id' => $course->id, 'position' => 2]);
    $lesson1 = Lesson::factory()->for($unit1)->create(['position' => 1, 'is_archived' => false]);
    $lesson2 = Lesson::factory()->for($unit2)->create(['position' => 1, 'is_archived' => false]);

    $offering = CourseOffering::factory()->create([
        'course_id' => $course->id,
        'group_code' => 'TALLER-01',
        'starts_on' => now()->subDays(3)->toDateString(),
        'ends_on' => now()->addDays(20)->toDateString(),
        'status' => OfferingStatus::InProgress->value,
    ]);
    $offering->teachers()->attach($teacher->id);

    $q1 = SurveyQuestionModel::query()->create([
        'prompt' => '¿Cómo fue tu experiencia dictando el taller?',
        'type' => 'text',
        'options' => null,
        'is_required' => true,
        'is_active' => true,
        'sort_order' => 1,
    ]);

    // Con solo 1 de 2 lecciones completadas, la encuesta sigue bloqueada
    $this->actingAs($teacher)
        ->post("/lessons/{$lesson1->id}/complete", ['course_offering_id' => $offering->id])
        ->assertRedirect();

    $this->actingAs($teacher)
        ->get("/teacher/volunteering/offerings/{$offering->id}/survey")
        ->assertRedirect('/teacher/volunteering');

    // Al completar el 100% de las unidades/lecciones, se habilita de inmediato sin excepciones
    $this->actingAs($teacher)
        ->post("/lessons/{$lesson2->id}/complete", ['course_offering_id' => $offering->id])
        ->assertRedirect();

    $this->actingAs($teacher)
        ->get('/teacher/volunteering')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('offerings', 1)
            ->where('offerings.0.completed_lessons', 2)
            ->where('offerings.0.total_lessons', 2));

    $this->actingAs($teacher)
        ->post("/teacher/volunteering/offerings/{$offering->id}/survey", [
            'answers' => [$q1->id => 'Excelente taller con los estudiantes.'],
        ])
        ->assertRedirect('/teacher/volunteering');

    $requestModel = VolunteerConstancyRequestModel::query()->firstOrFail();

    $this->actingAs($admin)
        ->post("/admin/volunteering/requests/{$requestModel->id}/approve")
        ->assertRedirect();

    expect(VolunteerConstancyModel::query()->where('teacher_id', $teacher->id)->where('course_offering_id', $offering->id)->exists())->toBeTrue();
});

it('separa certificado de capacitacion docente de la constancia de voluntariado por dictar taller', function () {
    Storage::fake('local');
    $admin = userWithRole(Role::Administrador);
    $teacher = userWithRole(Role::Docente);

    // 1. Curso de capacitación dentro de la ONG (con certificado habilitado)
    $trainingCourse = Course::factory()->published()->create([
        'name' => 'Capacitación Pedagógica ONG',
        'target_role' => 'docente',
        'issues_certificate' => true,
    ]);
    $trainingUnit = Unit::factory()->create(['course_id' => $trainingCourse->id, 'position' => 1]);
    $trainingLesson = Lesson::factory()->for($trainingUnit)->create(['position' => 1, 'is_archived' => false]);

    $this->actingAs($teacher)->post("/courses/{$trainingCourse->id}/enroll")->assertRedirect();
    $this->actingAs($teacher)->post("/lessons/{$trainingLesson->id}/complete")->assertRedirect();
    $this->actingAs($teacher)->post("/courses/{$trainingCourse->id}/certificate")->assertRedirect()->assertSessionHasNoErrors();

    expect(Certificate::query()->where('user_id', $teacher->id)->where('course_id', $trainingCourse->id)->exists())->toBeTrue();

    // 2. Taller que el mismo docente dicta como voluntario
    $workshopCourse = Course::factory()->published()->create([
        'name' => 'Taller de Lectura',
        'target_role' => 'estudiante',
        'issues_certificate' => false,
    ]);
    $workshopUnit = Unit::factory()->create(['course_id' => $workshopCourse->id, 'position' => 1]);
    $workshopLesson = Lesson::factory()->for($workshopUnit)->create(['position' => 1, 'is_archived' => false]);

    $offering = CourseOffering::factory()->create([
        'course_id' => $workshopCourse->id,
        'group_code' => 'LECT-01',
        'starts_on' => now()->subDays(5)->toDateString(),
        'ends_on' => now()->addDays(10)->toDateString(),
        'status' => OfferingStatus::InProgress->value,
    ]);
    $offering->teachers()->attach($teacher->id);

    $q1 = SurveyQuestionModel::query()->create([
        'prompt' => '¿Recomendarías el voluntariado?',
        'type' => 'text',
        'options' => null,
        'is_required' => true,
        'is_active' => true,
        'sort_order' => 1,
    ]);

    $this->actingAs($teacher)->post("/lessons/{$workshopLesson->id}/complete", ['course_offering_id' => $offering->id])->assertRedirect();
    $this->actingAs($teacher)->post("/teacher/volunteering/offerings/{$offering->id}/survey", [
        'answers' => [$q1->id => 'Sí, totalmente.'],
    ])->assertRedirect('/teacher/volunteering');

    $requestModel = VolunteerConstancyRequestModel::query()->firstOrFail();
    $this->actingAs($admin)->post("/admin/volunteering/requests/{$requestModel->id}/approve")->assertRedirect();

    expect(VolunteerConstancyModel::query()->where('teacher_id', $teacher->id)->where('course_offering_id', $offering->id)->exists())->toBeTrue()
        ->and(Certificate::query()->where('user_id', $teacher->id)->where('course_id', $workshopCourse->id)->exists())->toBeFalse();
});
