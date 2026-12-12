<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('diary_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_type_id')->constrained('event_types')->restrictOnDelete();
            $table->morphs('creator');
            $table->dateTime('start_at');
            $table->dateTime('end_at');
            $table->text('note')->nullable();
            $table->boolean('is_private')->default(false);
            $table->string('notification', 32)->nullable();
            $table->boolean('is_recurring')->default(false);
            $table->string('recurrence_frequency', 16)->nullable();
            $table->date('repeat_until')->nullable();
            $table->uuid('series_uuid')->nullable();
            $table->boolean('is_exception')->default(false);
            $table->timestamps();

            $table->index(['start_at', 'end_at']);
            $table->index('series_uuid');
            $table->index(['is_private', 'start_at']);
        });

        Schema::create('diary_entry_admin', function (Blueprint $table) {
            $table->id();
            $table->foreignId('diary_entry_id')->constrained('diary_entries')->cascadeOnDelete();
            $table->foreignId('admin_id')->constrained('admins')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['diary_entry_id', 'admin_id']);
        });

        Schema::create('diary_entry_staff', function (Blueprint $table) {
            $table->id();
            $table->foreignId('diary_entry_id')->constrained('diary_entries')->cascadeOnDelete();
            $table->foreignId('staff_id')->constrained('staff')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['diary_entry_id', 'staff_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('diary_entry_staff');
        Schema::dropIfExists('diary_entry_admin');
        Schema::dropIfExists('diary_entries');
    }
};
