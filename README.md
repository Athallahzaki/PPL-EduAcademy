# EduAcademy

EduAcademy is a centralized, collaborative online learning platform built with **Laravel 13**, **Blade**, **Tailwind CSS**, and **Alpine.js**.

---

## 1. Prerequisites

Before installing the application, verify that your machine meets all requirements:

- **PHP 8.3, 8.4, or 8.5**
  - Required PHP extensions: `mbstring`, `openssl`, `pdo_mysql`, `fileinfo`, `ctype`, `json`, `tokenizer`, `xml`, `curl`, plus `pdo_sqlite` (the test suite runs on in-memory SQLite).
  - > [!IMPORTANT]
  - > Always verify `php -v` in your command line / terminal (e.g., PowerShell or Git Bash), not only inside your web server control panel. XAMPP's bundled CLI PHP is often older than 8.3. Use Laragon, Laravel Herd, or update your system environment PATH to point to PHP ≥ 8.3.
- **Composer 2.x**
- **Node.js LTS (v20+ or v22+) & npm**
- **MySQL 8.0+ or MariaDB 10.6+**
- **Git**

---

## 2. Getting Started & Installation

Follow these steps for Laragon, Laravel Herd, or XAMPP:

### Step 1: Clone the repository
```bash
git clone <repository-url> eduacademy
cd eduacademy
```

### Step 2: Install PHP & Node dependencies
```bash
composer install
npm install
```

### Step 3: Configure Environment
Copy `.env.example` to `.env`:
```bash
cp .env.example .env
```
Generate an application key:
```bash
php artisan key:generate
```

### Step 4: Database Setup
1. Create a MySQL database named `eduacademy` with collation `utf8mb4_unicode_ci` (via phpMyAdmin, MySQL CLI, or GUI client).
2. Configure your DB credentials in `.env`:
   ```dotenv
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=eduacademy
   DB_USERNAME=root
   DB_PASSWORD=
   ```

### Step 5: Run Migrations and Seeders
Execute migrations and populate the initial database with administrator and local demo accounts:
```bash
php artisan migrate --seed
```
- `SubjectSeeder` runs in **every** environment (Programming, Design, Mathematics, Science, Languages, Business, Other).
- `DemoUserSeeder` and `DemoCourseSeeder` only populate demo data when `APP_ENV=local`.
- To reset everything during development: `php artisan migrate:fresh --seed`.

### Step 6: Create Storage Symlink
Link the public storage directory:
```bash
php artisan storage:link
```
Class banners are uploaded to the **public** disk (`storage/app/public/course-banners`) with random filenames, so this symlink is required for banners to display. Sensitive files (e.g. instructor CVs) stay on the private disk.

### Step 7: Build Assets and Run the Application
In your terminal, build assets or start the development server:
```bash
# Build frontend assets:
npm run build

# Start local server:
php artisan serve
```
If using Laravel Herd or Laragon virtual hosts, navigate directly to `http://eduacademy.test`.

---

## 3. Seeded Demo Accounts (Local Environment)

In local development (`APP_ENV=local`), all accounts are seeded with password: `password`

| Role | Account / State | Email | Password |
|------|-----------------|-------|----------|
| **Admin** | System Administrator | `admin@eduacademy.test` | `password` |
| **Instructor** | Active & Onboarded (with Profile & CV) | `instructor.active@eduacademy.test` | `password` |
| **Instructor** | Pending Approval | `instructor.pending@eduacademy.test` | `password` |
| **Instructor** | Rejected Registration | `instructor.rejected@eduacademy.test` | `password` |
| **Instructor** | Suspended (owns 1 published class, hidden from catalog) | `instructor.suspended@eduacademy.test` | `password` |
| **Student** | Active & Onboarded | `student.active@eduacademy.test` | `password` |
| **Student** | Active & Unonboarded | `student.unonboarded@eduacademy.test` | `password` |
| **Student** | Suspended | `student.suspended@eduacademy.test` | `password` |

### Seeded demo classes (Local Environment)

`instructor.active` owns 4 classes: 2 published, 1 draft, 1 archived. `student.active` is enrolled in one published class and the archived class. The suspended instructor's published class must **not** appear in the student catalog (see PBI-11 rule S2-11).

---

## 4. Running Tests

Run the full automated feature and unit test suites:
```bash
php artisan test
```
Tests use in-memory SQLite (see `phpunit.xml`), so they do not touch your MySQL data. To run only the class-management tests:
```bash
php artisan test --filter=Course
```
Or directly using PHPUnit:
```bash
php vendor/phpunit/phpunit/phpunit
```

### Running Dusk tests (Browser E2E / UAT)

End-to-end browser tests use **Laravel Dusk** (`tests/Browser/`) with headless Google Chrome and an isolated temporary SQLite database per test class (`tests/DuskTestCase.php`).

#### 1. Prerequisites & one-time setup
- Ensure **Google Chrome**, **PHP 8.3+ CLI**, **Composer**, and **Node.js** are installed.
- Before running Dusk, build the Vite assets and install ChromeDriver:
```bash
composer install
npm ci
npm run build                         # REQUIRED: Dusk loads compiled assets (public/build is git-ignored)
php artisan dusk:chrome-driver --detect
php artisan storage:link              # Required so uploaded banners resolve under /storage
```
- Make sure `npm run dev` is **stopped** and `public/hot` does **not** exist; otherwise rendered pages will point at the Vite dev server instead of `public/build`.
- No manual `php artisan serve` or `.env.dusk.local` is required—`DuskTestCase` starts an isolated `php artisan serve --no-reload` instance on a random port automatically.

#### 2. Running Browser tests
```bash
# Run all Dusk browser tests
php artisan dusk

# On Windows non-interactive shells if TTY mode is unsupported:
php artisan dusk --without-tty

# Run a single Dusk test class or filter by scenario method
php artisan dusk tests/Browser/InstructorCourseManagementTest.php
php artisan dusk --filter=test_c01
```
- Set `DUSK_HEADLESS_DISABLED=true` (or pass `--browse`) to watch the Chrome window during execution.
- On failure, Dusk saves screenshots to `tests/Browser/screenshots/` and browser console logs to `tests/Browser/console/`.

#### 3. Upload limits & Troubleshooting
- **Oversize submission tests (`> 5 MB`)**: Ensure your CLI `php.ini` sets `upload_max_filesize=10M` and `post_max_size=12M`, then run with `DUSK_UPLOAD_LIMITS_OK=1` (otherwise the oversize test skips cleanly).
- **Chrome / ChromeDriver mismatch**: Run `php artisan dusk:chrome-driver --detect` to align the binary with your installed Chrome version.
- **Port `9515` already in use**: Terminate any leftover `chromedriver` process before running Dusk, and do not run two Dusk sessions concurrently.

---

## 5. Git Workflow & Commit Guidelines

- **Branches**:
  - `main`: Production-ready release branch.
  - `develop`: Integration branch.
  - `SCRUM-XX-pbi-YY-<topic>` or `feature/pbi-XX-<topic>`: Topic branches for sprint tasks.
- **Commit convention**:
  - `SCRUM-11 <TYPE>: <message>` (e.g., `SCRUM-11 FEAT: Implement user and role management (PBI-07)`)
  - Commit types: `FEAT`, `UP`, `FIX`, `REFACTOR`, `DOCS`, `TEST`, `CHORE`.

---

## 6. Architecture & Scope

- **Framework**: Laravel 13 (MVC)
- **Frontend**: Blade Components + Tailwind CSS v4 + Alpine.js
- **PBI-07**: User registration & authentication, single-role backed enums (`admin`, `instructor`, `student`), account lifecycle statuses (`active`, `pending`, `suspended`, `rejected`), instructor approval workflows, temporary password generation with forced change, and role-based access control middleware.

### Sprint 2: PBI-01, PBI-04, PBI-08, PBI-11, PBI-14

#### PBI-11 Master Classes / Courses

- **Instructors** create, edit, publish, archive and delete their own classes (title, description, subject, level, optional banner). Status flow: `draft → published → archived`, with `published → draft` only when no students are enrolled. Classes with enrolled students cannot be deleted (archive instead); deletion is a soft delete.
- **Students** browse a catalog of published classes (search, subject and level filters), open a class and enroll with one click (free, no un-enroll), then find it under **My Classes**.
- **Visibility rule**: a class is in the catalog only if it is `published` and its instructor is `active` and not deleted. Suspending an instructor hides their classes; existing enrollments and student access are kept, and reactivating restores visibility.
- **Authorization**: `CoursePolicy` (`manage` for instructors, `browse`/`enroll`/`access` for students). Other instructors' classes return 403; hidden classes return 404.
- **Class hub**: tabs are config-driven (`config/course_tabs.php`) and appear automatically once the named route exists. Wrap hub pages in `<x-instructor.course-layout>` / `<x-student.course-layout>`. Reserved routes for Sprint 3 (modules, assignments, sessions, quizzes, reviews) are listed in that file.
- **Shared `subjects` table** (seeded, no admin CRUD) is also meant for the discussion forum (PBI-14, use `subject_id`).
- New tables: `subjects`, `courses`, `enrollments`. The detailed PBI-11 spec lives in the git-ignored `docs/` folder and is not part of this repository.

#### PBI-01 Scholarship Listing (Admin)
- Admins create, edit and delete scholarship listings (title, description, requirements, quota, start date, deadline). Status flow: `draft`, `published`, `closed`. Deletion is a soft delete and listings can be restored. Authorization is handled by `ScholarshipPolicy`; only admins reach `/admin/scholarships`.

#### PBI-04 Instructor Profile & Specialization
- Instructors view and edit their profile at `/instructor/profile` (bio, expertise, optional portfolio URL, PDF CV up to 2 MB). The CV is stored on the private `local` disk under `instructor-cvs` and is downloaded through `/instructor/profile/cv`; replacing a CV deletes the previous file. The profile is created at onboarding (PBI-07) and edited here afterwards.

#### PBI-08 System Announcements
- Admins create, edit and delete announcements (title, content, optional image, active flag, publish date). Active announcements show as a banner on the student and instructor dashboards.

#### PBI-14 Discussion Threads
- Students, instructors and admins browse threads at `/forum/threads` (filter by subject). Users create, edit and delete their own threads; admins can also edit and delete any thread. Categories use the shared `subjects` table through `subject_id`. Replies (PBI-15) and reporting/moderation (PBI-16) arrive in later sprints.

### Sprint 3 (Part 1): PBI-12 Modules & Chapters

- **PBI-12 Curriculum Modules & Chapters**:
  - Curriculum is two-level under classes: **Course → Module → Chapter**. Modules serve as thematic grouping units, and Chapters contain the actual text or video materials.
  - Text chapters use Markdown rendered safely via `App\Support\MarkdownRenderer` (CommonMark with `html_input => 'strip'`, `allow_unsafe_links => false`, and `ExternalLinkExtension`). Video chapters embed YouTube/Vimeo URLs using extracted video IDs only.
  - Reordering supported via Up/Down controls backed by the `HasPosition` concern with contiguous 1..n renumbering.
  - Draft by default (`is_published = false`); items visible to students only if both the item and its parent module are published.

#### PBI-13 Assignments (Tugas Belajar)
- **Module-Attached Assignments**: Assignments belong directly to modules (`assignments.module_id`). Instructors define instructions, a required due date, maximum score (default 100), and accepted submission type (`file`, `text`, or `both`).
- **Student Submissions**:
  - Allowed file types: `pdf, doc, docx, ppt, pptx, xls, xlsx, txt, zip, jpg, jpeg, png` up to **5 MB**.
  - Student work is stored on the **private disk** (`storage/app/private` or local disk) using random hashes. Original client filenames are sanitized for display and attachment downloads.
  - Resubmission is permitted until the assignment is graded; a new file replaces the previous file without leaving orphaned files.
  - Late submissions are accepted and flagged "Late" based on calculated time (`submitted_at > due_at`).
  - Graded submissions are locked; instructors can reopen a submission to allow student revision.
  - New submissions are blocked on archived classes.
- **Grading & Roster**: Instructors manage coursework through the **Assignments** hub tab, filter the student roster (All, Missing, Submitted, Graded), download files, and award scores (0..`max_score`) with feedback.
- **Cross-Class Overview & Deadlines**: Students track coursework across all enrolled classes via the **Assignments & Quizzes** sidebar route (`student.assignments.index`) and see an **Upcoming Deadlines** card on their dashboard.
- **PHP Environment Limits**: To support 5 MB coursework uploads smoothly, ensure `upload_max_filesize=10M` and `post_max_size=12M` in your `php.ini`.


### Sprint 3: PBI-02 Scholarship Registration & Selection
- **Student Portal (`/student/scholarships`)**: Students browse published scholarships, view eligibility requirements and remaining seat quotas, submit applications by uploading requirement documents (PDF/JPG/PNG up to 5 MB stored on the private `local` disk under `scholarship-documents`), update or withdraw `pending` applications, download their uploaded files, and track validation status (`pending`, `approved`, `rejected`) in **My Applications** and on the student dashboard.
- **Admin Validation Queue (`/admin/scholarship-validations`)**: Admins filter applications by status or scholarship program, search by applicant or title, download submitted requirement documents, and validate applications as `approved` or `rejected` with optional validation notes (enforcing scholarship recipient quota on approval). Authorization is enforced by `ScholarshipPolicy` and `ScholarshipApplicationPolicy`.

### Sprint 3: PBI-03 Public Events & Webinars
- **Admin Management (`/admin/events`)**: Admins create, edit, soft-delete, and restore public events/webinars (`draft`, `published`, `closed`, `cancelled`) with speaker info, schedule (`start_time`, `end_time`), location/venue, optional third-party meeting link (`http`/`https`), and optional participant quota, plus manage participant RSVP & attendance statuses (`registered`, `attended`, `cancelled`).
- **Student Portal (`/student/events`)**: Students browse published events/webinars, view speaker/schedule details and remaining seats, confirm or cancel free RSVPs with transactional quota enforcement, access embedded meeting links once confirmed, and track their registrations in **My RSVPs** and on the student dashboard.

