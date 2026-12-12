<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify your email | Bantay Basura</title>
    @vite(['resources/css/login.css'])
    @vite(['resources/css/design-system.css'])
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body{min-height:100vh;display:grid;place-items:center;background:#f5f7f1;font-family:Inter,Arial,sans-serif;color:#183516;padding:24px}
        .verify-card{width:min(100%,510px);padding:38px;background:#fff;border:1px solid #e1e8dc;border-radius:18px;box-shadow:0 18px 55px rgba(20,48,16,.08);text-align:center}
        .verify-icon{width:64px;height:64px;margin:0 auto 20px;display:grid;place-items:center;border-radius:18px;background:#edf4e9;color:#285222;font-size:27px}
        .verify-card h1{margin:0 0 10px;font-size:25px}.verify-card p{color:#687565;font-size:14px;line-height:1.7}
        .verify-alert{margin:16px 0;padding:12px;border-radius:9px;background:#eef7eb;color:#315d27;font-size:13px}.verify-error{margin:16px 0;padding:12px;border-radius:9px;background:#fff0ed;color:#9b3325;font-size:13px}
        .otp-input{width:100%;margin:14px 0;padding:15px;border:1px solid #d5dfd0;border-radius:10px;text-align:center;font-size:27px;font-weight:700;letter-spacing:12px;color:#183516;box-sizing:border-box}.otp-input:focus{outline:2px solid #6e9662;border-color:#6e9662}
        .verify-button{width:100%;padding:13px;border:0;border-radius:9px;background:#1e3a17;color:#fff;font-weight:700;cursor:pointer}.verify-secondary{margin-top:12px;background:#edf4e9;color:#285222}.verify-foot{margin-top:20px;font-size:12px;color:#788374}.verify-foot a{color:#315d27}
    </style>
</head>
<body>
    <main class="verify-card">
        <div class="verify-icon"><i class="fa-regular fa-envelope"></i></div>
        <h1>Verify your email address</h1>
        <p>@if (!empty($deliveryFailed)) We could not send a code to @else We sent a six-digit verification code to @endif <strong>{{ auth()->user()->email }}</strong>. Enter the code below to verify your email and continue to Bantay Basura.</p>

        @if (session('status') === 'verification-code-sent')
            <div class="verify-alert">A new verification code has been sent. It expires in 10 minutes.</div>
        @endif
        @if (session('status') === 'email-verified')
            <div class="verify-alert">Your email address has been verified successfully.</div>
        @endif
        @if (!empty($deliveryFailed))
            <div class="verify-error">We couldn't send the email right now. Check your Gmail SMTP settings and try again.</div>
        @endif
        @if ($errors->has('otp'))
            <div class="verify-error">{{ $errors->first('otp') }}</div>
        @endif

        <form method="POST" action="{{ route('verification.verify') }}">
            @csrf
            <label for="otp" style="display:block;text-align:left;font-size:13px;font-weight:700;color:#40543b">6-digit verification code</label>
            <input class="otp-input" id="otp" name="otp" type="text" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" minlength="6" placeholder="000000" required autofocus>
            <button class="verify-button" type="submit">Verify email address</button>
        </form>
        <form method="POST" action="{{ route('verification.send') }}">@csrf<button class="verify-button verify-secondary" type="submit">Resend verification code</button></form>
        <div class="verify-foot">The code expires after 10 minutes. You have five attempts per code. If you used the wrong email address, contact support for assistance.</div>
        <form method="POST" action="{{ route('logout') }}" style="margin-top:12px">@csrf<button type="submit" style="border:0;background:transparent;color:#315d27;text-decoration:underline;cursor:pointer;font:inherit;font-size:12px">Sign out</button></form>
    </main>
</body>
</html>
