<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'frontend::home')->name('home');

/*
|--------------------------------------------------------------------------
| Backend — Admin
|--------------------------------------------------------------------------
*/
require __DIR__.'/backend/admin/auth.php';
require __DIR__.'/backend/admin/dashboard.php';
require __DIR__.'/backend/admin/profile.php';
require __DIR__.'/backend/admin/staff.php';
require __DIR__.'/backend/admin/council.php';
require __DIR__.'/backend/admin/settings.php';
require __DIR__.'/backend/admin/ticket-settings.php';
require __DIR__.'/backend/admin/audit-logs.php';
require __DIR__.'/backend/admin/tickets.php';
require __DIR__.'/backend/admin/tenants.php';
require __DIR__.'/backend/admin/tenant-onboarding.php';
require __DIR__.'/backend/admin/properties.php';
require __DIR__.'/backend/admin/property-types.php';
require __DIR__.'/backend/admin/event-types.php';
require __DIR__.'/backend/admin/diary.php';
require __DIR__.'/backend/admin/referrals.php';
require __DIR__.'/backend/admin/maintenance.php';
require __DIR__.'/backend/admin/support-visits.php';

/*
|--------------------------------------------------------------------------
| Backend — Staff
|--------------------------------------------------------------------------
*/
require __DIR__.'/backend/staff/auth.php';
require __DIR__.'/backend/staff/dashboard.php';
require __DIR__.'/backend/staff/profile.php';
require __DIR__.'/backend/staff/staff.php';
require __DIR__.'/backend/staff/council.php';
require __DIR__.'/backend/staff/tenants.php';
require __DIR__.'/backend/staff/tenant-onboarding.php';
require __DIR__.'/backend/staff/properties.php';
require __DIR__.'/backend/staff/tickets.php';
require __DIR__.'/backend/staff/diary.php';
require __DIR__.'/backend/staff/referrals.php';
require __DIR__.'/backend/staff/maintenance.php';
require __DIR__.'/backend/staff/support-visits.php';
require __DIR__.'/backend/staff/settings.php';

/*
|--------------------------------------------------------------------------
| Backend — Council
|--------------------------------------------------------------------------
*/
require __DIR__.'/backend/council/auth.php';
require __DIR__.'/backend/council/dashboard.php';
require __DIR__.'/backend/council/tenants.php';
require __DIR__.'/backend/council/onboarding.php';
require __DIR__.'/backend/council/profile.php';
require __DIR__.'/backend/council/tickets.php';
