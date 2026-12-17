<?php

use App\Modules\Identity\Domain\Role;
use App\Modules\Identity\Infrastructure\UserAuthCache;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role as RoleModel;

it('cachea roles y permisos del usuario en respuestas Inertia sin consultar roles en peticiones repetidas', function () {
    $user = userWithRole(Role::Docente);

    $this->actingAs($user)->get('/dashboard')->assertOk();

    DB::enableQueryLog();
    DB::flushQueryLog();

    $this->actingAs($user)->get('/dashboard')->assertOk();

    $roleQueries = collect(DB::getQueryLog())
        ->pluck('query')
        ->filter(fn (string $sql): bool => str_contains($sql, 'model_has_roles') || str_contains($sql, 'role_has_permissions'));

    expect($roleQueries)->toBeEmpty();
});

it('invalida la caché del usuario al cambiar su rol', function () {
    $admin = userWithRole(Role::Administrador);
    $user = userWithRole(Role::GestorDeCursos);

    $this->actingAs($user)->get('/dashboard')
        ->assertInertia(fn ($page) => $page->where('auth.roles', ['gestor_de_cursos']));

    $this->actingAs($admin)->put("/users/{$user->id}", [
        'name' => $user->name,
        'email' => $user->email,
        'role' => 'estudiante',
    ])->assertRedirect();

    $this->actingAs($user->fresh())->get('/dashboard')
        ->assertInertia(fn ($page) => $page
            ->where('auth.roles', ['estudiante'])
            ->where('auth.permissions', ['study']));
});

it('invalida la caché global al modificar los permisos de un rol', function () {
    $admin = userWithRole(Role::Administrador);
    $docente = userWithRole(Role::Docente);
    $roleModel = RoleModel::findByName('docente', 'web');

    $cachedBefore = app(UserAuthCache::class)->forUser($docente);
    expect($cachedBefore['permissions'])->toContain('assessments.manage');

    $this->actingAs($admin)->put("/roles/{$roleModel->id}/permissions", [
        'permissions' => ['courses.view'],
    ])->assertRedirect();

    $this->actingAs($docente->fresh())->get('/dashboard')
        ->assertInertia(fn ($page) => $page->where('auth.permissions', ['courses.view']));
});
