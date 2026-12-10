<?php

use App\Http\Controllers\AgriculturalInputController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\CroppingCycleController;
use App\Http\Controllers\CultivationActivityController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FarmController;
use App\Http\Controllers\FarmerController;
use App\Http\Controllers\FarmPlotController;
use App\Http\Controllers\ForecastController;
use App\Http\Controllers\HarvestRecordController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\ProductionExpenseController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::post('/locale', [LocaleController::class, 'update'])->name('locale.update');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');

    Route::get('/forgot-password', [PasswordResetController::class, 'showForgotForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink'])->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->name('password.update');
});

Route::middleware(['auth', 'active'])->group(function (): void {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    // Module 2: Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Module 3: Farmer Management
    Route::resource('farmers', FarmerController::class);

    // Module 4: Farm and Plot Management
    Route::resource('farms', FarmController::class);
    Route::resource('farm-plots', FarmPlotController::class);

    // Module 5: Cropping Cycle Management
    Route::resource('cropping-cycles', CroppingCycleController::class);

    // Module 6: Cultivation Activity Monitoring
    Route::resource('cultivation-activities', CultivationActivityController::class);

    // Module 7: Agricultural Input Monitoring
    Route::resource('agricultural-inputs', AgriculturalInputController::class);

    // Module 8: Production Expense Monitoring
    Route::resource('production-expenses', ProductionExpenseController::class);

    // Module 9: Harvest Monitoring
    Route::resource('harvest-records', HarvestRecordController::class);

    // Module 10: Reports & Record Retrieval
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/print', [ReportController::class, 'print'])->name('reports.print');
    Route::get('/reports/export/csv', [ReportController::class, 'exportCsv'])->name('reports.csv');

    // Module 11: SARIMA Forecasting & AI Insights
    Route::get('/forecasts', [ForecastController::class, 'index'])->name('forecasts.index');
    Route::post('/forecasts', [ForecastController::class, 'store'])->name('forecasts.store');
    Route::get('/forecasts/{forecastRun}', [ForecastController::class, 'show'])->name('forecasts.show');
    Route::get('/forecasts/{forecastRun}/print', [ForecastController::class, 'print'])->name('forecasts.print');
    Route::get('/forecasts/{forecastRun}/export/csv', [ForecastController::class, 'exportCsv'])->name('forecasts.csv');
    Route::post('/forecasts/{forecastRun}/regenerate-ai', [ForecastController::class, 'regenerateAi'])
        ->middleware('throttle:20,1')
        ->name('forecasts.regenerate-ai');
    Route::post('/forecasts/{forecastRun}/ask-ai', [ForecastController::class, 'askAi'])
        ->middleware('throttle:25,1')
        ->name('forecasts.ask-ai');
    Route::delete('/forecasts/{forecastRun}/ask-ai', [ForecastController::class, 'clearAiMessages'])
        ->name('forecasts.clear-ai');
    Route::delete('/forecasts/{forecastRun}', [ForecastController::class, 'destroy'])->name('forecasts.destroy');

    // Module 1: User Profile Management
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    // Module 1: User Management & Audit Logs (Administrator Only)
    Route::middleware('admin')->group(function (): void {
        Route::patch('/users/{user}/toggle-status', [UserController::class, 'toggleStatus'])->name('users.toggle-status');
        Route::resource('users', UserController::class);

        Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
        Route::get('/audit-logs/{auditLog}', [AuditLogController::class, 'show'])->name('audit-logs.show');
    });
});
