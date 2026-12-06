<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cleanup_drives', function (Blueprint $table) {
            // Keep the hash for volunteer validation; this encrypted copy lets authorized
            // organizers retrieve the code later without storing it in plain text.
            $table->text('attendance_code_encrypted')->nullable()->after('attendance_code_hash');
        });
    }

    public function down(): void
    {
        Schema::table('cleanup_drives', function (Blueprint $table) {
            $table->dropColumn('attendance_code_encrypted');
        });
    }
};
