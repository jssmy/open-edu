<?php

use App\Modules\Courses\Infrastructure\Models\Course;
use App\Modules\Courses\Infrastructure\Models\Lesson;
use App\Modules\Courses\Infrastructure\Models\Unit;
use App\Modules\Identity\Domain\Role;
use App\Modules\Scheduling\Infrastructure\Models\CourseOffering;
use Inertia\Testing\AssertableInertia;

it('allows assigned teacher to mark and toggle lesson completion for course offering', function () {
    $teacher = userWithRole(Role::Docente, ['must_change_password' => false]);
    $course = Course::factory()->create(['status' => 'published']);
    $unit = Unit::factory()->create(['course_id' => $course->id, 'position' => 1]);
    $lesson = Lesson::factory()->create(['unit_id' => $unit->id, 'position' => 1]);

    $offering = CourseOffering::query()->create([
        'course_id' => $course->id,
        'group_code' => 'GRUPO-A',
        'status' => 'published',
    ]);
    $offering->teachers()->attach($teacher->id);

    // 1. Marcar lección como completada
    $response = $this->actingAs($teacher)->postJson("/lessons/{$lesson->id}/complete", [
        'course_offering_id' => $offering->id,
        'action' => 'complete',
    ]);

    $response->assertOk();
    $this->assertDatabaseHas('lesson_progress', [
        'course_offering_id' => $offering->id,
        'lesson_id' => $lesson->id,
        'user_id' => $teacher->id,
    ]);

    // 2. Alternar (toggle / uncomplete)
    $responseToggle = $this->actingAs($teacher)->postJson("/lessons/{$lesson->id}/complete", [
        'course_offering_id' => $offering->id,
        'action' => 'toggle',
    ]);

    $responseToggle->assertOk();
    $this->assertDatabaseMissing('lesson_progress', [
        'course_offering_id' => $offering->id,
        'lesson_id' => $lesson->id,
    ]);
});

it('forbids unassigned teacher from marking lesson completion for course offering', function () {
    $assignedTeacher = userWithRole(Role::Docente, ['must_change_password' => false]);
    $otherTeacher = userWithRole(Role::Docente, ['must_change_password' => false]);

    $course = Course::factory()->create(['status' => 'published']);
    $unit = Unit::factory()->create(['course_id' => $course->id, 'position' => 1]);
    $lesson = Lesson::factory()->create(['unit_id' => $unit->id, 'position' => 1]);

    $offering = CourseOffering::query()->create([
        'course_id' => $course->id,
        'group_code' => 'GRUPO-B',
        'status' => 'published',
    ]);
    $offering->teachers()->attach($assignedTeacher->id);

    $this->actingAs($otherTeacher)->postJson("/lessons/{$lesson->id}/complete", [
        'course_offering_id' => $offering->id,
        'action' => 'complete',
    ])->assertForbidden();

    $this->assertDatabaseMissing('lesson_progress', [
        'course_offering_id' => $offering->id,
        'lesson_id' => $lesson->id,
    ]);
});

it('delivers presentation fields to assigned teacher in class viewer and forbids unassigned teacher', function () {
    $assignedTeacher = userWithRole(Role::Docente, ['must_change_password' => false]);
    $otherTeacher = userWithRole(Role::Docente, ['must_change_password' => false]);

    $description = [
        'type' => 'doc',
        'content' => [['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Presentación docente']]]],
    ];
    $objectives = [
        'type' => 'doc',
        'content' => [['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Objetivo docente']]]],
    ];

    $course = Course::factory()->create([
        'status' => 'published',
        'description' => $description,
        'objectives' => $objectives,
        'intro_video_provider' => 'youtube',
        'intro_video_id' => 'dQw4w9WgXcQ',
    ]);
    $unit = Unit::factory()->create(['course_id' => $course->id, 'position' => 1]);
    Lesson::factory()->create(['unit_id' => $unit->id, 'position' => 1]);

    $offering = CourseOffering::query()->create([
        'course_id' => $course->id,
        'group_code' => 'GRUPO-C',
        'status' => 'published',
    ]);
    $offering->teachers()->attach($assignedTeacher->id);

    $this->actingAs($assignedTeacher)->get("/my/classes/{$offering->id}/viewer")
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page->component('Study/CourseViewer')
            ->where('isTeacherView', true)
            ->where('course.description', $description)
            ->where('course.objectives', $objectives)
            ->where('course.intro_video_embed_url', 'https://www.youtube.com/embed/dQw4w9WgXcQ')
        );

    $this->actingAs($otherTeacher)->get("/my/classes/{$offering->id}/viewer")
        ->assertForbidden();
});
