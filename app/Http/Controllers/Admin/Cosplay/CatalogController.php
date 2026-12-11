<?php

namespace App\Http\Controllers\Admin\Cosplay;

use App\Actions\Cosplay\ManageEntries;
use App\Enums\Cosplay\EntryStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Cosplay\SaveEntryRequest;
use App\Models\AdminConfigChangeLog;
use App\Models\Character;
use App\Models\CosplayWork;
use App\Models\Media;
use App\Models\Series;
use App\Support\Views\Flash;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CatalogController extends Controller
{
    public function __construct(private ManageEntries $entries) {}

    public function index(Request $request)
    {
        $kind = $this->kind($request);
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::enum(EntryStatus::class)],
            'series_id' => ['nullable', 'integer', 'min:1'],
        ]);
        $model = $this->model($request);
        $query = $model::search($filters['q'] ?? null)->withCount('works')
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status));
        if ($kind === 'characters') {
            $query->with(['avatar', 'series'])->when($filters['series_id'] ?? null,
                fn ($query, $seriesId) => $query->where('series_id', $seriesId));
        } else {
            $query->with('cover');
        }

        return view('admin::cosplay.index', [
            'kind' => $kind,
            'entries' => $query->featuredFirst()->orderBy('name')->orderBy('id')->paginate(20)->withQueryString(),
            'series' => Series::orderBy('name')->get(['id', 'name']),
            'statuses' => EntryStatus::cases(),
            'filters' => $filters,
        ]);
    }

    public function edit(Request $request, ?int $id = null)
    {
        $model = $this->model($request);
        $entry = $id ? $model::findOrFail($id) : new $model();
        $mediaPost = $request->validate(['media_post' => ['nullable', 'integer', 'min:1']])['media_post'] ?? null;

        return view('admin::cosplay.edit', [
            'kind' => $this->kind($request),
            'entry' => $entry,
            'series' => Series::orderBy('name')->get(['id', 'name']),
            'statuses' => EntryStatus::cases(),
            'images' => Media::cosplayEntryImage()->when($mediaPost, fn ($query) => $query->where('mediaable_id', $mediaPost))
                ->latest('id')->paginate(12, ['*'], 'image_page')->withQueryString(),
        ]);
    }

    public function save(Request $request, ?int $id = null)
    {
        $request->validate(['alias_text' => ['nullable', 'string', 'max:26000']]);
        $aliases = collect(preg_split('/[\r\n,，]+/u', $request->input('alias_text') ?? ''))
            ->map(fn (string $alias) => trim($alias))
            ->filter(fn (string $alias) => $alias !== '')
            ->values()->all();
        $request->merge(['aliases' => $aliases]);
        $data = $request->validate(SaveEntryRequest::createFrom($request)->rules());
        $model = $this->model($request);
        $entry = DB::transaction(function () use ($model, $id, $data) {
            $before = $id ? $model::lockForUpdate()->findOrFail($id)->getAttributes() : null;
            $entry = $this->entries->save($model, $id, $data);
            AdminConfigChangeLog::record('cosplay', $id ? 'updated' : 'created', [
                'catalog' => $entry->getTable(), 'entry_id' => $entry->id, 'before' => $before, 'after' => $entry->getAttributes(),
            ]);

            return $entry;
        }, 3);

        return redirect()->route('admin.cosplay.'.$this->kind($request).'.edit', $entry->id)->with($this->saved());
    }

    public function featured(Request $request)
    {
        $data = $request->validate([
            'positions' => ['required', 'array', 'max:100'],
            'positions.*' => ['nullable', 'integer', 'between:0,1000000'],
        ]);
        $model = $this->model($request);
        DB::transaction(function () use ($model, $data) {
            $changes = [];
            $entries = $model::whereKey(array_keys($data['positions']))->orderBy('id')->lockForUpdate()->get();
            foreach ($entries as $entry) {
                $before = $entry->featured_order;
                $entry->featured_order = $data['positions'][$entry->id];
                $entry->save();
                $changes[] = ['id' => $entry->id, 'before' => $before, 'after' => $entry->featured_order];
            }
            AdminConfigChangeLog::record('cosplay', 'featured', ['catalog' => (new $model())->getTable(), 'positions' => $changes]);
        }, 3);

        return back()->with($this->saved());
    }

    public function mergePreview(Request $request, int $id)
    {
        $model = $this->model($request);
        $source = $model::findOrFail($id);
        $request->validate(['q' => ['nullable', 'string', 'max:255']]);
        $targetId = $request->validate(['target_id' => ['nullable', 'integer', 'min:1', Rule::notIn([$id])]])['target_id'] ?? null;
        $target = $targetId ? $model::findOrFail($targetId) : null;

        return view('admin::cosplay.merge', [
            'kind' => $this->kind($request), 'source' => $source, 'target' => $target,
            'targets' => $model::whereKeyNot($id)->search($request->string('q')->value)->orderBy('name')
                ->paginate(20)->withQueryString(),
            'impact' => $target ? $this->entries->preview($source, $target) : null,
        ]);
    }

    public function merge(Request $request, int $id)
    {
        $data = $request->validate([
            'target_id' => ['required', 'integer', 'min:1', Rule::notIn([$id])],
            'confirmed' => ['accepted'],
        ]);
        $target = $this->entries->merge($this->model($request), $id, $data['target_id']);

        return redirect()->route('admin.cosplay.'.$this->kind($request).'.edit', $target->id)->with($this->saved());
    }

    public function works(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'flagged' => ['nullable', Rule::in(['0', '1'])],
        ]);
        $works = CosplayWork::with(['post.user', 'character', 'series'])
            ->when(isset($filters['flagged']), fn ($query) => $query->where('is_flagged', $filters['flagged']))
            ->when($filters['q'] ?? null, fn ($query, $term) => $query->where(fn ($query) => $query
                ->whereHas('character', fn ($query) => $query->search($term))
                ->orWhereHas('series', fn ($query) => $query->search($term))
                ->orWhereHas('post', fn ($query) => $query->where('content', 'like', '%'.$term.'%'))))
            ->latest('id')->paginate(20)->withQueryString();

        return view('admin::cosplay.works', compact('works', 'filters'));
    }

    public function showWork(int $id)
    {
        $work = CosplayWork::with(['post.user', 'post.media', 'character', 'series'])->findOrFail($id);

        return view('admin::cosplay.work', compact('work'));
    }

    public function flag(Request $request, int $id)
    {
        $data = $request->validate([
            'is_flagged' => ['required', 'boolean'],
            'moderation_note' => ['nullable', 'string', 'max:1000'],
        ]);
        DB::transaction(function () use ($id, $data) {
            $work = CosplayWork::lockForUpdate()->findOrFail($id);
            $before = $work->only(['is_flagged', 'moderation_note']);
            $work->is_flagged = $data['is_flagged'];
            $work->moderation_note = $data['moderation_note'] ?? null;
            $work->save();
            AdminConfigChangeLog::record('cosplay', 'work_reviewed', [
                'work_id' => $id, 'post_id' => $work->post_id, 'before' => $before, 'after' => $data,
            ]);
        }, 3);

        return back()->with($this->saved());
    }

    public function audit()
    {
        $logs = AdminConfigChangeLog::where('config_key', 'cosplay')->with('admin')->latest('id')->paginate(30);

        return view('admin::cosplay.audit', compact('logs'));
    }

    private function kind(Request $request): string
    {
        return $request->routeIs('admin.cosplay.characters.*') ? 'characters' : 'series';
    }

    private function model(Request $request): string
    {
        return $this->kind($request) === 'characters' ? Character::class : Series::class;
    }

    private function saved(): array
    {
        return ['flashMessage' => (new Flash(content: __('admin/cosplay.saved')))->get()];
    }
}
