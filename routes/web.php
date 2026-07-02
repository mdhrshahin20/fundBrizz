<?php

use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\BillingOverviewController;
use App\Http\Controllers\Admin\PlanController;
use App\Http\Controllers\Admin\TenantController;
use App\Http\Controllers\Central\WorkspaceRegistrationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web routes
|--------------------------------------------------------------------------
|
| These routes are NOT domain-constrained. Central (marketing / platform) and
| tenant behaviour is decided by the tenancy context that the global
| InitializeTenancyBySubdomain middleware establishes per request. Keeping the
| routes relative means Wayfinder generates same-origin URLs that work behind
| any host or port. Tenant-only paths (members, billing, …) live in
| routes/tenant.php, protected by PreventAccessFromCentralDomains.
|
*/

// Root + dashboard are shared entry points (see the controllers).
Route::get('/', HomeController::class)->name('home');
Route::get('/dashboard', DashboardController::class)
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

// Workspace sign-up (central). Guests only.
Route::middleware('guest')->group(function () {
    Route::get('register', [WorkspaceRegistrationController::class, 'create'])->name('register');
    Route::post('register', [WorkspaceRegistrationController::class, 'store'])->name('register.store');
});

// Platform super-admin panel (central users flagged is_super_admin).
Route::middleware(['auth', 'super-admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');

    Route::get('/tenants', [TenantController::class, 'index'])->name('tenants.index');
    Route::get('/tenants/{tenant}', [TenantController::class, 'show'])->name('tenants.show');
    Route::post('/tenants/{tenant}/suspend', [TenantController::class, 'suspend'])->name('tenants.suspend');
    Route::post('/tenants/{tenant}/unsuspend', [TenantController::class, 'unsuspend'])->name('tenants.unsuspend');
    Route::get('/tenants/{tenant}/login-as', [TenantController::class, 'loginAs'])->name('tenants.login-as');
    Route::delete('/tenants/{tenant}', [TenantController::class, 'destroy'])->name('tenants.destroy');

    // Dynamic subscription plans (pricing + entitlements).
    Route::get('/plans', [PlanController::class, 'index'])->name('plans.index');
    Route::get('/plans/create', [PlanController::class, 'create'])->name('plans.create');
    Route::post('/plans', [PlanController::class, 'store'])->name('plans.store');
    Route::get('/plans/{plan}/edit', [PlanController::class, 'edit'])->name('plans.edit');
    Route::put('/plans/{plan}', [PlanController::class, 'update'])->name('plans.update');
    Route::post('/plans/{plan}/toggle', [PlanController::class, 'toggle'])->name('plans.toggle');
    Route::delete('/plans/{plan}', [PlanController::class, 'destroy'])->name('plans.destroy');

    // Read-only platform billing overview.
    Route::get('/billing', [BillingOverviewController::class, 'index'])->name('billing.index');
});

require __DIR__.'/settings.php';
