<?php

namespace App\Http\Controllers;

use App\Models\SupportTicket;
use App\Models\AccountVerificationCase;
use App\Models\User;
use App\Models\VolunteerApplication;
use App\Models\VolunteerViolation;
use Illuminate\View\View;

class AccountManagerDashboardController extends Controller
{
    /**
     * Display live operational figures for the Account & Support Manager.
     * Only data that already has a database-backed workflow is counted here.
     */
    public function index(): View
    {
        $activeTicketStatuses = ['open', 'in_progress', 'waiting_for_user'];

        $pendingApplications = VolunteerApplication::query()
            ->where('status', 'pending')
            ->count();

        $pendingAccountReviews = AccountVerificationCase::query()
            ->whereIn('status', ['pending', 'needs_information'])
            ->count();

        $activeVolunteers = User::query()
            ->where('role', 'volunteer')
            ->count();

        $openTickets = SupportTicket::query()
            ->whereIn('status', $activeTicketStatuses)
            ->count();

        $pendingAppeals = VolunteerViolation::query()
            ->where('status', 'appealed')
            ->whereHas('supportTicket')
            ->count();

        $unassignedTickets = SupportTicket::query()
            ->where('status', 'open')
            ->whereNull('assigned_to')
            ->count();

        $ticketWorkload = [
            'open' => SupportTicket::where('status', 'open')->count(),
            'in_progress' => SupportTicket::where('status', 'in_progress')->count(),
            'waiting_for_user' => SupportTicket::where('status', 'waiting_for_user')->count(),
            'assigned' => SupportTicket::whereIn('status', $activeTicketStatuses)
                ->whereNotNull('assigned_to')
                ->count(),
        ];

        $recentApplications = VolunteerApplication::query()
            ->with(['user', 'reviewer'])
            ->latest()
            ->limit(5)
            ->get();

        $recentTickets = SupportTicket::query()
            ->with('user')
            ->latest()
            ->limit(5)
            ->get();

        $stats = [
            [
                'label' => 'Pending volunteer applications',
                'value' => $pendingApplications,
                'note' => 'Require a review decision',
                'icon' => 'fa-id-card',
                'tone' => 'green',
            ],
            [
                'label' => 'Accounts needing review',
                'value' => $pendingAccountReviews,
                'note' => 'Additional verification cases',
                'icon' => 'fa-user-shield',
                'tone' => 'red',
            ],
            [
                'label' => 'Active volunteers',
                'value' => $activeVolunteers,
                'note' => 'Accounts with volunteer access',
                'icon' => 'fa-people-group',
                'tone' => 'orange',
            ],
            [
                'label' => 'Open support tickets',
                'value' => $openTickets,
                'note' => 'Not yet resolved or closed',
                'icon' => 'fa-ticket',
                'tone' => 'blue',
            ],
            [
                'label' => 'Pending point appeals',
                'value' => $pendingAppeals,
                'note' => 'Volunteer penalties being disputed',
                'icon' => 'fa-scale-balanced',
                'tone' => 'red',
            ],
        ];

        return view('staff.manager.dashboard', [
            'actor' => 'manager',
            'section' => 'dashboard',
            'pageTitle' => 'Manager Dashboard',
            'pageDescription' => 'A live overview of account reviews, volunteer applications, support tickets, and volunteer concerns.',
            'stats' => $stats,
            'pendingApplications' => $pendingApplications,
            'pendingAccountReviews' => $pendingAccountReviews,
            'activeVolunteers' => $activeVolunteers,
            'openTickets' => $openTickets,
            'pendingAppeals' => $pendingAppeals,
            'unassignedTickets' => $unassignedTickets,
            'ticketWorkload' => $ticketWorkload,
            'recentApplications' => $recentApplications,
            'recentTickets' => $recentTickets,
        ]);
    }
}
