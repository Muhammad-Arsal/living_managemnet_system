<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenancies', function (Blueprint $table) {
            $table->unsignedTinyInteger('visits_per_week')->default(0)->after('ended_on');
            $table->date('support_visit_reminder_week')->nullable()->after('visits_per_week');
        });

        Schema::create('support_session_visits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenancy_id')->constrained('tenancies')->cascadeOnDelete();
            $table->date('visited_on');
            $table->date('week_start');
            $table->nullableMorphs('recorded_by');
            $table->string('notes', 1000)->nullable();
            $table->timestamps();

            $table->index(['tenancy_id', 'week_start']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('support_session_visits');

        Schema::table('tenancies', function (Blueprint $table) {
            $table->dropColumn(['visits_per_week', 'support_visit_reminder_week']);
        });
    }
};
