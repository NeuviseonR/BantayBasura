<?php

namespace App\Http\Controllers;

use App\Models\WasteReport;
use App\Models\WasteReportUpdate;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use App\Services\NominatimGeocodingService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class WasteReportController extends Controller
{
    /** value stored in the database => label shown to people */
    public const CATEGORIES = [
        'illegal_dumping'   => 'Illegal dumping',
        'overflowing_bin'   => 'Overflowing bin',
        'broken_bin'        => 'Broken trash bin',
        'plastic_waste'     => 'Plastic waste',
        'hazardous_waste'   => 'Hazardous waste',
        'missed_collection' => 'Missed collection',
        'other'             => 'Other',
    ];

    public function create(Request $request)
    {
        abort_unless($request->user()->barangay_id, 403, 'Please contact support to assign your account to a barangay before submitting a report.');
        return view('user-report', ['categories' => self::CATEGORIES]);
    }

    public function store(Request $request, NominatimGeocodingService $geocoding)
    {
        $data = $request->validate([
            'title'       => ['required', 'string', 'max:100'],
            'category'    => ['required', Rule::in(array_keys(self::CATEGORIES))],
            'description' => ['required', 'string', 'min:10', 'max:500'],
            'photo'       => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'], // 5 MB
            'latitude'    => ['required', 'numeric', 'between:-90,90'],
            'longitude'   => ['required', 'numeric', 'between:-180,180'],
        ], [
            'category.required'    => 'Please choose a category.',
            'description.min'      => 'Please add a little more detail (at least 10 characters).',
            'photo.required'       => 'Please add a photo of the problem.',
            'photo.image'          => 'That file isn\'t a picture.',
            'photo.mimes'          => 'Use a JPG, PNG or WEBP photo.',
            'photo.max'            => 'The photo is too big. Please use one under 5 MB.',
            'photo.uploaded'       => 'The photo couldn\'t be uploaded. It may be too large for the server.',
            'latitude.required'    => 'Please send your GPS location so the team can find the spot.',
            'longitude.required'   => 'Please send your GPS location so the team can find the spot.',
        ]);

        $user = $request->user();
        abort_unless($user->barangay_id, 403, 'Your account must be assigned to a barangay before submitting a report.');

        $path = $request->file('photo')->store('reports', 'public');
        $locationName = $geocoding->reverseGeocode($data['latitude'], $data['longitude']);

        try {
            $report = DB::transaction(function () use ($user, $data, $path, $locationName) {
                $report = WasteReport::create([
                    'user_id' => $user->id,
                    'barangay_id' => $user->barangay_id,
                    'title' => $data['title'],
                    'category' => $data['category'],
                    'description' => $data['description'],
                    'photo_path' => $path,
                    'latitude' => $data['latitude'],
                    'longitude' => $data['longitude'],
                    'location_name' => $locationName,
                    'status' => 'pending',
                ]);

                WasteReportUpdate::create([
                    'waste_report_id' => $report->id,
                    'user_id' => $user->id,
                    'event_type' => 'status',
                    'from_status' => null,
                    'to_status' => 'pending',
                    'message' => 'Report submitted. It is now waiting for the barangay team to review it.',
                    'visibility' => 'resident',
                ]);

                return $report;
            });
        } catch (\Throwable $exception) {
            Storage::disk('public')->delete($path);
            throw $exception;
        }

        return redirect()
            ->route('user-my-reports')
            ->with('success', 'Report ' . $report->reference . ' was submitted successfully.');
    }
}
