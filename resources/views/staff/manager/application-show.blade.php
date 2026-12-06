@extends('layouts.staff')

@section('content')
    @php
        $pageTitle = 'Review Volunteer Application';
        $applicant = $application->user;
        $idNumber = (string) $application->id_number;
        $maskedId = strlen($idNumber) > 4 ? str_repeat('•', strlen($idNumber) - 4) . substr($idNumber, -4) : $idNumber;
    @endphp

    <p><a class="staff-row-action" href="{{ route('account-manager.applications') }}"><i class="fa-solid fa-arrow-left"></i> Back to applications</a></p>
    @include('staff.partials.page-heading')

    @if (session('success'))
        <div class="staff-alert staff-alert-success"><i class="fa-solid fa-circle-check"></i>{{ session('success') }}</div>
    @endif

    <div class="staff-review-layout">
        <section class="staff-panel">
            <div class="staff-panel-heading"><div><h2>Applicant information</h2><p>Application APP-{{ str_pad((string) $application->id, 5, '0', STR_PAD_LEFT) }} · Submitted {{ $application->created_at->format('M d, Y · g:i A') }}</p></div><span class="staff-status {{ $application->status === 'approved' ? 'success' : ($application->status === 'rejected' ? 'danger' : 'warning') }}">{{ ucfirst($application->status) }}</span></div>
            <dl class="staff-detail-list">
                <div><dt>Full name</dt><dd>{{ $applicant?->name ?? 'Deleted account' }}</dd></div>
                <div><dt>Email</dt><dd>{{ $applicant?->email ?? '—' }}</dd></div>
                <div><dt>Mobile</dt><dd>{{ $applicant?->mobile ?? '—' }}</dd></div>
                <div><dt>Birthdate</dt><dd>{{ $applicant?->birthdate?->format('M d, Y') ?? '—' }}</dd></div>
                <div><dt>Barangay</dt><dd>{{ $applicant?->barangay?->name ?? 'Not assigned' }}</dd></div>
                <div><dt>Address</dt><dd>{{ $applicant?->address ?? '—' }}</dd></div>
                <div><dt>Identification type</dt><dd>{{ $application->id_type }}</dd></div>
                <div><dt>Identification number</dt><dd>{{ $maskedId }}</dd></div>
                <div><dt>Organization</dt><dd>{{ $application->organization_name ?: 'Not provided' }}{{ $application->organization_role ? ' · '.$application->organization_role : '' }}</dd></div>
                <div><dt>Organization type</dt><dd>{{ $application->organization_type ?: 'Not provided' }}</dd></div>
                <div><dt>Skills</dt><dd>{{ implode(', ', $application->skills ?? []) ?: 'Not provided' }}</dd></div>
                <div><dt>Availability</dt><dd>{{ implode(', ', $application->availability ?? []) ?: 'Not provided' }}</dd></div>
                <div><dt>Emergency contact</dt><dd>{{ $application->emergency_contact_name }} · {{ $application->emergency_contact_phone }} ({{ $application->emergency_contact_relationship }})</dd></div>
                @if ($application->guardian_name || $application->guardian_phone)
                    <div><dt>Parent / guardian</dt><dd>{{ $application->guardian_name }} · {{ $application->guardian_phone }}</dd></div>
                @endif
            </dl>
        </section>

        <aside class="staff-panel">
            <div class="staff-panel-heading"><div><h2>Identification documents</h2><p>Private documents visible only to authorized staff.</p></div></div>
            <div class="staff-document-links">
                <a href="{{ route('account-manager.applications.id', [$application, 'front']) }}" target="_blank" rel="noopener"><i class="fa-regular fa-id-card"></i><span><strong>Front of ID</strong><small>Open securely in a new tab</small></span><i class="fa-solid fa-arrow-up-right-from-square"></i></a>
                @if ($application->id_back_path)
                    <a href="{{ route('account-manager.applications.id', [$application, 'back']) }}" target="_blank" rel="noopener"><i class="fa-regular fa-id-card"></i><span><strong>Back of ID</strong><small>Open securely in a new tab</small></span><i class="fa-solid fa-arrow-up-right-from-square"></i></a>
                @else
                    <p class="staff-muted">No back image was submitted.</p>
                @endif
            </div>

            @if ($application->status === 'pending')
                <form method="POST" action="{{ route('account-manager.applications.review', $application) }}" class="staff-review-form">
                    @csrf
                    <h3>Record a decision</h3>
                    <label for="decision">Decision</label>
                    <select id="decision" name="decision" required>
                        <option value="">Choose a decision</option>
                        <option value="approve" @selected(old('decision') === 'approve')>Approve application</option>
                        <option value="reject" @selected(old('decision') === 'reject')>Reject application</option>
                    </select>
                    @error('decision')<small class="staff-field-error">{{ $message }}</small>@enderror
                    <label for="review_notes">Review notes <span id="reviewNotesRequired">(required when rejecting)</span></label>
                    <textarea id="review_notes" name="review_notes" rows="4" maxlength="1000" placeholder="Record the reason for your decision...">{{ old('review_notes') }}</textarea>
                    @error('review_notes')<small class="staff-field-error">{{ $message }}</small>@enderror
                    <button type="submit" class="staff-button staff-button-primary">Save decision</button>
                </form>
            @else
                <div class="staff-review-outcome"><strong>Decision recorded</strong><p>{{ $application->review_notes ?: 'No additional notes were recorded.' }}</p><small>Reviewed by {{ $application->reviewer?->name ?? 'Staff account' }} · {{ $application->reviewed_at?->format('M d, Y · g:i A') }}</small></div>
            @endif
        </aside>
    </div>
    <script>
        const decisionSelect = document.getElementById('decision');
        const notesField = document.getElementById('review_notes');
        if (decisionSelect && notesField) {
            decisionSelect.addEventListener('change', () => {
                notesField.required = decisionSelect.value === 'reject';
            });
        }
    </script>
@endsection
