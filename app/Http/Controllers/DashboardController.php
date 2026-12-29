<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\BloodRequest;
use App\Models\DisasterReport;
use App\Models\Donor;
use App\Models\VolunteerProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Send each role to its own dashboard. General users see the shared one.
     */
    public function __invoke(Request $request): RedirectResponse|Response
    {
        $user = $request->user();

        return match ($user->role) {
            UserRole::Admin => to_route('admin.dashboard'),
            UserRole::Volunteer => to_route('volunteer.dashboard'),
            UserRole::User => Inertia::render('Dashboard', [
                'stats' => [
                    'my_reports' => DisasterReport::query()->where('user_id', $user->id)->count(),
                    'approved_reports' => DisasterReport::query()->where('user_id', $user->id)->where('status', 'approved')->count(),
                    'my_requests' => BloodRequest::query()->where('user_id', $user->id)->count(),
                    'open_requests' => BloodRequest::query()->open()->count(),
                    'donor_registered' => Donor::query()->where('user_id', $user->id)->exists(),
                    'volunteer_status' => VolunteerProfile::query()->where('user_id', $user->id)->value('status')?->value ?? 'none',
                ],
                'recentReports' => DisasterReport::query()
                    ->where('user_id', $user->id)
                    ->latest()
                    ->limit(5)
                    ->get(['id', 'title', 'severity', 'status', 'district', 'created_at'])
                    ->map(fn (DisasterReport $r) => [
                        'id' => $r->id,
                        'title' => $r->title,
                        'severity' => $r->severity->value,
                        'status' => $r->status->value,
                        'district' => $r->district,
                        'created_at' => $r->created_at->diffForHumans(),
                    ]),
            ]),
        };
    }
}
