<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Preserve access for resident and volunteer accounts that existed before email verification was introduced.
        DB::table('users')->whereIn('role', ['resident', 'volunteer'])->whereNull('email_verified_at')
            ->update(['email_verified_at' => now()]);

        Schema::create('account_verification_cases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('status', 30)->default('pending')->index();
            $table->string('priority', 20)->default('normal')->index();
            $table->string('reason', 80);
            $table->text('details')->nullable();
            $table->string('source', 40)->default('manager_flag');
            $table->foreignId('flagged_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reviewer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('review_notes')->nullable();
            $table->text('requested_information')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'created_at']);
        });

        Schema::create('account_verification_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_verification_case_id')->constrained()->cascadeOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('event_type', 40);
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30)->nullable();
            $table->text('message')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(
                ['account_verification_case_id', 'created_at'],
                'av_events_case_created_idx'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('account_verification_events');
        Schema::dropIfExists('account_verification_cases');
    }
};
