<?php

use App\Http\Controllers\Backend\Admin\ReferralOrganisationController;
use App\Http\Controllers\Backend\Admin\ReferralPersonController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->name('admin.')->middleware('auth:admin')->group(function () {
    Route::get('referrals/organisations', [ReferralOrganisationController::class, 'index'])->name('referrals.organisations.index');
    Route::get('referrals/organisations/create', [ReferralOrganisationController::class, 'create'])->name('referrals.organisations.create');
    Route::post('referrals/organisations', [ReferralOrganisationController::class, 'store'])->name('referrals.organisations.store');
    Route::get('referrals/organisations/{referralOrganisation}', [ReferralOrganisationController::class, 'show'])->name('referrals.organisations.show');
    Route::get('referrals/organisations/{referralOrganisation}/edit', [ReferralOrganisationController::class, 'edit'])->name('referrals.organisations.edit');
    Route::match(['put', 'patch'], 'referrals/organisations/{referralOrganisation}', [ReferralOrganisationController::class, 'update'])->name('referrals.organisations.update');
    Route::delete('referrals/organisations/{referralOrganisation}', [ReferralOrganisationController::class, 'destroy'])->name('referrals.organisations.destroy');
    Route::post('referrals/organisations/{referralOrganisation}/notes', [ReferralOrganisationController::class, 'storeNote'])->name('referrals.organisations.notes.store');
    Route::delete('referrals/organisations/{referralOrganisation}/notes/{referralOrganisationNote}', [ReferralOrganisationController::class, 'destroyNote'])->name('referrals.organisations.notes.destroy');

    Route::get('referrals/people', [ReferralPersonController::class, 'index'])->name('referrals.people.index');
    Route::get('referrals/people/create', [ReferralPersonController::class, 'create'])->name('referrals.people.create');
    Route::post('referrals/people', [ReferralPersonController::class, 'store'])->name('referrals.people.store');
    Route::get('referrals/people/{referralPerson}', [ReferralPersonController::class, 'show'])->name('referrals.people.show');
    Route::get('referrals/people/{referralPerson}/edit', [ReferralPersonController::class, 'edit'])->name('referrals.people.edit');
    Route::match(['put', 'patch'], 'referrals/people/{referralPerson}', [ReferralPersonController::class, 'update'])->name('referrals.people.update');
    Route::delete('referrals/people/{referralPerson}', [ReferralPersonController::class, 'destroy'])->name('referrals.people.destroy');
});
