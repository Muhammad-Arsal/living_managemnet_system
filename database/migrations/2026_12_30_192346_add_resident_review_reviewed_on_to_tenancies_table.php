<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenancies', function (Blueprint $table) {
            $table->date('resident_review_reviewed_on')->nullable()->after('risk_assessment_reviewed_on');
        });

        DB::table('tenancies')->update([
            'resident_review_reviewed_on' => DB::raw('started_on'),
        ]);
    }

    public function down(): void
    {
        Schema::table('tenancies', function (Blueprint $table) {
            $table->dropColumn('resident_review_reviewed_on');
        });
    }
};
