<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Account Review | Bantay Basura</title>
    <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    @vite(['resources/css/user-dash.css', 'resources/css/custom.css'])
    @vite(['resources/css/design-system.css'])
    <style>
        .account-review-page{flex:1;max-width:1050px;margin:0 auto;padding:30px 24px 60px;color:#183516;font-family:Inter,Arial,sans-serif}.account-review-head{display:flex;justify-content:space-between;align-items:flex-start;gap:18px;margin-bottom:22px}.account-review-head h1{margin:0 0 7px;font-size:27px}.account-review-head p{margin:0;color:#6d7967;font-size:13px;line-height:1.6}.account-review-back{display:inline-flex;gap:8px;align-items:center;padding:10px 13px;border:1px solid #dce5d7;border-radius:9px;background:#fff;color:#315d27;text-decoration:none;font-size:12px;font-weight:700}.account-review-alert{padding:12px 14px;margin-bottom:16px;border-radius:9px;background:#edf7e9;color:#315d27;font-size:12px}.account-review-card{margin:0 0 16px;padding:20px;border:1px solid #e1e8dc;border-radius:14px;background:#fff;box-shadow:0 5px 20px rgba(20,48,16,.04)}.account-review-card-head{display:flex;justify-content:space-between;gap:12px;align-items:center}.account-review-card h2{margin:0;color:#25451f;font-size:15px}.account-review-card p{color:#65735f;font-size:12px;line-height:1.65;white-space:pre-wrap}.account-review-badge{padding:6px 9px;border-radius:20px;background:#fff3df;color:#93601d;font-size:10px;font-weight:800}.account-review-badge.success{background:#edf7e9;color:#315d27}.account-review-badge.info{background:#eaf2fa;color:#315f88}.account-review-request{margin:13px 0;padding:13px;border-left:3px solid #d87727;border-radius:6px;background:#fff8f0;color:#5c533f;font-size:12px;line-height:1.6}.account-review-form{display:grid;gap:9px;margin-top:16px}.account-review-form label{font-size:11px;font-weight:700}.account-review-form textarea{width:100%;min-height:115px;padding:11px;border:1px solid #dce5d7;border-radius:8px;font:12px Inter,Arial,sans-serif;resize:vertical}.account-review-submit{justify-self:start;padding:11px 15px;border:0;border-radius:8px;background:#1e3a17;color:white;font-size:11px;font-weight:700;cursor:pointer}.account-review-empty{padding:35px;text-align:center;border:1px dashed #cfdcc8;border-radius:13px;color:#71806b}.account-review-empty i{font-size:25px;margin-bottom:10px}.account-review-empty strong{display:block;color:#40553a;font-size:13px}.account-review-empty p{font-size:11px}
        @media(max-width:600px){.account-review-page{padding:20px 14px 40px}.account-review-head{flex-direction:column}.account-review-card{padding:15px}.account-review-card-head{align-items:flex-start;flex-direction:column}}
    </style>
</head>
<body>
    @include('partials.sidebar')
    <main class="account-review-page">
        <div class="account-review-head"><div><h1>My account reviews</h1><p>View additional account checks and respond if the Bantay Basura team requests more information. These reviews do not suspend your normal resident access.</p></div><a class="account-review-back" href="{{ route('user-dash') }}"><i class="fa-solid fa-arrow-left"></i> Dashboard</a></div>
        @if (session('success'))<div class="account-review-alert"><i class="fa-solid fa-circle-check"></i> {{ session('success') }}</div>@endif
        @if ($errors->any())<div class="account-review-alert" style="background:#fff0ee;color:#983e36">{{ $errors->first() }}</div>@endif
        @forelse ($cases as $case)
            @php $labels = ['pending' => 'Under review', 'needs_information' => 'Action required', 'verified' => 'Review passed', 'rejected' => 'Review declined']; @endphp
            <section class="account-review-card">
                <div class="account-review-card-head"><h2>Review VER-{{ str_pad((string) $case->id, 5, '0', STR_PAD_LEFT) }}</h2><span class="account-review-badge {{ $case->status === 'verified' ? 'success' : ($case->status === 'needs_information' ? 'info' : '') }}">{{ $labels[$case->status] ?? Str::headline($case->status) }}</span></div>
                <p>Opened {{ $case->created_at->format('M d, Y') }} · {{ Str::headline(str_replace('_', ' ', $case->reason)) }}</p>
                @if ($case->status === 'needs_information')
                    <div class="account-review-request"><strong>Additional information requested</strong><br>{{ $case->requested_information }}</div>
                    <form class="account-review-form" method="POST" action="{{ route('user-account-verification.respond', $case) }}">
                        @csrf
                        <label for="response-{{ $case->id }}">Your response</label>
                        <textarea id="response-{{ $case->id }}" name="response" minlength="10" maxlength="2000" required placeholder="Provide the requested clarification or information."></textarea>
                        <button class="account-review-submit" type="submit"><i class="fa-solid fa-paper-plane"></i> Submit information</button>
                    </form>
                @elseif ($case->status === 'pending')
                    <p>Your case is in the review queue. You can continue using your resident account while the review is being processed.</p>
                @else
                    @if ($case->review_notes)<p><strong>Review outcome:</strong> {{ $case->review_notes }}</p>@endif
                @endif
            </section>
        @empty
            <div class="account-review-empty"><i class="fa-regular fa-folder-open"></i><strong>No additional account reviews</strong><p>If the team needs to review your account, the case and any requested information will appear here.</p></div>
        @endforelse
        <div style="margin-top:18px">{{ $cases->links() }}</div>
    </main>
</body>
</html>
