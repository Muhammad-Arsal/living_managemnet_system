<?php

use App\Http\Controllers\Backend\Staff\TenantOnboardingController;
use Illuminate\Support\Facades\Route;

Route::prefix('staff')->name('staff.')->middleware('auth:staff')->group(function () {
    Route::post('tenants/{tenant}/onboarding/start', [TenantOnboardingController::class, 'start'])
        ->name('tenants.onboarding.start');
    Route::get('tenants/{tenant}/onboarding', [TenantOnboardingController::class, 'show'])
        ->name('tenants.onboarding.show');
    Route::post('tenants/{tenant}/onboarding/steps/{step}', [TenantOnboardingController::class, 'save'])
        ->whereNumber('step')
        ->name('tenants.onboarding.save');
    Route::get('tenants/{tenant}/onboarding/complete', [TenantOnboardingController::class, 'complete'])
        ->name('tenants.onboarding.complete');
    Route::get('tenants/{tenant}/onboarding/guidance/rh8', [TenantOnboardingController::class, 'guidance'])
        ->name('tenants.onboarding.guidance');
    Route::get('tenants/{tenant}/onboarding/attachments/{code}/{item}', [TenantOnboardingController::class, 'viewAttachment'])
        ->name('tenants.onboarding.attachments.view');
    Route::get('tenants/{tenant}/onboarding/attachments/{code}/{item}/download', [TenantOnboardingController::class, 'downloadAttachment'])
        ->name('tenants.onboarding.attachments.download');
    Route::get('tenants/{tenant}/documents/{document}/edit', [TenantOnboardingController::class, 'editDocument'])
        ->name('tenants.documents.edit');
    Route::put('tenants/{tenant}/documents/{document}/generated', [TenantOnboardingController::class, 'updateDocument'])
        ->name('tenants.documents.generated.update');
});
