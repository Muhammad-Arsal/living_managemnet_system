<?php

use App\Http\Controllers\Backend\Council\TenantController;
use Illuminate\Support\Facades\Route;

Route::prefix('council')->name('council.')->middleware('auth:council')->group(function () {
    Route::get('tenants/{tenant}/onboarding', [TenantController::class, 'onboarding'])
        ->name('tenants.onboarding.show');
});
