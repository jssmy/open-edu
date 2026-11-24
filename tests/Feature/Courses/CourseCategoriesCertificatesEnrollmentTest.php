<?php

use App\Modules\Assessments\Infrastructure\Models\Assessment;
use App\Modules\Assessments\Infrastructure\Models\Question;
use App\Modules\Courses\Infrastructure\Models\Course;
use App\Modules\Courses\Infrastructure\Models\Lesson;
use App\Modules\Courses\Infrastructure\Models\Unit;
use App\Modules\Enrollments\Infrastructure\Models\Enrollment;
use App\Modules\Identity\Domain\Role;
use App\Modules\Progress\Infrastructure\Models\Certificate;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\TeacherCoursesSeeder;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
    Storage::fake('local');
});

it('rejects course-categories endpoint since categories no longer exist', function (): void {
    $admin = userWithRole(Role::Administrador);

    $this->actingAs($admin)
        ->post('/course-categories', [
            'name' => 'Innovación Pedagógica',
            'role_name' => 'docente',
        ])
        ->assertNotFound();
});

it('administrator creates a course selecting target_role directly and issues_certificate defaults to false', function (): void {
    $admin = userWithRole(Role::Administrador);

    $this->actingAs($admin)
        ->post('/courses', [
            'name' => 'Pedagogía Inclusiva',
            'target_role' => 'docente',
        ])
        ->assertRedirect();

    $course = Course::query()->where('name', 'Pedagogía Inclusiva')->firstOrFail();

    expect($course->target_role)->toBe('docente')
        ->and($course->issues_certificate)->toBeFalse();
});

it('scheduling only shows courses with estudiante target_role', function (): void {
    $admin = userWithRole(Role::Administrador);

    $studentCourse = Course::factory()->published()->create([
        'name' => 'Pensamiento Lógico',
        'target_role' => 'estudiante',
    ]);
    $teacherCourse = Course::factory()->published()->create([
        'name' => 'Inducción Docente',
        'target_role' => 'docente',
    ]);

    $this->actingAs($admin)
        ->get('/scheduling')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('courses', fn ($courses) => collect($courses)->pluck('id')->contains($studentCourse->id)
                && ! collect($courses)->pluck('id')->contains($teacherCourse->id)));
});

it('teacher sees published courses for docente role in /courses and can self-enroll in one click', function (): void {
    $teacher = userWithRole(Role::Docente);

    $teacherCourse = Course::factory()->published()->create([
        'name' => 'Metodología Activa Docente',
        'target_role' => 'docente',
    ]);
    $draftTeacherCourse = Course::factory()->create([
        'name' => 'Curso Borrador Docente',
        'target_role' => 'docente',
        'status' => 'draft',
    ]);
    $deactivatedTeacherCourse = Course::factory()->create([
        'name' => 'Curso Desactivado Docente',
        'target_role' => 'docente',
        'status' => 'deactivated',
    ]);
    $studentCourse = Course::factory()->published()->create([
        'name' => 'Matemática Básica',
        'target_role' => 'estudiante',
    ]);

    $this->actingAs($teacher)
        ->get('/courses')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('isRoleCatalogView', true)
            ->has('courses.data', 1)
            ->where('courses.data.0.id', $teacherCourse->id)
            ->where('courses.data.0.can_self_enroll', true));

    $this->actingAs($teacher)
        ->post("/courses/{$teacherCourse->id}/enroll")
        ->assertRedirect("/my/courses/{$teacherCourse->id}");

    expect(Enrollment::query()->where('user_id', $teacher->id)->where('course_id', $teacherCourse->id)->exists())->toBeTrue();

    // Teacher cannot self-enroll in draft, deactivated, or estudiante courses
    $this->actingAs($teacher)
        ->post("/courses/{$draftTeacherCourse->id}/enroll")
        ->assertForbidden();
    $this->actingAs($teacher)
        ->post("/courses/{$deactivatedTeacherCourse->id}/enroll")
        ->assertForbidden();
    $this->actingAs($teacher)
        ->post("/courses/{$studentCourse->id}/enroll")
        ->assertForbidden();
});

it('self-enrolled teacher can study, pass assessment, and generate PDF certificate stored in volume with file_url', function (): void {
    $teacher = userWithRole(Role::Docente);
    $course = Course::factory()->published()->create([
        'name' => 'Evaluación Formativa',
        'target_role' => 'docente',
        'issues_certificate' => true,
    ]);
    $unit = Unit::factory()->create(['course_id' => $course->id, 'position' => 1]);
    $lesson = Lesson::factory()->for($unit)->create(['position' => 1, 'is_archived' => false]);

    $assessment = Assessment::query()->create([
        'course_id' => $course->id,
        'title' => 'Prueba Final',
        'max_attempts' => 3,
        'passing_score' => 10,
        'total_score' => 20,
        'is_published' => true,
    ]);
    $q = Question::query()->create([
        'assessment_id' => $assessment->id,
        'statement' => '¿2 + 2?',
        'type' => 'single_choice',
        'points' => 20,
        'position' => 1,
    ]);
    $choice = $q->choices()->create(['text' => '4', 'is_correct' => true]);

    $this->actingAs($teacher)->post("/courses/{$course->id}/enroll")->assertRedirect();
    $this->actingAs($teacher)->post("/lessons/{$lesson->id}/complete")->assertRedirect();

    $this->actingAs($teacher)->get("/assessments/{$assessment->id}/take")->assertOk();
    $this->actingAs($teacher)->post("/assessments/{$assessment->id}/attempts", [
        'answers' => [$q->id => $choice->id],
    ])->assertRedirect()->assertSessionHasNoErrors();

    $this->actingAs($teacher)
        ->post("/courses/{$course->id}/certificate")
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $certificate = Certificate::query()->where('user_id', $teacher->id)->where('course_id', $course->id)->firstOrFail();
    expect($certificate->file_url)->not->toBeEmpty();
});

it('course with issues_certificate false does not issue certificate even at 100% completion', function (): void {
    $teacher = userWithRole(Role::Docente);
    $course = Course::factory()->published()->create([
        'name' => 'Taller Sin Certificado',
        'target_role' => 'docente',
        'issues_certificate' => false,
    ]);
    $unit = Unit::factory()->create(['course_id' => $course->id, 'position' => 1]);
    $lesson = Lesson::factory()->for($unit)->create(['position' => 1, 'is_archived' => false]);

    $this->actingAs($teacher)->post("/courses/{$course->id}/enroll")->assertRedirect();
    $this->actingAs($teacher)->post("/lessons/{$lesson->id}/complete")->assertRedirect();
    $this->actingAs($teacher)->post("/courses/{$course->id}/certificate")->assertSessionHasErrors('certificate');

    expect(Certificate::query()->where('user_id', $teacher->id)->where('course_id', $course->id)->exists())->toBeFalse();
});

it('teacher courses seeder creates published teacher courses with target_role docente', function (): void {
    $this->seed(TeacherCoursesSeeder::class);

    $teacherCourses = Course::query()->where('target_role', 'docente')->where('status', 'published')->get();
    expect($teacherCourses->count())->toBeGreaterThanOrEqual(2);
});

it('published course cannot be edited afterwards', function (): void {
    $admin = userWithRole(Role::Administrador);
    $course = Course::factory()->published()->create([
        'name' => 'Curso Publicado Inmutable',
        'issues_certificate' => false,
    ])->fresh();

    $this->actingAs($admin)
        ->get("/courses/{$course->id}/edit")
        ->assertForbidden();

    $this->actingAs($admin)
        ->put("/courses/{$course->id}", [
            'name' => 'Curso Editado',
            'target_role' => 'estudiante',
            'issues_certificate' => true,
            'lock_version' => $course->lock_version,
        ])
        ->assertForbidden();

    expect($course->fresh()->name)->toBe('Curso Publicado Inmutable')
        ->and($course->fresh()->issues_certificate)->toBeFalse();
});
