<?php

use App\Http\Controllers\Backend\Staff\DiaryController;
use Illuminate\Support\Facades\Route;

Route::prefix('staff')->name('staff.')->middleware('auth:staff')->group(function () {
    Route::get('diary', [DiaryController::class, 'index'])->name('diary.index');
    Route::get('diary/events', [DiaryController::class, 'events'])->name('diary.events');
    Route::post('diary', [DiaryController::class, 'store'])->name('diary.store');
    Route::get('diary/{diaryEntry}', [DiaryController::class, 'show'])->name('diary.show');
    Route::match(['put', 'patch'], 'diary/{diaryEntry}', [DiaryController::class, 'update'])->name('diary.update');
    Route::delete('diary/{diaryEntry}', [DiaryController::class, 'destroy'])->name('diary.destroy');
});
