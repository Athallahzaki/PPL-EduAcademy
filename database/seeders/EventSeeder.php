<?php

namespace Database\Seeders;

use App\Enums\EventRegistrationStatus;
use App\Enums\EventStatus;
use App\Enums\Role;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\User;
use Illuminate\Database\Seeder;

class EventSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $admin = User::where('role', Role::Admin->value)->first();

        if (! $admin) {
            return;
        }

        $events = [
            [
                'title' => 'Webinar Nasional: Membangun Karier AI & Machine Learning di Era Modern',
                'description' => 'Sesi berbagi bersama praktisi industri mengenai roadmap pembelajaran AI, portofolio proyek nyata, dan peluang karier di perusahaan teknologi.',
                'speaker' => 'Dr. Sarah Jenkins',
                'location' => 'Online via Google Meet',
                'meeting_url' => 'https://meet.google.com/edu-ai-webinar',
                'quota' => 200,
                'start_time' => now()->addDays(5)->setTime(19, 0),
                'end_time' => now()->addDays(5)->setTime(21, 0),
                'status' => EventStatus::Published,
            ],
            [
                'title' => 'Workshop UI/UX Accessibility & Inclusive Digital Design (WCAG 2.1)',
                'description' => 'Pelatihan praktis merancang antarmuka web yang ramah disabilitas dan mudah diakses oleh seluruh pelajar sesuai prinsip SDG 4.',
                'speaker' => 'Dimas Prayogo',
                'location' => 'Online via Zoom',
                'meeting_url' => 'https://zoom.us/j/9988776655',
                'quota' => 100,
                'start_time' => now()->addDays(10)->setTime(14, 0),
                'end_time' => now()->addDays(10)->setTime(16, 30),
                'status' => EventStatus::Published,
            ],
            [
                'title' => 'Talkshow Persiapan Beasiswa Teknologi & Review Portofolio',
                'description' => 'Tips menyusun motivation letter, CV, dan portofolio proyek agar lolos seleksi administrasi program beasiswa nasional.',
                'speaker' => 'Tim Kurasi EduAcademy',
                'location' => 'Online via Microsoft Teams',
                'meeting_url' => 'https://teams.microsoft.com/l/meetup-join/eduacademy-talk',
                'quota' => 150,
                'start_time' => now()->addDays(15)->setTime(10, 0),
                'end_time' => now()->addDays(15)->setTime(12, 0),
                'status' => EventStatus::Published,
            ],
            [
                'title' => 'Bootcamp Kickoff: Cloud Native & DevOps Fundamentals (Arsip)',
                'description' => 'Seminar pembuka pengenalan containerization dan CI/CD pipeline untuk pengembang pemula.',
                'speaker' => 'Dr. Robert Vance',
                'location' => 'Online via Zoom',
                'meeting_url' => null,
                'quota' => 120,
                'start_time' => now()->subDays(7)->setTime(15, 0),
                'end_time' => now()->subDays(7)->setTime(17, 0),
                'status' => EventStatus::Closed,
            ],
        ];

        $seededEvents = [];

        foreach ($events as $data) {
            $seededEvents[] = Event::firstOrCreate(
                ['title' => $data['title']],
                [
                    ...$data,
                    'admin_id' => $admin->id,
                ]
            );
        }

        if (! app()->environment('local')) {
            return;
        }

        $student = User::where('email', 'student.active@eduacademy.test')->first();

        if ($student && isset($seededEvents[0])) {
            EventRegistration::firstOrCreate(
                [
                    'event_id' => $seededEvents[0]->id,
                    'student_id' => $student->id,
                ],
                [
                    'status' => EventRegistrationStatus::Registered,
                    'registered_at' => now()->subDay(),
                ]
            );
        }
    }
}
