<?php

namespace App\Http\Controllers\Reports;

use App\Concerns\LocationRules;
use App\Enums\ApprovalStatus;
use App\Enums\ReportSeverity;
use App\Http\Controllers\Controller;
use App\Models\DisasterReport;
use App\Models\User;
use App\Notifications\ReportSubmitted;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class DisasterReportController extends Controller
{
    use LocationRules;

    /**
     * Public map of approved reports, or the signed-in user's own reports.
     */
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'scope' => ['nullable', Rule::in(['public', 'mine'])],
            'severity' => ['nullable', Rule::enum(ReportSeverity::class)],
            'district' => ['nullable', 'string', 'max:60'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $scope = $filters['scope'] ?? 'public';

        $reports = DisasterReport::query()
            ->with('user:id,name')
            ->when($scope === 'mine', fn ($q) => $q->where('user_id', $request->user()->id))
            ->when($scope === 'public', fn ($q) => $q->approved())
            ->when($filters['severity'] ?? null, fn ($q, $s) => $q->where('severity', $s))
            ->when($filters['district'] ?? null, fn ($q, $d) => $q->where('district', $d))
            ->when($filters['search'] ?? null, fn ($q, $s) => $q->where('title', 'like', "%{$s}%"))
            ->latest()
            ->paginate(9)
            ->withQueryString();

        $markers = DisasterReport::query()
            ->approved()
            ->latest()
            ->limit(500)
            ->get(['id', 'title', 'severity', 'district', 'latitude', 'longitude'])
            ->map(fn (DisasterReport $r) => [
                'id' => $r->id,
                'title' => $r->title,
                'severity' => $r->severity->value,
                'colour' => $r->severity->colour(),
                'district' => $r->district,
                'lat' => $r->latitude,
                'lng' => $r->longitude,
                'url' => route('reports.show', $r),
            ]);

        return Inertia::render('reports/Index', [
            'reports' => $reports,
            'markers' => $markers,
            'scope' => $scope,
            'filters' => [
                'severity' => $filters['severity'] ?? '',
                'district' => $filters['district'] ?? '',
                'search' => $filters['search'] ?? '',
            ],
            'severities' => array_map(fn (ReportSeverity $s) => ['value' => $s->value, 'colour' => $s->colour()], ReportSeverity::cases()),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('reports/Create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'min:20', 'max:2000'],
            'severity' => ['required', Rule::enum(ReportSeverity::class)],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            ...$this->locationRules(),
            ...$this->coordinateRules(required: true),
        ]);

        $imagePath = $request->file('image')?->store('reports', 'public');

        $report = DisasterReport::create([
            ...collect($validated)->except('image')->all(),
            'user_id' => $request->user()->id,
            'image_path' => $imagePath,
            'status' => ApprovalStatus::Pending,
        ]);

        Notification::send(User::query()->where('role', 'admin')->get(), new ReportSubmitted($report));

        return to_route('reports.show', $report)
            ->with('status', 'Report submitted. It will appear on the public map once an admin approves it.');
    }

    public function show(Request $request, DisasterReport $report): Response
    {
        $user = $request->user();

        // Pending or rejected reports are only visible to their author and admins.
        abort_unless(
            $report->status === ApprovalStatus::Approved
                || $report->user_id === $user->id
                || $user->isAdmin(),
            404,
        );

        $report->load(['user:id,name', 'reviewer:id,name']);

        return Inertia::render('reports/Show', [
            'report' => $report,
            'canDelete' => $report->user_id === $user->id && $report->status === ApprovalStatus::Pending,
        ]);
    }

    public function destroy(Request $request, DisasterReport $report): RedirectResponse
    {
        abort_unless(
            $report->user_id === $request->user()->id && $report->status === ApprovalStatus::Pending,
            403,
        );

        $report->delete();

        return to_route('reports.index', ['scope' => 'mine'])->with('status', 'Report deleted.');
    }
}
