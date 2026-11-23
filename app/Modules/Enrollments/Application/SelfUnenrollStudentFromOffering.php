<?php

namespace App\Modules\Enrollments\Application;

use App\Modules\Enrollments\Domain\EnrollmentStatus;
use App\Modules\Enrollments\Infrastructure\Models\Enrollment;
use App\Shared\Audit\Auditor;
use App\Shared\Exceptions\DomainException;

final class SelfUnenrollStudentFromOffering
{
    public function __construct(
        private readonly Auditor $auditor,
    ) {}

    public function __invoke(int $studentId, int $courseOfferingId, ?int $actorId = null): void
    {
        $enrollment = Enrollment::query()
            ->where('student_id', $studentId)
            ->where('course_offering_id', $courseOfferingId)
            ->where('status', EnrollmentStatus::Active->value)
            ->first();

        if ($enrollment === null) {
            throw new DomainException('No tienes una inscripción activa en este grupo.', 'course_offering_id');
        }

        $enrollment->update([
            'status' => EnrollmentStatus::Cancelled,
        ]);

        $this->auditor->log('enrollment.self_unenrolled', $actorId, "enrollment:{$enrollment->id}", [
            'student_id' => $studentId,
            'course_id' => $enrollment->course_id,
            'course_offering_id' => $courseOfferingId,
        ]);
    }
}
