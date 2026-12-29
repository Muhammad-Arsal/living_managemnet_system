<?php

use App\Http\Controllers\Backend\Staff\TenantController;
use App\Http\Controllers\Backend\Staff\TenantDocumentGenerationController;
use App\Http\Controllers\Backend\Staff\TenantSignatureController;
use Illuminate\Support\Facades\Route;

Route::prefix('staff')->name('staff.')->middleware('auth:staff')->group(function () {
    Route::post('tenants/{tenant}/tenancies', [TenantController::class, 'storeTenancy'])
        ->name('tenants.tenancies.store');
    Route::put('tenants/{tenant}/tenancies/current', [TenantController::class, 'endTenancy'])
        ->name('tenants.tenancies.end');

    Route::post('tenants/{tenant}/signature', [TenantSignatureController::class, 'store'])
        ->name('tenants.signature.store');
    Route::put('tenants/{tenant}/signature', [TenantSignatureController::class, 'update'])
        ->name('tenants.signature.update');

    Route::get('tenants/{tenant}/documents/generate', [TenantDocumentGenerationController::class, 'create'])
        ->name('tenants.documents.generate');
    Route::post('tenants/{tenant}/documents/generate/preview', [TenantDocumentGenerationController::class, 'preview'])
        ->name('tenants.documents.generate.preview');
    Route::post('tenants/{tenant}/documents/generate', [TenantDocumentGenerationController::class, 'store'])
        ->name('tenants.documents.generate.store');

    Route::post('tenants/{tenant}/documents', [TenantController::class, 'storeDocuments'])
        ->name('tenants.documents.store');
    Route::get('tenants/{tenant}/documents/{document}/view', [TenantController::class, 'viewDocument'])
        ->name('tenants.documents.view');
    Route::get('tenants/{tenant}/documents/{document}/download', [TenantController::class, 'downloadDocument'])
        ->name('tenants.documents.download');
    Route::put('tenants/{tenant}/documents/{document}', [TenantController::class, 'updateDocument'])
        ->name('tenants.documents.update');
    Route::delete('tenants/{tenant}/documents/{document}', [TenantController::class, 'destroyDocument'])
        ->name('tenants.documents.destroy');

    Route::resource('tenants', TenantController::class);
});

