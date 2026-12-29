<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BloodRequest;
use App\Models\DisasterReport;
use App\Models\Donor;
use App\Models\Task;
use App\Models\User;
use App\Models\VolunteerProfile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class AnalyticsController extends Controller
{
    public function dashboard(): Response
    {
        $since = now()->subDays(13)->startOfDay();

        $reportsPerDay = DB::table('disaster_reports')
            ->where('created_at', '>=', $since)
            ->selectRaw('date(created_at) as day, count(*) as total')
            ->groupBy('day')
            ->pluck('total', 'day');

        $days = collect(range(0, 13))->map(fn (int $i) => now()->subDays(13 - $i)->toDateString());

        $districts = DB::table('disaster_reports')
            ->selectRaw('district, count(*) as total')
            ->where('status', 'approved')
            ->groupBy('district')
            ->orderByDesc('total')
            ->limit(10)
            ->get()
            ->map(fn ($row) => ['district' => (string) $row->district, 'total' => (int) $row->total])
            ->values();

        return Inertia::render('admin/Dashboard', [
            'stats' => [
                'users' => User::query()->count(),
                'reports' => DisasterReport::query()->count(),
                'pending_reports' => DisasterReport::query()->where('status', 'pending')->count(),
                'volunteers' => VolunteerProfile::query()->approved()->count(),
                'pending_volunteers' => VolunteerProfile::query()->where('status', 'pending')->count(),
                'donors' => Donor::query()->count(),
                'open_requests' => BloodRequest::query()->open()->count(),
                'open_tasks' => Task::query()->where('status', '!=', 'done')->count(),
            ],
            'severity' => DB::table('disaster_reports')
                ->selectRaw('severity, count(*) as total')
                ->groupBy('severity')
                ->pluck('total', 'severity'),
            'districts' => $districts,
            'timeline' => [
                'labels' => $days->map(fn (string $d) => Carbon::parse($d)->format('d M'))->values(),
                'values' => $days->map(fn (string $d) => (int) ($reportsPerDay[$d] ?? 0))->values(),
            ],
            'bloodGroups' => Donor::query()
                ->selectRaw('blood_group, count(*) as total')
                ->groupBy('blood_group')
                ->pluck('total', 'blood_group'),
            'volunteerAvailability' => VolunteerProfile::query()
                ->approved()
                ->selectRaw('availability, count(*) as total')
                ->groupBy('availability')
                ->pluck('total', 'availability'),
            'recentReports' => DisasterReport::query()
                ->with('user:id,name')
                ->latest()
                ->limit(5)
                ->get()
                ->map(fn (DisasterReport $r) => [
                    'id' => $r->id,
                    'title' => $r->title,
                    'severity' => $r->severity->value,
                    'status' => $r->status->value,
                    'district' => $r->district,
                    'reporter' => $r->user?->name ?? 'Unknown',
                    'created_at' => $r->created_at->diffForHumans(),
                ])
                ->values(),
        ]);
    }
}
