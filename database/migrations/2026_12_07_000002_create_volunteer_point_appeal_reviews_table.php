<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('volunteer_point_appeal_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('volunteer_violation_id')->constrained('volunteer_violations')->restrictOnDelete();
            $table->foreignId('support_ticket_id')->nullable()->constrained('support_tickets')->nullOnDelete();
            $table->foreignId('reviewer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('decision', 30);
            $table->text('reason');
            $table->unsignedInteger('points_restored')->default(0);
            $table->timestamps();
            $table->index(['volunteer_violation_id', 'created_at'], 'vpa_review_violation_created_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('volunteer_point_appeal_reviews');
    }
};
