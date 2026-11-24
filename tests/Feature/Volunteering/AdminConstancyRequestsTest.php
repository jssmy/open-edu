<?php

use App\Modules\Courses\Infrastructure\Models\Course;
use App\Modules\Identity\Domain\Role;
use App\Modules\Scheduling\Domain\OfferingStatus;
use App\Modules\Scheduling\Infrastructure\Models\CourseOffering;
use App\Modules\Volunteering\Infrastructure\Persistence\SurveyQuestionModel;
use App\Modules\Volunteering\Infrastructure\Persistence\VolunteerConstancyModel;
use App\Modules\Volunteering\Infrastructure\Persistence\VolunteerConstancyRequestModel;
use App\Modules\Volunteering\Infrastructure\VolunteerConstancyPdfGenerator;
use Illuminate\Support\Facades\Storage;

it('permite al administrador revisar snapshots, aprobar y emitir constancia PDF descargable', function () {
    Storage::fake('local');

    $admin = userWithRole(Role::Administrador);
    $teacher = userWithRole(Role::Docente, ['name' => 'María Docente']);
    $otherTeacher = userWithRole(Role::Docente);
    $course = Course::factory()->create(['name' => 'Comunicación Efectiva', 'status' => 'published']);

    $offering = CourseOffering::factory()->create([
        'course_id' => $course->id,
        'group_code' => 'GRP-02',
        'starts_on' => now()->subMonth()->toDateString(),
        'ends_on' => now()->subDays(3)->toDateString(),
        'status' => OfferingStatus::Published->value,
    ]);
    $offering->teachers()->attach($teacher->id);

    $q = SurveyQuestionModel::query()->create([
        'prompt' => '¿Recomendarías ser voluntario?',
        'type' => 'single_choice',
        'options' => ['Sí', 'No'],
        'is_required' => true,
        'is_active' => true,
        'sort_order' => 1,
    ]);

    $this->actingAs($teacher)
        ->post("/teacher/volunteering/offerings/{$offering->id}/survey", [
            'answers' => [$q->id => 'Sí'],
        ])
        ->assertRedirect('/teacher/volunteering');

    $requestModel = VolunteerConstancyRequestModel::query()->firstOrFail();

    $this->actingAs($admin)
        ->get('/admin/volunteering/requests?status=pending')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Admin/Volunteering/ConstancyRequests')
            ->has('requests', 1));

    $this->actingAs($admin)
        ->get("/admin/volunteering/requests/{$requestModel->id}")
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Admin/Volunteering/ConstancyRequestDetail')
            ->missing('requestDetail.answers'));

    $this->actingAs($admin)
        ->get('/admin/volunteering/responses')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Admin/Volunteering/SurveyResponses')
            ->has('submissions', 1)
            ->where('submissions.0.answers.0.question_prompt', '¿Recomendarías ser voluntario?')
            ->where('submissions.0.answers.0.answer_value', 'Sí')
            ->missing('submissions.0.teacher_id')
            ->missing('submissions.0.teacher'));

    $this->actingAs($teacher)
        ->get('/admin/volunteering/responses')
        ->assertForbidden();

    $this->actingAs($admin)
        ->post("/admin/volunteering/requests/{$requestModel->id}/approve")
        ->assertRedirect();

    $constancy = VolunteerConstancyModel::query()->firstOrFail();
    expect($requestModel->fresh()->status)->toBe('approved')
        ->and(Storage::disk('local')->exists(VolunteerConstancyPdfGenerator::resolveStoragePath($constancy->file_url)))->toBeTrue();

    $this->actingAs($teacher)
        ->get("/volunteering/constancies/{$constancy->id}/download")
        ->assertOk();

    $this->actingAs($otherTeacher)
        ->get("/volunteering/constancies/{$constancy->id}/download")
        ->assertForbidden();
});

it('permite rechazar solicitud con motivo y al docente reenviar encuesta', function () {
    $admin = userWithRole(Role::Administrador);
    $teacher = userWithRole(Role::Docente);
    $course = Course::factory()->create(['status' => 'published']);

    $offering = CourseOffering::factory()->create([
        'course_id' => $course->id,
        'starts_on' => now()->subMonth()->toDateString(),
        'ends_on' => now()->subDays(2)->toDateString(),
        'status' => OfferingStatus::Published->value,
    ]);
    $offering->teachers()->attach($teacher->id);

    $q = SurveyQuestionModel::query()->create([
        'prompt' => 'Experiencia general en la ONG',
        'type' => 'text',
        'options' => null,
        'is_required' => true,
        'is_active' => true,
        'sort_order' => 1,
    ]);

    $this->actingAs($teacher)
        ->post("/teacher/volunteering/offerings/{$offering->id}/survey", [
            'answers' => [$q->id => 'ok'],
        ])
        ->assertRedirect();

    $requestModel = VolunteerConstancyRequestModel::query()->firstOrFail();

    $this->actingAs($admin)
        ->post("/admin/volunteering/requests/{$requestModel->id}/reject", [
            'rejection_reason' => 'Por favor detalla mejor tu experiencia.',
        ])
        ->assertRedirect();

    expect($requestModel->fresh()->status)->toBe('rejected');

    // El docente puede volver a abrir la encuesta y enviar una nueva solicitud
    $this->actingAs($teacher)
        ->get("/teacher/volunteering/offerings/{$offering->id}/survey")
        ->assertOk();

    $this->actingAs($teacher)
        ->post("/teacher/volunteering/offerings/{$offering->id}/survey", [
            'answers' => [$q->id => 'Excelente acompañamiento durante todo el curso.'],
        ])
        ->assertRedirect('/teacher/volunteering');

    expect(VolunteerConstancyRequestModel::query()->count())->toBe(2);
});
