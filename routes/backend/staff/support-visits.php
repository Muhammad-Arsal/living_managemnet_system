<?php

use App\Http\Controllers\Backend\Staff\SupportVisitController;
use Illuminate\Support\Facades\Route;

Route::prefix('staff')->name('staff.')->middleware('auth:staff')->group(function () {
    Route::get('support-visits', [SupportVisitController::class, 'index'])->name('support-visits.index');
    Route::post('tenancies/{tenancy}/support-visits', [SupportVisitController::class, 'store'])->name('support-visits.store');
    Route::put('tenancies/{tenancy}/visits-per-week', [SupportVisitController::class, 'updateFrequency'])->name('support-visits.frequency');
});
