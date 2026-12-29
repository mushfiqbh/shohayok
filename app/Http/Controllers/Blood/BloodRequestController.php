<?php

namespace App\Http\Controllers\Blood;

use App\Concerns\LocationRules;
use App\Enums\BloodGroup;
use App\Enums\RequestStatus;
use App\Enums\Urgency;
use App\Http\Controllers\Controller;
use App\Models\BloodRequest;
use App\Models\Donor;
use App\Notifications\BloodRequestPosted;
use App\Services\Sms\SmsGateway;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class BloodRequestController extends Controller
{
    use LocationRules;

    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'blood_group' => ['nullable', Rule::enum(BloodGroup::class)],
            'district' => ['nullable', 'string', 'max:60'],
            'urgency' => ['nullable', Rule::enum(Urgency::class)],
            'status' => ['nullable', Rule::enum(RequestStatus::class)],
        ]);

        $isAdmin = $request->user()->isAdmin();

        $requests = BloodRequest::query()
            ->with('user:id,name')
            ->when(! $isAdmin, fn ($q) => $q->open())
            ->when($filters['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->when($filters['blood_group'] ?? null, fn ($q, $g) => $q->where('blood_group', $g))
            ->when($filters['district'] ?? null, fn ($q, $d) => $q->where('district', $d))
            ->when($filters['urgency'] ?? null, fn ($q, $u) => $q->where('urgency', $u))
            ->orderByRaw("case when urgency = 'urgent' then 0 else 1 end")
            ->orderBy('needed_by')
            ->paginate(10)
            ->withQueryString()
            ->through(fn (BloodRequest $r) => [
                'id' => $r->id,
                'patient_name' => $r->patient_name,
                'blood_group' => $r->blood_group->value,
                'units' => $r->units,
                'division' => $r->division,
                'district' => $r->district,
                'upazila' => $r->upazila,
                'hospital' => $r->hospital,
                'contact_phone' => $r->contact_phone,
                'needed_by' => $r->needed_by->toDateString(),
                'urgency' => $r->urgency->value,
                'status' => $r->status->value,
                'notes' => $r->notes,
                'requester' => $r->user->name,
                'is_mine' => $r->user_id === request()->user()->id,
            ]);

        return Inertia::render('blood/requests/Index', [
            'requests' => $requests,
            'filters' => [
                'blood_group' => $filters['blood_group'] ?? '',
                'district' => $filters['district'] ?? '',
                'urgency' => $filters['urgency'] ?? '',
                'status' => $filters['status'] ?? '',
            ],
            'isAdmin' => $isAdmin,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('blood/requests/Create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'patient_name' => ['required', 'string', 'max:120'],
            'blood_group' => ['required', Rule::enum(BloodGroup::class)],
            'units' => ['required', 'integer', 'between:1,10'],
            'hospital' => ['required', 'string', 'max:150'],
            'contact_phone' => ['required', 'string', 'max:20'],
            'needed_by' => ['required', 'date', 'after_or_equal:today'],
            'urgency' => ['required', Rule::enum(Urgency::class)],
            'notes' => ['nullable', 'string', 'max:1000'],
            ...$this->locationRules(),
        ]);

        $blood = BloodRequest::create([
            ...$validated,
            'user_id' => $request->user()->id,
            'status' => RequestStatus::Open,
        ]);

        $this->alertDonors($blood, $request->user()->id);

        return to_route('blood.requests.index')->with('status', 'Blood request posted. Matching donors have been notified.');
    }

    public function update(Request $request, BloodRequest $bloodRequest): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::enum(RequestStatus::class)],
        ]);

        abort_unless(
            $bloodRequest->user_id === $request->user()->id || $request->user()->isAdmin(),
            403,
        );

        $bloodRequest->update(['status' => $validated['status']]);

        return back()->with('status', 'Request updated.');
    }

    /**
     * Notify available donors with the same blood group in the same district.
     * Urgent requests also send an SMS through the configured gateway.
     */
    private function alertDonors(BloodRequest $blood, int $requesterId): void
    {
        $donors = Donor::query()
            ->with('user')
            ->available()
            ->where('blood_group', $blood->blood_group)
            ->where('district', $blood->district)
            ->where('user_id', '!=', $requesterId)
            ->get();

        Notification::send($donors->pluck('user')->filter(), new BloodRequestPosted($blood));

        if ($blood->urgency === Urgency::Urgent) {
            $sms = app(SmsGateway::class);

            foreach ($donors as $donor) {
                $sms->send($donor->phone, "URGENT: {$blood->blood_group->value} blood needed at {$blood->hospital}, {$blood->district}. Call {$blood->contact_phone}.");
            }
        }
    }
}
