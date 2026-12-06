<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')->where('role', 'purok_leader')->update(['role' => 'barangay_leader']);
    }

    public function down(): void
    {
        DB::table('users')->where('role', 'barangay_leader')->update(['role' => 'purok_leader']);
    }
};
