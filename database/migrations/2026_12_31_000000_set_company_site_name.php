<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Replace the placeholder site name, which the RH forms print as the provider.
     * A name an admin has already chosen is left alone.
     */
    public function up(): void
    {
        DB::table('site_settings')
            ->where('key', 'site_name')
            ->where(function ($query) {
                $query->whereNull('value')->orWhereIn('value', ['', 'Living Management System']);
            })
            ->update(['value' => 'Future With Rneyz Housing CIC', 'updated_at' => now()]);
    }

    public function down(): void
    {
        // The placeholder name is not worth restoring.
    }
};
