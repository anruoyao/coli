<?php

namespace App\Http\Controllers\Api\User\Events;

use App\Models\Contest;
use App\Models\Event;
use App\Services\Events\EventMedia;
use App\Traits\Http\Api\SupportsApiResponses;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class EventController
{
    use SupportsApiResponses;

    public function index(): JsonResponse
    {
        $events = Event::published()->with('cover')->orderByDesc('is_featured')
            ->orderByRaw('CASE WHEN ends_at > ? THEN 0 ELSE 1 END', [now()])
            ->orderBy('starts_at')->orderBy('id')->simplePaginate(18);

        return $this->responseSuccess(['data' => $events->getCollection()->map($this->summary(...)), 'more' => $events->hasMorePages()]);
    }

    public function show(Event $event): JsonResponse
    {
        abort_unless($event->status === 'published', 404);
        $contests = $event->contests()->where('status', '!=', 'draft')->with('cover')
            ->orderBy('starts_at')->orderBy('id')->simplePaginate(18);

        return $this->responseSuccess(['data' => $this->summary($event->load('cover')) + [
            'description' => $event->description, 'registration_url' => $event->registration_url,
            'contests' => $contests->getCollection()->map(fn (Contest $contest) => [
                'title' => $contest->title, 'slug' => $contest->slug, 'status' => $contest->status,
                'starts_at' => $contest->starts_at->toIso8601String(), 'cover' => EventMedia::imageUrl($contest->cover),
            ]),
        ], 'more' => $contests->hasMorePages()]);
    }

    public function calendar(Request $request): JsonResponse
    {
        $data = $request->validate(['month' => ['required', 'date_format:Y-m', 'regex:/^20\d\d-\d\d$/']]);
        $zone = config('app.timezone', 'UTC');
        $monthStart = Carbon::createFromFormat('!Y-m', $data['month'], $zone);
        $from = $monthStart->copy()->setTimezone(date_default_timezone_get());
        $to = $monthStart->addMonth()->setTimezone(date_default_timezone_get());
        $events = Event::published()->where('starts_at', '<', $to)
            ->where('ends_at', '>=', $from)
            ->orderBy('starts_at')->orderBy('id')->get(['slug', 'title', 'starts_at', 'ends_at']);
        $contests = Contest::published()->where('starts_at', '<', $to)
            ->where('ends_at', '>=', $from)
            ->orderBy('starts_at')->orderBy('id')->get(['slug', 'title', 'starts_at', 'ends_at', 'entry_deadline']);

        $items = $events->toBase()->concat($contests)->sortBy('starts_at')->values()->map(fn (Event|Contest $item) => [
            'kind' => $item instanceof Event ? 'event' : 'contest', 'slug' => $item->slug, 'title' => $item->title,
            'starts_on' => $item->starts_at->copy()->setTimezone($zone)->toDateString(), 'ends_on' => $item->ends_at->copy()->setTimezone($zone)->toDateString(),
            'entry_deadline' => $item->entry_deadline?->copy()->setTimezone($zone)->toDateString(),
        ]);

        return $this->responseSuccess(['data' => $items, 'month' => $data['month']]);
    }

    private function summary(Event $event): array
    {
        return [
            'title' => $event->title, 'slug' => $event->slug, 'type' => $event->type, 'location' => $event->location,
            'starts_at' => $event->starts_at->toIso8601String(), 'ends_at' => $event->ends_at->toIso8601String(),
            'is_featured' => $event->is_featured, 'cover' => EventMedia::imageUrl($event->cover),
        ];
    }
}
