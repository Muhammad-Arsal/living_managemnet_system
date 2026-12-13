<?php

use App\Http\Controllers\Backend\Admin\MaintenanceJobController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->name('admin.')->middleware('auth:admin')->group(function () {
    Route::get('maintenance', [MaintenanceJobController::class, 'index'])->name('maintenance.index');
    Route::get('maintenance/create', [MaintenanceJobController::class, 'start'])->name('maintenance.start');
    Route::post('maintenance', [MaintenanceJobController::class, 'record'])->name('maintenance.record');

    Route::get('properties/{property}/maintenance/create', [MaintenanceJobController::class, 'create'])->name('maintenance.create');
    Route::post('properties/{property}/maintenance', [MaintenanceJobController::class, 'store'])->name('maintenance.store');
    Route::get('properties/{property}/maintenance/{maintenanceJob}', [MaintenanceJobController::class, 'show'])->name('maintenance.show');
    Route::get('properties/{property}/maintenance/{maintenanceJob}/edit', [MaintenanceJobController::class, 'edit'])->name('maintenance.edit');
    Route::match(['put', 'patch'], 'properties/{property}/maintenance/{maintenanceJob}', [MaintenanceJobController::class, 'update'])->name('maintenance.update');
    Route::delete('properties/{property}/maintenance/{maintenanceJob}', [MaintenanceJobController::class, 'destroy'])->name('maintenance.destroy');

    Route::get('properties/{property}/maintenance/{maintenanceJob}/documents/{document}/download', [MaintenanceJobController::class, 'downloadDocument'])->name('maintenance.documents.download');
    Route::get('properties/{property}/maintenance/{maintenanceJob}/documents/{document}', [MaintenanceJobController::class, 'inlineDocument'])->name('maintenance.documents.inline');
    Route::delete('properties/{property}/maintenance/{maintenanceJob}/documents/{document}', [MaintenanceJobController::class, 'destroyDocument'])->name('maintenance.documents.destroy');
});
