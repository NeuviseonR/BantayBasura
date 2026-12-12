
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        /*
        |--------------------------------------------------------------------------
        | 1. Extend support_tickets
        |--------------------------------------------------------------------------
        */

        if (!Schema::hasColumn('support_tickets', 'barangay_id')) {
            Schema::table('support_tickets', function (Blueprint $table) {
                $table->foreignId('barangay_id')
                    ->nullable()
                    ->after('user_id')
                    ->constrained('barangays')
                    ->nullOnDelete();
            });
        }

        if (!Schema::hasColumn('support_tickets', 'priority')) {
            Schema::table('support_tickets', function (Blueprint $table) {
                $table->string('priority', 20)
                    ->default('normal')
                    ->after('status')
                    ->index();
            });
        }

        if (!Schema::hasColumn('support_tickets', 'resolution_summary')) {
            Schema::table('support_tickets', function (Blueprint $table) {
                $table->text('resolution_summary')->nullable();
            });
        }

        if (!Schema::hasColumn('support_tickets', 'first_response_at')) {
            Schema::table('support_tickets', function (Blueprint $table) {
                $table->timestamp('first_response_at')->nullable();
            });
        }

        /*
        |--------------------------------------------------------------------------
        | 2. Populate missing barangay_id values
        |--------------------------------------------------------------------------
        */

        if (
            Schema::hasColumn('support_tickets', 'barangay_id') &&
            Schema::hasColumn('support_tickets', 'user_id') &&
            Schema::hasTable('users') &&
            Schema::hasColumn('users', 'barangay_id')
        ) {
            $hasWasteReportReference =
                Schema::hasTable('waste_reports') &&
                Schema::hasColumn('support_tickets', 'waste_report_id') &&
                Schema::hasColumn('waste_reports', 'barangay_id');

            if ($hasWasteReportReference) {
                DB::table('support_tickets')
                    ->whereNull('barangay_id')
                    ->update([
                        'barangay_id' => DB::raw(
                            'COALESCE(
                                (SELECT waste_reports.barangay_id
                                 FROM waste_reports
                                 WHERE waste_reports.id = support_tickets.waste_report_id),
                                (SELECT users.barangay_id
                                 FROM users
                                 WHERE users.id = support_tickets.user_id)
                            )'
                        ),
                    ]);
            } else {
                DB::table('support_tickets')
                    ->whereNull('barangay_id')
                    ->update([
                        'barangay_id' => DB::raw(
                            '(SELECT users.barangay_id
                              FROM users
                              WHERE users.id = support_tickets.user_id)'
                        ),
                    ]);
            }
        }

        /*
        |--------------------------------------------------------------------------
        | 3. Support Ticket Assignments
        |--------------------------------------------------------------------------
        */

        if (!Schema::hasTable('support_ticket_assignments')) {
            Schema::create('support_ticket_assignments', function (Blueprint $table) {
                $table->id();

                $table->foreignId('ticket_id')
                    ->constrained('support_tickets')
                    ->cascadeOnDelete();

                $table->foreignId('assigned_by')
                    ->nullable()
                    ->constrained('users')
                    ->nullOnDelete();

                $table->foreignId('recipient_id')
                    ->nullable()
                    ->constrained('users')
                    ->nullOnDelete();

                $table->foreignId('barangay_id')
                    ->nullable()
                    ->constrained('barangays')
                    ->nullOnDelete();

                $table->string('assignment_type', 20);
                $table->text('forwarding_reason');
                $table->text('instructions')->nullable();
                $table->boolean('is_coordinator')->default(false);
                $table->timestamp('assigned_at');
                $table->timestamp('returned_at')->nullable();
                $table->text('return_reason')->nullable();

                $table->timestamps();

                $table->index([
                    'ticket_id',
                    'recipient_id',
                    'returned_at'
                ]);
            });
        }

        /*
        |--------------------------------------------------------------------------
        | 4. Internal Ticket Messages
        |--------------------------------------------------------------------------
        */

        if (!Schema::hasTable('support_ticket_internal_messages')) {
            Schema::create('support_ticket_internal_messages', function (Blueprint $table) {
                $table->id();

                $table->foreignId('ticket_id')
                    ->constrained('support_tickets')
                    ->cascadeOnDelete();

                $table->foreignId('sender_id')
                    ->nullable()
                    ->constrained('users')
                    ->nullOnDelete();

                $table->text('body');

                $table->timestamps();

                $table->index(['ticket_id', 'created_at']);
            });
        }

        /*
        |--------------------------------------------------------------------------
        | 5. Internal Ticket Notes
        |--------------------------------------------------------------------------
        */

        if (!Schema::hasTable('support_ticket_internal_notes')) {
            Schema::create('support_ticket_internal_notes', function (Blueprint $table) {
                $table->id();

                $table->foreignId('ticket_id')
                    ->constrained('support_tickets')
                    ->cascadeOnDelete();

                $table->foreignId('author_id')
                    ->nullable()
                    ->constrained('users')
                    ->nullOnDelete();

                $table->text('body');

                $table->timestamps();
            });
        }

        /*
        |--------------------------------------------------------------------------
        | 6. Ticket Activity Logs
        |--------------------------------------------------------------------------
        */

        if (!Schema::hasTable('support_ticket_activity_logs')) {
            Schema::create('support_ticket_activity_logs', function (Blueprint $table) {
                $table->id();

                $table->foreignId('ticket_id')
                    ->constrained('support_tickets')
                    ->cascadeOnDelete();

                $table->foreignId('actor_id')
                    ->nullable()
                    ->constrained('users')
                    ->nullOnDelete();

                $table->string('action', 60);
                $table->text('details')->nullable();
                $table->json('metadata')->nullable();

                $table->timestamp('created_at')->useCurrent();

                $table->index(['ticket_id', 'created_at']);
            });
        }
    }

    public function down(): void
    {
        /*
         * Intentionally left empty.
         *
         * Some tables and columns existed before this migration was
         * successfully recorded. Dropping them here could delete
         * existing tables, relationships, or user data.
         *
         * Handle any future rollback manually after verifying which
         * database objects were originally created by this migration.
         */
    }
};
