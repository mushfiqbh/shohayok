<?php

namespace App\Http\Controllers\Volunteer;

use App\Concerns\LocationRules;
use App\Enums\ApprovalStatus;
use App\Enums\Availability;
use App\Enums\VolunteerSkill;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\VolunteerProfile;
use App\Notifications\VolunteerApplicationSubmitted;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class VolunteerApplicationController extends Controller
{
    use LocationRules;

    public function show(Request $request): Response
    {
        $profile = VolunteerProfile::query()->where('user_id', $request->user()->id)->first();

        return Inertia::render('volunteer/Apply', [
            'profile' => $profile ? [
                'skills' => $profile->skills,
                'division' => $profile->division,
                'district' => $profile->district,
                'upazila' => $profile->upazila,
                'availability' => $profile->availability->value,
                'motivation' => $profile->motivation,
                'status' => $profile->status->value,
                'rejection_reason' => $profile->rejection_reason,
            ] : null,
            'skills' => array_map(fn (VolunteerSkill $s) => ['value' => $s->value, 'label' => str($s->value)->replace('_', ' ')->title()->toString()], VolunteerSkill::cases()),
            'availabilities' => array_map(fn (Availability $a) => ['value' => $a->value, 'label' => $a->label()], Availability::cases()),
        ]);
    }

    /**
     * Apply (or re-apply after a rejection). Admin approval is required.
     */
    public function store(Request $request): RedirectResponse
    {
        $existing = VolunteerProfile::query()->where('user_id', $request->user()->id)->first();

        if ($existing && $existing->status === ApprovalStatus::Approved) {
            return back()->with('status', 'You are already an approved volunteer.');
        }

        $validated = $request->validate([
            'skills' => ['required', 'array', 'min:1', 'max:8'],
            'skills.*' => [Rule::enum(VolunteerSkill::class)],
            'availability' => ['required', Rule::enum(Availability::class)],
            'motivation' => ['nullable', 'string', 'max:1000'],
            ...$this->locationRules(),
        ]);

        $profile = VolunteerProfile::query()->updateOrCreate(
            ['user_id' => $request->user()->id],
            [
                ...$validated,
                'status' => ApprovalStatus::Pending,
                'reviewed_by' => null,
                'reviewed_at' => null,
                'rejection_reason' => null,
            ],
        );

        Notification::send(
            User::query()->where('role', 'admin')->get(),
            new VolunteerApplicationSubmitted($profile->load('user')),
        );

        return to_route('volunteer.apply')->with('status', 'Application submitted. An admin will review it.');
    }
}
