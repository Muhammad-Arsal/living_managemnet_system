<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['admin_profiles', 'staff_profiles'] as $table) {
            Schema::table($table, function (Blueprint $table) {
                // PNG data URL written on screen. Kept in the row so it is never publicly reachable.
                $table->mediumText('signature')->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach (['admin_profiles', 'staff_profiles'] as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->dropColumn('signature');
            });
        }
    }
};
