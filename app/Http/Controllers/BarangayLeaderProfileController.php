<?php

namespace App\Http\Controllers;

use App\Models\Barangay;
use App\Models\BarangayLeaderServiceRequest;
use App\Models\CleanupDrive;
use App\Models\User;
use App\Models\WasteReportUpdate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BarangayLeaderProfileController extends Controller
{
    public function show(Request $request): View
    {
        $leader = $request->user()->load('barangay');
        $barangayId = $leader->barangay_id;
        $stats = [
            'reports_updated' => $barangayId ? WasteReportUpdate::where('user_id', $leader->id)->distinct('waste_report_id')->count('waste_report_id') : 0,
            'drives_led' => CleanupDrive::where('organizer_id', $leader->id)->count(),
            'volunteers' => $barangayId ? User::where('role', 'volunteer')->where('barangay_id', $barangayId)->count() : 0,
        ];
        $requests = BarangayLeaderServiceRequest::with(['currentBarangay', 'requestedBarangay', 'reviewer'])
            ->where('leader_id', $leader->id)->latest()->limit(10)->get();
        $hasPendingRequest = BarangayLeaderServiceRequest::where('leader_id', $leader->id)->where('status', 'pending')->exists();

        return view('barangay-profile', [
            'profileUser' => $leader, 'stats' => $stats, 'requests' => $requests,
            'hasPendingRequest' => $hasPendingRequest, 'barangays' => Barangay::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request)
    {
        $user = $request->user();
        $request->merge(['mobile' => preg_replace('/[\s\-()]/', '', (string) $request->input('mobile'))]);
        $changingLoginDetails = $request->input('email') !== $user->email
            || preg_replace('/[\s\-()]/', '', (string) $request->input('mobile')) !== $user->mobile;
        $data = $request->validateWithBag('profile', [
            'first_name' => ['required', 'string', 'max:60'],
            'middle_name' => ['nullable', 'string', 'max:60'],
            'last_name' => ['required', 'string', 'max:60'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'mobile' => ['required', 'regex:/^(09\d{9}|\+639\d{9})$/', Rule::unique('users', 'mobile')->ignore($user->id)],
            'birthdate' => ['required', 'date', 'after:1900-01-01', 'before_or_equal:' . now()->subYears(13)->toDateString()],
            'sex' => ['nullable', Rule::in(['Female', 'Male', 'Prefer not to say'])],
            'address' => ['required', 'string', 'max:150'],
            'profile_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'current_password' => [$changingLoginDetails ? 'required' : 'nullable', 'current_password'],
        ], [
            'mobile.regex' => 'Enter a valid PH mobile number, like 0917 123 4567.',
            'birthdate.before_or_equal' => 'You must be at least 13 years old.',
            'profile_photo.max' => 'Your profile photo must be 5 MB or smaller.',
            'current_password.required' => 'Enter your current password to change your email address or mobile number.',
            'current_password.current_password' => 'Your current password is incorrect.',
        ]);

        $data['mobile'] = preg_replace('/[\s\-()]/', '', $data['mobile']);
        unset($data['current_password'], $data['profile_photo']);
        $data['name'] = trim($data['first_name'] . ' ' . $data['last_name']);

        if ($request->hasFile('profile_photo')) {
            $newPath = $request->file('profile_photo')->store('profile-photos', 'public');
            $oldPath = $user->profile_photo_path;
            $data['profile_photo_path'] = $newPath;
            $user->fill($data)->save();
            if ($oldPath) Storage::disk('public')->delete($oldPath);
        } else {
            $user->fill($data)->save();
        }

        return redirect()->route('barangay-profile')->with('success', 'Your profile information has been updated.');
    }

    public function updatePassword(Request $request)
    {
        $data = $request->validateWithBag('password', [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ], ['current_password.current_password' => 'Your current password is incorrect.']);

        $request->user()->forceFill(['password' => Hash::make($data['password'])])->save();
        return redirect()->route('barangay-profile')->with('password_success', 'Your password has been changed successfully.');
    }

    public function submitServiceRequest(Request $request)
    {
        $leader = $request->user();
        $data = $request->validateWithBag('serviceRequest', [
            'request_type' => ['required', Rule::in(['transfer', 'resignation'])],
            'requested_barangay_id' => ['nullable', 'required_if:request_type,transfer', 'exists:barangays,id'],
            'reason' => ['required', 'string', 'min:20', 'max:2000'],
        ]);

        if ($data['request_type'] === 'transfer' && (int) $data['requested_barangay_id'] === (int) $leader->barangay_id) {
            throw ValidationException::withMessages(['requested_barangay_id' => 'Choose a barangay different from your current assignment.']);
        }

        DB::transaction(function () use ($leader, $data) {
            User::query()->whereKey($leader->id)->lockForUpdate()->firstOrFail();
            $hasPending = BarangayLeaderServiceRequest::where('leader_id', $leader->id)->where('status', 'pending')->lockForUpdate()->exists();
            if ($hasPending) {
                throw ValidationException::withMessages(['request_type' => 'You already have a pending barangay assignment or resignation request. Wait for it to be reviewed.']);
            }
            BarangayLeaderServiceRequest::create([
                'leader_id' => $leader->id,
                'request_type' => $data['request_type'],
                'current_barangay_id' => $leader->barangay_id,
                'requested_barangay_id' => $data['request_type'] === 'transfer' ? $data['requested_barangay_id'] : null,
                'reason' => trim($data['reason']),
                'status' => 'pending',
            ]);
        });

        return redirect()->route('barangay-profile')->with('success', 'Your request has been submitted for administrative review. Your current role and barangay assignment have not changed.');
    }
}
