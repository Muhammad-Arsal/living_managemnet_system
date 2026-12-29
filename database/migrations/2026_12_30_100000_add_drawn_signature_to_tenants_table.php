<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->string('drawn_signature_path')->nullable()->after('signature_path');
            $table->string('signature_source', 20)->nullable()->after('drawn_signature_path');
        });
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropColumn(['drawn_signature_path', 'signature_source']);
        });
    }
};
