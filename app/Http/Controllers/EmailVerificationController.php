<?php

namespace App\Http\Controllers;

use Illuminate\Auth\Events\Verified;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Throwable;

class EmailVerificationController extends Controller
{
    private const OTP_TTL_MINUTES = 10;
    private const RESEND_COOLDOWN_SECONDS = 60;
    private const MAX_ATTEMPTS = 5;

    public function notice(Request $request)
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return redirect()->route('user-dash');
        }

        $otp = DB::table('email_verification_otps')->where('user_id', $user->id)->first();
        $deliveryFailed = false;
        if (! $otp || now()->greaterThan($otp->expires_at)) {
            $deliveryFailed = ! $this->sendOtp($user, false);
        }

        return view('auth.verify-email', compact('deliveryFailed'));
    }

    public function verify(Request $request)
    {
        $data = $request->validate([
            'otp' => ['required', 'digits:6'],
        ], [
            'otp.required' => 'Enter the six-digit code sent to your email.',
            'otp.digits' => 'The verification code must contain exactly six digits.',
        ]);

        $user = $request->user();
        if ($user->hasVerifiedEmail()) {
            return redirect()->route('user-dash');
        }

        $result = DB::transaction(function () use ($user, $data) {
            $otp = DB::table('email_verification_otps')->where('user_id', $user->id)->lockForUpdate()->first();

            if (! $otp) {
                return 'missing';
            }
            if (now()->greaterThan($otp->expires_at)) {
                DB::table('email_verification_otps')->where('user_id', $user->id)->delete();
                return 'expired';
            }
            if ((int) $otp->attempts >= self::MAX_ATTEMPTS) {
                return 'locked';
            }
            if (! Hash::check($data['otp'], $otp->code_hash)) {
                DB::table('email_verification_otps')->where('user_id', $user->id)->increment('attempts');
                return 'invalid';
            }

            DB::table('email_verification_otps')->where('user_id', $user->id)->delete();
            $user->markEmailAsVerified();
            return 'verified';
        });

        if ($result === 'verified') {
            event(new Verified($user));
            return redirect()->route('user-dash')->with('status', 'email-verified');
        }

        $messages = [
            'missing' => 'No active verification code was found. Request a new code.',
            'expired' => 'That verification code has expired. Request a new code.',
            'locked' => 'Too many incorrect attempts. Request a new code to continue.',
            'invalid' => 'That verification code is incorrect. Please try again.',
        ];

        throw ValidationException::withMessages(['otp' => $messages[$result] ?? 'Unable to verify this code.']);
    }

    public function resend(Request $request)
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->route('user-dash');
        }

        $sent = $this->sendOtp($request->user(), true);
        if (! $sent) {
            return back()->withErrors(['otp' => 'Please wait one minute before requesting another code.']);
        }

        return back()->with('status', 'verification-code-sent');
    }

    private function sendOtp($user, bool $enforceCooldown): bool
    {
        $existing = DB::table('email_verification_otps')->where('user_id', $user->id)->first();
        if ($enforceCooldown && $existing && now()->diffInSeconds($existing->last_sent_at) < self::RESEND_COOLDOWN_SECONDS) {
            return false;
        }

        $code = (string) random_int(100000, 999999);
        $now = now();

        DB::table('email_verification_otps')->updateOrInsert(
            ['user_id' => $user->id],
            [
                'code_hash' => Hash::make($code),
                'expires_at' => $now->copy()->addMinutes(self::OTP_TTL_MINUTES),
                'attempts' => 0,
                'last_sent_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );

        try {
            Mail::raw(
                "Hello {$user->name},\n\nYour Bantay Basura email verification code is: {$code}\n\nThis code expires in " . self::OTP_TTL_MINUTES . " minutes. You have up to " . self::MAX_ATTEMPTS . " attempts. If you did not create this account, you can ignore this email.\n\nBantay Basura",
                function ($message) use ($user) {
                    $message->to($user->email)->subject('Your Bantay Basura verification code');
                }
            );
        } catch (Throwable $exception) {
            report($exception);
            DB::table('email_verification_otps')->where('user_id', $user->id)->delete();
            return false;
        }

        return true;
    }
}
