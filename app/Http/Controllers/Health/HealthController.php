<?php

namespace App\Http\Controllers\Health;

use App\Enums\HospitalType;
use App\Http\Controllers\Controller;
use App\Models\Hospital;
use App\Support\Geo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class HealthController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'district' => ['nullable', 'string', 'max:60'],
            'type' => ['nullable', Rule::enum(HospitalType::class)],
            'emergency' => ['nullable', 'boolean'],
            'lat' => ['nullable', 'numeric', 'between:-90,90'],
            'lng' => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        $hospitals = Hospital::query()
            ->when($filters['district'] ?? null, fn ($q, $d) => $q->where('district', $d))
            ->when($filters['type'] ?? null, fn ($q, $t) => $q->where('type', $t))
            ->when($filters['emergency'] ?? false, fn ($q) => $q->where('has_emergency', true))
            ->orderBy('name')
            ->get();

        $lat = $filters['lat'] ?? null;
        $lng = $filters['lng'] ?? null;

        $list = $hospitals->map(fn (Hospital $h) => [
            'id' => $h->id,
            'name' => $h->name,
            'type' => $h->type->value,
            'phone' => $h->phone,
            'division' => $h->division,
            'district' => $h->district,
            'address' => $h->address,
            'lat' => $h->latitude,
            'lng' => $h->longitude,
            'has_emergency' => $h->has_emergency,
            'distance_km' => ($lat !== null && $lng !== null)
                ? Geo::distanceKm((float) $lat, (float) $lng, $h->latitude, $h->longitude)
                : null,
        ])->when(
            $lat !== null && $lng !== null,
            fn ($c) => $c->sortBy('distance_km')->values(),
        )->values();

        return Inertia::render('health/Index', [
            'guides' => config('first_aid'),
            'hospitals' => $list,
            'filters' => [
                'district' => $filters['district'] ?? '',
                'type' => $filters['type'] ?? '',
                'emergency' => (bool) ($filters['emergency'] ?? false),
            ],
            'types' => array_map(fn (HospitalType $t) => ['value' => $t->value, 'label' => ucfirst($t->value)], HospitalType::cases()),
        ]);
    }

    /** Admins can add hospitals and clinics. */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'type' => ['required', Rule::enum(HospitalType::class)],
            'phone' => ['nullable', 'string', 'max:60'],
            'division' => ['required', 'string', 'in:'.implode(',', array_keys(config('bd_locations.divisions')))],
            'district' => ['required', 'string', 'max:60'],
            'address' => ['required', 'string', 'max:255'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'has_emergency' => ['sometimes', 'boolean'],
        ]);

        Hospital::create([...$validated, 'has_emergency' => $request->boolean('has_emergency')]);

        return back()->with('status', 'Hospital added.');
    }
}
