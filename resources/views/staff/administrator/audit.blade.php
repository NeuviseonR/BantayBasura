@extends('layouts.staff')
@section('content')
@php
$pageTitle = 'System-Wide Activity Logs';
$pageDescription = 'Inspect important actions performed by staff and system processes across Bantay Basura.';
$headingAction = null;
$headers = ['Date & time', 'Actor', 'Action', 'Affected record', 'Result'];
$rows = [
['Nov 24 · 9:42 AM', 'A. Reyes · Manager', 'Approved account verification', 'USR-00812 · M. Dela Cruz', '<span class="staff-status success">Success</span>'],
['Nov 24 · 9:18 AM', 'A. Reyes · Manager', 'Forwarded support ticket', 'BB-2026-0142', '<span class="staff-status success">Success</span>'],
['Nov 24 · 8:55 AM', 'A. Reyes · Manager', 'Approved volunteer application', 'APP-00231 · K. Mendoza', '<span class="staff-status success">Success</span>'],
['Nov 23 · 4:12 PM', 'System', 'Recorded volunteer point appeal', 'APL-00028 · R. Flores', '<span class="staff-status warning">Pending</span>'],
['Nov 23 · 2:06 PM', 'Administrator', 'Updated Manager access scope', 'MGR-003 · D. Santos', '<span class="staff-status success">Success</span>'],
['Nov 22 · 10:31 AM', 'System', 'Generated account verification OTP', 'USR-00814 · N. Garcia', '<span class="staff-status success">Success</span>'],
['Nov 21 · 3:44 PM', 'A. Reyes · Manager', 'Added internal ticket note', 'BB-2026-0137', '<span class="staff-status success">Success</span>'],
['Nov 20 · 1:12 PM', 'System', 'Rejected expired OTP attempt', 'USR-00718', '<span class="staff-status warning">Blocked</span>']
];
@endphp
@include('staff.partials.page-heading')
<div class="admin-context-grid"><article><i class="fa-solid fa-lock"></i><div><strong>Read-only history</strong><p>Audit entries should not be editable or deletable from this workspace.</p></div></article><article><i class="fa-solid fa-magnifying-glass"></i><div><strong>Search activity</strong><p>Find an actor, action, affected record, or result using the search field.</p></div></article><article><i class="fa-solid fa-list-check"></i><div><strong>Accountability</strong><p>Preserve who acted, what changed, when it happened, and the result.</p></div></article></div>
@include('staff.partials.data-table', ['tableTitle' => 'System activity history', 'tableDescription' => 'Illustrative audit entries spanning account review, volunteer workflows, support tickets, and staff access', 'rows' => $rows, 'headers' => $headers])
<div class="admin-sample-disclaimer"><i class="fa-solid fa-circle-info"></i><span>These are example audit entries only. The current prototype does not retrieve or store system-wide audit events.</span></div>
@endsection
