<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\WasteReportController;
use App\Http\Controllers\WasteReportHistoryController;
use App\Http\Controllers\VolunteerController;
use App\Http\Controllers\CleanupDriveLeaderController;
use App\Http\Controllers\BarangayDashboardController;
use App\Http\Controllers\BarangayOverviewController;
use App\Http\Controllers\BarangayReportController;
use App\Http\Controllers\ResidentTicketController;
use App\Http\Controllers\StaffTicketController;
use App\Http\Controllers\AccountManagerVolunteerApplicationController;
use App\Http\Controllers\AccountManagerDashboardController;
use App\Http\Controllers\AccountManagerVerificationController;
use App\Http\Controllers\AccountManagerVolunteerController;
use App\Http\Controllers\AccountManagerAccountController;
use App\Http\Controllers\AccountManagerAppealController;
use App\Http\Controllers\EmailVerificationController;
use App\Http\Controllers\ResidentAccountVerificationController;
use App\Http\Controllers\BarangayMessageController;
use App\Http\Controllers\BarangayLeaderProfileController;
use App\Http\Controllers\BarangayVolunteerDirectoryController;
use App\Http\Controllers\CollectionScheduleController;

/*
|--------------------------------------------------------------------------
| Public pages
|--------------------------------------------------------------------------
*/
Route::get('/', function () {
    return view('index');
});

Route::view('/index', 'index')->name('index');

/*
|--------------------------------------------------------------------------
| Authentication
|--------------------------------------------------------------------------
*/
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:6,1')->name('login.attempt');
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1')->name('register');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Email verification is required before resident and volunteer workspace access.
Route::middleware('auth')->group(function () {
    Route::get('/email/verify', [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::post('/email/verify', [EmailVerificationController::class, 'verify'])
        ->middleware('throttle:6,1')->name('verification.verify');
    Route::post('/email/verification-notification', [EmailVerificationController::class, 'resend'])
        ->middleware('throttle:3,1')->name('verification.send');
});

// Forgot / reset password (these route names are required by Laravel's reset email)
Route::get('/forgot-password', [PasswordResetController::class, 'showForgot'])->name('password.request');
Route::post('/forgot-password', [PasswordResetController::class, 'sendLink'])->middleware('throttle:6,1')->name('password.email');
Route::get('/reset-password/{token}', [PasswordResetController::class, 'showReset'])->name('password.reset');
Route::post('/reset-password', [PasswordResetController::class, 'reset'])->name('password.update');


/*
|--------------------------------------------------------------------------
| Resident pages (must be logged in)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'verified', 'resident.volunteer'])->group(function () {
    Route::get('/user-dash', [\App\Http\Controllers\ResidentDashboardController::class, 'index'])->name('user-dash');
    Route::get('/user-account-verification', [ResidentAccountVerificationController::class, 'index'])->name('user-account-verification');
    Route::post('/user-account-verification/{verificationCase}/response', [ResidentAccountVerificationController::class, 'respond'])->whereNumber('verificationCase')->name('user-account-verification.respond');

    // Resident and volunteer reporting pages.
    Route::get('/user-report', [WasteReportController::class, 'create'])->name('user-report');
    Route::post('/user-report', [WasteReportController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('user-report.store');
    Route::get('/user-my-reports', [WasteReportHistoryController::class, 'index'])->name('user-my-reports');
    Route::post('/user-my-reports/{report}/updates', [WasteReportHistoryController::class, 'addUpdate'])->middleware('throttle:10,1')->whereNumber('report')->name('user-my-reports.update');
    Route::post('/user-my-reports/{report}/withdraw', [WasteReportHistoryController::class, 'withdraw'])->middleware('throttle:5,1')->whereNumber('report')->name('user-my-reports.withdraw');
    Route::get('/user-collection-schedule', [CollectionScheduleController::class, 'residentIndex'])->name('user-collection-schedule');
    Route::get('/user-cleanup-drives', [VolunteerController::class, 'drives'])->name('user-cleanup-drives');

    Route::get('/volunteer/apply', [VolunteerController::class, 'applyForm'])->name('volunteer.apply');
    Route::post('/volunteer/apply', [VolunteerController::class, 'apply'])->name('volunteer.apply.submit');
    Route::post('/cleanup-drives/{drive}/join', [VolunteerController::class, 'join'])->name('cleanup.join');
    Route::post('/cleanup-registrations/{registration}/cancel', [VolunteerController::class, 'cancel'])->name('cleanup.cancel');
    Route::post('/cleanup-registrations/{registration}/evidence', [VolunteerController::class, 'evidence'])->name('cleanup.evidence');
    Route::post('/cleanup-registrations/{registration}/verify-code', [VolunteerController::class, 'verifyCode'])->name('cleanup.verify-code');
    Route::get('/volunteer/my-activities', [VolunteerController::class, 'myActivities'])->name('volunteer.activities');
    Route::get('/volunteer/participation-history', [VolunteerController::class, 'history'])->name('volunteer.history');
    Route::get('/volunteer/cleanup-drives/{drive}/gallery', [VolunteerController::class, 'gallery'])->name('volunteer.gallery');
    Route::get('/volunteer/log', [VolunteerController::class, 'log'])->name('volunteer.log');
    Route::get('/volunteer/evidence/{evidence}/photo', [VolunteerController::class, 'evidencePhoto'])->whereNumber('evidence')->name('volunteer.evidence.photo');

    // Resident and volunteer support tickets.
    Route::get('/user-tickets', [ResidentTicketController::class, 'index'])->name('user-tickets.index');
    Route::get('/user-tickets/create', [ResidentTicketController::class, 'create'])->name('user-tickets.create');
    Route::post('/user-tickets', [ResidentTicketController::class, 'store'])->middleware('throttle:5,1')->name('user-tickets.store');
    Route::get('/user-tickets/{ticket}', [ResidentTicketController::class, 'show'])->whereNumber('ticket')->name('user-tickets.show');
    Route::post('/user-tickets/{ticket}/replies', [ResidentTicketController::class, 'reply'])->middleware('throttle:10,1')->whereNumber('ticket')->name('user-tickets.reply');
    Route::post('/user-tickets/{ticket}/confirm-close', [StaffTicketController::class, 'confirmClose'])->whereNumber('ticket')->name('user-tickets.confirm-close');
    Route::post('/user-tickets/{ticket}/reopen', [StaffTicketController::class, 'reopen'])->whereNumber('ticket')->name('user-tickets.reopen');
    Route::get('/user-tickets/{ticket}/attachment', [ResidentTicketController::class, 'attachment'])->whereNumber('ticket')->name('user-tickets.attachment');
    Route::redirect('/user-messages', '/user-tickets')->name('user-messages');

    Route::get('/user-profile', [\App\Http\Controllers\UserProfileController::class, 'show'])->name('user-profile');
    Route::put('/user-profile', [\App\Http\Controllers\UserProfileController::class, 'update'])->name('user-profile.update');
    Route::put('/user-profile/password', [\App\Http\Controllers\UserProfileController::class, 'updatePassword'])->name('user-profile.password');
});


/*
|--------------------------------------------------------------------------
| Barangay Leader pages
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {
    Route::get('/barangay-dash', [BarangayDashboardController::class, 'index'])->name('barangay-dash');
    Route::middleware('leader')->group(function () {
        Route::get('/barangay-profile', [BarangayLeaderProfileController::class, 'show'])->name('barangay-profile');
        Route::put('/barangay-profile', [BarangayLeaderProfileController::class, 'update'])->name('barangay-profile.update');
        Route::put('/barangay-profile/password', [BarangayLeaderProfileController::class, 'updatePassword'])->name('barangay-profile.password');
        Route::post('/barangay-profile/service-request', [BarangayLeaderProfileController::class, 'submitServiceRequest'])->middleware('throttle:5,1')->name('barangay-profile.service-request');
        Route::get('/barangay-volunteers', [BarangayVolunteerDirectoryController::class, 'index'])->name('barangay-volunteers');

        Route::get('/barangay-collection-schedules', [CollectionScheduleController::class, 'leaderIndex'])->name('barangay-collection-schedules.index');
        Route::post('/barangay-collection-schedules', [CollectionScheduleController::class, 'store'])->name('barangay-collection-schedules.store');
        Route::put('/barangay-collection-schedules/{schedule}', [CollectionScheduleController::class, 'update'])->whereNumber('schedule')->name('barangay-collection-schedules.update');
        Route::patch('/barangay-collection-schedules/{schedule}/status', [CollectionScheduleController::class, 'setStatus'])->whereNumber('schedule')->name('barangay-collection-schedules.status');
        Route::post('/barangay-collection-schedule-exceptions', [CollectionScheduleController::class, 'storeException'])->name('barangay-collection-schedule-exceptions.store');
        Route::delete('/barangay-collection-schedule-exceptions/{exception}', [CollectionScheduleController::class, 'destroyException'])->whereNumber('exception')->name('barangay-collection-schedule-exceptions.destroy');

        Route::get('/barangay-messages', [BarangayMessageController::class, 'index'])->name('barangay-messages');
        Route::get('/barangay-messages/data', [BarangayMessageController::class, 'data'])->name('barangay-messages.data');
        Route::post('/barangay-messages/direct', [BarangayMessageController::class, 'startDirect'])->middleware('throttle:20,1')->name('barangay-messages.direct');
        Route::get('/barangay-messages/{conversation}/messages', [BarangayMessageController::class, 'messages'])->whereNumber('conversation')->name('barangay-messages.messages');
        Route::post('/barangay-messages/{conversation}/messages', [BarangayMessageController::class, 'send'])->middleware('throttle:30,1')->whereNumber('conversation')->name('barangay-messages.send');
        Route::post('/barangay-messages/{conversation}/read', [BarangayMessageController::class, 'markRead'])->whereNumber('conversation')->name('barangay-messages.read');
        Route::patch('/barangay-messages/messages/{message}', [BarangayMessageController::class, 'edit'])->whereNumber('message')->name('barangay-messages.edit');
        Route::delete('/barangay-messages/messages/{message}', [BarangayMessageController::class, 'delete'])->whereNumber('message')->name('barangay-messages.delete');

        Route::get('/barangay-tickets', [StaffTicketController::class, 'leaderIndex'])->name('barangay-tickets.index');
        Route::get('/barangay-tickets/{ticket}', [StaffTicketController::class, 'leaderShow'])->whereNumber('ticket')->name('barangay-tickets.show');
        Route::post('/barangay-tickets/{ticket}/request-information', [StaffTicketController::class, 'requestInformation'])->whereNumber('ticket')->name('barangay-tickets.request-information');
        Route::post('/barangay-tickets/{ticket}/reply', [StaffTicketController::class, 'leaderReply'])->whereNumber('ticket')->name('barangay-tickets.reply');
        Route::post('/barangay-tickets/{ticket}/discussion', [StaffTicketController::class, 'internalMessage'])->whereNumber('ticket')->name('barangay-tickets.discussion');
        Route::post('/barangay-tickets/{ticket}/notes', [StaffTicketController::class, 'addNote'])->whereNumber('ticket')->name('barangay-tickets.notes');
        Route::post('/barangay-tickets/{ticket}/resolve', [StaffTicketController::class, 'resolve'])->whereNumber('ticket')->name('barangay-tickets.resolve');
        Route::post('/barangay-tickets/{ticket}/return', [StaffTicketController::class, 'returnToManager'])->whereNumber('ticket')->name('barangay-tickets.return');
        Route::get('/barangay-tickets/{ticket}/attachment', [StaffTicketController::class, 'attachment'])->whereNumber('ticket')->name('barangay-tickets.attachment');
        Route::get('/barangay-reports', [BarangayReportController::class, 'index'])->name('barangay-reports');
        Route::get('/barangay-reports/export', [BarangayReportController::class, 'export'])->name('barangay-reports.export');
        Route::get('/barangay-reports/{report}', [BarangayReportController::class, 'show'])->whereNumber('report')->name('barangay-reports.show');
        Route::put('/barangay-reports/{report}/status', [BarangayReportController::class, 'updateStatus'])->whereNumber('report')->name('barangay-reports.status');
    });
    Route::get('/barangay-activities', [CleanupDriveLeaderController::class, 'index'])->name('barangay-activities-db');
    Route::post('/barangay-activities', [CleanupDriveLeaderController::class, 'store'])->name('barangay-activities-db.store');
    Route::put('/barangay-activities/{drive}', [CleanupDriveLeaderController::class, 'update'])->name('barangay-activities-db.update');
    Route::post('/barangay-activities/{drive}/cancel', [CleanupDriveLeaderController::class, 'cancel'])->name('barangay-activities-db.cancel');
    Route::put('/barangay-activities/participants/{registration}', [CleanupDriveLeaderController::class, 'updateParticipant'])->name('barangay-activities-db.participant.update');
    Route::post('/barangay-activities/{drive}/attendance-code', [CleanupDriveLeaderController::class, 'regenerate'])->name('barangay-activities-db.code');
    Route::post('/barangay-activities/registrations/{registration}/verify-photo', [CleanupDriveLeaderController::class, 'verifyPhoto'])->name('barangay-activities-db.verify-photo');
    Route::get('/barangay-activities/{drive}', [CleanupDriveLeaderController::class, 'show'])->name('barangay-activities-db.show');
    Route::get('/barangay-evidence/{evidence}/photo', [CleanupDriveLeaderController::class, 'evidencePhoto'])->whereNumber('evidence')->name('barangay-activities-db.evidence-photo');
    Route::get('/barangay-overview', [BarangayOverviewController::class, 'index'])->name('barangay-overview');
});

/*
|--------------------------------------------------------------------------
| Account & Support Manager — volunteer application review
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'account.manager'])->prefix('account-manager')->name('account-manager.')->group(function () {
    Route::get('/dashboard', [AccountManagerDashboardController::class, 'index'])->name('dashboard');
    Route::get('/accounts', [AccountManagerAccountController::class, 'index'])->name('accounts');
    Route::get('/accounts/{user}', [AccountManagerAccountController::class, 'show'])->whereNumber('user')->name('accounts.show');
    Route::post('/accounts/{user}/flag', [AccountManagerAccountController::class, 'flag'])->whereNumber('user')->name('accounts.flag');
    Route::get('/verification', [AccountManagerVerificationController::class, 'index'])->name('verification');
    Route::post('/verification', [AccountManagerVerificationController::class, 'store'])->name('verification.store');
    Route::get('/verification/{verificationCase}', [AccountManagerVerificationController::class, 'show'])->whereNumber('verificationCase')->name('verification.show');
    Route::post('/verification/{verificationCase}/decision', [AccountManagerVerificationController::class, 'update'])->whereNumber('verificationCase')->name('verification.update');
    Route::get('/tickets', [StaffTicketController::class, 'managerIndex'])->name('tickets');
    Route::get('/tickets/export', [StaffTicketController::class, 'managerExport'])->name('tickets.export');
    Route::get('/tickets/{ticket}', [StaffTicketController::class, 'managerShow'])->whereNumber('ticket')->name('tickets.show');
    Route::post('/tickets/{ticket}/priority', [StaffTicketController::class, 'updatePriority'])->whereNumber('ticket')->name('tickets.priority');
    Route::post('/tickets/{ticket}/start-review', [StaffTicketController::class, 'startReview'])->whereNumber('ticket')->name('tickets.start-review');
    Route::post('/tickets/{ticket}/forward', [StaffTicketController::class, 'forward'])->whereNumber('ticket')->name('tickets.forward');
    Route::post('/tickets/{ticket}/reply', [StaffTicketController::class, 'managerReply'])->whereNumber('ticket')->name('tickets.reply');
    Route::post('/tickets/{ticket}/discussion', [StaffTicketController::class, 'internalMessage'])->whereNumber('ticket')->name('tickets.discussion');
    Route::post('/tickets/{ticket}/notes', [StaffTicketController::class, 'addNote'])->whereNumber('ticket')->name('tickets.notes');
    Route::post('/tickets/{ticket}/request-information', [StaffTicketController::class, 'requestInformation'])->whereNumber('ticket')->name('tickets.request-information');
    Route::post('/tickets/{ticket}/resolve', [StaffTicketController::class, 'resolve'])->whereNumber('ticket')->name('tickets.resolve');
    Route::get('/tickets/{ticket}/attachment', [StaffTicketController::class, 'attachment'])->whereNumber('ticket')->name('tickets.attachment');
    Route::get('/appeals', [AccountManagerAppealController::class, 'index'])->name('appeals');
    Route::get('/appeals/{ticket}', [AccountManagerAppealController::class, 'show'])->whereNumber('ticket')->name('appeals.show');
    Route::get('/appeals/{ticket}/attachment', [AccountManagerAppealController::class, 'attachment'])->whereNumber('ticket')->name('appeals.attachment');
    Route::post('/appeals/{ticket}/start-review', [AccountManagerAppealController::class, 'startReview'])->whereNumber('ticket')->name('appeals.start-review');
    Route::post('/appeals/{ticket}/request-information', [AccountManagerAppealController::class, 'requestInformation'])->whereNumber('ticket')->name('appeals.request-information');
    Route::post('/appeals/{ticket}/decision', [AccountManagerAppealController::class, 'decide'])->whereNumber('ticket')->name('appeals.decide');
    Route::get('/volunteers', [AccountManagerVolunteerController::class, 'index'])->name('volunteers');
    Route::get('/volunteers/{volunteer}', [AccountManagerVolunteerController::class, 'show'])->whereNumber('volunteer')->name('volunteers.show');
    Route::post('/volunteers/{volunteer}/flag', [AccountManagerVolunteerController::class, 'flagAccount'])->whereNumber('volunteer')->name('volunteers.flag');
    Route::post('/volunteers/{volunteer}/points', [AccountManagerVolunteerController::class, 'adjustPoints'])->whereNumber('volunteer')->name('volunteers.points');
    Route::get('/volunteers/{volunteer}/certificates/{certificate}', [AccountManagerVolunteerController::class, 'certificate'])->whereNumber('volunteer')->whereNumber('certificate')->name('volunteers.certificates.download');
    Route::post('/volunteers/{volunteer}/certificates/{certificate}/resend', [AccountManagerVolunteerController::class, 'resendCertificate'])->whereNumber('volunteer')->whereNumber('certificate')->name('volunteers.certificates.resend');
    Route::get('/volunteer-evidence/{evidence}/photo', [AccountManagerVolunteerController::class, 'evidencePhoto'])->whereNumber('evidence')->name('volunteers.evidence.photo');
    Route::get('/applications', [AccountManagerVolunteerApplicationController::class, 'index'])->name('applications');
    Route::get('/applications/{application}', [AccountManagerVolunteerApplicationController::class, 'show'])->whereNumber('application')->name('applications.show');
    Route::get('/applications/{application}/id/{side}', [AccountManagerVolunteerApplicationController::class, 'idDocument'])->whereNumber('application')->where('side', 'front|back')->name('applications.id');
    Route::post('/applications/{application}/review', [AccountManagerVolunteerApplicationController::class, 'review'])->whereNumber('application')->name('applications.review');
});

/*
|--------------------------------------------------------------------------
| Staff dashboard prototypes (non-application sections remain sample data)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'account.manager'])->group(function () {
    Route::get('/account-manager/{section?}', function (?string $section = 'dashboard') {
        if ($section === 'applications') {
            return redirect()->route('account-manager.applications');
        }
        if ($section === 'accounts') {
            return redirect()->route('account-manager.accounts');
        }
        if ($section === 'verification') {
            return redirect()->route('account-manager.verification');
        }
        if ($section === 'volunteers') {
            return redirect()->route('account-manager.volunteers');
        }
        if ($section === 'points') {
            return redirect()->route('account-manager.appeals');
        }
        if ($section === 'tickets') {
            return redirect()->route('account-manager.tickets');
        }

        $sections = ['dashboard', 'accounts', 'verification', 'volunteers', 'points', 'tickets', 'activity', 'audit'];
        abort_unless(in_array($section, $sections, true), 404);

        $titles = [
            'dashboard' => 'Overview', 'accounts' => 'Account Directory', 'verification' => 'Account Verification', 'volunteers' => 'Volunteer Records & Points',
            'points' => 'Volunteer Point Disputes & Appeals', 'tickets' => 'Ticket Center', 'activity' => 'Suspicious Activity',
            'audit' => 'Audit Log',
        ];

        return view('staff.manager.' . $section, [
            'actor' => 'manager',
            'section' => $section,
            'pageTitle' => $titles[$section],
        ]);
    })->where('section', '[a-z-]+')->name('account-manager.preview');
});

Route::middleware(['auth', 'administrator'])->group(function () {
    Route::get('/administrator/{section?}', function (?string $section = 'dashboard') {
        $sections = ['dashboard', 'managers', 'users', 'enforcement', 'appeals', 'audit', 'settings'];
        abort_unless(in_array($section, $sections, true), 404);

        $titles = [
            'dashboard' => 'Overview', 'managers' => 'Manager Accounts', 'users' => 'User Directory',
            'enforcement' => 'Enforcement', 'appeals' => 'Ban Appeals', 'audit' => 'System Audit',
            'settings' => 'Platform Settings',
        ];

        return view('staff.administrator.' . $section, [
            'actor' => 'administrator',
            'section' => $section,
            'pageTitle' => $titles[$section],
        ]);
    })->where('section', '[a-z-]+')->name('administrator.preview');
});
