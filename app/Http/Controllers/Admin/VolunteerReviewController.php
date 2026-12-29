<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ApprovalStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\VolunteerProfile;
use App\Notifications\VolunteerApplicationReviewed;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class VolunteerReviewController extends Controller
{
    public function index(Request $request): Response
    {
        $status = $request->validate([
            'status' => ['nullable', Rule::enum(ApprovalStatus::class)],
        ])['status'] ?? ApprovalStatus::Pending->value;

        $profiles = VolunteerProfile::query()
            ->with('user:id,name,email,phone,role')
            ->where('status', $status)
            ->oldest()
            ->paginate(10)
            ->withQueryString()
            ->through(fn (VolunteerProfile $p) => [
                'id' => $p->id,
                'name' => $p->user->name,
                'email' => $p->user->email,
                'phone' => $p->user->phone,
                'role' => $p->user->role->value,
                'skills' => $p->skills,
                'division' => $p->division,
                'district' => $p->district,
                'upazila' => $p->upazila,
                'availability' => $p->availability->label(),
                'motivation' => $p->motivation,
                'status' => $p->status->value,
                'rejection_reason' => $p->rejection_reason,
                'applied' => $p->created_at->diffForHumans(),
            ]);

        return Inertia::render('admin/volunteers/Index', [
            'profiles' => $profiles,
            'status' => $status,
            'counts' => [
                'pending' => VolunteerProfile::query()->where('status', 'pending')->count(),
                'approved' => VolunteerProfile::query()->where('status', 'approved')->count(),
                'rejected' => VolunteerProfile::query()->where('status', 'rejected')->count(),
            ],
        ]);
    }

    public function approve(Request $request, VolunteerProfile $profile): RedirectResponse
    {
        $profile->update([
            'status' => ApprovalStatus::Approved,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
            'rejection_reason' => null,
        ]);

        $user = $profile->user;

        // Admins keep their role; everyone else becomes a volunteer.
        if ($user->role === UserRole::User) {
            $user->forceFill(['role' => UserRole::Volunteer])->save();
        }

        $user->notify(new VolunteerApplicationReviewed($profile));

        return back()->with('status', 'Volunteer approved.');
    }

    public function reject(Request $request, VolunteerProfile $profile): RedirectResponse
    {
        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'min:5', 'max:255'],
        ]);

        $profile->update([
            'status' => ApprovalStatus::Rejected,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
            'rejection_reason' => $validated['rejection_reason'],
        ]);

        // A previously approved volunteer who is now rejected goes back to general user.
        $user = $profile->user;

        if ($user->role === UserRole::Volunteer) {
            $user->forceFill(['role' => UserRole::User])->save();
        }

        $user->notify(new VolunteerApplicationReviewed($profile));

        return back()->with('status', 'Application rejected.');
    }
}
