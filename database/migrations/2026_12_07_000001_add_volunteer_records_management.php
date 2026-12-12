<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('account_verification_cases', function (Blueprint $table) {
            $table->string('finding', 30)->nullable()->after('reviewed_at');
        });

        Schema::table('volunteer_point_transactions', function (Blueprint $table) {
            $table->foreignId('created_by')->nullable()->after('volunteer_id')->constrained('users')->nullOnDelete();
            $table->foreignId('violation_id')->nullable()->after('registration_id')->constrained('volunteer_violations')->nullOnDelete();
            $table->text('adjustment_reason')->nullable()->after('description');
        });

        Schema::table('volunteer_violations', function (Blueprint $table) {
            $table->unsignedBigInteger('registration_id')->nullable()->change();
            $table->foreignId('created_by')->nullable()->after('volunteer_id')->constrained('users')->nullOnDelete();
            $table->foreignId('account_verification_case_id')->nullable()->constrained('account_verification_cases')->nullOnDelete();
        });

        Schema::table('cleanup_drive_evidence', function (Blueprint $table) {
            $table->string('review_status', 20)->default('pending')->after('uploaded_at');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_notes')->nullable();
        });
        DB::table('cleanup_drive_evidence')->join('cleanup_drive_registrations', 'cleanup_drive_registrations.id', '=', 'cleanup_drive_evidence.registration_id')
            ->where('cleanup_drive_registrations.attendance_status', 'verified')
            ->where('cleanup_drive_registrations.verification_method', 'photo')
            ->update(['cleanup_drive_evidence.review_status' => 'approved', 'cleanup_drive_evidence.reviewed_at' => DB::raw('cleanup_drive_registrations.verified_at')]);

        Schema::create('attendance_verification_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('registration_id')->constrained('cleanup_drive_registrations')->cascadeOnDelete();
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('method', 20);
            $table->boolean('matched');
            $table->timestamp('attempted_at')->useCurrent();
            $table->index(['registration_id', 'attempted_at'], 'ava_registration_attempt_idx');
        });

        Schema::create('cleanup_drive_attendance_code_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cleanup_drive_id')->constrained()->cascadeOnDelete();
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('changed_at')->useCurrent();
        });

        DB::table('cleanup_drives')->select(['id', 'organizer_id', 'created_at'])->whereNotNull('attendance_code_hash')->orderBy('id')->chunkById(500, function ($drives) {
            foreach ($drives as $drive) {
                DB::table('cleanup_drive_attendance_code_events')->insert([
                    'cleanup_drive_id' => $drive->id,
                    'changed_by' => $drive->organizer_id,
                    'changed_at' => $drive->created_at ?? now(),
                ]);
            }
        });

        Schema::create('volunteer_certificates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('tier', 50);
            $table->unsignedInteger('points_at_award');
            $table->timestamp('awarded_at');
            $table->timestamp('email_sent_at')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'tier'], 'volunteer_certificate_user_tier_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('volunteer_certificates');
        Schema::dropIfExists('cleanup_drive_attendance_code_events');
        Schema::dropIfExists('attendance_verification_attempts');
        Schema::table('cleanup_drive_evidence', function (Blueprint $table) {
            $table->dropForeign(['reviewed_by']);
            $table->dropColumn(['review_status', 'reviewed_by', 'reviewed_at', 'review_notes']);
        });
        Schema::table('volunteer_violations', function (Blueprint $table) {
            $table->dropForeign(['created_by']);
            $table->dropForeign(['account_verification_case_id']);
            $table->dropColumn(['created_by', 'account_verification_case_id']);
        });
        Schema::table('volunteer_point_transactions', function (Blueprint $table) {
            $table->dropForeign(['created_by']);
            $table->dropForeign(['violation_id']);
            $table->dropColumn(['created_by', 'violation_id', 'adjustment_reason']);
        });
        Schema::table('account_verification_cases', fn (Blueprint $table) => $table->dropColumn('finding'));
    }
};
