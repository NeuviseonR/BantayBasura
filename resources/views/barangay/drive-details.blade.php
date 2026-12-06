@extends('layouts.barangay')
@section('title', 'Cleanup Drive Participants')
@section('content')
<div class="volunteer-page leader-drive-review">
    <a class="back-link" href="{{ route('barangay-activities-db') }}">← Cleanup activities</a>
    <header class="ldr-heading">
        <div>
            <span class="pa-eyebrow">ATTENDANCE MANAGEMENT</span>
            <h1>{{ $drive->title }}</h1>
            <p class="page-sub">{{ $drive->start_at->format('M d, Y g:i A') }} · {{ $drive->location }}</p>
        </div>
        <span class="pa-status-pill {{ $drive->status }}">{{ ucfirst($drive->status) }}</span>
    </header>

    @if (session('notice')) <div class="pa-alert pa-success"><i class="fa-solid fa-circle-check"></i>{{ session('notice') }}</div> @endif
    @if ($errors->any()) <div class="pa-alert pa-error"><i class="fa-solid fa-triangle-exclamation"></i>{{ $errors->first() }}</div> @endif

    <section class="ldr-code-card">
        <div>
            <span class="pa-eyebrow">VOLUNTEER ATTENDANCE CODE</span>
            <h2>Code and QR verification</h2>
            <p>Volunteers can enter this code in their activity page. Keep it for this cleanup drive only.</p>
            @if ($attendanceCode)
                <strong class="ldr-code-value">{{ $attendanceCode }}</strong>
                <button type="button" class="pa-btn pa-outline" id="copyAttendanceCode"><i class="fa-regular fa-copy"></i> Copy code</button>
            @else
                <p class="ldr-legacy-note">This drive was created before codes could be securely retrieved. Regenerate its code to display a new one.</p>
                @if ($drive->status === 'scheduled')
                    <form method="POST" action="{{ route('barangay-activities-db.code', $drive) }}">@csrf<button class="pa-btn pa-primary"><i class="fa-solid fa-rotate"></i> Generate a new code</button></form>
                @endif
            @endif
        </div>
        @if ($attendanceCode)
            <div id="leaderAttendanceQr" class="ldr-qr" aria-label="QR code for attendance verification"></div>
        @endif
    </section>

    <section class="table-card ldr-participants-card">
        <div class="ldr-section-heading">
            <div><h2>Registered volunteers</h2><p>Review submitted photo evidence and approve attendance after the event ends.</p></div>
            <span class="pa-total">{{ $drive->registrations->where('attendance_status', '!=', 'cancelled')->count() }} participants</span>
        </div>
        <div class="table-scroll">
            <table>
                <thead><tr><th>Volunteer</th><th>Registration</th><th>Attendance</th><th>Submitted evidence</th><th>Action</th></tr></thead>
                <tbody>
                @forelse ($drive->registrations as $reg)
                    <tr>
                        <td><strong>{{ $reg->volunteer?->name ?? 'Deleted account' }}</strong><br><small>{{ $reg->volunteer?->email }}</small></td>
                        <td>{{ $reg->registered_at?->format('M d, Y g:i A') ?? '—' }}</td>
                        <td><span class="status {{ $reg->attendance_status }}">{{ ucfirst(str_replace('_', ' ', $reg->attendance_status)) }}</span>
                            @if ($reg->verified_at)<small class="ldr-verified-at">Verified {{ $reg->verified_at->format('M d, Y g:i A') }} via {{ ucfirst($reg->verification_method ?? 'unknown') }}</small>@endif
                        </td>
                        <td>
                            @forelse ($reg->evidence as $photo)
                                <a class="ldr-photo-link" href="{{ route('barangay-activities-db.evidence-photo', $photo) }}" target="_blank" rel="noopener">
                                    <img src="{{ route('barangay-activities-db.evidence-photo', $photo) }}" alt="Attendance evidence submitted by {{ $reg->volunteer?->name ?? 'volunteer' }}">
                                    <span>View photo {{ $loop->iteration }}</span>
                                </a>
                            @empty
                                <span class="ldr-no-evidence">No photo submitted</span>
                            @endforelse
                        </td>
                        <td>
                            @if ($reg->evidence->isNotEmpty() && !$reg->verified_at && !in_array($reg->attendance_status, ['cancelled', 'no_show'], true))
                                <form method="POST" action="{{ route('barangay-activities-db.verify-photo', $reg) }}" onsubmit="return confirm('Approve this volunteer’s photo evidence and award participation points?')">
                                    @csrf<button class="pa-btn pa-primary pa-small" {{ now()->lt($drive->end_at) ? 'disabled' : '' }}><i class="fa-solid fa-check"></i> Approve attendance</button>
                                    @if (now()->lt($drive->end_at))<small class="ldr-approval-note">Available after the drive ends</small>@endif
                                </form>
                            @elseif ($reg->attendance_status === 'verified')
                                <span class="ldr-approved"><i class="fa-solid fa-circle-check"></i> Approved</span>
                            @else
                                <span class="ldr-no-evidence">No review needed</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5">No volunteers registered for this cleanup drive yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection

@if ($attendanceCode)
@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded',function(){
 const code=@json($attendanceCode); const target=document.getElementById('leaderAttendanceQr');
 if(target && window.QRCode) new QRCode(target,{text:code,width:140,height:140,colorDark:'#183f32',colorLight:'#ffffff',correctLevel:QRCode.CorrectLevel.H});
 const copy=document.getElementById('copyAttendanceCode'); if(copy) copy.addEventListener('click',async()=>{try{await navigator.clipboard.writeText(code);copy.innerHTML='<i class="fa-solid fa-check"></i> Copied';}catch(e){alert('Copy is unavailable in this browser. Please select the code manually.');}});
});
</script>
@endpush
@endif
