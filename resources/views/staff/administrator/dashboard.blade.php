@extends('layouts.staff')
@section('content')
@php
$pageTitle = 'Administrator Dashboard';
$pageDescription = 'A high-level view of staff access, exceptional account decisions, platform accountability, and security governance.';
$stats = [
['label'=>'Registered accounts','value'=>'1,284','note'=>'Illustrative total across all roles','icon'=>'fa-users','tone'=>'green'],
['label'=>'Active managers','value'=>'8','note'=>'Sample staff access overview','icon'=>'fa-user-shield','tone'=>'blue'],
['label'=>'Enforcement reviews','value'=>'3','note'=>'2 awaiting approval · 1 in review','icon'=>'fa-shield-halved','tone'=>'orange'],
['label'=>'Ban appeals','value'=>'1','note'=>'Awaiting independent review','icon'=>'fa-scale-balanced','tone'=>'red'],
];
@endphp
@include('staff.partials.page-heading')
<div class="staff-welcome-strip"><span class="staff-welcome-icon"><i class="fa-solid fa-building-shield"></i></span><div><strong>Platform oversight</strong><p>Review staff access, exceptional enforcement requests, and system-wide accountability from one workspace.</p></div><span class="staff-date-label"><i class="fa-regular fa-calendar"></i> {{ now()->format('M d, Y') }}</span></div>
@include('staff.partials.stat-grid')
<div class="staff-dashboard-grid">
<section class="staff-panel"><div class="staff-panel-heading"><div><h2>Administrator review queue</h2><p>Exceptional decisions reserved for Administrator review</p></div><span class="staff-count-pill">3 sample items</span></div>
<div class="staff-task-list">
<a href="{{ route('administrator.preview',['section'=>'enforcement']) }}"><span class="staff-task-icon red"><i class="fa-solid fa-ban"></i></span><span><strong>Permanent ban requests</strong><small>Review manager recommendations before approval</small></span><b>1 <i class="fa-solid fa-chevron-right"></i></b></a>
<a href="{{ route('administrator.preview',['section'=>'enforcement']) }}"><span class="staff-task-icon orange"><i class="fa-solid fa-user-clock"></i></span><span><strong>Temporary restriction requests</strong><small>Check evidence and enforcement duration</small></span><b>1 <i class="fa-solid fa-chevron-right"></i></b></a>
<a href="{{ route('administrator.preview',['section'=>'appeals']) }}"><span class="staff-task-icon blue"><i class="fa-solid fa-scale-balanced"></i></span><span><strong>Ban appeal</strong><small>Independent review requested</small></span><b>1 <i class="fa-solid fa-chevron-right"></i></b></a>
</div></section>
<section class="staff-panel"><div class="staff-panel-heading"><div><h2>Governance reminders</h2><p>Core responsibilities for safe and accountable administration</p></div></div>
<div class="staff-reminder-list"><div><i class="fa-solid fa-user-lock"></i><span><strong>Least-privilege access</strong><small>Give each Manager only the permissions needed for assigned duties.</small></span></div><div><i class="fa-solid fa-file-shield"></i><span><strong>Traceable decisions</strong><small>Keep important approvals, restrictions, and permission changes in an uneditable audit history.</small></span></div><div><i class="fa-solid fa-id-card"></i><span><strong>Private documents</strong><small>Limit access to identification records and other sensitive resident information.</small></span></div><div><i class="fa-solid fa-scale-balanced"></i><span><strong>Independent appeals</strong><small>Review account-ban appeals separately from the original enforcement decision.</small></span></div></div>
</section></div>
<div class="admin-quick-links"><a href="{{ route('administrator.preview',['section'=>'managers']) }}"><i class="fa-solid fa-user-shield"></i><span><strong>Manage staff access</strong><small>Review Manager accounts and permissions</small></span><i class="fa-solid fa-arrow-right"></i></a><a href="{{ route('administrator.preview',['section'=>'users']) }}"><i class="fa-solid fa-users"></i><span><strong>Browse registered accounts</strong><small>Inspect platform-wide account information</small></span><i class="fa-solid fa-arrow-right"></i></a><a href="{{ route('administrator.preview',['section'=>'audit']) }}"><i class="fa-solid fa-clipboard-list"></i><span><strong>Open system activity logs</strong><small>Review important staff and system actions</small></span><i class="fa-solid fa-arrow-right"></i></a></div>
@include('staff.partials.data-table', ['tableTitle'=>'Recent system activity','tableDescription'=>'Illustrative activity records · open System-Wide Activity Logs for the sample history','headers'=>['Date & time','Actor','Action','Affected record','Result'],'rows'=>[['Nov 24 · 9:42 AM','A. Reyes · Manager','Approved account','USR-00812 · M. Dela Cruz','<span class="staff-status success">Success</span>'],['Nov 24 · 9:18 AM','A. Reyes · Manager','Forwarded ticket','BB-2026-0142','<span class="staff-status success">Success</span>'],['Nov 24 · 8:55 AM','A. Reyes · Manager','Approved volunteer role','APP-00231 · K. Mendoza','<span class="staff-status success">Success</span>'],['Nov 23 · 4:12 PM','System','Recorded point appeal','APL-00028 · R. Flores','<span class="staff-status warning">Pending</span>']]])
<div class="admin-sample-disclaimer"><i class="fa-solid fa-circle-info"></i><span><strong>Demonstration data</strong> — all figures, review counts, names, and activity records on this Administrator workspace are illustrative examples. They are not retrieved from the database.</span></div>
@endsection