@extends('layouts.barangay')

@section('title', 'Profile')

@section('content')
    @php
        $initials = $profileUser->initials;
        $statusLabels = ['pending' => 'Pending review', 'approved' => 'Approved', 'rejected' => 'Not approved', 'withdrawn' => 'Withdrawn'];
    @endphp
    <div class="page-title"><h1>Profile</h1><p>Manage your personal information, account security, and barangay leadership requests.</p></div>

    @if (session('success')) <div class="pf-feedback success" role="status">{{ session('success') }}</div> @endif
    @if (session('password_success')) <div class="pf-feedback success" role="status">{{ session('password_success') }}</div> @endif
    @if ($errors->any()) <div class="pf-feedback" role="alert">Please review the highlighted fields and try again.</div> @endif

    <section class="pf-banner">
        <div class="pf-avatar-wrap">
            @if ($profileUser->profile_photo_path)
                <img src="{{ Storage::disk('public')->url($profileUser->profile_photo_path) }}" alt="{{ $profileUser->name }}" class="pf-avatar" id="avatarImg">
            @else
                <div class="pf-avatar pf-avatar-initials" id="avatarInitials">{{ $initials }}</div>
            @endif
        </div>
        <div class="pf-banner-text">
            <h2>{{ $profileUser->name }}</h2>
            <div class="pf-tags">
                <span class="pf-tag"><i class="fa-solid fa-user-shield"></i> Barangay Leader</span>
                <span class="pf-tag"><i class="fa-solid fa-location-dot"></i> {{ $profileUser->barangay?->name ?? 'Barangay not assigned' }}</span>
                <span class="pf-tag"><i class="fa-regular fa-calendar"></i> Account since {{ $profileUser->created_at?->format('F Y') ?? '—' }}</span>
            </div>
        </div>
    </section>

    <section class="pf-layout">
        <div class="pf-main">
            <form class="pf-card" action="{{ route('barangay-profile.update') }}" method="POST" enctype="multipart/form-data">
                @csrf @method('PUT')
                <div class="pf-card-head"><div class="pf-title"><span class="pf-icon"><i class="fa-regular fa-id-card"></i></span><h3>Personal information</h3></div></div>
                <div class="pf-grid">
                    <div class="pf-field"><label for="first_name">First name</label><input id="first_name" name="first_name" value="{{ old('first_name', $profileUser->first_name) }}" required>@error('first_name', 'profile')<span class="pf-error">{{ $message }}</span>@enderror</div>
                    <div class="pf-field"><label for="middle_name">Middle name (optional)</label><input id="middle_name" name="middle_name" value="{{ old('middle_name', $profileUser->middle_name) }}">@error('middle_name', 'profile')<span class="pf-error">{{ $message }}</span>@enderror</div>
                    <div class="pf-field"><label for="last_name">Last name</label><input id="last_name" name="last_name" value="{{ old('last_name', $profileUser->last_name) }}" required>@error('last_name', 'profile')<span class="pf-error">{{ $message }}</span>@enderror</div>
                    <div class="pf-field"><label for="email">Email address</label><input type="email" id="email" name="email" value="{{ old('email', $profileUser->email) }}" required>@error('email', 'profile')<span class="pf-error">{{ $message }}</span>@enderror</div>
                    <div class="pf-field"><label for="mobile">Mobile number</label><input type="tel" id="mobile" name="mobile" value="{{ old('mobile', $profileUser->mobile) }}" required>@error('mobile', 'profile')<span class="pf-error">{{ $message }}</span>@enderror</div>
                    <div class="pf-field"><label for="birthdate">Date of birth</label><input type="date" id="birthdate" name="birthdate" value="{{ old('birthdate', $profileUser->birthdate?->format('Y-m-d')) }}" required>@error('birthdate', 'profile')<span class="pf-error">{{ $message }}</span>@enderror</div>
                    <div class="pf-field"><label for="sex">Sex</label><select id="sex" name="sex"><option value="">Prefer not to say</option>@foreach (['Female', 'Male', 'Prefer not to say'] as $sex)<option value="{{ $sex }}" @selected(old('sex', $profileUser->sex) === $sex)>{{ $sex }}</option>@endforeach</select>@error('sex', 'profile')<span class="pf-error">{{ $message }}</span>@enderror</div>
                    <div class="pf-field"><label>Assigned barangay</label><input value="{{ $profileUser->barangay?->name ?? 'Not assigned' }}" disabled><span class="pf-hint">Your barangay assignment can only be changed through an approved transfer request.</span></div>
                    <div class="pf-field pf-wide"><label for="address">Street address</label><input id="address" name="address" value="{{ old('address', $profileUser->address) }}" required>@error('address', 'profile')<span class="pf-error">{{ $message }}</span>@enderror</div>
                    <div class="pf-field pf-wide"><label for="profile_current_password">Current password (required only when changing email or mobile)</label><input type="password" id="profile_current_password" name="current_password" autocomplete="current-password">@error('current_password', 'profile')<span class="pf-error">{{ $message }}</span>@enderror</div>
                    <div class="pf-field pf-wide"><label for="profile_photo">Profile photo (optional)</label><input type="file" id="profile_photo" name="profile_photo" accept="image/jpeg,image/png,image/webp"><span class="pf-hint">JPG, PNG, or WEBP. Maximum 5 MB.</span>@error('profile_photo', 'profile')<span class="pf-error">{{ $message }}</span>@enderror</div>
                </div>
                <div class="pf-actions"><button type="submit" class="btn-report pf-save"><i class="fa-solid fa-check"></i> Save changes</button></div>
            </form>

            <form class="pf-card" action="{{ route('barangay-profile.password') }}" method="POST">
                @csrf @method('PUT')
                <div class="pf-card-head"><div class="pf-title"><span class="pf-icon"><i class="fa-solid fa-lock"></i></span><h3>Change password</h3></div></div>
                <div class="pf-grid">
                    <div class="pf-field pf-wide"><label for="current_password">Current password</label><input type="password" id="current_password" name="current_password" autocomplete="current-password" required>@error('current_password', 'password')<span class="pf-error">{{ $message }}</span>@enderror</div>
                    <div class="pf-field"><label for="password">New password</label><input type="password" id="password" name="password" autocomplete="new-password" required><span class="pf-hint">At least 8 characters, including letters and numbers.</span>@error('password', 'password')<span class="pf-error">{{ $message }}</span>@enderror</div>
                    <div class="pf-field"><label for="password_confirmation">Confirm new password</label><input type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" required></div>
                </div>
                <div class="pf-actions"><button type="submit" class="btn-secondary"><i class="fa-solid fa-key"></i> Update password</button></div>
            </form>

            <section class="pf-card leader-service-card">
                <div class="pf-card-head"><div class="pf-title"><span class="pf-icon"><i class="fa-solid fa-building-circle-arrow-right"></i></span><h3>Barangay assignment and service</h3></div></div>
                <p class="pf-note">If your circumstances change, you may submit a request to transfer to another barangay or resign from your Barangay Leader position. Requests are sent for administrative review; submitting one does not immediately change your assignment or account access.</p>
                @if ($hasPendingRequest)
                    <div class="leader-request-notice"><i class="fa-solid fa-clock"></i><span>You already have a pending request. You can submit another after it has been reviewed.</span></div>
                @else
                    <form method="POST" action="{{ route('barangay-profile.service-request') }}" class="leader-request-form">
                        @csrf
                        <div class="pf-field"><label for="request_type">Request type</label><select name="request_type" id="request_type" required><option value="">Choose a request</option><option value="transfer" @selected(old('request_type') === 'transfer')>Apply to change barangays</option><option value="resignation" @selected(old('request_type') === 'resignation')>Submit resignation</option></select>@error('request_type', 'serviceRequest')<span class="pf-error">{{ $message }}</span>@enderror</div>
                        <div class="pf-field" id="requestedBarangayField"><label for="requested_barangay_id">Preferred barangay</label><select name="requested_barangay_id" id="requested_barangay_id"><option value="">Choose a barangay</option>@foreach ($barangays as $barangay)<option value="{{ $barangay->id }}" @selected((string) old('requested_barangay_id') === (string) $barangay->id) @disabled($barangay->id === $profileUser->barangay_id)>{{ $barangay->name }}{{ $barangay->id === $profileUser->barangay_id ? ' (Current assignment)' : '' }}</option>@endforeach</select>@error('requested_barangay_id', 'serviceRequest')<span class="pf-error">{{ $message }}</span>@enderror</div>
                        <div class="pf-field"><label for="service_reason">Reason for request</label><textarea name="reason" id="service_reason" rows="4" minlength="20" maxlength="2000" required>{{ old('reason') }}</textarea><span class="pf-hint">Please provide at least 20 characters so the request can be properly reviewed.</span>@error('reason', 'serviceRequest')<span class="pf-error">{{ $message }}</span>@enderror</div>
                        <div class="pf-actions"><button type="submit" class="btn-report pf-save" onclick="return confirm('Submit this request for administrative review? Your current assignment will remain unchanged until it is approved.')"><i class="fa-solid fa-paper-plane"></i> Submit request</button></div>
                    </form>
                @endif
                <div class="leader-request-history">
                    <h4>Request history</h4>
                    @forelse ($requests as $item)
                        <article class="leader-request-item">
                            <div><strong>{{ $item->request_type === 'transfer' ? 'Barangay transfer request' : 'Resignation request' }}</strong><small>{{ $item->created_at?->format('M d, Y · h:i A') }} · {{ $item->currentBarangay?->name ?? 'No current barangay' }}@if($item->request_type === 'transfer') → {{ $item->requestedBarangay?->name ?? 'Requested barangay unavailable' }}@endif</small></div>
                            <span class="leader-request-status {{ $item->status }}">{{ $statusLabels[$item->status] ?? ucfirst($item->status) }}</span>
                            <p>{{ $item->reason }}</p>
                            @if ($item->reviewer_notes)<small class="leader-review-note">Review note: {{ $item->reviewer_notes }}</small>@endif
                        </article>
                    @empty
                        <p class="pf-note">You have not submitted any barangay assignment or resignation requests.</p>
                    @endforelse
                </div>
            </section>
        </div>

        <aside class="pf-side">
            <div class="pf-card">
                <div class="pf-title pf-title-sm"><span class="pf-icon"><i class="fa-regular fa-clipboard"></i></span><h3>Leadership activity</h3></div>
                <div class="pf-stats leader-profile-stats"><div><strong>{{ number_format($stats['reports_updated']) }}</strong><span>Reports updated</span></div><div><strong>{{ number_format($stats['drives_led']) }}</strong><span>Drives created</span></div><div><strong>{{ number_format($stats['volunteers']) }}</strong><span>Barangay volunteers</span></div></div>
                <a href="{{ route('barangay-reports') }}" class="view-all">View waste reports</a>
                <a href="{{ route('barangay-activities-db') }}" class="view-all">View cleanup activities</a>
            </div>
            <div class="pf-card">
                <div class="pf-title pf-title-sm"><span class="pf-icon"><i class="fa-solid fa-shield-halved"></i></span><h3>Account and assignment</h3></div>
                <p class="pf-note">Your Barangay Leader role and current barangay assignment are managed by the system administrator. A transfer or resignation request must be reviewed before any account or assignment change takes effect.</p>
                <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit" class="btn-logout"><i class="fa-solid fa-arrow-right-from-bracket"></i> Log out</button></form>
            </div>
        </aside>
    </section>
@endsection

@push('scripts')
<script>
    const photoInput = document.getElementById('profile_photo');
    if (photoInput) photoInput.addEventListener('change', (event) => {
        const file = event.target.files?.[0]; if (!file) return;
        const previewUrl = URL.createObjectURL(file);
        let preview = document.getElementById('avatarImg');
        if (!preview) { preview = document.createElement('img'); preview.id = 'avatarImg'; preview.className = 'pf-avatar'; preview.alt = @json($profileUser->name); document.getElementById('avatarInitials')?.replaceWith(preview); }
        preview.src = previewUrl;
    });
    const requestType = document.getElementById('request_type');
    const barangayField = document.getElementById('requestedBarangayField');
    const requestedBarangay = document.getElementById('requested_barangay_id');
    function toggleTransferField() {
        const transfer = requestType?.value === 'transfer';
        if (barangayField) barangayField.hidden = !transfer;
        if (requestedBarangay) requestedBarangay.required = transfer;
    }
    requestType?.addEventListener('change', toggleTransferField); toggleTransferField();
</script>
@endpush
