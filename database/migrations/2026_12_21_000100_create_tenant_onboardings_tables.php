<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tenant_onboardings')) {
        Schema::create('tenant_onboardings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('tenancy_id')->nullable()->constrained('tenancies')->nullOnDelete();
            $table->foreignId('property_id')->nullable()->constrained('properties')->nullOnDelete();
            $table->foreignId('room_id')->nullable()->constrained('rooms')->nullOnDelete();
            $table->date('move_in_on')->nullable();
            $table->unsignedTinyInteger('visits_per_week')->default(0);
            $table->string('status', 32)->default('in_progress');
            $table->unsignedTinyInteger('current_step')->default(1);
            $table->unsignedTinyInteger('progress_percent')->default(0);
            $table->json('completed_steps')->nullable();
            $table->string('rh10_concerns', 8)->nullable();
            $table->string('rh6_no_benefit_month', 8)->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('last_saved_at')->nullable();
            $table->string('started_by_type')->nullable();
            $table->unsignedBigInteger('started_by_id')->nullable();
            $table->string('started_by_name')->nullable();
            $table->string('completed_by_type')->nullable();
            $table->unsignedBigInteger('completed_by_id')->nullable();
            $table->string('completed_by_name')->nullable();
            $table->string('last_saved_by_type')->nullable();
            $table->unsignedBigInteger('last_saved_by_id')->nullable();
            $table->string('last_saved_by_name')->nullable();
            $table->unsignedInteger('lock_version')->default(1);
            $table->timestamps();

            $table->unique(['tenant_id', 'tenancy_id']);
            $table->index(['tenant_id', 'status']);
            $table->index('tenancy_id');
            $table->index(['property_id', 'status']);
            $table->index(['room_id', 'status']);
        });
        }

        if (! Schema::hasTable('onboarding_document_submissions')) {
        Schema::create('onboarding_document_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_onboarding_id')->constrained('tenant_onboardings')->cascadeOnDelete();
            $table->string('document_code', 16);
            $table->string('template_key', 64);
            $table->string('template_version', 16)->default('1.0');
            $table->unsignedTinyInteger('step_number');
            $table->string('status', 32)->default('not_started');
            $table->string('applicability', 32)->default('required');
            $table->json('form_data')->nullable();
            $table->json('attachments')->nullable();
            $table->foreignId('document_id')->nullable()->constrained('documents')->nullOnDelete();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('last_saved_at')->nullable();
            $table->string('created_by_type')->nullable();
            $table->unsignedBigInteger('created_by_id')->nullable();
            $table->string('updated_by_type')->nullable();
            $table->unsignedBigInteger('updated_by_id')->nullable();
            $table->string('updated_by_name')->nullable();
            $table->timestamps();

            $table->unique(['tenant_onboarding_id', 'document_code'], 'onboarding_submissions_unique_code');
            $table->index(['tenant_onboarding_id', 'step_number'], 'onboarding_submissions_step_index');
            $table->index('document_id');
        });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('onboarding_document_submissions');
        Schema::dropIfExists('tenant_onboardings');
    }
};
