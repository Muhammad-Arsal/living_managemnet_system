<?php

use App\Http\Controllers\Backend\Council\TenantController;
use Illuminate\Support\Facades\Route;

Route::prefix('council')->name('council.')->middleware('auth:council')->group(function () {
    Route::get('tenants', [TenantController::class, 'index'])->name('tenants.index');
    Route::get('tenants/{tenant}/documents/{document}', [TenantController::class, 'viewDocument'])
        ->name('tenants.documents.view');
    Route::get('tenants/{tenant}/documents/{document}/download', [TenantController::class, 'downloadDocument'])
        ->name('tenants.documents.download');
    Route::get('tenants/{tenant}', [TenantController::class, 'show'])
        ->name('tenants.show');
});
