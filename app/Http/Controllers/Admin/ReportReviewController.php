<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ApprovalStatus;
use App\Http\Controllers\Controller;
use App\Models\DisasterReport;
use App\Notifications\ReportReviewed;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Approval queue for disaster reports. Only approved reports reach the public map.
 */
class ReportReviewController extends Controller
{
    public function index(Request $request): Response
    {
        $status = $request->validate([
            'status' => ['nullable', Rule::enum(ApprovalStatus::class)],
        ])['status'] ?? ApprovalStatus::Pending->value;

        $reports = DisasterReport::query()
            ->with('user:id,name,phone')
            ->where('status', $status)
            ->oldest()
            ->paginate(10)
            ->withQueryString()
            ->through(fn (DisasterReport $r) => [
                'id' => $r->id,
                'title' => $r->title,
                'description' => $r->description,
                'severity' => $r->severity->value,
                'division' => $r->division,
                'district' => $r->district,
                'upazila' => $r->upazila,
                'latitude' => $r->latitude,
                'longitude' => $r->longitude,
                'image_url' => $r->image_url,
                'status' => $r->status->value,
                'rejection_reason' => $r->rejection_reason,
                'reporter' => $r->user->name,
                'reporter_phone' => $r->user->phone,
                'created_at' => $r->created_at->diffForHumans(),
                'url' => route('reports.show', $r),
            ]);

        return Inertia::render('admin/reports/Index', [
            'reports' => $reports,
            'status' => $status,
            'counts' => [
                'pending' => DisasterReport::query()->where('status', 'pending')->count(),
                'approved' => DisasterReport::query()->where('status', 'approved')->count(),
                'rejected' => DisasterReport::query()->where('status', 'rejected')->count(),
            ],
        ]);
    }

    public function approve(Request $request, DisasterReport $report): RedirectResponse
    {
        $report->update([
            'status' => ApprovalStatus::Approved,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
            'rejection_reason' => null,
        ]);

        $report->user->notify(new ReportReviewed($report));

        return back()->with('status', 'Report approved and published to the map.');
    }

    public function reject(Request $request, DisasterReport $report): RedirectResponse
    {
        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'min:5', 'max:255'],
        ]);

        $report->update([
            'status' => ApprovalStatus::Rejected,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
            'rejection_reason' => $validated['rejection_reason'],
        ]);

        $report->user->notify(new ReportReviewed($report));

        return back()->with('status', 'Report rejected.');
    }
}
