<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('waste_report_updates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('waste_report_id')->constrained('waste_reports')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('event_type', 20)->default('status'); // status | comment | withdrawal
            $table->string('from_status', 24)->nullable();
            $table->string('to_status', 24)->nullable();
            $table->text('message')->nullable();
            $table->string('visibility', 16)->default('resident'); // resident | internal
            $table->timestamps();
            $table->index(['waste_report_id', 'visibility', 'created_at'], 'waste_report_updates_timeline_idx');
        });

        // Existing reports receive a truthful starting point in the new timeline.
        DB::table('waste_reports')->orderBy('id')->chunkById(200, function ($reports) {
            foreach ($reports as $report) {
                DB::table('waste_report_updates')->insert([
                    'waste_report_id' => $report->id,
                    'user_id' => $report->user_id,
                    'event_type' => 'status',
                    'from_status' => null,
                    'to_status' => $report->status,
                    'message' => 'This report was submitted before the activity timeline was introduced. This is its previously recorded status.',
                    'visibility' => 'resident',
                    'created_at' => $report->created_at,
                    'updated_at' => $report->created_at,
                ]);
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('waste_report_updates');
    }
};
