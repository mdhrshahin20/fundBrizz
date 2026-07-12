<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\CampaignController;
use App\Http\Controllers\Api\V1\DonationController;
use App\Http\Controllers\Api\V1\DonorController;
use App\Models\TenantApiKey;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Tenant REST API (v1)
|--------------------------------------------------------------------------
|
| Served on tenant hosts under /api/v1. Tenancy is initialised first (see
| bootstrap/app.php), then `api.key` authenticates a per-tenant API key and
| `api.scope` enforces the key's granted scopes. Stateless — no session/CSRF.
|
*/

Route::prefix('v1')->middleware('api.key')->group(function (): void {
    // Identity of the authenticating key (any valid key).
    Route::get('/me', function (Request $request): JsonResponse {
        $key = $request->attributes->get('api_key');
        abort_unless($key instanceof TenantApiKey, 401);

        return response()->json([
            'name' => $key->name,
            'scopes' => $key->scopes,
            'last_used_at' => $key->last_used_at?->toIso8601String(),
        ]);
    })->name('api.v1.me');

    // Campaigns (read).
    Route::get('/campaigns', [CampaignController::class, 'index'])
        ->middleware('api.scope:campaigns:read')->name('api.v1.campaigns.index');
    Route::get('/campaigns/{campaign:slug}', [CampaignController::class, 'show'])
        ->middleware('api.scope:campaigns:read')->name('api.v1.campaigns.show');

    // Donors (read + create).
    Route::get('/donors', [DonorController::class, 'index'])
        ->middleware('api.scope:donors:read')->name('api.v1.donors.index');
    Route::post('/donors', [DonorController::class, 'store'])
        ->middleware('api.scope:donors:write')->name('api.v1.donors.store');
    Route::get('/donors/{donor}', [DonorController::class, 'show'])
        ->middleware('api.scope:donors:read')->name('api.v1.donors.show');

    // Donations (read + create).
    Route::get('/donations', [DonationController::class, 'index'])
        ->middleware('api.scope:donations:read')->name('api.v1.donations.index');
    Route::post('/donations', [DonationController::class, 'store'])
        ->middleware('api.scope:donations:write')->name('api.v1.donations.store');
    Route::get('/donations/{donation}', [DonationController::class, 'show'])
        ->middleware('api.scope:donations:read')->name('api.v1.donations.show');
});
