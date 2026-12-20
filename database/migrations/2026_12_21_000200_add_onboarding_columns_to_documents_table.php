<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            if (! Schema::hasColumn('documents', 'template_key')) {
                $table->string('template_key', 64)->nullable()->after('category');
                $table->index('template_key');
            }
            if (! Schema::hasColumn('documents', 'reference_code')) {
                $table->string('reference_code', 16)->nullable()->after('template_key');
            }
            if (! Schema::hasColumn('documents', 'onboarding_submission_id')) {
                $table->unsignedBigInteger('onboarding_submission_id')->nullable()->after('reference_code');
                $table->index('onboarding_submission_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->dropIndex(['onboarding_submission_id']);
            $table->dropIndex(['template_key']);
            $table->dropColumn(['template_key', 'reference_code', 'onboarding_submission_id']);
        });
    }
};
