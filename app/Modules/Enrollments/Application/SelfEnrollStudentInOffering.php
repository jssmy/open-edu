<?php

namespace App\Modules\Enrollments\Application;

use App\Modules\Enrollments\Domain\Enrollment;
use App\Modules\Enrollments\Domain\EnrollmentRepository;
use App\Modules\Scheduling\Domain\ConflictDetector;
use App\Modules\Students\Domain\StudentRepository;
use App\Shared\Audit\Auditor;
use App\Shared\Exceptions\DomainException;

final class SelfEnrollStudentInOffering
{
    public function __construct(
        private readonly StudentRepository $students,
        private readonly EnrollmentRepository $enrollments,
        private readonly Auditor $auditor,
        private readonly ConflictDetector $detector = new ConflictDetector,
    ) {}

    public function __invoke(int $studentId, int $courseOfferingId, ?int $actorId = null): Enrollment
    {
        $student = $this->students->find($studentId);
        if ($student === null || ! $student->isActive) {
            throw new DomainException('Solo los estudiantes activos pueden automatricularse.', 'course_offering_id');
        }

        $enrollment = $this->enrollments->enrollInOffering($studentId, $courseOfferingId, $this->detector);

        $this->auditor->log('enrollment.self_enrolled', $actorId, "enrollment:{$enrollment->id}", [
            'student_id' => $studentId,
            'course_id' => $enrollment->courseId,
            'course_offering_id' => $enrollment->courseOfferingId,
        ]);

        return $enrollment;
    }
}
