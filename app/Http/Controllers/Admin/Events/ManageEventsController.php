<?php

namespace App\Http\Controllers\Admin\Events;

use App\Models\Contest;
use App\Models\ContestEntry;
use App\Models\Event;
use App\Services\Admin\AdminAudit;
use App\Services\Events\ContestRanking;
use App\Services\Events\ContestWorkflow;
use App\Services\Events\EventMedia;
use App\Support\Views\Flash;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ManageEventsController
{
    public function index(): View
    {
        return view('admin::events.index', [
            'events' => Event::withCount('contests')->latest('id')->paginate(20, pageName: 'events'),
            'contests' => Contest::with('event')->latest('id')->paginate(20, pageName: 'contests'),
        ]);
    }

    public function eventForm(?Event $event = null): View
    {
        return view('admin::events.form', ['event' => $event ?? new Event(['status' => 'draft', 'type' => 'online'])]);
    }

    public function saveEvent(Request $request, ?Event $event = null): RedirectResponse
    {
        $event ??= new Event();
        $data = $request->validate($this->commonRules($event) + [
            'description' => ['nullable', 'string', 'max:12000'],
            'type' => ['required', Rule::in(Event::TYPES)],
            'location' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::in(Event::STATUSES)],
            'registration_url' => ['nullable', 'url:http,https', 'max:2048'],
            'is_featured' => ['required', 'boolean'],
        ]);

        DB::transaction(function () use ($event, $data) {
            $record = $event->exists ? Event::lockForUpdate()->findOrFail($event->id) : $event;
            $this->save($record, $data, 'event');
        }, 3);

        return $this->saved(route('admin.events.index'));
    }

    public function deleteEvent(Event $event): RedirectResponse
    {
        DB::transaction(function () use ($event) {
            $event = Event::lockForUpdate()->findOrFail($event->id);
            if ($event->contests()->exists()) {
                throw ValidationException::withMessages(['event' => __('events.linked_contests')]);
            }
            $event->delete();
            AdminAudit::record('events', 'delete', 'event', $event->id, ['title' => $event->title]);
        }, 3);

        return $this->saved(route('admin.events.index'));
    }

    public function contestForm(?Contest $contest = null): View
    {
        $contest ??= new Contest();

        return view('admin::events.form', [
            'contest' => $contest, 'parentEvents' => Event::orderBy('title')->get(['id', 'title']),
            'entries' => $contest->exists ? $contest->entries()->with(['user:id,username', 'post:id,status'])
                ->latest('id')->paginate(20)->withQueryString() : null,
            'judges' => $contest->exists ? $contest->judges()->orderBy('username')->get(['users.id', 'username']) : collect(),
        ]);
    }

    public function saveContest(Request $request, ContestWorkflow $workflow, ?Contest $contest = null): RedirectResponse
    {
        $contest ??= new Contest();
        $data = $request->validate($this->commonRules($contest) + [
            'event_id' => ['required', 'integer', 'exists:events,id'],
            'brief' => ['nullable', 'string', 'max:12000'],
            'rules' => ['nullable', 'string', 'max:12000'],
            'entry_deadline' => ['required', 'date', 'after:starts_at', 'before:ends_at'],
            'status' => ['required', Rule::in(array_slice(Contest::STATUSES, 0, -1))],
            'judging_mode' => ['required', Rule::in(Contest::JUDGING_MODES)],
            'max_entries_per_user' => ['required', 'integer', 'between:1,65535'],
            'judge_weight' => ['required', 'integer', 'between:0,100'],
        ]);

        $id = DB::transaction(function () use ($contest, $data, $workflow) {
            $record = $contest->exists ? $workflow->lockManageable($contest) : $contest;
            $phases = array_flip(Contest::STATUSES);
            if ($phases[$data['status']] < $phases[$record->status]) {
                throw ValidationException::withMessages(['status' => __('events.phase_regression')]);
            }
            if (in_array($data['status'], ['voting', 'judging'], true) && now()->lt(Carbon::parse($data['entry_deadline'], config('app.timezone', 'UTC')))) {
                throw ValidationException::withMessages(['status' => __('events.phase_early')]);
            }
            $this->save($record, $data, 'contest');

            return $record->id;
        }, 3);

        return $this->saved(route('admin.events.contests.edit', $id));
    }

    public function deleteContest(Contest $contest, ContestWorkflow $workflow): RedirectResponse
    {
        DB::transaction(function () use ($contest, $workflow) {
            $contest = $workflow->lockManageable($contest);
            $contest->delete();
            AdminAudit::record('events', 'delete', 'contest', $contest->id, ['title' => $contest->title]);
        }, 3);

        return $this->saved(route('admin.events.index'));
    }

    public function review(Request $request, Contest $contest, int $entry, ContestWorkflow $workflow): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(array_slice(ContestEntry::STATUSES, 1))]]);
        $workflow->review($contest, $entry, $data['status']);

        return $this->saved(url()->previous(route('admin.events.contests.edit', $contest)));
    }

    public function assign(Request $request, Contest $contest, ContestWorkflow $workflow): RedirectResponse
    {
        $data = $request->validate(['user_id' => ['required', 'integer', 'min:1'], 'weight' => ['required', 'integer', 'between:1,65535']]);
        $workflow->assignJudge($contest, $data['user_id'], $data['weight']);

        return $this->saved(route('admin.events.contests.edit', $contest));
    }

    public function unassign(Contest $contest, int $judge, ContestWorkflow $workflow): RedirectResponse
    {
        $workflow->assignJudge($contest, $judge, null);

        return $this->saved(route('admin.events.contests.edit', $contest));
    }

    public function settle(Contest $contest, ContestWorkflow $workflow, ContestRanking $ranking): RedirectResponse
    {
        $workflow->settle($contest, $ranking);

        return $this->saved(route('admin.events.contests.edit', $contest));
    }

    private function commonRules(Event|Contest $record): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:120', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique($record->getTable())->ignore($record->id), ...($record instanceof Event ? [Rule::notIn(['calendar', 'bootstrap'])] : [])],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'cover_media_id' => ['nullable', 'integer', function ($attribute, $value, $fail) {
                if (! EventMedia::coverQuery()->whereKey($value)->exists()) {
                    $fail(__('events.post_ineligible'));
                }
            }],
        ];
    }

    private function save(Event|Contest $record, array $data, string $type): void
    {
        foreach (array_intersect(['starts_at', 'ends_at', 'entry_deadline'], array_keys($data)) as $field) {
            $data[$field] = Carbon::parse($data[$field], config('app.timezone', 'UTC'))->setTimezone(date_default_timezone_get());
        }
        $before = $record->only(array_keys($data));
        $action = $record->exists ? 'update' : 'create';
        $record->fill($data);
        if ($record->isDirty()) {
            $record->save();
            AdminAudit::record('events', $action, $type, $record->id, ['before' => $before, 'after' => $record->only(array_keys($data))]);
        }
    }

    private function saved(string $url): RedirectResponse
    {
        return redirect()->to($url)->with('flashMessage', (new Flash(content: __('events.saved')))->get());
    }
}
