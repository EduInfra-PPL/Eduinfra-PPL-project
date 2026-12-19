<?php

use App\Http\Controllers\Admin\FacilityCategoryAdminController;
use App\Http\Controllers\Admin\RegionAdminController;
use App\Http\Controllers\Admin\SchoolAdminController;
use App\Http\Controllers\AidCampaignController;
use App\Http\Controllers\AidContributionController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\DisbursementController;
use App\Http\Controllers\Auth\RegistrationApprovalController;
use App\Http\Controllers\Auth\RegistrationController;
use App\Http\Controllers\Auth\UserDirectoryController;
use App\Http\Controllers\DamageReportController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Fraud\DisputeTicketController;
use App\Http\Controllers\Renovasi\RenovasiController;
use App\Http\Controllers\ReportMediaController;
use App\Http\Controllers\Ux\NavbarUxController;
use App\Http\Middleware\EnsureAdminDinas;
use App\Http\Middleware\EnsureAuditorOrAdmin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Gerbang Awal: Halaman Loading Pemeriksaan Sesi (mengarahkan ke Login atau Dashboard)
Route::view('/', 'auth.session-check')->name('home');

// Endpoint pembersihan sesi ketika tab/URL ditutup atau dibuka di tab baru
Route::post('/session/expire-tab', function (Request $request) {
    Auth::guard('web')->logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return response()->json(['expired' => true]);
})->name('session.expire-tab');

$idSegment = '/{id}';

// Seluruh halaman aplikasi inti wajib login (middleware auth)
Route::middleware('auth')->group(function () use ($idSegment) {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // UX Global: Omni Search Navbar, Notifikasi Lintas Peran & Pusat Informasi Footer
    Route::get('/omni-search', [NavbarUxController::class, 'omniSearch'])->name('omni-search');
    Route::get('/notifications', [NavbarUxController::class, 'notifications'])->name('notifications.index');
    Route::post('/notifications/read', [NavbarUxController::class, 'markNotificationsRead'])->name('notifications.read');
    Route::get('/informasi/{topic?}', [NavbarUxController::class, 'info'])->name('ux.info');

    // Domain 2: Pelaporan & Verifikasi (PBI-04, PBI-05 & PBI-06)
    Route::prefix('reports')->name('reports.')->group(function () {
        Route::get('/', [DamageReportController::class, 'index'])->name('index');
        Route::get('/create', [DamageReportController::class, 'create'])->name('create');
        Route::post('/', [DamageReportController::class, 'store'])->name('store');
        Route::get('/{report}', [DamageReportController::class, 'show'])->whereNumber('report')->name('show');
        Route::patch('/{report}', [DamageReportController::class, 'update'])->whereNumber('report')->name('update');
        Route::delete('/{report}', [DamageReportController::class, 'destroy'])->whereNumber('report')->name('destroy');

        // PBI-05: Unggahan Media & Validasi EXIF GPS
        Route::post('/{report}/media', [ReportMediaController::class, 'store'])->whereNumber('report')->name('media.store');
        Route::delete('/media/{media}', [ReportMediaController::class, 'destroy'])->whereNumber('media')->name('media.destroy');

        // PBI-06: Lembar Inspeksi & Log Verifikasi Audit (Khusus Auditor/Relawan & Admin Dinas)
        Route::middleware(EnsureAuditorOrAdmin::class)->group(function () {
            Route::post('/{report}/audit-logs', [AuditLogController::class, 'store'])->whereNumber('report')->name('audit-logs.store');
            Route::patch('/audit-logs/{auditLog}', [AuditLogController::class, 'update'])->whereNumber('auditLog')->name('audit-logs.update');
            Route::delete('/audit-logs/{auditLog}', [AuditLogController::class, 'destroy'])->whereNumber('auditLog')->name('audit-logs.destroy');
        });
    });

    // Domain 3: Manajemen Renovasi, RAB & Rekanan Vendor (Fakhira - PBI-07, PBI-08 & PBI-09)
    Route::prefix('renovasi')->name('renovasi.')->group(function () use ($idSegment) {
        Route::get('/', [RenovasiController::class, 'index'])->name('index');
        Route::post('/', [RenovasiController::class, 'store'])->name('store');

        // PBI-08: Penyusunan Baris Rencana Anggaran Biaya (RAB / cost_estimates)
        Route::get('/rab', [RenovasiController::class, 'rab'])->name('rab');
        Route::put('/rab/{estimate}', [RenovasiController::class, 'updateCostEstimate'])->whereNumber('estimate')->name('rab.update');
        Route::delete('/rab/{estimate}', [RenovasiController::class, 'destroyCostEstimate'])->whereNumber('estimate')->name('rab.destroy');

        Route::get('/milestone', [RenovasiController::class, 'milestones'])->name('milestones');
        Route::post('/milestone/{id}', [RenovasiController::class, 'updateMilestone'])->name('milestones.update');

        Route::get('/vendors', [RenovasiController::class, 'vendors'])->name('vendors');
        Route::post('/vendors', [RenovasiController::class, 'storeVendor'])->name('vendors.store');
        Route::put('/vendors/{vendor}', [RenovasiController::class, 'updateVendor'])->name('vendors.update');
        Route::patch('/vendors/{vendor}/blacklist', [RenovasiController::class, 'toggleBlacklistVendor'])->name('vendors.blacklist');
        Route::delete('/vendors/{vendor}', [RenovasiController::class, 'destroyVendor'])->name('vendors.destroy');

        Route::get($idSegment, [RenovasiController::class, 'showProject'])->name('projects.show');
        Route::delete($idSegment, [RenovasiController::class, 'destroy'])->name('projects.destroy');
        Route::get('/{id}/rab', [RenovasiController::class, 'showProjectRab'])->name('projects.rab');
        Route::post('/{project}/rab', [RenovasiController::class, 'storeCostEstimate'])->name('rab.store');
        Route::post('/{project}/rab/approve-all', [RenovasiController::class, 'approveAllCostEstimates'])->name('rab.approve-all');
    });

    // Domain 4: Pendanaan Bantuan, CSR & Pencairan Anggaran
    Route::prefix('pendanaan')->name('pendanaan.')->group(function () {
        Route::get('/', [AidCampaignController::class, 'index'])->name('index');
        Route::post('/', [AidCampaignController::class, 'store'])->name('store');
        Route::get('/wall-of-donors', [AidContributionController::class, 'wallOfDonors'])->name('wall-of-donors');
        Route::get('/wall-of-donors/dokumen/{code}', [AidContributionController::class, 'document'])->name('wall-of-donors.document');
        Route::get('/wall-of-donors/pmk-128', [AidContributionController::class, 'pmk128'])->name('wall-of-donors.pmk128');
        Route::post('/kontribusi', [AidContributionController::class, 'store'])->name('contributions.store');
        Route::get('/pencairan', [DisbursementController::class, 'index'])->name('pencairan');
        Route::get('/pencairan/export', [DisbursementController::class, 'export'])->name('pencairan.export');
        Route::post('/pencairan', [DisbursementController::class, 'store'])->name('pencairan.store');
        Route::patch('/pencairan/{disbursement}/faktur-pajak', [DisbursementController::class, 'attachTaxInvoice'])
            ->whereNumber('disbursement')
            ->name('pencairan.tax-invoice');
        Route::delete('/pencairan/{disbursement}', [DisbursementController::class, 'destroy'])
            ->whereNumber('disbursement')
            ->name('pencairan.destroy');
    });

    // Domain 1: Master data, khusus Admin Dinas
    Route::middleware(EnsureAdminDinas::class)->prefix('admin')->name('admin.')->group(function () use ($idSegment) {
        // Profil sekolah (PBI-01 / FR-01)
        Route::prefix('sekolah')->name('schools.')->group(function () use ($idSegment) {
            Route::get('/', [SchoolAdminController::class, 'index'])->name('index');
            Route::post('/', [SchoolAdminController::class, 'store'])->name('store');
            Route::put($idSegment, [SchoolAdminController::class, 'update'])->whereNumber('id')->name('update');
            Route::delete($idSegment, [SchoolAdminController::class, 'destroy'])->whereNumber('id')->name('destroy');
        });

        // Batas wilayah administratif dan prioritas 3T (PBI-02 / FR-02)
        Route::prefix('wilayah')->name('regions.')->group(function () use ($idSegment) {
            Route::get('/', [RegionAdminController::class, 'index'])->name('index');
            Route::post('/impor', [RegionAdminController::class, 'import'])->name('import');
            Route::patch('/{id}/prioritas-3t', [RegionAdminController::class, 'updatePriority'])->whereNumber('id')->name('priority');
            Route::delete($idSegment, [RegionAdminController::class, 'destroy'])->whereNumber('id')->name('destroy');
        });

        // Kategori fasilitas dan bobot urgensi (PBI-03 / FR-03)
        Route::prefix('kategori-fasilitas')->name('categories.')->group(function () use ($idSegment) {
            Route::get('/', [FacilityCategoryAdminController::class, 'index'])->name('index');
            Route::post('/', [FacilityCategoryAdminController::class, 'store'])->name('store');
            Route::patch($idSegment, [FacilityCategoryAdminController::class, 'update'])->whereNumber('id')->name('update');
            Route::patch('/{id}/aktifkan', [FacilityCategoryAdminController::class, 'activate'])->whereNumber('id')->name('activate');
            Route::delete($idSegment, [FacilityCategoryAdminController::class, 'destroy'])->whereNumber('id')->name('destroy');
        });
    });
});

// Domain 5: Registrasi akun pengguna, Approval, & Matriks RBAC (PBI-13 & PBI-14)
Route::middleware('guest')->group(function () {
    Route::get('/register', [RegistrationController::class, 'create'])->name('register');
    Route::post('/register', [RegistrationController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('register.store');
});

// Persetujuan registrasi (khusus Admin Dinas)
Route::middleware(['auth', EnsureAdminDinas::class])
    ->prefix('admin/registrations')
    ->name('admin.registrations.')
    ->group(function () {
        Route::get('/', [RegistrationApprovalController::class, 'index'])->name('index');
        Route::post('/{user}/approve', [RegistrationApprovalController::class, 'approve'])->name('approve');
        Route::post('/{user}/reject', [RegistrationApprovalController::class, 'reject'])->name('reject');
    });

// Tata Kelola Pengguna & Matriks RBAC (khusus Admin Dinas - PBI-14)
Route::middleware(['auth', EnsureAdminDinas::class])
    ->prefix('admin/users')
    ->name('admin.users.')
    ->group(function () {
        Route::get('/', [UserDirectoryController::class, 'index'])->name('index');
        Route::get('/export-audit-log', [UserDirectoryController::class, 'exportAuditLog'])->name('export');
        Route::patch('/{user}/role', [UserDirectoryController::class, 'updateRole'])->name('update-role');
        Route::post('/custom-roles', [UserDirectoryController::class, 'storeCustomRole'])->name('custom-roles.store');
        Route::post('/session-policy', [UserDirectoryController::class, 'updateSessionPolicy'])->name('session-policy');
    });

// Domain 5: Investigasi Dugaan Fraud & Tiket Pengaduan (PBI-15)
Route::middleware('auth')
    ->prefix('fraud')
    ->name('fraud.')
    ->group(function () {
        // Pelaporan dugaan fraud (C: terbuka bagi seluruh pengguna terverifikasi)
        Route::get('/create', [DisputeTicketController::class, 'create'])->name('create');
        Route::post('/', [DisputeTicketController::class, 'store'])->name('store');

        // Konsol investigasi, tindak lanjut & penutupan tiket (R/U/D: Auditor/Relawan & Admin Dinas)
        Route::middleware(EnsureAuditorOrAdmin::class)->group(function () {
            Route::get('/', [DisputeTicketController::class, 'index'])->name('index');
            Route::get('/{ticket}', [DisputeTicketController::class, 'show'])->whereNumber('ticket')->name('show');
            Route::patch('/{ticket}', [DisputeTicketController::class, 'update'])->whereNumber('ticket')->name('update');
            Route::post('/{ticket}/protocol', [DisputeTicketController::class, 'executeProtocol'])->whereNumber('ticket')->name('protocol');
            Route::delete('/{ticket}', [DisputeTicketController::class, 'destroy'])->whereNumber('ticket')->name('destroy');
        });
    });
