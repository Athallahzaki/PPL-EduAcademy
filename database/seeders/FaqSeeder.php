<?php

namespace Database\Seeders;

use App\Models\Faq;
use Illuminate\Database\Seeder;

class FaqSeeder extends Seeder
{
    public function run(): void
    {
        $faqs = [
            [
                'question' => 'How do I reset my password?',
                'answer' => 'Select "Forgot password" on the sign-in page and follow the instructions sent to your registered email address.',
                'category' => 'Account & Access',
                'is_published' => true,
                'order_number' => 1,
            ],
            [
                'question' => 'How can I update my account information?',
                'answer' => 'Open your profile from the dashboard to review and update the account details available to your role.',
                'category' => 'Account & Access',
                'is_published' => true,
                'order_number' => 2,
            ],
            [
                'question' => 'Where can I find classes I have joined?',
                'answer' => 'Choose My Classes from the student dashboard to open your enrolled courses and learning materials.',
                'category' => 'Classes & Learning',
                'is_published' => true,
                'order_number' => 3,
            ],
            [
                'question' => 'How do I submit an assignment?',
                'answer' => 'Open the relevant class, select its assignment, attach your work, and submit it before the displayed deadline.',
                'category' => 'Classes & Learning',
                'is_published' => true,
                'order_number' => 4,
            ],
            [
                'question' => 'What should I do if a page or video will not load?',
                'answer' => 'Check your internet connection, refresh the page, and try again in an updated browser. If the issue continues, contact the EduAcademy support team with the page name and a description of the problem.',
                'category' => 'Technical Support',
                'is_published' => true,
                'order_number' => 5,
            ],
            [
                'question' => 'How can I contact EduAcademy for general questions?',
                'answer' => 'Use the Help Center to find guidance for common questions. For anything not covered here, contact the EduAcademy support team through the contact details provided by your institution.',
                'category' => 'General',
                'is_published' => true,
                'order_number' => 6,
            ],
        ];

        foreach ($faqs as $faq) {
            Faq::firstOrCreate(
                ['question' => $faq['question']],
                $faq
            );
        }
    }
}
