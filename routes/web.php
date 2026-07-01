<?php

use App\Http\Controllers\Admin\AdminDashboardController;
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
    Route::post('/tenants/{tenant}/suspend', [TenantController::class, 'suspend'])->name('tenants.suspend');
    Route::post('/tenants/{tenant}/unsuspend', [TenantController::class, 'unsuspend'])->name('tenants.unsuspend');
    Route::get('/tenants/{tenant}/login-as', [TenantController::class, 'loginAs'])->name('tenants.login-as');
    Route::delete('/tenants/{tenant}', [TenantController::class, 'destroy'])->name('tenants.destroy');
});

require __DIR__.'/settings.php';
