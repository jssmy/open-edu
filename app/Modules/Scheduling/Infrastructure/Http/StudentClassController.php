<?php

namespace App\Modules\Scheduling\Infrastructure\Http;

use App\Http\Controllers\Controller;
use App\Modules\Enrollments\Application\SelfEnrollStudentInOffering;
use App\Modules\Enrollments\Application\SelfUnenrollStudentFromOffering;
use App\Modules\Scheduling\Application\GetStudentClasses;
use App\Modules\Scheduling\Infrastructure\Models\CourseOffering;
use App\Modules\Students\Infrastructure\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class StudentClassController extends Controller
{
    public function index(Request $request, GetStudentClasses $getStudentClasses): Response
    {
        $student = $this->resolveActiveStudent($request);

        $data = $getStudentClasses($student->id);
        $status = $request->query('status', 'in_progress');

        return Inertia::render('Student/MyClasses', [
            'classes' => $data['classes'],
            'availableCourses' => $data['available_courses'],
            'filters' => [
                'status' => is_string($status) ? $status : 'in_progress',
            ],
        ]);
    }

    public function enroll(
        Request $request,
        CourseOffering $offering,
        SelfEnrollStudentInOffering $selfEnroll,
    ): RedirectResponse {
        $student = $this->resolveActiveStudent($request);

        $selfEnroll($student->id, $offering->id, $request->user()->id);

        return to_route('my.classes.index')->with('success', 'Te has inscrito en el curso y actualizado tu horario.');
    }

    public function unenroll(
        Request $request,
        CourseOffering $offering,
        SelfUnenrollStudentFromOffering $selfUnenroll,
    ): RedirectResponse {
        $student = $this->resolveActiveStudent($request);

        $selfUnenroll($student->id, $offering->id, $request->user()->id);

        return to_route('my.classes.index')->with('success', 'Te has desinscrito del grupo.');
    }

    private function resolveActiveStudent(Request $request): Student
    {
        $user = $request->user();
        abort_unless($user !== null && $user->hasRole('estudiante'), 403);

        $student = Student::query()
            ->where('user_id', $user->id)
            ->where('is_active', true)
            ->first();

        abort_if($student === null, 403);

        return $student;
    }
}
