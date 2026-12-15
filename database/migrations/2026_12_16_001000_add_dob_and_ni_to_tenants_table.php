<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->date('date_of_birth')->nullable()->after('email');
            $table->string('national_insurance_number', 15)->nullable()->after('date_of_birth');
        });
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropColumn(['date_of_birth', 'national_insurance_number']);
        });
    }
};
