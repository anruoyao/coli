<?php

namespace App\Http\Controllers\Admin\Operations;

use App\Http\Controllers\Controller;
use App\Services\Admin\AdminAudit;
use App\Services\Admin\AdminList;
use App\Services\Admin\AdminReviews;
use App\Services\Admin\ModerationQueue;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ModerationController extends Controller
{
    public function __construct(private ModerationQueue $queue) {}

    public function index(Request $request)
    {
        $filters = $this->filters($request);
        $query = $this->queue->query($filters);
        if (($filters['type'] ?? null) === 'report') {
            $query->orderBy('queued_at')->orderByDesc('severity');
        } else {
            $query->orderByDesc('severity')->orderBy('queued_at');
        }
        $items = $query->orderBy('kind')->orderBy('id')->paginate(25)->appends($filters + ['filters' => 'apply']);
        $this->queue->describe($items->getCollection());

        return view('admin::operations.moderation', compact('filters', 'items'));
    }

    public function related(string $kind, int $id)
    {
        $reports = $this->queue->related($kind, $id)->paginate(20);

        return view('admin::operations.related-reports', compact('reports', 'kind', 'id'));
    }

    public function decide(Request $request, AdminReviews $reviews)
    {
        $data = $request->validate([
            'items' => ['required', 'array', 'max:50'],
            'items.*' => ['required', 'string', 'distinct', 'regex:/^(report|post|collection):[1-9][0-9]{0,17}$/D'],
            'decision' => ['required', Rule::in(['approve', 'reject'])],
            'level' => ['required', 'integer', Rule::in(array_keys(ModerationQueue::SEVERITIES))],
            'category' => ['required', Rule::in(array_keys(ModerationQueue::REASONS))],
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        return back()->with('admin_notice', $reviews->submit('moderation', $data) ? 'Decisions recorded.' : 'Submitted for second review.');
    }

    public function enqueue(string $kind, int $id)
    {
        $canManage = Gate::allows($kind === 'post' ? 'admin.posts.manage' : 'admin.collections.manage');
        abort_unless($canManage || ($kind === 'post' && Gate::check(['admin.moderation.view', 'admin.moderation.decide'])
            && $this->queue->reportTargetsPost($id)), 403);
        $this->queue->enqueue($kind, $id);

        return back()->with('admin_notice', 'Added to the moderation queue.');
    }

    public function export(Request $request)
    {
        $filters = $this->filters($request);
        AdminAudit::record('moderation', 'exported', changes: $filters);
        $rows = $this->queue->export($filters);

        return AdminList::csv('moderation.csv', ['Type', 'ID', 'Severity', 'Queued at'], $rows->map(fn ($item) => [
            $item->kind, $item->id, ModerationQueue::SEVERITIES[$item->severity], $item->queued_at,
        ]));
    }

    private function filters(Request $request): array
    {
        return AdminList::filters($request, 'moderation', [
            'type' => ['nullable', Rule::in(['content', ...array_keys(ModerationQueue::TYPES)])],
            'severity' => ['nullable', 'integer', Rule::in(array_keys(ModerationQueue::SEVERITIES))],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
            'reporter_id' => ['nullable', 'integer', 'min:1'],
        ]);
    }
}
