<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LeadController;
use App\Http\Controllers\LeadCampaignController;
use App\Http\Controllers\GroupController;
use App\Http\Controllers\GroupSessionController;
use App\Http\Controllers\GroupBreakController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\TeacherController;
use App\Http\Controllers\TeacherPaymentController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\FormationController;
use App\Http\Controllers\HrController;
use App\Http\Controllers\CouponController;
use App\Http\Controllers\ClassroomController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\TeacherPortalController;
use App\Http\Controllers\BulkImportController;
use App\Http\Controllers\TodoController;
use App\Http\Controllers\StudentFollowUpController;

// ── Auth ──────────────────────────────────────────────────────
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLogin'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.post');
});

Route::post('/logout', [LoginController::class, 'logout'])
     ->middleware('auth')->name('logout');

// ── Protected routes ──────────────────────────────────────────
Route::middleware(['auth'])->group(function () {

    // Dashboard
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // ── Teacher portal (teacher role) ──
    Route::get('teacher/dashboard', [TeacherPortalController::class, 'index'])->name('teacher.dashboard');
    Route::get('teacher/students', [TeacherPortalController::class, 'students'])->name('teacher.students');
    Route::patch('teacher/sessions/{session}/notes', [TeacherPortalController::class, 'saveNotes'])->name('teacher.notes');

    // ── User management (admin only) ──
    Route::middleware('role:admin')->group(function () {
        Route::resource('users', UserController::class)->except(['show']);
        Route::patch('users/{user}/toggle', [UserController::class, 'toggleActive'])->name('users.toggle');
    });

    // ── Leads & Campaigns ──
    Route::resource('leads', LeadController::class);
    Route::post('leads/{lead}/convert', [LeadController::class, 'convert'])->name('leads.convert');
    Route::post('leads/{lead}/status', [LeadController::class, 'updateStatus'])->name('leads.status');

    Route::resource('campaigns', LeadCampaignController::class)->except(['edit','update']);
    Route::post('campaigns/{campaign}/launch', [LeadCampaignController::class, 'launch'])->name('campaigns.launch');
    Route::post('campaigns/{campaign}/add-lead', [LeadCampaignController::class, 'addLead'])->name('campaigns.addLead');
    Route::post('campaigns/entry/{entry}/status', [LeadCampaignController::class, 'updateEntryStatus'])->name('campaigns.entry.status');

    // ── Groups ──
    Route::resource('groups', GroupController::class);
    Route::post('groups/{group}/launch', [GroupController::class, 'launch'])->name('groups.launch');
    Route::post('groups/{group}/advance-level', [GroupController::class, 'advanceLevel'])->name('groups.advanceLevel');
    Route::post('groups/{group}/levels/{levelConfig}/set-current', [GroupController::class, 'setCurrentLevel'])->name('groups.levels.setCurrent');
    Route::post('groups/{group}/status', [GroupController::class, 'updateStatus'])->name('groups.status');
    Route::get('groups/{group}/schedule-builder', [GroupController::class, 'scheduleBuilder'])->name('groups.scheduleBuilder');
    Route::patch('groups/{group}/schedule', [GroupController::class, 'updateSchedule'])->name('groups.updateSchedule');
    Route::post('groups/{group}/generate-sessions', [GroupController::class, 'generateSessions'])->name('groups.generateSessions');
    Route::get('groups/{group}/sessions', [GroupController::class, 'sessions'])->name('groups.sessions');
    Route::get('groups/{group}/campaign', [GroupController::class, 'campaign'])->name('groups.campaign');
    Route::post('groups/{group}/levels', [GroupController::class, 'storeLevelConfig'])->name('groups.levels.store');
    Route::post('groups/{group}/levels/load-defaults', [GroupController::class, 'loadDefaultLevels'])->name('groups.levels.defaults');
    Route::put('groups/{group}/levels/{levelConfig}', [GroupController::class, 'updateLevelConfig'])->name('groups.levels.update');
    Route::delete('groups/{group}/levels/{levelConfig}', [GroupController::class, 'destroyLevelConfig'])->name('groups.levels.destroy');

    // ── Schedule / Planning ──
    Route::get('schedule', [ScheduleController::class, 'index'])->name('schedule.index');

    // ── Classrooms (settings) ──
    Route::get('classrooms', [ClassroomController::class, 'index'])->name('classrooms.index');
    Route::post('classrooms', [ClassroomController::class, 'store'])->name('classrooms.store');
    Route::put('classrooms/{classroom}', [ClassroomController::class, 'update'])->name('classrooms.update');
    Route::patch('classrooms/{classroom}/toggle', [ClassroomController::class, 'toggle'])->name('classrooms.toggle');
    Route::patch('classrooms/{classroom}/default', [ClassroomController::class, 'setDefault'])->name('classrooms.setDefault');
    Route::delete('classrooms/{classroom}', [ClassroomController::class, 'destroy'])->name('classrooms.destroy');

    Route::resource('sessions', GroupSessionController::class)->except(['index']);
    Route::post('sessions/{session}/conduct', [GroupSessionController::class, 'conduct'])->name('sessions.conduct');
    Route::post('sessions/{session}/skip', [GroupSessionController::class, 'skip'])->name('sessions.skip');
    Route::patch('sessions/{session}/classroom', [GroupSessionController::class, 'updateClassroom'])->name('sessions.classroom');
    Route::patch('sessions/{session}/reschedule', [GroupSessionController::class, 'reschedule'])->name('sessions.reschedule');

    Route::resource('breaks', GroupBreakController::class)->except(['index','show']);

    // ── Students ──
    Route::resource('students', StudentController::class);
    Route::post('students/{student}/status', [StudentController::class, 'updateStatus'])->name('students.status');
    Route::post('students/{student}/transfer', [StudentController::class, 'transfer'])->name('students.transfer');
    Route::get('students/{student}/timeline', [StudentController::class, 'timeline'])->name('students.timeline');

    // ── Follow-ups (student situations) ──
    Route::get('follow-ups', [StudentFollowUpController::class, 'index'])->name('follow-ups.index');
    Route::post('students/{student}/follow-ups', [StudentFollowUpController::class, 'store'])->name('follow-ups.store');
    Route::patch('follow-ups/{followUp}/resolve', [StudentFollowUpController::class, 'resolve'])->name('follow-ups.resolve');

    // ── Payments ──
    Route::post('payments/generate-month', [PaymentController::class, 'generateForMonth'])->name('payments.generate-month');
    Route::resource('payments', PaymentController::class)->except(['create','store']);
    Route::post('payments/pay', [PaymentController::class, 'pay'])->name('payments.pay');
    Route::patch('payments/{payment}/collect', [PaymentController::class, 'collect'])->name('payments.collect');
    Route::post('payments/{payment}/freeze', [PaymentController::class, 'freeze'])->name('payments.freeze');
    Route::get('payments/{payment}/history', [PaymentController::class, 'history'])->name('payments.history');
    Route::get('students/{student}/payments', [PaymentController::class, 'studentPayments'])->name('students.payments');

    // ── Purchases ──
    Route::resource('purchases', PurchaseController::class);
    Route::post('purchases/{purchase}/pay', [PurchaseController::class, 'recordPayment'])->name('purchases.pay');
    Route::post('students/{student}/request-item', [PurchaseController::class, 'requestItem'])->name('students.requestItem');
    Route::post('requested-items/{item}/fulfill', [PurchaseController::class, 'fulfillItem'])->name('requested-items.fulfill');

    // ── Stock ──
    Route::resource('stock', StockController::class);
    Route::post('stock/{item}/restock', [StockController::class, 'restock'])->name('stock.restock');
    Route::post('stock/{item}/toggle', [StockController::class, 'toggle'])->name('stock.toggle');

    // ── Teachers ──
    Route::resource('teachers', TeacherController::class);
    Route::post('teachers/{teacher}/pay', [TeacherPaymentController::class, 'store'])->name('teachers.pay');
    Route::get('teachers/{teacher}/salary', [TeacherController::class, 'salaryDashboard'])->name('teachers.salary');
    Route::post('teachers/{teacher}/compensation/{group}', [TeacherController::class, 'saveCompensation'])->name('teachers.compensation.save');
    Route::post('teachers/{teacher}/compensation/{group}/exclude-paused', [TeacherController::class, 'saveExcludePaused'])->name('teachers.compensation.exclude_paused');
    Route::post('teachers/{teacher}/exclusion/toggle', [TeacherController::class, 'toggleExclusion'])->name('teachers.exclusion.toggle');

    // ── Attendance ──
    Route::get('attendance', [AttendanceController::class, 'index'])->name('attendance.index');
    Route::get('attendance/session/{session}', [AttendanceController::class, 'session'])->name('attendance.session');
    Route::post('attendance/session/{session}', [AttendanceController::class, 'saveSession'])->name('attendance.session.save');
    Route::post('attendance/student', [AttendanceController::class, 'updateStudent'])->name('attendance.student.update');

    // ── Calendar ──
    Route::get('calendar', [CalendarController::class, 'index'])->name('calendar.index');
    Route::get('calendar/events', [CalendarController::class, 'events'])->name('calendar.events');
    Route::post('calendar', [CalendarController::class, 'store'])->name('calendar.store');
    Route::delete('calendar/{event}', [CalendarController::class, 'destroy'])->name('calendar.destroy');

    // ── Formations ──
    Route::resource('formations', FormationController::class);

    // ── HR ──
    Route::resource('hr', HrController::class);
    Route::post('hr/{profile}/documents', [HrController::class, 'storeDocument'])->name('hr.documents.store');
    Route::delete('hr/documents/{document}', [HrController::class, 'deleteDocument'])->name('hr.documents.delete');

    // ── Coupons ──
    Route::resource('coupons', CouponController::class)->except(['show']);

    // ── Bulk import ──
    Route::get('import', [BulkImportController::class, 'index'])->name('import.index');
    Route::post('import', [BulkImportController::class, 'import'])->name('import.store');

    // ── Todos ──
    Route::get('todos', [TodoController::class, 'index'])->name('todos.index');
    Route::post('todos', [TodoController::class, 'store'])->name('todos.store');
    Route::patch('todos/{todo}', [TodoController::class, 'update'])->name('todos.update');
    Route::delete('todos/{todo}', [TodoController::class, 'destroy'])->name('todos.destroy');
    Route::post('todos/reorder',    [TodoController::class, 'reorder'])->name('todos.reorder');
    Route::post('todos/clear-done', [TodoController::class, 'clearDone'])->name('todos.clearDone');

    // ── Notifications ──
    Route::post('notifications/mark-read', function () {
        auth()->user()->unreadNotifications->markAsRead();
        return back();
    })->name('notifications.markRead');

    // ── Admin utilities ──
    Route::post('admin/fix-payment-amounts', function () {
        \App\Models\Payment::syncAllActiveStudents();
        return back()->with('success', 'Montants des paiements recalibrés selon les prix des groupes.');
    })->name('admin.fixPaymentAmounts');

// ── AJAX / Quick actions ──
    Route::post('ajax/lead-status', [LeadController::class, 'ajaxStatus'])->name('ajax.lead.status');
    Route::post('ajax/student-status', [StudentController::class, 'ajaxStatus'])->name('ajax.student.status');
    Route::get('ajax/stock', [StockController::class, 'ajaxSearch'])->name('ajax.stock');
    Route::get('ajax/coupon/{code}', [CouponController::class, 'check'])->name('ajax.coupon.check');
});
