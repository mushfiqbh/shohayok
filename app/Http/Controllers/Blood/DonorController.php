<?php

namespace App\Http\Controllers\Blood;

use App\Concerns\LocationRules;
use App\Enums\BloodGroup;
use App\Http\Controllers\Controller;
use App\Models\Donor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class DonorController extends Controller
{
    use LocationRules;

    /**
     * Search registered donors by blood group, district and availability.
     */
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'blood_group' => ['nullable', Rule::enum(BloodGroup::class)],
            'district' => ['nullable', 'string', 'max:60'],
            'available' => ['nullable', 'boolean'],
        ]);

        $donors = Donor::query()
            ->when($filters['blood_group'] ?? null, fn ($q, $g) => $q->where('blood_group', $g))
            ->when($filters['district'] ?? null, fn ($q, $d) => $q->where('district', $d))
            ->when($filters['available'] ?? false, fn ($q) => $q->available())
            ->orderByDesc('is_available')
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        $mine = Donor::query()->where('user_id', $request->user()->id)->first();

        return Inertia::render('blood/donors/Index', [
            'donors' => $donors->through(fn (Donor $d) => [
                'id' => $d->id,
                'name' => $d->name,
                'phone' => $d->phone,
                'blood_group' => $d->blood_group->value,
                'division' => $d->division,
                'district' => $d->district,
                'upazila' => $d->upazila,
                'is_available' => $d->is_available,
                'eligible' => $d->isEligibleToday(),
                'last_donated_at' => $d->last_donated_at?->toDateString(),
            ]),
            'filters' => [
                'blood_group' => $filters['blood_group'] ?? '',
                'district' => $filters['district'] ?? '',
                'available' => (bool) ($filters['available'] ?? false),
            ],
            'myDonorId' => $mine?->id,
        ]);
    }

    /**
     * Register or edit the signed-in user's donor profile.
     */
    public function edit(Request $request): Response
    {
        $donor = Donor::query()->where('user_id', $request->user()->id)->first();

        return Inertia::render('blood/donors/Register', [
            'donor' => $donor ? [
                'name' => $donor->name,
                'phone' => $donor->phone,
                'blood_group' => $donor->blood_group->value,
                'division' => $donor->division,
                'district' => $donor->district,
                'upazila' => $donor->upazila,
                'last_donated_at' => $donor->last_donated_at?->toDateString(),
                'is_available' => $donor->is_available,
            ] : null,
        ]);
    }

    public function save(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:20'],
            'blood_group' => ['required', Rule::enum(BloodGroup::class)],
            'last_donated_at' => ['nullable', 'date', 'before_or_equal:today'],
            'is_available' => ['sometimes', 'boolean'],
            ...$this->locationRules(),
            ...$this->coordinateRules(),
        ]);

        Donor::query()->updateOrCreate(
            ['user_id' => $request->user()->id],
            [...$validated, 'is_available' => $request->boolean('is_available')],
        );

        return to_route('blood.donors.edit')->with('status', 'Donor profile saved.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Donor::query()->where('user_id', $request->user()->id)->delete();

        return to_route('blood.donors.edit')->with('status', 'You have left the donor list.');
    }
}
