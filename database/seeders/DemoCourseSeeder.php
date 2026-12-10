<?php

namespace Database\Seeders;

use App\Enums\CourseLevel;
use App\Enums\CourseStatus;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoCourseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * Creates demo courses for local environment and initial enrollments (§10).
     */
    public function run(): void
    {
        if (! app()->environment('local')) {
            return;
        }

        $instructor = User::where('email', 'instructor.active@eduacademy.test')->first();
        $student = User::where('email', 'student.active@eduacademy.test')->first();

        if (! $instructor) {
            return;
        }

        $programming = Subject::where('slug', 'programming')->first();
        $design = Subject::where('slug', 'design')->first();

        // 1. Published Course 1
        $publishedCourse1 = Course::updateOrCreate(
            [
                'instructor_id' => $instructor->id,
                'title' => 'Modern Full-Stack Web Development with Laravel & Vue',
            ],
            [
                'subject_id' => $programming?->id ?? 1,
                'description' => "Master modern full-stack web development from scratch. In this comprehensive course, you will learn how to design scalable database architectures, build robust REST and GraphQL APIs using Laravel, and develop reactive, accessible frontend user interfaces.\n\nKey topics covered:\n- Laravel MVC architecture, Service Providers, and Eloquent ORM\n- Modern frontend build pipelines with Vite\n- State management and component architectures\n- Testing with PHPUnit, Pest, and Cypress\n- Production deployment and containerization",
                'level' => CourseLevel::Intermediate,
                'status' => CourseStatus::Published,
                'banner_path' => null,
            ]
        );

        // 2. Published Course 2
        $publishedCourse2 = Course::updateOrCreate(
            [
                'instructor_id' => $instructor->id,
                'title' => 'UI/UX Design Systems & Micro-Interactions',
            ],
            [
                'subject_id' => $design?->id ?? 2,
                'description' => "Learn how to craft accessible, consistent design systems and intuitive user interfaces. Discover atomic design principles, typography hierarchies, fluid grid layouts, and meaningful micro-interactions that elevate digital product experiences.\n\nHighlights:\n- Figma design tokens and component variants\n- Color accessibility (WCAG AA/AAA compliance)\n- Interactive prototyping and motion curves\n- Developer handoff specifications",
                'level' => CourseLevel::Beginner,
                'status' => CourseStatus::Published,
                'banner_path' => null,
            ]
        );

        // 3. Draft Course
        Course::updateOrCreate(
            [
                'instructor_id' => $instructor->id,
                'title' => 'Advanced Algorithmic Problem Solving in Python',
            ],
            [
                'subject_id' => $programming?->id ?? 1,
                'description' => "Deep dive into computational complexity, dynamic programming, graph theory, and advanced data structures. Prepare for technical software engineering interviews at top technology firms.",
                'level' => CourseLevel::Advanced,
                'status' => CourseStatus::Draft,
                'banner_path' => null,
            ]
        );

        // 4. Archived Course
        $archivedCourse = Course::updateOrCreate(
            [
                'instructor_id' => $instructor->id,
                'title' => 'Legacy PHP 7 to 8 Migration Strategies',
            ],
            [
                'subject_id' => $programming?->id ?? 1,
                'description' => "An archived reference class outlining deprecation patterns, type system enhancements, and static analysis workflows for upgrading older PHP codebases.",
                'level' => CourseLevel::Advanced,
                'status' => CourseStatus::Archived,
                'banner_path' => null,
            ]
        );

        // Enroll demo student in one published course and the archived course (§10)
        if ($student) {
            Enrollment::firstOrCreate([
                'course_id' => $publishedCourse1->id,
                'student_id' => $student->id,
            ], [
                'enrolled_at' => now()->subDays(5),
            ]);

            Enrollment::firstOrCreate([
                'course_id' => $archivedCourse->id,
                'student_id' => $student->id,
            ], [
                'enrolled_at' => now()->subMonths(2),
            ]);
        }

        // Demo Curriculum Modules & Chapters for publishedCourse1 (Sprint 3: PBI-12 §9)
        // Module 1: Published
        $module1 = \App\Models\Module::firstOrCreate(
            [
                'course_id' => $publishedCourse1->id,
                'title' => 'Module 1: Foundations & Architecture',
            ],
            [
                'description' => 'Core architectural concepts and fundamental building blocks of modern web applications.',
                'position' => 1,
                'is_published' => true,
            ]
        );

        // Module 1 - Chapter 1: Published Text Chapter (Rich Markdown)
        \App\Models\Chapter::firstOrCreate(
            [
                'module_id' => $module1->id,
                'title' => 'Course Overview & Prerequisites',
            ],
            [
                'type' => \App\Enums\ChapterType::Text,
                'body' => "# Welcome to Modern Full-Stack Development\n\nIn this foundational lesson, we explore the essential developer workflow, framework architecture, and environment dependencies.\n\n### Required Tools\n- PHP 8.3 or higher\n- Composer 2.7+\n- Node.js LTS (v20+)\n- Docker Desktop\n\n### Verifying Your Setup\nRun the following shell command to confirm your PHP version:\n\n```bash\nphp -v\ncomposer --version\n```\n\n> **Important:** Keep your database migrations in sync before beginning module exercises.\n\nFor additional official documentation, visit [Laravel Documentation](https://laravel.com).",
                'video_url' => null,
                'position' => 1,
                'is_published' => true,
            ]
        );

        // Module 1 - Chapter 2: Published Video Chapter (YouTube)
        \App\Models\Chapter::firstOrCreate(
            [
                'module_id' => $module1->id,
                'title' => 'Development Environment Walkthrough',
            ],
            [
                'type' => \App\Enums\ChapterType::Video,
                'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
                'body' => "Follow along with this video lecture to configure your local IDE, extensions, and automated linters.\n\nKey timestamps:\n- 00:00 Introduction\n- 01:30 Composer & NPM packages\n- 03:00 First migration",
                'position' => 2,
                'is_published' => true,
            ]
        );

        // Module 1 - Chapter 3: Draft Chapter
        \App\Models\Chapter::firstOrCreate(
            [
                'module_id' => $module1->id,
                'title' => 'Advanced Architectural Patterns (Upcoming)',
            ],
            [
                'type' => \App\Enums\ChapterType::Text,
                'body' => "# Advanced Patterns\n\nThis lesson is currently under review by the instructor.",
                'video_url' => null,
                'position' => 3,
                'is_published' => false,
            ]
        );

        // Module 2: Draft Module
        $module2 = \App\Models\Module::firstOrCreate(
            [
                'course_id' => $publishedCourse1->id,
                'title' => 'Module 2: Reactive Frontend with Vue 3 (Draft)',
            ],
            [
                'description' => 'Draft curriculum module demonstrating that published chapters in a draft module remain hidden from students.',
                'position' => 2,
                'is_published' => false,
            ]
        );

        // Module 2 - Chapter 1: Published chapter in draft module
        \App\Models\Chapter::firstOrCreate(
            [
                'module_id' => $module2->id,
                'title' => 'Vue 3 Composition API Essentials',
            ],
            [
                'type' => \App\Enums\ChapterType::Text,
                'body' => "# Composition API\n\nExploration of `ref`, `reactive`, and script setup syntax.",
                'video_url' => null,
                'position' => 1,
                'is_published' => true,
            ]
        );

        // Demo Assignments for Module 1 (PBI-13 §10)
        // 1. Published File Assignment (Past Due, Graded Submission)
        $assignment1 = \App\Models\Assignment::firstOrCreate(
            [
                'module_id' => $module1->id,
                'title' => 'Assignment 1: Database Migration Schema Design',
            ],
            [
                'instructions' => "Design an optimized relational database schema for a high-traffic e-commerce catalog. Your solution must specify appropriate indexing, primary/foreign key relationships, and migration files.\n\nSubmit your work as a PDF design document or zipped SQL file.",
                'submission_type' => \App\Enums\SubmissionType::File,
                'due_at' => now()->subDays(3),
                'max_score' => 100,
                'is_published' => true,
            ]
        );

        // 2. Published Text Assignment (Past Due, Late Submission)
        $assignment2 = \App\Models\Assignment::firstOrCreate(
            [
                'module_id' => $module1->id,
                'title' => 'Assignment 2: Service Layer Architecture Essay',
            ],
            [
                'instructions' => "Write an essay explaining the Single Responsibility Principle as applied to Laravel Service classes and Action objects. Contrast this with 'fat models' and explain when extraction into a service is justified.\n\nSubmit your essay directly as text in the editor.",
                'submission_type' => \App\Enums\SubmissionType::Text,
                'due_at' => now()->subDays(1),
                'max_score' => 100,
                'is_published' => true,
            ]
        );

        // 3. Published Both (File/Text) Assignment (Future Due Date, On-time Submission)
        $assignment3 = \App\Models\Assignment::firstOrCreate(
            [
                'module_id' => $module1->id,
                'title' => 'Assignment 3: Full-Stack Component Integration',
            ],
            [
                'instructions' => "Integrate an Alpine.js modal component with an asynchronous API endpoint. You may upload a code archive (zip) or provide a written summary with code snippets directly.",
                'submission_type' => \App\Enums\SubmissionType::Both,
                'due_at' => now()->addDays(5),
                'max_score' => 100,
                'is_published' => true,
            ]
        );

        // 4. Draft Assignment
        \App\Models\Assignment::firstOrCreate(
            [
                'module_id' => $module1->id,
                'title' => 'Assignment 4: Microservices Deployment Strategy (Draft)',
            ],
            [
                'instructions' => "Draft assignment instructions for containerized deployment with Docker and Kubernetes.",
                'submission_type' => \App\Enums\SubmissionType::File,
                'due_at' => now()->addDays(14),
                'max_score' => 100,
                'is_published' => false,
            ]
        );

        // Demo Student Submissions
        if ($student) {
            // Dummy file on private disk for Assignment 1
            $demoPath = "assignment-submissions/{$assignment1->id}/demo_submission.pdf";
            \Illuminate\Support\Facades\Storage::disk('local')->put($demoPath, "%PDF-1.4 Dummy submission content for local testing");

            // Submission 1: Graded
            \App\Models\AssignmentSubmission::firstOrCreate(
                [
                    'assignment_id' => $assignment1->id,
                    'student_id' => $student->id,
                ],
                [
                    'file_path' => $demoPath,
                    'original_filename' => 'ecommerce_schema_v2.pdf',
                    'answer_text' => null,
                    'submitted_at' => $assignment1->due_at->copy()->subDay(),
                    'score' => 95,
                    'feedback' => 'Outstanding database schema design! Indices on foreign keys and compound queries are well thought out.',
                    'graded_at' => $assignment1->due_at->copy()->addDay(),
                ]
            );

            // Submission 2: Late submission (ungraded)
            \App\Models\AssignmentSubmission::firstOrCreate(
                [
                    'assignment_id' => $assignment2->id,
                    'student_id' => $student->id,
                ],
                [
                    'file_path' => null,
                    'original_filename' => null,
                    'answer_text' => "The Service Layer encapsulates complex business processes that span multiple models. By extracting domain logic into dedicated services, controllers remain lean HTTP responders and models focus strictly on entity persistence.",
                    'submitted_at' => $assignment2->due_at->copy()->addHours(6),
                    'score' => null,
                    'feedback' => null,
                    'graded_at' => null,
                ]
            );

            // Submission 3: On-time submission (ungraded)
            \App\Models\AssignmentSubmission::firstOrCreate(
                [
                    'assignment_id' => $assignment3->id,
                    'student_id' => $student->id,
                ],
                [
                    'file_path' => null,
                    'original_filename' => null,
                    'answer_text' => "Component integration completed using x-data, x-cloak, and Axios for asynchronous state hydration.",
                    'submitted_at' => now()->subHours(2),
                    'score' => null,
                    'feedback' => null,
                    'graded_at' => null,
                ]
            );
        }
    }
}

