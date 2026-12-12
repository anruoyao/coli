<?php

namespace App\Http\Controllers\Admin\Compliance;

use App\Enums\Compliance\DmcaStatus;
use App\Enums\Post\PostStatus;
use App\Http\Controllers\Controller;
use App\Models\AdminConfigChangeLog;
use App\Models\DmcaRequest;
use App\Models\Post;
use App\Models\User;
use App\Notifications\System\Compliance\DmcaNotification;
use App\Services\Admin\AdminAudit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class DmcaController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate(['status' => ['nullable', Rule::enum(DmcaStatus::class)]]);
        $status = $data['status'] ?? null;
        $complaints = DmcaRequest::query()->when($status, fn ($query) => $query->where('status', $status))
            ->latest('id')->paginate(25)->withQueryString();

        return view('admin::dmca.index', compact('complaints', 'status'));
    }

    public function show(DmcaRequest $complaint)
    {
        $complaint->load(['post', 'handler']);
        $history = AdminConfigChangeLog::where('config_key', 'dmca')->where('subject_type', 'dmca_request')
            ->where('subject_id', $complaint->id)->with('admin')->latest('id')->paginate(20);

        return view('admin::dmca.show', compact('complaint', 'history'));
    }

    public function decide(Request $request, DmcaRequest $complaint)
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(['accept', 'reject', 'restore', 'note'])],
            'resolution' => ['required', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($request, $data, $complaint) {
            $complaint = DmcaRequest::lockForUpdate()->findOrFail($complaint->id);
            $action = $data['action'];
            $status = $complaint->status;

            if ($action === 'note') {
                AdminAudit::record('dmca', 'note', 'dmca_request', $complaint->id, ['resolution' => $data['resolution']]);
                return;
            }

            $expected = $action === 'restore' ? DmcaStatus::TAKEDOWN : DmcaStatus::PENDING;
            if ($status !== $expected) {
                throw ValidationException::withMessages(['action' => __('compliance.invalid_status')]);
            }

            $post = $action !== 'reject' && $complaint->post_id ? Post::lockForUpdate()->find($complaint->post_id) : null;
            $next = match ($action) {
                'accept' => $post ? DmcaStatus::TAKEDOWN : DmcaStatus::ACCEPTED,
                'reject' => DmcaStatus::REJECTED,
                'restore' => DmcaStatus::RESTORED,
            };

            if ($next === DmcaStatus::TAKEDOWN) {
                $this->changePostStatus($post, PostStatus::ACTIVE, PostStatus::DMCA_REMOVED);
                AdminAudit::record('dmca', 'accepted', 'dmca_request', $complaint->id, ['post_id' => $post->id]);
            } elseif ($next === DmcaStatus::RESTORED) {
                $this->changePostStatus($post, PostStatus::DMCA_REMOVED, PostStatus::ACTIVE);
            }

            $complaint->update([
                'status' => $next,
                'resolution' => $data['resolution'],
                'handled_by' => $request->user()->id,
                'handled_at' => now(),
            ]);
            AdminAudit::record('dmca', $next->value, 'dmca_request', $complaint->id, [
                'before' => $status->value,
                'after' => $next->value,
                'post_id' => $complaint->post_id,
                'resolution' => $data['resolution'],
            ]);

            if ($next === DmcaStatus::TAKEDOWN) {
                Notification::send($post->user, new DmcaNotification($complaint->id, $post->id));
            }
        }, 3);

        return redirect()->route('admin.dmca.show', $complaint)->with('admin_notice', __('compliance.decision_saved'));
    }

    private function changePostStatus(?Post $post, PostStatus $expected, PostStatus $next): void
    {
        if ($post?->status !== $expected || $post->ad_id !== null) {
            throw ValidationException::withMessages(['action' => __('compliance.post_unavailable')]);
        }

        $post->status = $next;
        $post->save();

        $author = User::whereKey($post->user_id);
        if ($next === PostStatus::ACTIVE) {
            $author->increment('publications_count');
        } else {
            $author->where('publications_count', '>', 0)->decrement('publications_count');
        }
    }
}
