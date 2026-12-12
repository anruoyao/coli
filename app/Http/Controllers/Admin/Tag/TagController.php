<?php

namespace App\Http\Controllers\Admin\Tag;

use App\Enums\Tag\TagStatus;
use App\Http\Controllers\Controller;
use App\Models\AdminConfigChangeLog;
use App\Models\Tag;
use App\Services\Admin\AdminAudit;
use App\Services\Tag\MergeTags;
use App\Support\Views\Flash;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class TagController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['active', 'banned'])],
            'sort' => ['nullable', Rule::in(['latest', 'posts', 'followers', 'featured', 'name'])],
        ]);
        $filters += ['q' => '', 'status' => '', 'sort' => 'latest'];
        $query = Tag::query()->when($filters['q'], fn ($query, $term) => $query->where(
            fn ($query) => $query->whereLike('name', '%'.$term.'%')->orWhereLike('slug', '%'.$term.'%')
        ))->when($filters['status'], fn ($query, $status) => $query->where('status', $status));
        match ($filters['sort']) {
            'posts' => $query->orderByDesc('posts_count'),
            'followers' => $query->orderByDesc('followers_count'),
            'featured' => $query->orderByDesc('is_featured'),
            'name' => $query->orderBy('name'),
            default => $query->latest('id'),
        };
        $tags = $query->orderByDesc('id')->paginate(25)->withQueryString();
        $stats = [
            'total' => Tag::count(),
            'banned' => Tag::where('status', TagStatus::BANNED)->count(),
            'featured' => Tag::active()->where('is_featured', true)->count(),
            'follows' => DB::table('tag_follows')->count(),
        ];

        return view('admin::tags.index', compact('tags', 'filters', 'stats'));
    }

    public function show(int $id)
    {
        $tag = Tag::findOrFail($id);
        $targets = Tag::active()->whereKeyNot($id)->orderByDesc('posts_count')->orderBy('name')->get(['id', 'name']);
        $logs = AdminConfigChangeLog::where('config_key', 'tags')->where(function ($query) use ($id) {
            $query->where('subject_id', $id)->orWhere('changes->target_id', $id);
        })->with('admin')->latest('id')->limit(30)->get();
        $recent = $tag->posts()->active()->where('posts.created_at', '>=', now()->subDays(7))->count();

        return view('admin::tags.show', compact('tag', 'targets', 'logs', 'recent'));
    }

    public function update(Request $request, int $id)
    {
        $data = $request->validate([
            'description' => ['nullable', 'string', 'max:10000'],
            'status' => ['required', Rule::enum(TagStatus::class)],
            'is_featured' => ['required', 'boolean'],
        ]);
        DB::transaction(function () use ($id, $data) {
            $tag = Tag::lockForUpdate()->findOrFail($id);
            $before = $tag->only(array_keys($data));
            $tag->update($data);
            AdminAudit::record('tags', 'updated', 'tag', $id, ['before' => $before, 'after' => $data]);
        }, 3);

        return back()->with('flashMessage', (new Flash(content: __('admin/tags.saved')))->get());
    }

    public function merge(Request $request, int $id, MergeTags $merge)
    {
        $data = $request->validate(['target_id' => ['required', 'integer', Rule::exists('tags', 'id')]]);
        $tag = $merge->execute($id, (int) $data['target_id']);

        return redirect()->route('admin.tags.show', $tag->id)
            ->with('flashMessage', (new Flash(content: __('admin/tags.merged')))->get());
    }
}
