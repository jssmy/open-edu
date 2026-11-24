<?php

use App\Models\User;
use App\Modules\Courses\Infrastructure\Models\Course;
use App\Modules\Courses\Infrastructure\Models\Lesson;
use App\Modules\Courses\Infrastructure\Models\Unit;
use App\Modules\Enrollments\Domain\EnrollmentStatus;
use App\Modules\Enrollments\Infrastructure\Models\Enrollment;
use App\Modules\Scheduling\Infrastructure\Models\CourseOffering;
use App\Modules\Scheduling\Infrastructure\Models\CourseSession;
use App\Modules\Students\Infrastructure\Models\Student;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function createActiveStudentUser(): array
{
    $user = User::factory()->create(['is_active' => true]);
    $user->assignRole('estudiante');
    $student = Student::factory()->create([
        'user_id' => $user->id,
        'is_active' => true,
    ]);

    return [$user, $student];
}

it('shows only student courses with published offerings in MyClasses and allows self-enrollment and unenrollment', function (): void {
    [$studentUser, $student] = createActiveStudentUser();
    $teacher = User::factory()->create(['is_active' => true]);
    $teacher->assignRole('docente');

    $unscheduledCourse = Course::factory()->published()->create(['target_role' => 'estudiante', 'name' => 'Curso Sin Programar']);
    $scheduledCourse = Course::factory()->published()->create(['target_role' => 'estudiante', 'name' => 'Curso Programado']);
    $teacherCourse = Course::factory()->published()->forTeachers()->create(['name' => 'Curso Docente']);

    $draftOffering = CourseOffering::factory()->create([
        'course_id' => $unscheduledCourse->id,
        'status' => 'draft',
    ]);
    $draftOffering->teachers()->sync([$teacher->id]);

    $publishedOffering = CourseOffering::factory()->create([
        'course_id' => $scheduledCourse->id,
        'group_code' => 'GRP-01',
        'starts_on' => now()->subDay()->toDateString(),
        'ends_on' => now()->addMonth()->toDateString(),
        'modality' => 'virtual',
        'status' => 'published',
    ]);
    $publishedOffering->teachers()->sync([$teacher->id]);
    CourseSession::query()->create([
        'course_offering_id' => $publishedOffering->id,
        'title' => 'Sesión 1',
        'session_date' => now()->addDays(2)->toDateString(),
        'starts_at' => '09:00',
        'ends_at' => '11:00',
        'teacher_id' => $teacher->id,
        'status' => 'scheduled',
    ]);

    $teacherOffering = CourseOffering::factory()->create([
        'course_id' => $teacherCourse->id,
        'status' => 'published',
    ]);
    $teacherOffering->teachers()->sync([$teacher->id]);

    $this->actingAs($studentUser)
        ->get('/my/classes')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Student/MyClasses')
            ->has('classes', 0)
            ->has('availableCourses', 1)
            ->where('availableCourses.0.id', $scheduledCourse->id)
            ->where('availableCourses.0.offerings.0.id', $publishedOffering->id));

    $this->actingAs($studentUser)
        ->post("/my/classes/{$publishedOffering->id}/enroll")
        ->assertRedirect('/my/classes');

    $enrollment = Enrollment::query()
        ->where('student_id', $student->id)
        ->where('course_offering_id', $publishedOffering->id)
        ->first();

    expect($enrollment)->not->toBeNull()
        ->and($enrollment->status)->toBe(EnrollmentStatus::Active);

    // Record lesson progress before unenrolling
    $unit = Unit::query()->create(['course_id' => $scheduledCourse->id, 'title' => 'U1', 'position' => 1]);
    $lesson = Lesson::query()->create([
        'unit_id' => $unit->id,
        'title' => 'L1',
        'position' => 1,
        'content_type' => 'text',
        'content' => 'Contenido',
    ]);
    DB::table('lesson_progress')->insert([
        'student_id' => $student->id,
        'user_id' => $studentUser->id,
        'lesson_id' => $lesson->id,
        'completed_at' => now(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->actingAs($studentUser)
        ->delete("/my/classes/{$publishedOffering->id}/unenroll")
        ->assertRedirect('/my/classes');

    expect($enrollment->fresh()->status)->toBe(EnrollmentStatus::Cancelled);
    expect(DB::table('lesson_progress')->where('student_id', $student->id)->where('lesson_id', $lesson->id)->exists())->toBeTrue();
});

it('rejects self-enrollment on schedule conflict or second group of the same course while ignoring cancelled sessions', function (): void {
    [$studentUser, $student] = createActiveStudentUser();
    $teacher = User::factory()->create(['is_active' => true]);
    $teacher->assignRole('docente');

    $courseA = Course::factory()->published()->create(['target_role' => 'estudiante', 'name' => 'Curso A']);
    $courseB = Course::factory()->published()->create(['target_role' => 'estudiante', 'name' => 'Curso B']);

    $offeringA1 = CourseOffering::factory()->create([
        'course_id' => $courseA->id,
        'group_code' => 'GRP-01',
        'status' => 'published',
    ]);
    $offeringA1->teachers()->sync([$teacher->id]);

    $offeringA2 = CourseOffering::factory()->create([
        'course_id' => $courseA->id,
        'group_code' => 'GRP-02',
        'status' => 'published',
    ]);
    $offeringA2->teachers()->sync([$teacher->id]);

    $sessionDate = now()->addDays(3)->toDateString();

    CourseSession::query()->create([
        'course_offering_id' => $offeringA1->id,
        'title' => 'Sesión A1',
        'session_date' => $sessionDate,
        'starts_at' => '09:00',
        'ends_at' => '11:00',
        'teacher_id' => $teacher->id,
        'status' => 'scheduled',
    ]);

    CourseSession::query()->create([
        'course_offering_id' => $offeringA2->id,
        'title' => 'Sesión A2',
        'session_date' => $sessionDate,
        'starts_at' => '14:00',
        'ends_at' => '16:00',
        'teacher_id' => $teacher->id,
        'status' => 'scheduled',
    ]);

    $this->actingAs($studentUser)
        ->post("/my/classes/{$offeringA1->id}/enroll")
        ->assertRedirect('/my/classes');

    // Second group of the same course must be rejected
    $this->actingAs($studentUser)
        ->post("/my/classes/{$offeringA2->id}/enroll")
        ->assertSessionHasErrors('course_offering_id');

    // Overlapping session in Course B must be rejected
    $offeringB = CourseOffering::factory()->create([
        'course_id' => $courseB->id,
        'group_code' => 'GRP-01',
        'status' => 'published',
    ]);
    $offeringB->teachers()->sync([$teacher->id]);

    $overlappingSession = CourseSession::query()->create([
        'course_offering_id' => $offeringB->id,
        'title' => 'Sesión B',
        'session_date' => $sessionDate,
        'starts_at' => '10:00',
        'ends_at' => '12:00',
        'teacher_id' => $teacher->id,
        'status' => 'scheduled',
    ]);

    $this->actingAs($studentUser)
        ->post("/my/classes/{$offeringB->id}/enroll")
        ->assertSessionHasErrors('course_offering_id');

    // Once cancelled, the session no longer causes a conflict
    $overlappingSession->update(['status' => 'cancelled']);

    $this->actingAs($studentUser)
        ->post("/my/classes/{$offeringB->id}/enroll")
        ->assertRedirect('/my/classes')
        ->assertSessionHasNoErrors();
});

it('forbids non-student users from student self-enrollment endpoints', function (): void {
    $teacher = User::factory()->create(['is_active' => true]);
    $teacher->assignRole('docente');

    $course = Course::factory()->published()->create(['target_role' => 'estudiante']);
    $offering = CourseOffering::factory()->create([
        'course_id' => $course->id,
        'status' => 'published',
    ]);

    $this->actingAs($teacher)
        ->post("/my/classes/{$offering->id}/enroll")
        ->assertForbidden();
});

it('rejects self-enrollment when offering is not enrollable or course is unpublished', function (): void {
    $studentUser = User::factory()->create(['is_active' => true]);
    $studentUser->assignRole('estudiante');
    Student::factory()->create(['user_id' => $studentUser->id, 'is_active' => true]);

    $publishedCourse = Course::factory()->published()->create(['target_role' => 'estudiante']);
    $draftOffering = CourseOffering::factory()->create([
        'course_id' => $publishedCourse->id,
        'status' => 'draft',
    ]);

    $this->actingAs($studentUser)
        ->post("/my/classes/{$draftOffering->id}/enroll")
        ->assertSessionHasErrors('course_offering_id');

    $draftCourse = Course::factory()->create([
        'status' => 'draft',
        'target_role' => 'estudiante',
    ]);
    $offeringOfDraftCourse = CourseOffering::factory()->create([
        'course_id' => $draftCourse->id,
        'status' => 'published',
    ]);

    $this->actingAs($studentUser)
        ->post("/my/classes/{$offeringOfDraftCourse->id}/enroll")
        ->assertSessionHasErrors('course');
});
