<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\District;
use App\Models\Division;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LocationController extends Controller
{
    /**
     * Forced full-page map (default location na thakle middleware ekhane pathay).
     */
    public function setup(Request $request)
    {
        if ($request->user('web')->locations()->where('is_default', true)->exists()) {
            return redirect()->route('user.home');
        }

        return view('user.location.setup');
    }

    /**
     * Notun location add ba purano location update (id thakle update).
     * address = nearest District + Division, label = user-er deoa naam (BADHYOTAMULOK).
     * Save howa location-i "selected" (default) hoy.
     */
    public function store(Request $request)
    {
        // Faka ba shudhu space hole-o label "required" e atkabe
        if (is_string($request->input('label'))) {
            $request->merge(['label' => trim($request->input('label'))]);
        }

        $data = $request->validate([
            'id' => ['nullable', 'integer'],
            'label' => ['required', 'string', 'max:30'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ], [
            'label.required' => 'লোকেশনের একটি নাম দিন (যেমন: বাসা, অফিস)।',
            'label.max' => 'নাম সর্বোচ্চ ৩০ অক্ষরের হতে পারবে।',
        ]);

        $user = $request->user('web');
        $lat = (float) $data['latitude'];
        $lng = (float) $data['longitude'];

        // Pin-er sobcheye kachher District (haversine, km)
        $district = District::query()
            ->selectRaw(
                'districts.*, (6371 * acos(LEAST(1, cos(radians(?)) * cos(radians(lat)) * cos(radians(lon) - radians(?)) + sin(radians(?)) * sin(radians(lat))))) AS distance_km',
                [$lat, $lng, $lat]
            )
            ->whereNotNull('lat')
            ->whereNotNull('lon')
            ->orderBy('distance_km')
            ->first();

        $address = 'অজানা লোকেশন';
        $divisionId = null;
        $districtId = null;

        if ($district) {
            $districtId = $district->id;
            $divisionId = $district->division_id;

            $division = Division::find($divisionId);

            $address = $district->bn_name;
            if ($division) {
                $address .= ', '.$division->bn_name;
            }
        }

        $payload = [
            'label' => $data['label'],
            'address' => $address,
            'division_id' => $divisionId,
            'district_id' => $districtId,
            'latitude' => $lat,
            'longitude' => $lng,
            'is_default' => true,
        ];

        DB::transaction(function () use ($user, $data, $payload) {
            User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $user->locations()->update(['is_default' => false]);

            if (! empty($data['id'])) {
                // Nijer location-i update hobe (onner-ta na)
                $user->locations()->findOrFail($data['id'])->update($payload);
            } else {
                if ($user->locations()->count() >= 20) {
                    throw ValidationException::withMessages(['label' => 'সর্বোচ্চ ২০টি লোকেশন রাখা যাবে।']);
                }
                $user->locations()->create($payload);
            }
        });

        return response()->json(['redirect' => route('user.home')]);
    }

    /**
     * Map na khule dropdown theke ekdhakkay location select kora.
     */
    public function setDefault(Request $request, $id)
    {
        $user = $request->user('web');
        $location = $user->locations()->findOrFail($id);

        DB::transaction(function () use ($user, $location) {
            User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $user->locations()->update(['is_default' => false]);
            $location->update(['is_default' => true]);
        });

        return redirect()->route('user.home');
    }
}
