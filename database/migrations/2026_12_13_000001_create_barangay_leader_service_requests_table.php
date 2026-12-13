<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('barangay_leader_service_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('leader_id')->constrained('users')->cascadeOnDelete();
            $table->string('request_type', 20); // transfer | resignation
            $table->foreignId('current_barangay_id')->nullable()->constrained('barangays')->nullOnDelete();
            $table->foreignId('requested_barangay_id')->nullable()->constrained('barangays')->nullOnDelete();
            $table->text('reason');
            $table->string('status', 20)->default('pending'); // pending | approved | rejected | withdrawn
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('reviewer_notes')->nullable();
            $table->timestamps();
            $table->index(['leader_id', 'status']);
            $table->index(['request_type', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('barangay_leader_service_requests');
    }
};
