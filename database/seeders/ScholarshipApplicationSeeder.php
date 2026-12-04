<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Enums\ScholarshipApplicationStatus;
use App\Enums\ScholarshipStatus;
use App\Models\Scholarship;
use App\Models\ScholarshipApplication;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class ScholarshipApplicationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (! app()->environment('local')) {
            return;
        }

        $student = User::where('email', 'student.active@eduacademy.test')->first();
        $admin = User::where('role', Role::Admin->value)->first();

        if (! $student) {
            return;
        }

        $scholarships = Scholarship::where('status', ScholarshipStatus::Published->value)
            ->orderBy('id')
            ->take(3)
            ->get();

        if ($scholarships->isEmpty()) {
            return;
        }

        $samplePdf = "%PDF-1.4\n1 0 obj << /Type /Catalog /Pages 2 0 R >> endobj\n2 0 obj << /Type /Pages /Kids [] /Count 0 >> endobj\nxref\n0 3\n0000000000 65535 f \ntrailer << /Size 3 /Root 1 0 R >>\nstartxref\n109\n%%EOF\n";

        $entries = [
            [
                'scholarship' => $scholarships->get(0),
                'path' => 'scholarship-documents/demo-student-application-1.pdf',
                'notes' => 'Attached my student ID, CV, and latest academic transcript.',
                'status' => ScholarshipApplicationStatus::Pending,
                'admin_notes' => null,
                'reviewed_by' => null,
                'reviewed_at' => null,
                'applied_at' => now()->subDays(2),
            ],
            [
                'scholarship' => $scholarships->get(1),
                'path' => 'scholarship-documents/demo-student-application-2.pdf',
                'notes' => 'Submitted motivation essay and recommendation letter.',
                'status' => ScholarshipApplicationStatus::Approved,
                'admin_notes' => 'Approved! All required documents are complete and verified.',
                'reviewed_by' => $admin?->id,
                'reviewed_at' => now()->subDay(),
                'applied_at' => now()->subDays(4),
            ],
        ];

        foreach ($entries as $entry) {
            if (! $entry['scholarship']) {
                continue;
            }

            if (! Storage::disk('local')->exists($entry['path'])) {
                Storage::disk('local')->put($entry['path'], $samplePdf);
            }

            ScholarshipApplication::firstOrCreate(
                [
                    'scholarship_id' => $entry['scholarship']->id,
                    'student_id' => $student->id,
                ],
                [
                    'document_path' => $entry['path'],
                    'notes' => $entry['notes'],
                    'status' => $entry['status'],
                    'admin_notes' => $entry['admin_notes'],
                    'reviewed_by' => $entry['reviewed_by'],
                    'reviewed_at' => $entry['reviewed_at'],
                    'applied_at' => $entry['applied_at'],
                ]
            );
        }
    }
}
