<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->string('maintenance_responsibility', 32)->default('us')->after('country');
        });

        Schema::table('documents', function (Blueprint $table) {
            $table->string('category', 32)->nullable()->after('size');
        });

        Schema::create('maintenance_jobs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->constrained('properties')->cascadeOnDelete();
            $table->string('reference', 16)->unique();
            $table->string('type', 32);
            $table->string('priority', 16);
            $table->text('description');
            $table->foreignId('reported_by_tenant_id')->nullable()->constrained('tenants')->nullOnDelete();
            $table->dateTime('reported_at');
            $table->text('office_notes')->nullable();
            $table->date('job_on')->nullable();
            $table->string('contractor', 150)->nullable();
            $table->boolean('supplier_instructed')->default(false);
            $table->decimal('estimated_cost', 10, 2)->nullable();
            $table->boolean('landlord_approved')->default(false);
            $table->text('access_details')->nullable();
            $table->nullableMorphs('assignee');
            $table->date('follow_up_on')->nullable();
            $table->dateTime('completed_at')->nullable();
            $table->nullableMorphs('creator');
            $table->timestamps();

            $table->index(['property_id', 'completed_at']);
            $table->index('reported_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('maintenance_jobs');

        Schema::table('documents', function (Blueprint $table) {
            $table->dropColumn('category');
        });

        Schema::table('properties', function (Blueprint $table) {
            $table->dropColumn('maintenance_responsibility');
        });
    }
};
