<?php

namespace App\Http\Controllers\Relief;

use App\Concerns\LocationRules;
use App\Enums\OfferStatus;
use App\Enums\ReliefCategory;
use App\Enums\RequestStatus;
use App\Enums\Urgency;
use App\Http\Controllers\Controller;
use App\Models\ReliefNeed;
use App\Models\ReliefOffer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ReliefController extends Controller
{
    use LocationRules;

    /**
     * Offers (who gives what) and needs (where help is required), with
     * possible matches: open needs matched with available offers in the same
     * district and category.
     */
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'category' => ['nullable', Rule::enum(ReliefCategory::class)],
            'district' => ['nullable', 'string', 'max:60'],
        ]);

        $category = $filters['category'] ?? null;
        $district = $filters['district'] ?? null;

        $offers = ReliefOffer::query()
            ->with('user:id,name')
            ->where('status', OfferStatus::Available)
            ->when($category, fn ($q, $c) => $q->where('category', $c))
            ->when($district, fn ($q, $d) => $q->where('district', $d))
            ->latest()
            ->get();

        $needs = ReliefNeed::query()
            ->with('user:id,name')
            ->where('status', RequestStatus::Open)
            ->when($category, fn ($q, $c) => $q->where('category', $c))
            ->when($district, fn ($q, $d) => $q->where('district', $d))
            ->orderByRaw("case when urgency = 'urgent' then 0 else 1 end")
            ->latest()
            ->get();

        $matches = $needs->map(function (ReliefNeed $need) {
            $matching = ReliefOffer::query()
                ->where('status', OfferStatus::Available)
                ->where('category', $need->category)
                ->where('district', $need->district)
                ->limit(5)
                ->get(['id', 'title', 'quantity', 'contact_phone']);

            return [
                'need_id' => $need->id,
                'need_title' => $need->title,
                'district' => $need->district,
                'offers' => $matching->map(fn ($o) => ['id' => $o->id, 'title' => $o->title, 'quantity' => $o->quantity])->values(),
            ];
        })->filter(fn (array $m) => count($m['offers']) > 0)->values();

        return Inertia::render('relief/Index', [
            'offers' => $offers->map(fn (ReliefOffer $o) => [
                'id' => $o->id,
                'category' => $o->category->value,
                'title' => $o->title,
                'quantity' => $o->quantity,
                'district' => $o->district,
                'upazila' => $o->upazila,
                'contact_phone' => $o->contact_phone,
                'notes' => $o->notes,
                'provider' => $o->user->name,
                'is_mine' => $o->user_id === $request->user()->id,
            ])->values(),
            'needs' => $needs->map(fn (ReliefNeed $n) => [
                'id' => $n->id,
                'category' => $n->category->value,
                'title' => $n->title,
                'quantity' => $n->quantity,
                'district' => $n->district,
                'upazila' => $n->upazila,
                'urgency' => $n->urgency->value,
                'contact_phone' => $n->contact_phone,
                'notes' => $n->notes,
                'requester' => $n->user->name,
                'is_mine' => $n->user_id === $request->user()->id,
            ])->values(),
            'matches' => $matches,
            'filters' => ['category' => $category ?? '', 'district' => $district ?? ''],
            'categories' => array_map(fn (ReliefCategory $c) => ['value' => $c->value, 'label' => ucfirst($c->value)], ReliefCategory::cases()),
            'isAdmin' => $request->user()->isAdmin(),
        ]);
    }

    public function create(Request $request): Response
    {
        $type = $request->query('type') === 'need' ? 'need' : 'offer';

        return Inertia::render('relief/Create', [
            'type' => $type,
            'categories' => array_map(fn (ReliefCategory $c) => ['value' => $c->value, 'label' => ucfirst($c->value)], ReliefCategory::cases()),
        ]);
    }

    public function storeOffer(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'category' => ['required', Rule::enum(ReliefCategory::class)],
            'title' => ['required', 'string', 'max:150'],
            'quantity' => ['required', 'string', 'max:100'],
            'contact_phone' => ['required', 'string', 'max:20'],
            'notes' => ['nullable', 'string', 'max:1000'],
            ...$this->locationRules(),
        ]);

        ReliefOffer::create([...$validated, 'user_id' => $request->user()->id, 'status' => OfferStatus::Available]);

        return to_route('relief.index')->with('status', 'Relief offer posted.');
    }

    public function storeNeed(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'category' => ['required', Rule::enum(ReliefCategory::class)],
            'title' => ['required', 'string', 'max:150'],
            'quantity' => ['required', 'string', 'max:100'],
            'urgency' => ['required', Rule::enum(Urgency::class)],
            'contact_phone' => ['required', 'string', 'max:20'],
            'notes' => ['nullable', 'string', 'max:1000'],
            ...$this->locationRules(),
        ]);

        ReliefNeed::create([...$validated, 'user_id' => $request->user()->id, 'status' => RequestStatus::Open]);

        return to_route('relief.index')->with('status', 'Relief need posted.');
    }

    public function closeOffer(Request $request, ReliefOffer $offer): RedirectResponse
    {
        abort_unless($offer->user_id === $request->user()->id || $request->user()->isAdmin(), 403);

        $offer->update(['status' => OfferStatus::Closed]);

        return back()->with('status', 'Offer closed.');
    }

    public function fulfilNeed(Request $request, ReliefNeed $need): RedirectResponse
    {
        abort_unless($need->user_id === $request->user()->id || $request->user()->isAdmin(), 403);

        $need->update(['status' => RequestStatus::Fulfilled]);

        return back()->with('status', 'Need marked as fulfilled.');
    }
}
