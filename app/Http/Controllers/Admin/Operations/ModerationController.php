<?php

namespace App\Http\Controllers\Admin\Operations;

use App\Http\Controllers\Controller;
use App\Services\Admin\AdminAudit;
use App\Services\Admin\AdminList;
use App\Services\Admin\AdminReviews;
use App\Services\Admin\ModerationQueue;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class ModerationController extends Controller
{
    public function __construct(private ModerationQueue $queue) {}

    public function index(Request $request)
    {
        $filters = $this->filters($request);
        $query = $this->queue->query($filters);
        if (($filters['type'] ?? null) === 'report' || ($filters['sla'] ?? null) === 'overdue') {
            $query->orderBy('queued_at')->orderByDesc('severity');
        } else {
            $query->orderByDesc('severity')->orderBy('queued_at');
        }
        $listParameters = $filters + ['filters' => 'apply'];
        $items = $query->orderBy('kind')->orderBy('id')->paginate(25)->appends($listParameters);
        if ($items->currentPage() > $items->lastPage()) {
            // A decision can remove the last row on the current page.
            $request->session()->keep(['admin_notice', 'errors', '_old_input']);

            return redirect()->route('admin.moderation.index', $listParameters + ['page' => $items->lastPage()]);
        }
        $this->queue->describe($items->getCollection());
        $queueContext = $listParameters + ['page' => $items->currentPage()];

        return view('admin::operations.moderation', compact('filters', 'items', 'queueContext'));
    }

    public function related(Request $request, string $kind, int $id)
    {
        $queueContext = $this->queueContext($request);
        $reports = $this->queue->related($kind, $id)->paginate(20);
        if ($queueContext !== null) {
            $reports->appends(['queue' => $queueContext]);
        }

        return view('admin::operations.related-reports', compact('reports', 'kind', 'id', 'queueContext'));
    }

    public function decide(Request $request, AdminReviews $reviews)
    {
        $canViewQueue = Gate::allows('admin.moderation.view');
        $context = $canViewQueue ? $this->queueContext($request) : null;
        try {
            $data = $request->validate([
                'items' => ['required', 'array', 'max:50'],
                'items.*' => ['required', 'string', 'distinct', 'regex:/^(report|post|collection):[1-9][0-9]{0,17}$/D'],
                'decision' => ['required', Rule::in(['approve', 'reject'])],
                'level' => ['required', 'integer', Rule::in(array_keys(ModerationQueue::SEVERITIES))],
                'category' => ['required', Rule::in(array_keys(ModerationQueue::REASONS))],
                'reason' => ['required', 'string', 'max:1000'],
            ], [], __('admin/moderation.validation_attributes'));
        } catch (ValidationException $exception) {
            if ($context !== null) {
                $exception->redirectTo(route('admin.moderation.index', $context));
            }

            throw $exception;
        }

        try {
            $applied = $reviews->submit('moderation', $data);
        } catch (HttpExceptionInterface $exception) {
            return $this->conflict($request, $exception, $canViewQueue ? route('admin.moderation.index', $context ?? []) : null);
        }

        return $this->returnToQueue($context)->with('admin_notice', __('admin/moderation.notices.'.($applied ? 'recorded' : 'second_review')));
    }

    public function enqueue(Request $request, string $kind, int $id)
    {
        $canManage = Gate::allows($kind === 'post' ? 'admin.posts.manage' : 'admin.collections.manage');
        abort_unless($canManage || ($kind === 'post' && Gate::check(['admin.moderation.view', 'admin.moderation.decide'])
            && $this->queue->reportTargetsPost($id)), 403);
        $canViewQueue = Gate::allows('admin.moderation.view');
        $context = $canViewQueue ? $this->queueContext($request) : null;
        try {
            $this->queue->enqueue($kind, $id);
        } catch (HttpExceptionInterface $exception) {
            $backUrl = $context !== null || ! $canManage
                ? route('admin.moderation.index', $context ?? [])
                : route($kind === 'post' ? 'admin.posts.index' : 'admin.collections.index');

            return $this->conflict($request, $exception, $backUrl);
        }

        return $this->returnToQueue($context)->with('admin_notice', __('admin/moderation.notices.queued'));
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
        return AdminList::filters($request, 'moderation', $this->filterRules(), __('admin/moderation.validation_attributes'));
    }

    private function filterRules(): array
    {
        return [
            'type' => ['nullable', 'string', Rule::in(['content', ...array_keys(ModerationQueue::TYPES)])],
            'severity' => ['nullable', 'integer', Rule::in(array_keys(ModerationQueue::SEVERITIES))],
            'sla' => ['nullable', 'string', Rule::in(['overdue'])],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
            'reporter_id' => ['nullable', 'integer', 'min:1'],
        ];
    }

    private function queueContext(Request $request): ?array
    {
        $context = $request->query()['queue'] ?? null;
        if ($context === null) {
            return null;
        }

        // Never trust a client-supplied return URL or allow save/reset on return.
        $validator = Validator::make(is_array($context) ? $context : [], $this->filterRules() + [
            'page' => ['nullable', 'integer', 'min:1'],
        ]);
        $parameters = $validator->fails() ? [] : array_filter($validator->validated(), fn ($value) => $value !== null && $value !== '');

        return $parameters + ['filters' => 'apply'];
    }

    private function returnToQueue(?array $context)
    {
        return $context === null ? back() : redirect()->route('admin.moderation.index', $context);
    }

    private function conflict(Request $request, HttpExceptionInterface $exception, ?string $backUrl)
    {
        if ($exception->getStatusCode() !== 409 || $request->expectsJson()) {
            throw $exception;
        }

        return response()->view('admin::operations.moderation-conflict', [
            'message' => $exception->getMessage(), 'backUrl' => $backUrl,
        ], 409, $exception->getHeaders());
    }
}
