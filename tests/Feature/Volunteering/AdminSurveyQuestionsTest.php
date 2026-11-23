<?php

use App\Modules\Identity\Domain\Role;
use App\Modules\Volunteering\Infrastructure\Persistence\SurveyQuestionModel;

it('permite al administrador crear, editar, reordenar, alternar y eliminar preguntas de encuesta ONG', function () {
    $admin = userWithRole(Role::Administrador);

    $this->actingAs($admin)
        ->get('/admin/volunteering/questions')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Admin/Volunteering/SurveyQuestions'));

    $this->actingAs($admin)
        ->post('/admin/volunteering/questions', [
            'prompt' => '¿Cómo calificarías la experiencia con la ONG?',
            'type' => 'rating',
            'options' => null,
            'is_required' => true,
            'is_active' => true,
        ])
        ->assertRedirect();

    $this->actingAs($admin)
        ->post('/admin/volunteering/questions', [
            'prompt' => '¿Volverías a ser docente voluntario?',
            'type' => 'single_choice',
            'options' => ['Sí', 'No'],
            'is_required' => true,
            'is_active' => true,
        ])
        ->assertRedirect();

    $questions = SurveyQuestionModel::query()->orderBy('sort_order')->get();
    expect($questions)->toHaveCount(2);

    $first = $questions[0];
    $second = $questions[1];

    $this->actingAs($admin)
        ->put("/admin/volunteering/questions/{$first->id}", [
            'prompt' => '¿Cuál fue tu nivel de satisfacción general?',
            'type' => 'rating',
            'options' => null,
            'is_required' => false,
            'is_active' => true,
        ])
        ->assertRedirect();

    expect($first->fresh()->prompt)->toBe('¿Cuál fue tu nivel de satisfacción general?')
        ->and($first->fresh()->is_required)->toBeFalse();

    $this->actingAs($admin)
        ->patch('/admin/volunteering/questions/reorder', [
            'ordered_ids' => [$second->id, $first->id],
        ])
        ->assertRedirect();

    expect($second->fresh()->sort_order)->toBe(1)
        ->and($first->fresh()->sort_order)->toBe(2);

    $this->actingAs($admin)
        ->patch("/admin/volunteering/questions/{$first->id}/toggle")
        ->assertRedirect();

    expect($first->fresh()->is_active)->toBeFalse();

    $this->actingAs($admin)
        ->delete("/admin/volunteering/questions/{$second->id}")
        ->assertRedirect();

    expect(SurveyQuestionModel::query()->find($second->id))->toBeNull();
});

it('valida opciones mínimas en preguntas de selección', function () {
    $admin = userWithRole(Role::Administrador);

    $this->actingAs($admin)
        ->post('/admin/volunteering/questions', [
            'prompt' => 'Selecciona una opción válida',
            'type' => 'single_choice',
            'options' => ['Única'],
            'is_required' => true,
            'is_active' => true,
        ])
        ->assertSessionHasErrors('options');
});

it('impide el acceso a docentes y estudiantes al módulo de encuestas admin', function () {
    $teacher = userWithRole(Role::Docente);
    $student = userWithRole(Role::Estudiante);

    $this->actingAs($teacher)->get('/admin/volunteering/questions')->assertForbidden();
    $this->actingAs($student)->get('/admin/volunteering/questions')->assertForbidden();
});
