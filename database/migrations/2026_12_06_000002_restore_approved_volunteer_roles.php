<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Older penalty processing changed volunteers with zero points back to residents.
     * Restore accounts that have an approved volunteer application; future penalties
     * no longer change the account role.
     */
    public function up(): void
    {
        DB::table('users')
            ->where('role', 'resident')
            ->whereIn('id', function ($query) {
                $query->select('user_id')
                    ->from('volunteer_applications')
                    ->where('status', 'approved');
            })
            ->update(['role' => 'volunteer']);
    }

    public function down(): void
    {
        // Intentionally irreversible: a restored volunteer may have used the account
        // after this migration. Reverting roles automatically could remove access again.
    }
};
