<?php

use App\Modules\Courses\Infrastructure\Models\Course;
use App\Modules\Identity\Domain\Role;

it('returns 404 for removed administrative enrollment routes', function (): void {
    $admin = userWithRole(Role::Administrador);
    $course = Course::factory()->published()->create();

    $this->actingAs($admin)->get('/enrollments')->assertNotFound();
    $this->actingAs($admin)->post('/enrollments', [])->assertNotFound();
    $this->actingAs($admin)->post("/courses/{$course->id}/enrollments", [])->assertNotFound();
});
