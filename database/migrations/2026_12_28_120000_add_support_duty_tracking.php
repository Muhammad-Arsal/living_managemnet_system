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
            $table->unsignedTinyInteger('housing_checks_per_week')->default(0)->after('visits_per_week');
            $table->foreignId('support_staff_id')->nullable()->after('housing_checks_per_week')->constrained('staff')->nullOnDelete();
            $table->date('support_plan_reviewed_on')->nullable()->after('support_staff_id');
            $table->date('risk_assessment_reviewed_on')->nullable()->after('support_plan_reviewed_on');
        });

        Schema::table('tenant_onboardings', function (Blueprint $table) {
            $table->unsignedTinyInteger('housing_checks_per_week')->default(0)->after('visits_per_week');
            $table->foreignId('support_staff_id')->nullable()->after('housing_checks_per_week')->constrained('staff')->nullOnDelete();
        });

        Schema::create('support_duty_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenancy_id')->constrained('tenancies')->cascadeOnDelete();
            $table->string('duty_type', 40);
            $table->date('completed_on');
            $table->date('week_start')->nullable();
            $table->foreignId('document_id')->nullable()->constrained('documents')->nullOnDelete();
            $table->nullableMorphs('recorded_by');
            $table->string('notes', 1000)->nullable();
            $table->timestamps();

            $table->index(['tenancy_id', 'duty_type', 'week_start']);
        });

        DB::table('tenancies')->update([
            'support_plan_reviewed_on' => DB::raw('started_on'),
            'risk_assessment_reviewed_on' => DB::raw('started_on'),
        ]);

        $visits = DB::table('support_session_visits')->orderBy('id')->get();
        foreach ($visits as $visit) {
            DB::table('support_duty_records')->insert([
                'tenancy_id' => $visit->tenancy_id,
                'duty_type' => 'support_session',
                'completed_on' => $visit->visited_on,
                'week_start' => $visit->week_start,
                'document_id' => null,
                'recorded_by_type' => $visit->recorded_by_type,
                'recorded_by_id' => $visit->recorded_by_id,
                'notes' => $visit->notes,
                'created_at' => $visit->created_at,
                'updated_at' => $visit->updated_at,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('support_duty_records');

        Schema::table('tenant_onboardings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('support_staff_id');
            $table->dropColumn('housing_checks_per_week');
        });

        Schema::table('tenancies', function (Blueprint $table) {
            $table->dropConstrainedForeignId('support_staff_id');
            $table->dropColumn([
                'housing_checks_per_week',
                'support_plan_reviewed_on',
                'risk_assessment_reviewed_on',
            ]);
        });
    }
};
