<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BloodGroup;
use App\Http\Controllers\Controller;
use App\Models\Donor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class DonorManagementController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'blood_group' => ['nullable', Rule::enum(BloodGroup::class)],
            'district' => ['nullable', 'string', 'max:60'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $donors = Donor::query()
            ->when($filters['blood_group'] ?? null, fn ($q, $g) => $q->where('blood_group', $g))
            ->when($filters['district'] ?? null, fn ($q, $d) => $q->where('district', $d))
            ->when($filters['search'] ?? null, fn ($q, $s) => $q->where(fn ($q) => $q->where('name', 'like', "%{$s}%")->orWhere('phone', 'like', "%{$s}%")))
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString()
            ->through(fn (Donor $d) => [
                'id' => $d->id,
                'name' => $d->name,
                'phone' => $d->phone,
                'blood_group' => $d->blood_group->value,
                'division' => $d->division,
                'district' => $d->district,
                'last_donated_at' => $d->last_donated_at?->toDateString(),
                'eligible' => $d->isEligibleToday(),
                'is_available' => $d->is_available,
            ]);

        return Inertia::render('admin/donors/Index', [
            'donors' => $donors,
            'filters' => [
                'blood_group' => $filters['blood_group'] ?? '',
                'district' => $filters['district'] ?? '',
                'search' => $filters['search'] ?? '',
            ],
            'bloodGroups' => array_map(fn (BloodGroup $g) => $g->value, BloodGroup::cases()),
        ]);
    }

    public function toggle(Donor $donor): RedirectResponse
    {
        $donor->update(['is_available' => ! $donor->is_available]);

        return back()->with('status', $donor->is_available ? 'Donor listed as available.' : 'Donor hidden from search.');
    }
}
