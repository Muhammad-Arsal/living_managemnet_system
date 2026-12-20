<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('onboarding_document_submissions')) {
            return;
        }

        $indexes = collect(Schema::getIndexes('onboarding_document_submissions'))
            ->pluck('name')
            ->all();

        Schema::table('onboarding_document_submissions', function (Blueprint $table) use ($indexes) {
            if (! in_array('onboarding_submissions_step_index', $indexes, true)) {
                $table->index(['tenant_onboarding_id', 'step_number'], 'onboarding_submissions_step_index');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('onboarding_document_submissions')) {
            return;
        }

        $indexes = collect(Schema::getIndexes('onboarding_document_submissions'))
            ->pluck('name')
            ->all();

        Schema::table('onboarding_document_submissions', function (Blueprint $table) use ($indexes) {
            if (in_array('onboarding_submissions_step_index', $indexes, true)) {
                $table->dropIndex('onboarding_submissions_step_index');
            }
        });
    }
};
