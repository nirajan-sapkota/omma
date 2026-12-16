<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\BillController;
use App\Http\Controllers\CompanyFaviconController;
use App\Http\Controllers\CompanyLogoController;
use App\Http\Controllers\LabelPrinterController;
use App\Http\Controllers\PrintController;
use App\Http\Controllers\ReportExportController;
use App\Livewire\Admin\AuditLogs;
use App\Livewire\Admin\Categories;
use App\Livewire\Admin\CompanySettings;
use App\Livewire\Admin\EmailSettings;
use App\Livewire\Admin\PrinterSettings;
use App\Livewire\Admin\Tests;
use App\Livewire\Admin\Users;
use App\Livewire\Billing\Form as BillingForm;
use App\Livewire\Bills\Index as BillsIndex;
use App\Livewire\Dashboard;
use App\Livewire\Profile;
use App\Livewire\Reports\Index as ReportsIndex;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('dashboard'));

Route::get('/branding/logo', [CompanyLogoController::class, 'show'])->name('company.logo');
Route::get('/branding/favicon', [CompanyFaviconController::class, 'show'])->name('company.favicon');
Route::get('/health', fn () => response()->json(['ok' => true, 'time' => now()->toIso8601String()]));

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:12,1')->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LogoutController::class, 'logout'])->name('logout');

    Route::get('/dashboard', Dashboard::class)->name('dashboard');
    Route::get('/billing', BillingForm::class)->name('billing');
    Route::get('/bills', BillsIndex::class)->name('bills.index');
    Route::get('/bills/{bill}', [BillController::class, 'show'])->name('bills.show');
    Route::post('/bills/{bill}/print', [PrintController::class, 'raw'])->name('bills.print');
    Route::get('/bills/{bill}/escpos', [PrintController::class, 'escpos'])->name('bills.escpos');
    Route::get('/bills/{bill}/receipt-data', [PrintController::class, 'receiptData'])->name('bills.receipt-data');
    Route::post('/bills/{bill}/print-raster', [PrintController::class, 'raster'])->name('bills.print-raster');
    Route::post('/bills/{bill}/print-log', [PrintController::class, 'logPrint'])->name('bills.print-log');
    Route::get('/bills/{bill}/print-status', [BillController::class, 'printStatus'])->name('bills.print-status');
    Route::get('/profile', Profile::class)->name('profile');
    Route::get('/label-printer', LabelPrinterController::class)->name('label-printer');
    Route::get('/printing/printers', [PrintController::class, 'printers'])->name('printing.printers');
    Route::post('/printing/label', [PrintController::class, 'label'])->name('printing.label');

    Route::middleware('role:admin')->group(function () {
        Route::get('/admin/tests', Tests::class)->name('admin.tests');
        Route::get('/admin/categories', Categories::class)->name('admin.categories');
        Route::get('/admin/users', Users::class)->name('admin.users');
        Route::get('/admin/company', CompanySettings::class)->name('admin.company');
        Route::get('/admin/printer', PrinterSettings::class)->name('admin.printer');
        Route::get('/admin/email', EmailSettings::class)->name('admin.email');
        Route::get('/admin/audit', AuditLogs::class)->name('admin.audit');
        Route::get('/reports', ReportsIndex::class)->name('reports.index');
        Route::get('/reports/export', [ReportExportController::class, 'export'])->name('reports.export');
        Route::post('/printing/test', [PrintController::class, 'test'])->name('printing.test');
        Route::get('/printing/test-bytes', [PrintController::class, 'testBytes'])->name('printing.test-bytes');
    });

    Route::get('/printing/bridge', [PrintController::class, 'bridge'])->name('printing.bridge');
});
