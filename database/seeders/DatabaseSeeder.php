<?php

namespace Database\Seeders;

use App\Modules\Enrollments\Infrastructure\Models\Enrollment;
use App\Modules\Scheduling\Infrastructure\Models\CourseOffering;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolesAndPermissionsSeeder::class,
            DemoDataSeeder::class,
            CatalogDemoSeeder::class,
            TeacherCoursesSeeder::class,
            SchedulingOfferingsSeeder::class,
            UpcomingCourseOfferingsSeeder::class,
            FinishedCourseOfferingsSeeder::class,
            AssessmentSeeder::class,
            VolunteeringSurveySeeder::class,
        ]);

        $this->assignMissingCourseOfferingsToStudentEnrollments();
    }

    private function assignMissingCourseOfferingsToStudentEnrollments(): void
    {
        $firstOfferingByCourse = CourseOffering::query()
            ->orderBy('id')
            ->get(['id', 'course_id'])
            ->unique('course_id')
            ->pluck('id', 'course_id');

        if ($firstOfferingByCourse->isEmpty()) {
            return;
        }

        Enrollment::query()
            ->with('student:id,user_id')
            ->whereNotNull('student_id')
            ->whereNull('course_offering_id')
            ->whereIn('course_id', $firstOfferingByCourse->keys())
            ->chunkById(100, function ($enrollments) use ($firstOfferingByCourse): void {
                foreach ($enrollments as $enrollment) {
                    $offeringId = $firstOfferingByCourse->get($enrollment->course_id);
                    if ($offeringId !== null) {
                        $enrollment->update([
                            'course_offering_id' => $offeringId,
                            'user_id' => $enrollment->user_id ?? $enrollment->student?->user_id,
                        ]);
                    }
                }
            });
    }
}
