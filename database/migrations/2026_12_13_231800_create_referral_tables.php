<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('referral_organisations', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150)->unique();
            $table->string('status', 32);
            $table->string('client_base', 500)->nullable();
            $table->timestamps();

            $table->index('status');
        });

        Schema::create('referral_organisation_contacts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('referral_organisation_id')->constrained('referral_organisations')->cascadeOnDelete();
            $table->string('name', 120)->nullable();
            $table->string('phone', 50)->nullable();
            $table->string('email')->nullable();
            $table->timestamps();
        });

        Schema::create('referral_organisation_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('referral_organisation_id')->constrained('referral_organisations')->cascadeOnDelete();
            $table->text('body');
            $table->nullableMorphs('author');
            $table->timestamps();
        });

        Schema::create('referral_people', function (Blueprint $table) {
            $table->id();
            $table->foreignId('referral_organisation_id')->nullable()->constrained('referral_organisations')->nullOnDelete();
            $table->string('name', 150);
            $table->string('phone', 50)->nullable();
            $table->string('email')->nullable();
            $table->string('current_address')->nullable();
            $table->text('situation')->nullable();
            $table->date('move_in_by')->nullable();
            $table->string('accommodation', 16);
            $table->string('gender', 16);
            $table->timestamps();

            $table->index(['gender', 'accommodation']);
            $table->index('move_in_by');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('referral_people');
        Schema::dropIfExists('referral_organisation_notes');
        Schema::dropIfExists('referral_organisation_contacts');
        Schema::dropIfExists('referral_organisations');
    }
};
