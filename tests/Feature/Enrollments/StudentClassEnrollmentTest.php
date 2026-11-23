<?php

use App\Modules\Identity\Domain\Role;

it('removes the administrative enrollments module and routes', function (): void {
    $admin = userWithRole(Role::Administrador);
    $studentUser = userWithRole(Role::Estudiante);

    $this->actingAs($admin)->get('/enrollments')->assertNotFound();
    $this->actingAs($studentUser)->get('/enrollments')->assertNotFound();
});
