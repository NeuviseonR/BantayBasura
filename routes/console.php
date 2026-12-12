<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

use Illuminate\Support\Facades\Schedule;
use App\Http\Controllers\VolunteerController;

Schedule::call([VolunteerController::class, 'processNoShows'])
    ->dailyAt('00:10')
    ->timezone('Asia/Manila')
    ->name('cleanup-drive-no-show-penalties')
    ->withoutOverlapping();
Schedule::call(function () {
    \App\Models\CleanupDrive::where('status', 'scheduled')
        ->where('start_at', '<=', now())
        ->where('end_at', '>', now())
        ->update(['status' => 'ongoing']);
    \App\Models\CleanupDrive::whereIn('status', ['scheduled', 'ongoing'])
        ->where('end_at', '<=', now())
        ->update(['status' => 'completed']);
})
    ->everyMinute()
    ->timezone('Asia/Manila')
    ->name('cleanup-drive-status-sync')
    ->withoutOverlapping();

// Automatically close resolved support tickets after the resident's three-day confirmation window.
Schedule::call(function () {
    $expiredTickets = \App\Models\SupportTicket::where('status', 'resolved')
        ->whereNotNull('resolved_at')
        ->where('resolved_at', '<=', now()->subDays(3))
        ->get();
    foreach ($expiredTickets as $ticket) {
        $ticket->update(['status' => 'closed', 'closed_at' => now()]);
        \App\Models\SupportTicketActivityLog::create([
            'ticket_id' => $ticket->id, 'actor_id' => null, 'action' => 'auto_closed',
            'details' => 'Automatically closed after the three-day resolution confirmation period.', 'created_at' => now(),
        ]);
    }
})->dailyAt('00:20')->timezone('Asia/Manila')->name('support-ticket-auto-close')->withoutOverlapping();
