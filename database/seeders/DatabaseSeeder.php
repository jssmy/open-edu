<?php

namespace Database\Seeders;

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
    }
}
