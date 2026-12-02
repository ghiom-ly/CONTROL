<?php

use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\BulkMessageController;
use App\Http\Controllers\DailyReportController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ModulePlaceholderController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\LeaveController;
use App\Http\Controllers\LegacyImportController;
use App\Http\Controllers\StoreAliasController;
use App\Http\Controllers\StoreAssignmentController;
use App\Http\Controllers\StoreImportController;
use App\Http\Controllers\StoreMessageController;
use App\Http\Controllers\MessageLogController;
use App\Http\Controllers\MessageTemplateController;
use App\Http\Controllers\OpenCodesController;
use App\Http\Controllers\ReportReviewController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\ShiftImportController;
use App\Http\Controllers\Settings\RoleController;
use App\Http\Controllers\Settings\SettingController;
use App\Http\Controllers\StoreController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:login')->name('login.store');
});

// تقرير المتجر لصاحبه — رابط موقّع بلا دخول (المرحلة 8)
Route::get('/r/store/{store}', [\App\Http\Controllers\StoreReportShareController::class, 'public'])
    ->whereNumber('store')->middleware('throttle:30,1')->name('store-report.public');

Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/password', [PasswordController::class, 'edit'])->name('password.edit');
    Route::put('/password', [PasswordController::class, 'update'])->name('password.update');

    Route::middleware('password.fresh')->group(function () {
        Route::get('/', DashboardController::class)->middleware('permission:dashboard.view')->name('dashboard');

        Route::get('/search', SearchController::class)->name('search');
        // دليل الاستخدام: الموظف يرى دليل نوع عمله، والإدارة ترى الدليلين
        Route::get('/help', function (\Illuminate\Http\Request $request) {
            $u = $request->user();
            $isEmployee = $u->hasRole(\App\Models\Role::EMPLOYEE);

            return view('help.index', [
                'showFollowup' => ! $isEmployee || ! $u->isConfirmation(),
                'showConfirmation' => ! $isEmployee || $u->isConfirmation(),
            ]);
        })->name('help');

        // ---- البحث بالكود (المرحلة 6)
        Route::get('/shipments', [\App\Http\Controllers\ShipmentController::class, 'index'])->name('shipments.index');
        Route::get('/shipments/{code}', [\App\Http\Controllers\ShipmentController::class, 'show'])->where('code', '[^/]+')->name('shipments.show');
        Route::post('/stores/{store}/report-share', [\App\Http\Controllers\StoreReportShareController::class, 'share'])->whereNumber('store')->name('stores.report.share');
        Route::post('/reports-center/store-share', [\App\Http\Controllers\StoreReportShareController::class, 'shareByCode'])->name('reports-center.store-share');
        Route::get('/reports-center',[\App\Http\Controllers\ReportCenterController::class, 'index'])->name('reports-center.index');
        Route::get('/reports-center/{key}/{format}', [\App\Http\Controllers\ReportCenterController::class, 'export'])->name('reports-center.export');
        Route::get('/analytics',[\App\Http\Controllers\AnalyticsController::class, 'index'])->name('analytics.index');
        Route::get('/alerts', [\App\Http\Controllers\AlertController::class, 'index'])->name('alerts.index');
        Route::get('/alerts/whatsapp', [\App\Http\Controllers\AlertController::class, 'whatsapp'])->name('alerts.whatsapp');
        Route::patch('/alerts/{alert}/close', [\App\Http\Controllers\AlertController::class, 'close'])->whereNumber('alert')->name('alerts.close');
        Route::get('/issues', [\App\Http\Controllers\IssueController::class, 'index'])->name('issues.index');
        Route::get('/issues/{issue}', [\App\Http\Controllers\IssueController::class, 'show'])->whereNumber('issue')->name('issues.show');
        Route::post('/issues/{issue}/updates', [\App\Http\Controllers\IssueController::class, 'update'])->whereNumber('issue')->name('issues.updates.store');
        Route::post('/stores/{store}/issues', [\App\Http\Controllers\IssueController::class, 'store'])->whereNumber('store')->name('stores.issues.store');
        Route::get('/contacts',[\App\Http\Controllers\ContactController::class, 'index'])->name('contacts.index');
        Route::post('/shipments/{code}/contacts', [\App\Http\Controllers\ContactController::class, 'storeForShipment'])->where('code', '[^/]+')->name('shipments.contacts.store');
        Route::post('/stores/{store}/contacts', [\App\Http\Controllers\ContactController::class, 'storeForStore'])->whereNumber('store')->name('stores.contacts.store');
        Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');

        // ---- الموظفون (المرحلة 1)
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::get('/users/{user}', [UserController::class, 'show'])->name('users.show');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::patch('/users/{user}/toggle-status', [UserController::class, 'toggleStatus'])->name('users.toggle-status');
        Route::post('/users/{user}/reset-password', [UserController::class, 'resetPassword'])->name('users.reset-password');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
        Route::delete('/users/{id}/purge', [UserController::class, 'purge'])->whereNumber('id')->name('users.purge');
        Route::patch('/users/{id}/restore',[UserController::class, 'restore'])->whereNumber('id')->name('users.restore');

        // ---- المتاجر (المرحلة 2)
        Route::get('/stores', [StoreController::class, 'index'])->name('stores.index');
        Route::post('/stores', [StoreController::class, 'store'])->name('stores.store');
        Route::delete('/stores/bulk', [StoreController::class, 'bulkDestroy'])->name('stores.bulk-destroy');
        Route::get('/stores/assignment',[StoreAssignmentController::class, 'index'])->name('stores.assignment');
        Route::post('/stores/assignment', [StoreAssignmentController::class, 'update'])->name('stores.assignment.update');
        Route::get('/stores/import', [StoreImportController::class, 'create'])->name('stores.import');
        Route::post('/stores/import', [StoreImportController::class, 'upload'])->name('stores.import.upload');
        Route::get('/stores/import/{batch}', [StoreImportController::class, 'show'])->name('stores.import.show');
        Route::post('/stores/import/{batch}/mapping', [StoreImportController::class, 'mapping'])->name('stores.import.mapping');
        Route::post('/stores/import/{batch}/apply', [StoreImportController::class, 'apply'])->name('stores.import.apply');
        Route::get('/stores/{store}', [StoreController::class, 'show'])->whereNumber('store')->name('stores.show');
        Route::put('/stores/{store}', [StoreController::class, 'update'])->name('stores.update');
        Route::patch('/stores/{store}/archive', [StoreController::class, 'archive'])->name('stores.archive');

        // ---- التقارير اليومية (المرحلة 2)
        Route::get('/reports', [DailyReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/new', [DailyReportController::class, 'create'])->name('reports.create');
        Route::post('/reports/start', [DailyReportController::class, 'start'])->name('reports.start');
        Route::get('/reports/{report}/edit', [DailyReportController::class, 'edit'])->name('reports.edit');
        Route::put('/reports/{report}', [DailyReportController::class, 'update'])->name('reports.update');
        Route::put('/reports/{report}/shift-time', [\App\Http\Controllers\ReportAdminController::class, 'shiftTime'])->name('reports.shift-time');
        Route::delete('/reports/{report}', [\App\Http\Controllers\ReportAdminController::class, 'destroy'])->name('reports.destroy');
        Route::delete('/reports/{report}/cancel-shift', [\App\Http\Controllers\ReportAdminController::class, 'cancelShift'])->name('reports.cancel-shift');
        Route::patch('/reports/{id}/restore', [\App\Http\Controllers\ReportAdminController::class, 'restore'])->whereNumber('id')->name('reports.restore');
        Route::put('/reports/{report}/confirmation',[\App\Http\Controllers\ConfirmationReportController::class, 'update'])->name('reports.confirmation.update');
        Route::get('/reports/{report}', [DailyReportController::class, 'show'])->name('reports.show');
        Route::post('/reports/{report}/submit', [DailyReportController::class, 'submit'])->name('reports.submit');
        Route::get('/review', [ReportReviewController::class, 'queue'])->name('reports.review.queue');
        Route::post('/reports/{report}/approve', [ReportReviewController::class, 'approve'])->name('reports.approve');
        Route::post('/reports/{report}/reject', [ReportReviewController::class, 'reject'])->name('reports.reject');
        Route::post('/reports/{report}/attachments', [AttachmentController::class, 'store'])->name('reports.attachments.store');
        Route::get('/attachments/{attachment}', [AttachmentController::class, 'show'])->name('attachments.show');
        Route::delete('/attachments/{attachment}', [AttachmentController::class, 'destroy'])->name('attachments.destroy');

        // ---- الاستيراد (المرحلة 3)
        Route::get('/imports', [ImportController::class, 'index'])->name('imports.index');
        Route::get('/imports/{batch}/download', [ImportController::class, 'download'])->whereNumber('batch')->name('imports.download');
        Route::delete('/store-aliases/{alias}', [StoreAliasController::class, 'destroy'])->name('stores.aliases.destroy');
        Route::get('/imports/legacy', [LegacyImportController::class, 'create'])->name('imports.legacy.create');
        Route::post('/imports/legacy/preview', [LegacyImportController::class, 'preview'])->name('imports.legacy.preview');
        Route::get('/imports/legacy/review', [LegacyImportController::class, 'review'])->name('imports.legacy.review');
        Route::post('/imports/legacy', [LegacyImportController::class, 'store'])->name('imports.legacy');
        Route::post('/imports/shift', [ShiftImportController::class, 'upload'])->name('imports.shift.upload');
        Route::get('/imports/{batch}', [ShiftImportController::class, 'show'])->whereNumber('batch')->name('imports.show');
        Route::post('/imports/{batch}/mapping', [ShiftImportController::class, 'mapping'])->name('imports.mapping');
        Route::post('/imports/{batch}/apply', [ShiftImportController::class, 'apply'])->name('imports.apply');
        Route::post('/imports/{batch}/cancel', [ShiftImportController::class, 'cancel'])->name('imports.cancel');

        // ---- رسائل المتاجر (المرحلة 5)
        Route::get('/messages/templates', [MessageTemplateController::class, 'index'])->name('messages.templates.index');
        Route::get('/messages/templates/create', [MessageTemplateController::class, 'create'])->name('messages.templates.create');
        Route::post('/messages/templates', [MessageTemplateController::class, 'store'])->name('messages.templates.store');
        Route::post('/messages/templates/preview', [MessageTemplateController::class, 'preview'])->name('messages.templates.preview');
        Route::get('/messages/templates/{template}/edit', [MessageTemplateController::class, 'edit'])->name('messages.templates.edit');
        Route::put('/messages/templates/{template}', [MessageTemplateController::class, 'update'])->name('messages.templates.update');
        Route::delete('/messages/templates/{template}', [MessageTemplateController::class, 'destroy'])->name('messages.templates.destroy');
        foreach (['submit', 'approve', 'reject', 'disable', 'enable'] as $action) {
            Route::post("/messages/templates/{template}/{$action}", [MessageTemplateController::class, $action])->name("messages.templates.{$action}");
        }

        Route::get('/messages/log', MessageLogController::class)->name('messages.log');
        Route::get('/messages/bulk', [BulkMessageController::class, 'create'])->name('messages.bulk');
        Route::post('/messages/bulk/preview', [BulkMessageController::class, 'preview'])->name('messages.bulk.preview');
        Route::get('/stores/{store}/message', [StoreMessageController::class, 'create'])->whereNumber('store')->name('stores.message');
        Route::post('/stores/{store}/message', [StoreMessageController::class, 'store'])->whereNumber('store')->name('stores.message.send');

        // ---- الحضور والانصراف (المرحلة 4)
        Route::get('/attendance', [AttendanceController::class, 'index'])->name('attendance.index');
        Route::get('/attendance/export', [AttendanceController::class, 'export'])->name('attendance.export');
        Route::get('/attendance/{user}', [AttendanceController::class, 'show'])->whereNumber('user')->name('attendance.show');
        Route::get('/attendance/{user}/print', [AttendanceController::class, 'print'])->whereNumber('user')->name('attendance.print');
        Route::post('/attendance/{user}/overrides', [AttendanceController::class, 'storeOverride'])->whereNumber('user')->name('attendance.overrides.store');
        Route::delete('/attendance/overrides/{override}', [AttendanceController::class, 'destroyOverride'])->name('attendance.overrides.destroy');
        Route::post('/attendance/holidays', [AttendanceController::class, 'storeHoliday'])->name('attendance.holidays.store');
        Route::delete('/attendance/holidays/{holiday}', [AttendanceController::class, 'destroyHoliday'])->name('attendance.holidays.destroy');
        // طلبات الإجازة والأعذار
        Route::get('/my-requests', [\App\Http\Controllers\LeaveRequestController::class, 'mine'])->name('my-requests.index');
        Route::post('/my-requests', [\App\Http\Controllers\LeaveRequestController::class, 'store'])->middleware('throttle:20,1')->name('my-requests.store');
        Route::patch('/my-requests/{leaveRequest}/cancel', [\App\Http\Controllers\LeaveRequestController::class, 'cancel'])->whereNumber('leaveRequest')->name('my-requests.cancel');
        // الرواتب (المدير العام)
        Route::get('/payroll', [\App\Http\Controllers\PayrollController::class, 'index'])->name('payroll.index');
        Route::post('/payroll/compute', [\App\Http\Controllers\PayrollController::class, 'compute'])->name('payroll.compute');
        Route::post('/payroll/approve', [\App\Http\Controllers\PayrollController::class, 'approve'])->name('payroll.approve');
        Route::post('/payroll/reopen', [\App\Http\Controllers\PayrollController::class, 'reopen'])->name('payroll.reopen');
        Route::get('/payroll/export', [\App\Http\Controllers\PayrollController::class, 'export'])->name('payroll.export');
        Route::post('/payroll/adjustments', [\App\Http\Controllers\PayrollController::class, 'storeAdjustment'])->name('payroll.adjustments.store');
        Route::delete('/payroll/adjustments/{adjustment}', [\App\Http\Controllers\PayrollController::class, 'destroyAdjustment'])->whereNumber('adjustment')->name('payroll.adjustments.destroy');
        Route::get('/payroll/items/{item}/slip', [\App\Http\Controllers\PayrollController::class, 'slip'])->whereNumber('item')->name('payroll.slip');
        // كروت التعبئة (ليبيانا/المدار)
        Route::get('/my-topups', [\App\Http\Controllers\TopupRequestController::class, 'mine'])->name('my-topups.index');
        Route::post('/my-topups', [\App\Http\Controllers\TopupRequestController::class, 'store'])->middleware('throttle:20,1')->name('my-topups.store');
        Route::patch('/my-topups/{topup}/cancel', [\App\Http\Controllers\TopupRequestController::class, 'cancel'])->whereNumber('topup')->name('my-topups.cancel');
        Route::patch('/my-topups/{topup}/used', [\App\Http\Controllers\TopupRequestController::class, 'used'])->whereNumber('topup')->name('my-topups.used');
        Route::patch('/my-topups/{topup}/faulty', [\App\Http\Controllers\TopupRequestController::class, 'faulty'])->whereNumber('topup')->name('my-topups.faulty');
        Route::get('/topups', [\App\Http\Controllers\TopupRequestController::class, 'index'])->name('topups.index');
        Route::get('/topups/costs', [\App\Http\Controllers\TopupRequestController::class, 'costs'])->name('topups.costs');
        Route::get('/topups/costs/export', [\App\Http\Controllers\TopupRequestController::class, 'export'])->name('topups.costs.export');
        Route::patch('/topups/{topup}/approve', [\App\Http\Controllers\TopupRequestController::class, 'approve'])->whereNumber('topup')->name('topups.approve');
        Route::delete('/topups/{topup}', [\App\Http\Controllers\TopupRequestController::class, 'destroy'])->whereNumber('topup')->name('topups.destroy');
        Route::patch('/topups/{topup}/reject', [\App\Http\Controllers\TopupRequestController::class, 'reject'])->whereNumber('topup')->name('topups.reject');
        Route::get('/leave-requests',[\App\Http\Controllers\LeaveRequestController::class, 'index'])->name('leave-requests.index');
        Route::get('/leave-requests/{leaveRequest}/attachment', [\App\Http\Controllers\LeaveRequestController::class, 'attachment'])->whereNumber('leaveRequest')->name('leave-requests.attachment');
        Route::patch('/leave-requests/{leaveRequest}/approve', [\App\Http\Controllers\LeaveRequestController::class, 'approve'])->whereNumber('leaveRequest')->name('leave-requests.approve');
        Route::patch('/leave-requests/{leaveRequest}/reject', [\App\Http\Controllers\LeaveRequestController::class, 'reject'])->whereNumber('leaveRequest')->name('leave-requests.reject');
        Route::post('/attendance/leaves',[LeaveController::class, 'store'])->name('attendance.leaves.store');
        Route::delete('/attendance/leaves/{leave}', [LeaveController::class, 'destroy'])->name('attendance.leaves.destroy');

        // ---- الأكواد المفتوحة (المرحلة 2)
        Route::get('/open-codes', [OpenCodesController::class, 'index'])->name('open-codes.index');
        Route::post('/open-codes/mark', [OpenCodesController::class, 'mark'])->name('open-codes.mark');
        Route::get('/open-codes/branch-message', [OpenCodesController::class, 'branchMessage'])->name('open-codes.branch-message');
        Route::post('/open-codes/branch', [OpenCodesController::class, 'assignBranch'])->name('open-codes.assign-branch');

        // ---- الإعدادات والصلاحيات
        Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
        Route::put('/settings', [SettingController::class, 'update'])->name('settings.update');
        Route::post('/settings/logo', [SettingController::class, 'uploadLogo'])->name('settings.logo.store');
        Route::delete('/settings/logo', [SettingController::class, 'deleteLogo'])->name('settings.logo.destroy');
        Route::put('/settings/alert-rules',[SettingController::class, 'updateAlertRules'])->name('settings.alert-rules.update');
        Route::post('/settings/attendance-waivers', [SettingController::class, 'storeWaiver'])->name('settings.waivers.store');
        Route::delete('/settings/attendance-waivers/{waiver}', [SettingController::class, 'destroyWaiver'])->whereNumber('waiver')->name('settings.waivers.destroy');
        Route::get('/settings/roles', [RoleController::class, 'index'])->name('settings.roles');
        Route::put('/settings/roles', [RoleController::class, 'update'])->name('settings.roles.update');
        Route::get('/settings/telegram', [\App\Http\Controllers\Settings\TelegramController::class, 'index'])->name('settings.telegram');
        Route::post('/settings/telegram/token', [\App\Http\Controllers\Settings\TelegramController::class, 'saveToken'])->name('settings.telegram.token');
        Route::post('/settings/telegram/level', [\App\Http\Controllers\Settings\TelegramController::class, 'level'])->name('settings.telegram.level');
        Route::post('/settings/telegram/link/{user}', [\App\Http\Controllers\Settings\TelegramController::class, 'link'])->whereNumber('user')->name('settings.telegram.link');
        Route::post('/settings/telegram/unlink/{user}', [\App\Http\Controllers\Settings\TelegramController::class, 'unlink'])->whereNumber('user')->name('settings.telegram.unlink');
        Route::post('/settings/telegram/sync', [\App\Http\Controllers\Settings\TelegramController::class, 'sync'])->name('settings.telegram.sync');
        Route::post('/settings/telegram/test', [\App\Http\Controllers\Settings\TelegramController::class, 'test'])->name('settings.telegram.test');
        Route::get('/settings/branches', [\App\Http\Controllers\Settings\BranchController::class, 'index'])->name('settings.branches');
        Route::post('/settings/branches', [\App\Http\Controllers\Settings\BranchController::class, 'store'])->name('settings.branches.store');
        Route::put('/settings/branches/{branch}', [\App\Http\Controllers\Settings\BranchController::class, 'update'])->whereNumber('branch')->name('settings.branches.update');
        Route::delete('/settings/branches/{branch}', [\App\Http\Controllers\Settings\BranchController::class, 'destroy'])->whereNumber('branch')->name('settings.branches.destroy');

        // ---- سجل العمليات
        Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit.index');

        // ---- وحدات المراحل القادمة (صفحة توضيحية بدون بيانات وهمية)
        Route::get('/modules/{module}', ModulePlaceholderController::class)->name('modules.placeholder');
    });
});
