<?php

use App\Http\Controllers\Admin\ActivityLogController as AdminActivityLogController;
use App\Http\Controllers\Admin\AdminAccountController;
use App\Http\Controllers\Admin\AttendanceController as AdminAttendanceController;
use App\Http\Controllers\Admin\AuthController as AdminAuthController;
use App\Http\Controllers\Admin\ConsentController as AdminConsentController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\EventSettingController as AdminEventSettingController;
use App\Http\Controllers\Admin\OfficeUnitController as AdminOfficeUnitController;
use App\Http\Controllers\Admin\ParticipantController as AdminParticipantController;
use App\Http\Controllers\Admin\ProfileController as AdminProfileController;
use App\Http\Controllers\Admin\StatementVersionController as AdminStatementVersionController;
use App\Http\Controllers\AttendanceQrController;
use App\Http\Controllers\Participant\AttendanceController;
use App\Http\Controllers\Participant\LandingController;
use App\Http\Controllers\Participant\RegistrationController;
use App\Http\Controllers\Participant\StatementController;
use App\Http\Controllers\QrCodeController;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:participant-page')->group(function () {
    Route::get('/', LandingController::class)->name('home');

    Route::get('/daftar', [RegistrationController::class, 'create'])->name('participant.register');

    Route::get('/surat', [StatementController::class, 'show'])->name('participant.statement');

    Route::get('/selesai', [StatementController::class, 'complete'])->name('participant.complete');

    Route::get('/dokumen/{consent}', [StatementController::class, 'download'])
        ->whereNumber('consent')
        ->name('participant.document');

    Route::get('/qr', [QrCodeController::class, 'show'])->name('qr.show');
    Route::get('/qr/svg', [QrCodeController::class, 'svg'])->name('qr.svg');
    Route::get('/qr/png', [QrCodeController::class, 'png'])->name('qr.png');

    Route::get('/absensi', [AttendanceController::class, 'create'])->name('attendance.form');
    Route::get('/absensi/konfirmasi', [AttendanceController::class, 'confirm'])->name('attendance.confirm');
    Route::get('/absensi/selesai', [AttendanceController::class, 'success'])->name('attendance.success');

    Route::get('/absensi/qr', [AttendanceQrController::class, 'show'])->name('attendance.qr.show');
    Route::get('/absensi/qr/svg', [AttendanceQrController::class, 'svg'])->name('attendance.qr.svg');
    Route::get('/absensi/qr/png', [AttendanceQrController::class, 'png'])->name('attendance.qr.png');
});

Route::post('/daftar', [RegistrationController::class, 'store'])
    ->middleware('throttle:participant-submit')
    ->name('participant.register.store');

Route::post('/absensi', [AttendanceController::class, 'store'])
    ->middleware('throttle:participant-submit')
    ->name('attendance.store');

Route::post('/absensi/konfirmasi', [AttendanceController::class, 'save'])
    ->middleware('throttle:attendance-confirm')
    ->name('attendance.save');

Route::post('/surat/setujui', [StatementController::class, 'store'])
    ->middleware('throttle:participant-consent')
    ->name('participant.consent.store');

Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest:admin')->group(function () {
        Route::get('login', [AdminAuthController::class, 'create'])->name('login');

        Route::post('login', [AdminAuthController::class, 'store'])
            ->middleware('throttle:admin-login')
            ->name('login.store');
    });

    Route::post('logout', [AdminAuthController::class, 'destroy'])
        ->middleware('auth:admin')
        ->name('logout');

    Route::middleware(['auth:admin', 'admin.active'])->group(function () {
        Route::get('/', AdminDashboardController::class)->name('dashboard');

        Route::get('peserta', [AdminParticipantController::class, 'index'])->name('participants.index');

        Route::get('peserta/ekspor', [AdminParticipantController::class, 'exportParticipants'])
            ->name('participants.export');

        Route::get('peserta/baru', [AdminParticipantController::class, 'create'])
            ->name('participants.create');

        Route::post('peserta', [AdminParticipantController::class, 'store'])
            ->name('participants.store');

        Route::post('peserta/impor', [AdminParticipantController::class, 'import'])
            ->name('participants.import');

        Route::get('peserta/{participant}/ubah', [AdminParticipantController::class, 'edit'])
            ->whereNumber('participant')
            ->name('participants.edit');

        Route::put('peserta/{participant}', [AdminParticipantController::class, 'update'])
            ->whereNumber('participant')
            ->name('participants.update');

        Route::get('peserta/{participant}', [AdminParticipantController::class, 'show'])
            ->whereNumber('participant')
            ->name('participants.show');

        Route::delete('peserta/{participant}', [AdminParticipantController::class, 'destroy'])
            ->whereNumber('participant')
            ->name('participants.destroy');

        Route::get('persetujuan/ekspor', [AdminParticipantController::class, 'exportConsents'])
            ->name('consents.export');

        Route::get('absensi', [AdminAttendanceController::class, 'index'])
            ->name('attendance.index');

        Route::post('absensi', [AdminAttendanceController::class, 'store'])
            ->name('attendance.store');

        Route::get('absensi/ekspor', [AdminAttendanceController::class, 'export'])
            ->name('attendance.export');

        Route::delete('absensi/{attendance}', [AdminAttendanceController::class, 'destroy'])
            ->whereNumber('attendance')
            ->name('attendance.destroy');

        Route::get('persetujuan/{consent}', [AdminConsentController::class, 'show'])
            ->whereNumber('consent')
            ->name('consents.show');

        Route::get('persetujuan/{consent}/dokumen', [AdminConsentController::class, 'download'])
            ->whereNumber('consent')
            ->name('consents.document');

        Route::delete('persetujuan/{consent}', [AdminConsentController::class, 'destroy'])
            ->whereNumber('consent')
            ->name('consents.destroy');

        Route::get('surat', [AdminStatementVersionController::class, 'index'])->name('versions.index');
        Route::get('surat/baru', [AdminStatementVersionController::class, 'create'])->name('versions.create');
        Route::post('surat', [AdminStatementVersionController::class, 'store'])->name('versions.store');
        Route::get('surat/ubah', [AdminStatementVersionController::class, 'edit'])->name('versions.edit');
        Route::put('surat', [AdminStatementVersionController::class, 'update'])->name('versions.update');
        Route::get('surat/pratinjau', [AdminStatementVersionController::class, 'preview'])->name('versions.preview');

        Route::get('uker', [AdminOfficeUnitController::class, 'index'])->name('office-units.index');
        Route::get('uker/baru', [AdminOfficeUnitController::class, 'create'])->name('office-units.create');
        Route::post('uker', [AdminOfficeUnitController::class, 'store'])->name('office-units.store');

        Route::post('uker/impor', [AdminOfficeUnitController::class, 'import'])
            ->name('office-units.import');

        Route::get('uker/{officeUnit}/ubah', [AdminOfficeUnitController::class, 'edit'])
            ->whereNumber('officeUnit')
            ->name('office-units.edit');

        Route::put('uker/{officeUnit}', [AdminOfficeUnitController::class, 'update'])
            ->whereNumber('officeUnit')
            ->name('office-units.update');

        Route::post('uker/{officeUnit}/status', [AdminOfficeUnitController::class, 'toggle'])
            ->whereNumber('officeUnit')
            ->name('office-units.toggle');

        Route::delete('uker/{officeUnit}', [AdminOfficeUnitController::class, 'destroy'])
            ->whereNumber('officeUnit')
            ->name('office-units.destroy');

        Route::get('pengaturan', [AdminEventSettingController::class, 'edit'])->name('settings.edit');
        Route::put('pengaturan', [AdminEventSettingController::class, 'update'])->name('settings.update');

        Route::get('akun', [AdminProfileController::class, 'edit'])->name('profile.edit');
        Route::put('akun', [AdminProfileController::class, 'update'])->name('profile.update');

        Route::get('akun-admin', [AdminAccountController::class, 'index'])->name('admins.index');
        Route::get('akun-admin/baru', [AdminAccountController::class, 'create'])->name('admins.create');
        Route::post('akun-admin', [AdminAccountController::class, 'store'])->name('admins.store');

        Route::get('akun-admin/{admin}/ubah', [AdminAccountController::class, 'edit'])
            ->whereNumber('admin')
            ->name('admins.edit');

        Route::put('akun-admin/{admin}', [AdminAccountController::class, 'update'])
            ->whereNumber('admin')
            ->name('admins.update');

        Route::post('akun-admin/{admin}/status', [AdminAccountController::class, 'toggle'])
            ->whereNumber('admin')
            ->name('admins.toggle');

        Route::delete('akun-admin/{admin}', [AdminAccountController::class, 'destroy'])
            ->whereNumber('admin')
            ->name('admins.destroy');

        Route::get('log', [AdminActivityLogController::class, 'index'])->name('logs.index');

        Route::get('log/{activityLog}', [AdminActivityLogController::class, 'show'])
            ->whereNumber('activityLog')
            ->name('logs.show');
    });
});
