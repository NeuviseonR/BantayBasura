<?php

namespace App\Http\Controllers;

use App\Models\AccountVerificationCase;
use App\Models\AccountVerificationEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ResidentAccountVerificationController extends Controller
{
    public function index(Request $request): View
    {
        $cases = AccountVerificationCase::query()
            ->with('events.actor')
            ->where('user_id', $request->user()->id)
            ->latest()
            ->paginate(10);

        return view('user-account-verification', compact('cases'));
    }

    public function respond(Request $request, AccountVerificationCase $verificationCase)
    {
        $data = $request->validate([
            'response' => ['required', 'string', 'min:10', 'max:2000'],
        ]);

        DB::transaction(function () use ($request, $verificationCase, $data) {
            $case = AccountVerificationCase::query()->lockForUpdate()->findOrFail($verificationCase->id);

            if ((int) $case->user_id !== (int) $request->user()->id || $case->status !== 'needs_information') {
                throw ValidationException::withMessages(['response' => 'This case is not currently accepting an additional response.']);
            }

            $case->update([
                'status' => 'pending',
                'reviewed_at' => null,
            ]);

            AccountVerificationEvent::create([
                'account_verification_case_id' => $case->id,
                'actor_id' => $request->user()->id,
                'event_type' => 'user_response',
                'from_status' => 'needs_information',
                'to_status' => 'pending',
                'message' => trim($data['response']),
            ]);
        });

        return redirect()->route('user-account-verification')->with('success', 'Your additional information has been submitted for review.');
    }
}
