<?php

use App\Http\Controllers\Backend\Admin\PropertyController;
use App\Http\Controllers\Backend\Admin\RoomController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->name('admin.')->middleware('auth:admin')->group(function () {
    Route::post('properties/{property}/tenancies', [PropertyController::class, 'storeTenancy'])
        ->name('properties.tenancies.store');
    Route::put('properties/{property}/tenancies/current', [PropertyController::class, 'endTenancy'])
        ->name('properties.tenancies.end');

    Route::post('properties/{property}/rooms', [RoomController::class, 'store'])
        ->name('properties.rooms.store');
    Route::put('properties/{property}/rooms/{room}', [RoomController::class, 'update'])
        ->name('properties.rooms.update');
    Route::delete('properties/{property}/rooms/{room}', [RoomController::class, 'destroy'])
        ->name('properties.rooms.destroy');
    Route::post('properties/{property}/rooms/{room}/tenancies', [RoomController::class, 'storeTenancy'])
        ->name('properties.rooms.tenancies.store');
    Route::put('properties/{property}/rooms/{room}/tenancies/current', [RoomController::class, 'endTenancy'])
        ->name('properties.rooms.tenancies.end');

    Route::delete('properties/{property}/images/{property_image}', [PropertyController::class, 'destroyImage'])
        ->name('properties.images.destroy');
    Route::post('properties/{property}/images', [PropertyController::class, 'storeImages'])
        ->name('properties.images.store');
    Route::post('properties/{property}/documents', [PropertyController::class, 'storeDocuments'])
        ->name('properties.documents.store');
    Route::get('properties/{property}/documents/{document}/view', [PropertyController::class, 'viewDocument'])
        ->name('properties.documents.view');
    Route::get('properties/{property}/documents/{document}/download', [PropertyController::class, 'downloadDocument'])
        ->name('properties.documents.download');
    Route::put('properties/{property}/documents/{document}', [PropertyController::class, 'updateDocument'])
        ->name('properties.documents.update');
    Route::delete('properties/{property}/documents/{document}', [PropertyController::class, 'destroyDocument'])
        ->name('properties.documents.destroy');

    Route::get('properties/drafts/{token}/{type}/{id}', [PropertyController::class, 'showDraftFile'])
        ->whereUuid('token')
        ->whereIn('type', ['images', 'documents'])
        ->whereUuid('id')
        ->name('properties.drafts.show');

    Route::resource('properties', PropertyController::class)->except(['show']);
});

