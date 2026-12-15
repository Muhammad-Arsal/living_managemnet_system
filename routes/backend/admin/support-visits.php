<?php

use App\Http\Controllers\Backend\Admin\SupportVisitController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->name('admin.')->middleware('auth:admin')->group(function () {
    Route::get('support-visits', [SupportVisitController::class, 'index'])->name('support-visits.index');
    Route::post('tenancies/{tenancy}/support-visits', [SupportVisitController::class, 'store'])->name('support-visits.store');
    Route::put('tenancies/{tenancy}/visits-per-week', [SupportVisitController::class, 'updateFrequency'])->name('support-visits.frequency');
});
