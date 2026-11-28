<?php

use Illuminate\Support\Facades\Route;

Route::prefix('staff')->name('staff.')->middleware('auth:staff')->group(function () {
    Route::match(['get', 'post', 'put', 'patch', 'delete'], 'settings/{path?}', function () {
        abort(403);
    })->where('path', '.*')->name('settings.denied');
});
