<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            SubjectSeeder::class,
            AdminSeeder::class,
            DemoUserSeeder::class,
            DemoCourseSeeder::class,
            CourseReviewSeeder::class,
            ScholarshipSeeder::class,
            ScholarshipApplicationSeeder::class,
            EventSeeder::class,
            ForumSeeder::class,
            FaqSeeder::class,
        ]);
    }
}
