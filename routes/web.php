<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\BuildingController;
use App\Http\Controllers\ContractController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\MaintenanceTicketController;
use App\Http\Controllers\MeterReadingController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicRoomController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RoomController;
use App\Http\Controllers\TelegramWebhookController;
use App\Http\Controllers\TenantAuthController;
use App\Http\Controllers\TenantController;
use App\Http\Controllers\TenantPortalController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// Public Available Rooms Showcase (NO login required — guests must register to book)
Route::get('/browse', [PublicRoomController::class, 'index'])->name('public.browse');

// Public Telegram Bot HTTPS Webhook endpoint (CSRF-exempt in bootstrap/app.php)
Route::post('/telegram/webhook', [TelegramWebhookController::class, 'handle'])->name('telegram.webhook');

Route::get('/', fn () => redirect()->route('dashboard'));

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
});

Route::middleware(['auth', 'role:admin,staff'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::resource('buildings', BuildingController::class)->except(['show']);
    Route::resource('rooms', RoomController::class)->except(['show']);
    Route::resource('tenants', TenantController::class);
    Route::post('tenants/{tenant}/regenerate-token', [TenantController::class, 'regenerateToken'])
        ->name('tenants.regenerate-token');
    Route::post('tenants/{tenant}/reset-portal-password', [TenantController::class, 'resetPortalPassword'])
        ->name('tenants.reset-portal-password');

    Route::resource('contracts', ContractController::class)->except(['destroy']);
    Route::post('contracts/{contract}/terminate', [ContractController::class, 'terminate'])
        ->name('contracts.terminate');

    // Sprint 2: Meter Readings & Automated Billing
    Route::get('meters', [MeterReadingController::class, 'index'])->name('meters.index');
    Route::post('meters/bulk', [MeterReadingController::class, 'storeBulk'])->name('meters.store-bulk');

    Route::get('invoices', [InvoiceController::class, 'index'])->name('invoices.index');
    Route::post('invoices/generate', [InvoiceController::class, 'generateBulk'])->name('invoices.generate');
    Route::post('invoices/dispatch-queue', [InvoiceController::class, 'dispatchQueue'])->name('invoices.dispatch-queue');
    Route::get('invoices/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');
    Route::get('invoices/{invoice}/pdf', [InvoiceController::class, 'downloadPdf'])->name('invoices.pdf');
    Route::post('invoices/{invoice}/dispatch', [InvoiceController::class, 'dispatchSingle'])->name('invoices.dispatch-single');
    Route::post('invoices/{invoice}/pay', [InvoiceController::class, 'markPaid'])->name('invoices.pay');

    // Sprint 3: Payment Slip Verification & Maintenance Tickets
    Route::get('payments', [PaymentController::class, 'index'])->name('payments.index');
    Route::post('payments/{payment}/approve', [PaymentController::class, 'approve'])->name('payments.approve');
    Route::post('payments/{payment}/reject', [PaymentController::class, 'reject'])->name('payments.reject');

    Route::get('bookings', [BookingController::class, 'index'])->name('bookings.index');
    Route::post('bookings/{booking}/approve', [BookingController::class, 'approve'])->name('bookings.approve');
    Route::post('bookings/{booking}/reject', [BookingController::class, 'reject'])->name('bookings.reject');

    Route::get('tickets', [MaintenanceTicketController::class, 'index'])->name('tickets.index');
    Route::put('tickets/{ticket}', [MaintenanceTicketController::class, 'update'])->name('tickets.update');

    // Operational Reports (Daily, Monthly & Yearly — PDF & Excel CSV)
    Route::get('reports/daily', [ReportController::class, 'daily'])->name('reports.daily');
    Route::get('reports/daily/pdf', [ReportController::class, 'exportDailyPdf'])->name('reports.daily.pdf');
    Route::get('reports/daily/csv', [ReportController::class, 'exportDailyCsv'])->name('reports.daily.csv');
    Route::post('reports/daily/telegram', [ReportController::class, 'sendDailyTelegram'])->name('reports.daily.telegram');
    Route::get('reports/monthly', [ReportController::class, 'monthly'])->name('reports.monthly');
    Route::get('reports/monthly/pdf', [ReportController::class, 'exportMonthlyPdf'])->name('reports.monthly.pdf');
    Route::get('reports/monthly/csv', [ReportController::class, 'exportMonthlyCsv'])->name('reports.monthly.csv');
    Route::get('reports/yearly', [ReportController::class, 'yearly'])->name('reports.yearly');
    Route::get('reports/yearly/pdf', [ReportController::class, 'exportYearlyPdf'])->name('reports.yearly.pdf');
    Route::get('reports/yearly/csv', [ReportController::class, 'exportYearlyCsv'])->name('reports.yearly.csv');

    // Profile & Self Change Password (Admin & Staff)
    Route::get('profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('profile', [ProfileController::class, 'updateProfile'])->name('profile.update');
    Route::put('profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    // User & Role Management (Admin Only)
    Route::middleware('role:admin')->group(function () {
        Route::resource('users', UserController::class)->except(['show', 'destroy']);
        Route::post('users/{user}/toggle-status', [UserController::class, 'toggleStatus'])->name('users.toggle-status');
    });
});

// =========================================================================
// Version 2: Mobile-First Tenant Web App (/portal) — Isolated `tenant` guard
// =========================================================================
Route::prefix('portal')->name('portal.')->group(function () {
    Route::get('login', [TenantAuthController::class, 'showLogin'])->name('login');
    Route::post('login', [TenantAuthController::class, 'login'])->name('login.store');
    Route::get('register', [TenantAuthController::class, 'showRegister'])->name('register');
    Route::post('register', [TenantAuthController::class, 'register'])->middleware('throttle:10,1')->name('register.store');
    Route::get('auto-login/{token}', [TenantAuthController::class, 'autoLogin'])->name('auto-login');

    Route::middleware('auth:tenant')->group(function () {
        Route::post('logout', [TenantAuthController::class, 'logout'])->name('logout');
        Route::get('/', [TenantPortalController::class, 'home'])->name('home');
        Route::get('rooms', [TenantPortalController::class, 'rooms'])->name('rooms');
        Route::get('bookings', [TenantPortalController::class, 'bookings'])->name('bookings');
        Route::post('bookings', [TenantPortalController::class, 'storeBooking'])->name('bookings.store');
        Route::post('bookings/{booking}/cancel', [TenantPortalController::class, 'cancelBooking'])->name('bookings.cancel');
        Route::get('invoices', [TenantPortalController::class, 'invoices'])->name('invoices');
        Route::get('invoices/{invoice}', [TenantPortalController::class, 'showInvoice'])->name('invoices.show');
        Route::get('invoices/{invoice}/pdf', [TenantPortalController::class, 'downloadInvoicePdf'])->name('invoices.pdf');
        Route::post('invoices/{invoice}/slip', [TenantPortalController::class, 'uploadSlip'])->name('invoices.slip');
        Route::get('contracts', [TenantPortalController::class, 'contracts'])->name('contracts');
        Route::get('tickets', [TenantPortalController::class, 'tickets'])->name('tickets');
        Route::post('tickets', [TenantPortalController::class, 'storeTicket'])->name('tickets.store');
        Route::get('profile', [TenantPortalController::class, 'profile'])->name('profile');
        Route::post('profile/id-card', [TenantPortalController::class, 'uploadIdCard'])->name('profile.id-card');
        Route::put('profile/password', [TenantPortalController::class, 'updatePassword'])->name('profile.password');
    });
});
