<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('collection_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('barangay_id')->constrained('barangays')->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title', 120);
            $table->json('waste_types');
            $table->json('days_of_week');
            $table->time('start_time');
            $table->time('end_time');
            $table->date('effective_from');
            $table->date('effective_until')->nullable();
            $table->string('route_name', 120)->nullable();
            $table->text('route_description')->nullable();
            $table->json('route_points')->nullable();
            $table->json('accepted_items')->nullable();
            $table->json('rejected_items')->nullable();
            $table->text('setout_instructions')->nullable();
            $table->string('contact_name', 120)->nullable();
            $table->string('contact_phone', 40)->nullable();
            $table->string('color_key', 30)->default('general');
            $table->enum('status', ['published', 'paused', 'archived'])->default('published');
            $table->timestamps();
            $table->index(['barangay_id', 'status', 'effective_from']);
        });

        Schema::create('collection_schedule_exceptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('collection_schedule_id')->constrained('collection_schedules')->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->date('exception_date');
            $table->enum('type', ['cancelled', 'rescheduled']);
            $table->date('replacement_date')->nullable();
            $table->string('reason', 180);
            $table->text('public_note')->nullable();
            $table->timestamps();
            $table->unique(['collection_schedule_id', 'exception_date'], 'collection_schedule_exception_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('collection_schedule_exceptions');
        Schema::dropIfExists('collection_schedules');
    }
};
