<?php

use App\Models\User;
use App\Modules\Assessments\Infrastructure\Models\Assessment;
use App\Modules\Assessments\Infrastructure\Models\Attempt;
use App\Modules\Assessments\Infrastructure\Models\AttemptAnswer;
use App\Modules\Assessments\Infrastructure\Models\Choice;
use App\Modules\Assessments\Infrastructure\Models\Question;
use App\Modules\Courses\Domain\ContentType;
use App\Modules\Courses\Infrastructure\Models\Course;
use App\Modules\Courses\Infrastructure\Models\Lesson;
use App\Modules\Courses\Infrastructure\Models\Unit;
use App\Modules\Enrollments\Domain\EnrollmentStatus;
use App\Modules\Enrollments\Infrastructure\Models\Enrollment;
use App\Modules\Identity\Domain\Role;
use App\Modules\Scheduling\Infrastructure\Models\CourseOffering;
use App\Modules\Scheduling\Infrastructure\Models\CourseSession;
use App\Modules\Students\Infrastructure\Models\Student;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

function createEnrolledStudentForOffering(
    CourseOffering $offering,
    string $name,
    string $email,
    string $identifier,
): Student {
    $studentUser = User::factory()->create([
        'name' => $name,
        'email' => $email,
        'must_change_password' => false,
    ]);
    $studentUser->assignRole(Role::Estudiante->value);

    $student = Student::factory()->create([
        'user_id' => $studentUser->id,
        'identifier' => $identifier,
        'is_active' => true,
    ]);

    Enrollment::factory()->create([
        'student_id' => $student->id,
        'user_id' => $studentUser->id,
        'course_id' => $offering->course_id,
        'course_offering_id' => $offering->id,
        'status' => EnrollmentStatus::Active->value,
        'enrolled_at' => now(),
    ]);

    return $student;
}

it('shows paginated enrolled students for a teacher assigned to the class offering and supports search', function () {
    $teacher = userWithRole(Role::Docente, ['must_change_password' => false]);
    $course = Course::factory()->create(['name' => 'Matemática Aplicada']);
    $unit = Unit::factory()->create(['course_id' => $course->id, 'position' => 1]);
    $lesson1 = Lesson::factory()->create(['unit_id' => $unit->id, 'position' => 1, 'content_type' => ContentType::Text->value]);
    Lesson::factory()->create(['unit_id' => $unit->id, 'position' => 2, 'content_type' => ContentType::Text->value]);

    $offering = CourseOffering::factory()->create(['course_id' => $course->id, 'group_code' => 'MAT-01']);
    $offering->teachers()->attach($teacher->id);

    $otherOffering = CourseOffering::factory()->create(['course_id' => $course->id, 'group_code' => 'MAT-02']);

    $ana = createEnrolledStudentForOffering($offering, 'Ana Torres', 'ana@example.com', '70000001');
    createEnrolledStudentForOffering($offering, 'Bruno Díaz', 'bruno@example.com', '70000002');
    createEnrolledStudentForOffering($otherOffering, 'Carlos ajeno', 'carlos@example.com', '70000003');

    DB::table('lesson_progress')->insert([
        'student_id' => $ana->id,
        'lesson_id' => $lesson1->id,
        'completed_at' => now(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->actingAs($teacher)
        ->get("/my/classes/{$offering->id}/students")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Teacher/ClassStudents')
            ->where('offering.id', $offering->id)
            ->where('offering.course.name', 'Matemática Aplicada')
            ->has('students.data', 2)
            ->where('students.data.0.name', 'Ana Torres')
            ->where('students.data.0.progress_percentage', 50)
            ->where('students.data.1.name', 'Bruno Díaz')
        );

    $this->actingAs($teacher)
        ->get("/my/classes/{$offering->id}/students?q=70000002")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Teacher/ClassStudents')
            ->has('students.data', 1)
            ->where('students.data.0.name', 'Bruno Díaz')
            ->where('filters.q', '70000002')
        );
});

it('allows a teacher assigned via a class session to view enrolled students', function () {
    $teacher = userWithRole(Role::Docente, ['must_change_password' => false]);
    $course = Course::factory()->create(['name' => 'Historia']);
    $offering = CourseOffering::factory()->create(['course_id' => $course->id, 'group_code' => 'HIS-01']);

    CourseSession::factory()->create([
        'course_offering_id' => $offering->id,
        'teacher_id' => $teacher->id,
    ]);

    createEnrolledStudentForOffering($offering, 'Lucía Vega', 'lucia@example.com', '71111111');

    $this->actingAs($teacher)
        ->get("/my/classes/{$offering->id}/students")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Teacher/ClassStudents')
            ->has('students.data', 1)
            ->where('students.data.0.name', 'Lucía Vega')
        );
});

it('shows empty state when class has no enrolled students and forbids unassigned teachers', function () {
    $teacher = userWithRole(Role::Docente, ['must_change_password' => false]);
    $otherTeacher = userWithRole(Role::Docente, ['must_change_password' => false]);
    $course = Course::factory()->create();

    $assignedOffering = CourseOffering::factory()->create(['course_id' => $course->id]);
    $assignedOffering->teachers()->attach($teacher->id);

    $unassignedOffering = CourseOffering::factory()->create(['course_id' => $course->id]);
    $unassignedOffering->teachers()->attach($otherTeacher->id);

    $this->actingAs($teacher)
        ->get("/my/classes/{$assignedOffering->id}/students")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Teacher/ClassStudents')
            ->has('students.data', 0)
        );

    $this->actingAs($teacher)
        ->get("/my/classes/{$unassignedOffering->id}/students")
        ->assertForbidden();
});

it('shows only class course published assessments and latest completed attempt for an enrolled student', function () {
    $teacher = userWithRole(Role::Docente, ['must_change_password' => false]);
    $course = Course::factory()->create(['name' => 'Programación Web']);
    $otherCourse = Course::factory()->create(['name' => 'Otro Curso']);

    $offering = CourseOffering::factory()->create(['course_id' => $course->id, 'group_code' => 'WEB-01']);
    $offering->teachers()->attach($teacher->id);

    $otherOffering = CourseOffering::factory()->create(['course_id' => $otherCourse->id]);

    $student = createEnrolledStudentForOffering($offering, 'Marco Quispe', 'marco@example.com', '72222222');
    Enrollment::factory()->create([
        'student_id' => $student->id,
        'user_id' => $student->user_id,
        'course_id' => $otherCourse->id,
        'course_offering_id' => $otherOffering->id,
        'status' => EnrollmentStatus::Active->value,
        'enrolled_at' => now(),
    ]);

    $assessment1 = Assessment::create([
        'course_id' => $course->id,
        'title' => 'Examen Parcial',
        'total_score' => 20,
        'passing_score' => 11,
        'max_attempts' => 3,
        'is_published' => true,
    ]);

    $assessment2 = Assessment::create([
        'course_id' => $course->id,
        'title' => 'Examen Final',
        'total_score' => 20,
        'passing_score' => 11,
        'max_attempts' => 1,
        'is_published' => true,
    ]);

    Assessment::create([
        'course_id' => $course->id,
        'title' => 'Borrador No Publicado',
        'total_score' => 20,
        'passing_score' => 11,
        'max_attempts' => 1,
        'is_published' => false,
    ]);

    $otherAssessment = Assessment::create([
        'course_id' => $otherCourse->id,
        'title' => 'Examen de Otro Curso',
        'total_score' => 20,
        'passing_score' => 11,
        'max_attempts' => 1,
        'is_published' => true,
    ]);

    $question = Question::create([
        'assessment_id' => $assessment1->id,
        'statement' => ['type' => 'doc', 'content' => []],
        'points' => 20,
        'position' => 1,
    ]);
    $correctChoice = Choice::create(['question_id' => $question->id, 'text' => 'Correcta', 'is_correct' => true, 'position' => 1]);
    $wrongChoice = Choice::create(['question_id' => $question->id, 'text' => 'Incorrecta', 'is_correct' => false, 'position' => 2]);

    $firstCompleted = Attempt::create([
        'assessment_id' => $assessment1->id,
        'student_id' => $student->id,
        'user_id' => $student->user_id,
        'attempt_number' => 1,
        'score' => 0,
        'passed' => false,
        'status' => 'completed',
        'started_at' => now()->subDays(2),
        'submitted_at' => now()->subDays(2),
    ]);
    AttemptAnswer::create(['attempt_id' => $firstCompleted->id, 'question_id' => $question->id, 'choice_id' => $wrongChoice->id]);

    $latestCompleted = Attempt::create([
        'assessment_id' => $assessment1->id,
        'student_id' => $student->id,
        'user_id' => $student->user_id,
        'attempt_number' => 2,
        'score' => 20,
        'passed' => true,
        'status' => 'completed',
        'started_at' => now()->subDay(),
        'submitted_at' => now()->subDay(),
    ]);
    AttemptAnswer::create(['attempt_id' => $latestCompleted->id, 'question_id' => $question->id, 'choice_id' => $correctChoice->id]);

    // An in_progress 3rd attempt should NOT override the latest completed attempt
    Attempt::create([
        'assessment_id' => $assessment1->id,
        'student_id' => $student->id,
        'user_id' => $student->user_id,
        'attempt_number' => 3,
        'score' => 0,
        'passed' => false,
        'status' => 'in_progress',
        'started_at' => now(),
    ]);

    // Assessment 2 only has an in_progress attempt
    Attempt::create([
        'assessment_id' => $assessment2->id,
        'student_id' => $student->id,
        'user_id' => $student->user_id,
        'attempt_number' => 1,
        'score' => 0,
        'passed' => false,
        'status' => 'in_progress',
        'started_at' => now(),
    ]);

    // Verify US3 summary counts on class students list
    $this->actingAs($teacher)
        ->get("/my/classes/{$offering->id}/students")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Teacher/ClassStudents')
            ->where('publishedAssessmentsCount', 2)
            ->where('students.data.0.completed_assessments_count', 1)
            ->where('students.data.0.published_assessments_count', 2)
        );

    // Verify US2 student assessments list scoped to the class course
    $this->actingAs($teacher)
        ->get("/my/classes/{$offering->id}/students/{$student->id}/assessments")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Teacher/ClassStudentAssessments')
            ->where('student.id', $student->id)
            ->has('assessments', 2)
            ->where('assessments.0.title', 'Examen Parcial')
            ->where('assessments.0.status', 'completed')
            ->where('assessments.0.can_review', true)
            ->where('assessments.0.latest_completed_attempt.id', $latestCompleted->id)
            ->where('assessments.0.latest_completed_attempt.score', 20)
            ->where('assessments.1.title', 'Examen Final')
            ->where('assessments.1.status', 'in_progress')
            ->where('assessments.1.can_review', false)
        );

    // Verify read-only review shows the latest completed attempt (attempt #2)
    $this->actingAs($teacher)
        ->get("/my/classes/{$offering->id}/students/{$student->id}/assessments/{$assessment1->id}/review")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Assessments/Review')
            ->where('isStudent', false)
            ->where('canContinue', false)
            ->where('attempt.id', $latestCompleted->id)
            ->where('attempt.score', 20)
            ->where('questions.0.student_answer.choice_id', $correctChoice->id)
            ->where('questions.0.student_answer.is_correct', true)
        );

    // Verify assessment from another course returns 404
    $this->actingAs($teacher)
        ->get("/my/classes/{$offering->id}/students/{$student->id}/assessments/{$otherAssessment->id}/review")
        ->assertNotFound();
});

it('forbids unassigned teacher and returns 404 for student not enrolled in the class', function () {
    $teacher = userWithRole(Role::Docente, ['must_change_password' => false]);
    $otherTeacher = userWithRole(Role::Docente, ['must_change_password' => false]);
    $course = Course::factory()->create();

    $offering = CourseOffering::factory()->create(['course_id' => $course->id]);
    $offering->teachers()->attach($teacher->id);

    $otherOffering = CourseOffering::factory()->create(['course_id' => $course->id]);
    $otherOffering->teachers()->attach($otherTeacher->id);

    $outsiderStudent = createEnrolledStudentForOffering($otherOffering, 'Pedro Ajeno', 'pedro@example.com', '73333333');

    $this->actingAs($teacher)
        ->get("/my/classes/{$offering->id}/students/{$outsiderStudent->id}/assessments")
        ->assertNotFound();

    $this->actingAs($teacher)
        ->get("/my/classes/{$otherOffering->id}/students/{$outsiderStudent->id}/assessments")
        ->assertForbidden();
});
