<?php

use App\Http\Controllers\Backend\Staff\SupportVisitController;
use Illuminate\Support\Facades\Route;

Route::prefix('staff')->name('staff.')->middleware('auth:staff')->group(function () {
    Route::get('support-visits', [SupportVisitController::class, 'index'])->name('support-visits.index');
    Route::get('support-visits/mine', [SupportVisitController::class, 'mine'])->name('support-visits.mine');
    Route::get('support-visits/company', [SupportVisitController::class, 'company'])->name('support-visits.company');
    Route::get('support-visits/company/unassigned', [SupportVisitController::class, 'unassigned'])->name('support-visits.unassigned');
    Route::get('support-visits/company/{staff}', [SupportVisitController::class, 'worker'])->name('support-visits.worker');
    Route::get('tenancies/{tenancy}/support-work/{duty}', [SupportVisitController::class, 'completeForm'])->name('support-visits.complete');
    Route::post('tenancies/{tenancy}/support-work/{duty}', [SupportVisitController::class, 'complete'])->name('support-visits.complete.store');
    Route::put('tenancies/{tenancy}/visits-per-week', [SupportVisitController::class, 'updateFrequency'])->name('support-visits.frequency');
});
