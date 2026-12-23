<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\Auth\ChangePasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Auth\OnboardingController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\CourseReviewController;
use App\Http\Controllers\Forum;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\HelpCenterController;
use App\Http\Controllers\Instructor;
use App\Http\Controllers\Student;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Instructor\QuizController as InstructorQuizController;
use App\Http\Controllers\Student\QuizController as StudentQuizController;

// Public entry point
Route::get('/', HomeController::class)->name('home');

// Guest routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:login');
    Route::get('/register', [RegisterController::class, 'show'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:register');
});

// Logout (POST only)
Route::post('/logout', LogoutController::class)->middleware('auth')->name('logout');

// Authenticated but pending setup (exempt from password.changed / onboarded)
Route::middleware(['auth', 'account.active'])->group(function () {
    Route::get('/password/change', [ChangePasswordController::class, 'show'])->name('password.change');
    Route::put('/password/change', [ChangePasswordController::class, 'update'])->name('password.update');
    Route::get('/onboarding', [OnboardingController::class, 'show'])->name('onboarding.show');
    Route::post('/onboarding', [OnboardingController::class, 'store'])->name('onboarding.store');
});

// Protected Role Areas
Route::middleware(['auth', 'account.active', 'password.changed', 'onboarded'])->group(function () {
    // Admin Area
    Route::prefix('admin')->name('admin.')->middleware('role:admin')->group(function () {
        Route::get('/dashboard', Admin\DashboardController::class)->name('dashboard');
        Route::resource('faqs', Admin\FaqController::class)->except('show');
        Route::resource('announcements', AnnouncementController::class)->except('show');
        Route::resource('scholarships', Admin\ScholarshipController::class);
        Route::post('scholarships/{id}/restore', [Admin\ScholarshipController::class, 'restore'])->name('scholarships.restore');
        Route::get('scholarship-validations', [Admin\ScholarshipValidationController::class, 'index'])->name('scholarship-validations.index');
        Route::get('scholarship-validations/{application}', [Admin\ScholarshipValidationController::class, 'show'])->name('scholarship-validations.show');
        Route::patch('scholarship-validations/{application}', [Admin\ScholarshipValidationController::class, 'update'])->name('scholarship-validations.update');
        Route::get('scholarship-validations/{application}/document', [Admin\ScholarshipValidationController::class, 'downloadDocument'])->name('scholarship-validations.document');
        Route::resource('events', Admin\EventController::class);
        Route::post('events/{id}/restore', [Admin\EventController::class, 'restore'])->name('events.restore');
        Route::patch('events/{event}/registrations/{registration}', [Admin\EventRegistrationController::class, 'update'])->name('events.registrations.update');
        Route::delete('events/{event}/registrations/{registration}', [Admin\EventRegistrationController::class, 'destroy'])->name('events.registrations.destroy');
        Route::resource('users', Admin\UserController::class);
        Route::patch('users/{user}/status', [Admin\UserStatusController::class, 'update'])->name('users.status');
        Route::post('users/{user}/reset-password', Admin\UserPasswordResetController::class)->name('users.reset-password');
        Route::post('users/{id}/restore', [Admin\UserController::class, 'restore'])->name('users.restore');
        Route::get('forums', [Forum\ThreadController::class, 'index'])->name('forums.index');
        Route::get('moderation', [Admin\ModerationReportController::class, 'index'])->name('moderation.index');
        Route::get('moderation/{report}', [Admin\ModerationReportController::class, 'show'])->name('moderation.show');
        Route::patch('moderation/{report}/resolve', [Admin\ModerationReportController::class, 'resolve'])->name('moderation.resolve');
        Route::patch('moderation/{report}/dismiss', [Admin\ModerationReportController::class, 'dismiss'])->name('moderation.dismiss');
        Route::delete('moderation/{report}/content', [Admin\ModerationReportController::class, 'destroyContent'])->name('moderation.destroy-content');
        Route::get('reviews', [CourseReviewController::class, 'adminIndex'])->name('reviews.index');
        Route::delete('reviews/{review}', [CourseReviewController::class, 'adminDestroy'])->name('reviews.destroy');
    });

    // Instructor Area (PBI-11)
    Route::prefix('instructor')->name('instructor.')->middleware('role:instructor')->group(function () {
        Route::get('/dashboard', Instructor\DashboardController::class)->name('dashboard');
        Route::get('/profile', [Instructor\ProfileController::class, 'show'])->name('profile.show');
        Route::get('/profile/edit', [Instructor\ProfileController::class, 'edit'])->name('profile.edit');
        Route::put('/profile', [Instructor\ProfileController::class, 'update'])->name('profile.update');
        Route::get('/profile/cv', [Instructor\ProfileController::class, 'downloadCv'])->name('profile.cv');
        Route::resource('courses', Instructor\CourseController::class);
        Route::patch('courses/{course}/status', [Instructor\CourseStatusController::class, 'update'])->name('courses.status');
        Route::get('courses/{course}/students', [Instructor\CourseStudentController::class, 'index'])->name('courses.students');
        Route::get('courses/{course}/reviews', [CourseReviewController::class, 'instructorIndex'])->name('courses.reviews.index');

        // PBI-06
        Route::prefix('instructor')->name('instructor.')->group(function () {
        Route::resource('quizzes', InstructorQuizController::class);
        Route::post('quizzes/{quiz}/questions', [InstructorQuizController::class, 'storeQuestion'])
            ->name('quizzes.questions.store');
        Route::delete('quizzes/{quiz}/questions/{question}', [InstructorQuizController::class, 'destroyQuestion'])
            ->name('quizzes.questions.destroy');
        Route::get('quizzes/{quiz}/results', [InstructorQuizController::class, 'results'])
            ->name('quizzes.results');
         });

        // Curriculum Management (PBI-12)
        Route::resource('courses.modules', Instructor\ModuleController::class)->except(['show'])->scoped();
        Route::patch('courses/{course}/modules/{module}/move', [Instructor\ModuleController::class, 'move'])
            ->scopeBindings()->name('courses.modules.move');
        Route::patch('courses/{course}/modules/{module}/publish', [Instructor\ModuleController::class, 'publish'])
            ->scopeBindings()->name('courses.modules.publish');

        Route::resource('courses.modules.chapters', Instructor\ChapterController::class)->scoped();
        Route::patch('courses/{course}/modules/{module}/chapters/{chapter}/move', [Instructor\ChapterController::class, 'move'])
            ->scopeBindings()->name('courses.modules.chapters.move');
        Route::patch('courses/{course}/modules/{module}/chapters/{chapter}/publish', [Instructor\ChapterController::class, 'publish'])
            ->scopeBindings()->name('courses.modules.chapters.publish');

        // Assignments Management (PBI-13)
        Route::resource('courses.modules.assignments', Instructor\AssignmentController::class)->only(['create', 'store'])->scoped();
        Route::resource('courses.assignments', Instructor\AssignmentController::class)->only(['index', 'show', 'edit', 'update', 'destroy'])->scoped();
        Route::patch('courses/{course}/assignments/{assignment}/publish', [Instructor\AssignmentController::class, 'publish'])
            ->scopeBindings()->name('courses.assignments.publish');

        Route::get('courses/{course}/assignments/{assignment}/submissions/{submission}', [Instructor\SubmissionController::class, 'show'])->name('courses.assignments.submissions.show');
        Route::put('courses/{course}/assignments/{assignment}/submissions/{submission}/grade', [Instructor\SubmissionController::class, 'grade'])->name('courses.assignments.submissions.grade');
        Route::post('courses/{course}/assignments/{assignment}/submissions/{submission}/reopen', [Instructor\SubmissionController::class, 'reopen'])->name('courses.assignments.submissions.reopen');
        Route::get('courses/{course}/assignments/{assignment}/submissions/{submission}/download', [Instructor\SubmissionController::class, 'download'])->name('courses.assignments.submissions.download');

        // Live Sessions Management (PBI-05)
        Route::resource('courses.live-sessions', Instructor\LiveSessionController::class)
            ->except(['show'])->scoped();

        Route::get('forums', [Forum\ThreadController::class, 'index'])->name('forums.index');
    });

    // Student Area (PBI-11)
    Route::prefix('student')->name('student.')->middleware('role:student')->group(function () {
        Route::get('/dashboard', Student\DashboardController::class)->name('dashboard');
        Route::get('catalog', [Student\CatalogController::class, 'index'])->name('catalog.index');
        Route::get('catalog/{course}', [Student\CatalogController::class, 'show'])->name('catalog.show');
        Route::post('courses/{course}/enroll', [Student\EnrollmentController::class, 'store'])->name('courses.enroll');
        Route::get('courses', [Student\MyCourseController::class, 'index'])->name('courses.index');
        Route::get('courses/{course}', [Student\MyCourseController::class, 'show'])->name('courses.show');
        Route::post('courses/{course}/reviews', [CourseReviewController::class, 'store'])->name('courses.reviews.store');
        Route::put('reviews/{review}', [CourseReviewController::class, 'update'])->name('reviews.update');
        Route::delete('reviews/{review}', [CourseReviewController::class, 'destroy'])->name('reviews.destroy');

        // Student Assignments (PBI-13)
        Route::get('assignments', [Student\AssignmentController::class, 'overview'])->name('assignments.index');
        Route::get('courses/{course}/assignments', [Student\AssignmentController::class, 'index'])->name('courses.assignments.index');
        Route::get('courses/{course}/assignments/{assignment}', [Student\AssignmentController::class, 'show'])->name('courses.assignments.show');
        Route::post('courses/{course}/assignments/{assignment}/submission', [Student\SubmissionController::class, 'store'])->name('courses.assignments.submission.store');
        Route::get('courses/{course}/assignments/{assignment}/submission/download', [Student\SubmissionController::class, 'download'])->name('courses.assignments.submission.download');

        // Course Content & Reader (PBI-12)
        Route::get('courses/{course}/content', [Student\CourseContentController::class, 'index'])->name('courses.modules.index');
        Route::get('courses/{course}/modules/{module}/chapters/{chapter}', [Student\CourseContentController::class, 'chapter'])
            ->scopeBindings()->name('courses.modules.chapters.show');

        // Student Live Sessions (PBI-05)
        Route::get('courses/{course}/live-sessions', [Student\LiveSessionController::class, 'index'])
            ->name('courses.live-sessions.index');

        // Scholarships & Applications (PBI-02)
        Route::get('scholarships', [Student\ScholarshipController::class, 'index'])->name('scholarships.index');
        Route::get('scholarships/{scholarship}', [Student\ScholarshipController::class, 'show'])->name('scholarships.show');
        Route::post('scholarships/{scholarship}/apply', [Student\ScholarshipApplicationController::class, 'store'])->name('scholarships.applications.store');
        Route::put('scholarship-applications/{application}', [Student\ScholarshipApplicationController::class, 'update'])->name('scholarships.applications.update');
        Route::delete('scholarship-applications/{application}', [Student\ScholarshipApplicationController::class, 'destroy'])->name('scholarships.applications.destroy');
        Route::get('scholarship-applications/{application}/document', [Student\ScholarshipApplicationController::class, 'downloadDocument'])->name('scholarships.applications.document');

        // Public Events & Webinars RSVP (PBI-03)
        Route::get('events', [Student\EventController::class, 'index'])->name('events.index');
        Route::get('events/{event}', [Student\EventController::class, 'show'])->name('events.show');
        Route::post('events/{event}/rsvp', [Student\EventRsvpController::class, 'store'])->name('events.rsvp.store');
        Route::delete('events/{event}/rsvp', [Student\EventRsvpController::class, 'destroy'])->name('events.rsvp.destroy');

        // PBI-06
        Route::prefix('student')->name('student.')->group(function () {
        Route::get('quizzes', [StudentQuizController::class, 'index'])->name('quizzes.index');
        Route::get('quizzes/{quiz}', [StudentQuizController::class, 'show'])->name('quizzes.show');
        Route::post('quizzes/{quiz}/submit', [StudentQuizController::class, 'submit'])->name('quizzes.submit');
        Route::get('quiz-attempts/{attempt}/result', [StudentQuizController::class, 'result'])->name('quizzes.result');
        });

        Route::get('forums', [Forum\ThreadController::class, 'index'])->name('forums.index');
    });

    // Forum Community Area (PBI-14: Thread/Topik Diskusi, PBI-15: Komentar & Balasan, PBI-16: Moderasi)
    Route::prefix('forum')->name('forum.')->group(function () {
        Route::resource('threads', Forum\ThreadController::class);
        Route::post('threads/{thread}/comments', [Forum\CommentController::class, 'store'])->name('threads.comments.store');
        Route::put('comments/{comment}', [Forum\CommentController::class, 'update'])->name('comments.update');
        Route::delete('comments/{comment}', [Forum\CommentController::class, 'destroy'])->name('comments.destroy');
        Route::post('threads/{thread}/report', [Forum\ModerationReportController::class, 'storeThreadReport'])->name('threads.reports.store');
        Route::post('comments/{comment}/report', [Forum\ModerationReportController::class, 'storeCommentReport'])->name('comments.reports.store');
    });

    Route::get('/help', [HelpCenterController::class, 'index'])->name('help');
});
