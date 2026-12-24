<?php

namespace App\Livewire\Admin\Config;

use App\Enums\CensorLevel;
use App\Models\AdminConfigChangeLog;
use App\Models\Censor;
use App\Services\Admin\AdminAudit;
use App\Services\Censor\ForbiddenWordIndexStore;
use App\Services\Censor\ForbiddenWordTelemetry;
use App\Settings\ForbiddenWordSettings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;
use Throwable;

class ForbiddenWords extends Component
{
    use WithPagination;

    public string $search = '';

    public string $scopeFilter = '';

    public string $levelFilter = '';

    public bool $activeOnly = false;

    public bool $formOpen = false;

    public ?int $editingId = null;

    public string $word = '';

    public string $scope = Censor::SCOPE_POSTS;

    public string $level = 'banned';

    public bool $isActive = true;

    public bool $enabled = false;

    public string $mode = 'block';

    public ?string $flashContent = null;

    public string $flashType = 'success';

    public function mount(): void
    {
        $this->authorize('admin.moderation.rules.view');

        $settings = app(ForbiddenWordSettings::class);
        $this->enabled = $settings->enabled;
        $this->mode = $settings->mode;
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedScopeFilter(): void
    {
        $this->resetPage();
    }

    public function updatedLevelFilter(): void
    {
        $this->resetPage();
    }

    public function updatedActiveOnly(): void
    {
        $this->resetPage();
    }

    public function startCreate(): void
    {
        $this->authorize('admin.moderation.rules.manage');
        $this->resetRuleForm();
        $this->formOpen = true;
    }

    public function startEditing(int $id): void
    {
        $this->authorize('admin.moderation.rules.manage');

        $rule = Censor::query()->findOrFail($id);
        $this->editingId = $rule->id;
        $this->word = $rule->word;
        $this->scope = $rule->scope;
        $this->level = $rule->level->value;
        $this->isActive = $rule->is_active;
        $this->formOpen = true;
        $this->resetValidation();
    }

    public function cancelEditing(): void
    {
        $this->authorize('admin.moderation.rules.manage');
        $this->resetRuleForm();
    }

    public function saveRule(): void
    {
        $this->authorize('admin.moderation.rules.manage');
        $this->resetValidation();
        $this->word = trim($this->word);

        $this->validate([
            'word' => [
                'required',
                'string',
                'max:255',
                function (string $attribute, mixed $value, callable $fail): void {
                    if (! is_string($value) || preg_match('//u', $value) !== 1) {
                        $fail(__('admin/forbidden_words.validation.invalid_utf8'));

                        return;
                    }

                    if (trim($value) === '') {
                        $fail(__('admin/forbidden_words.validation.control_only'));

                        return;
                    }

                    if (preg_match('/[\x00-\x1F\x7F]/', $value) === 1) {
                        $fail(__('admin/forbidden_words.validation.control_only'));
                    }
                },
            ],
            'scope' => ['required', 'string', 'in:posts,reports,all'],
            'level' => ['required', 'string', 'in:banned,warning,replaced'],
            'isActive' => ['required', 'boolean'],
        ], attributes: [
            'word' => __('admin/forbidden_words.fields.word'),
            'scope' => __('admin/forbidden_words.fields.scope'),
            'level' => __('admin/forbidden_words.fields.level'),
            'isActive' => __('admin/forbidden_words.fields.active'),
        ]);

        try {
            $version = DB::transaction(function (): int {
                $isCreate = $this->editingId === null;
                $rule = $isCreate ? new Censor() : Censor::query()->findOrFail($this->editingId);
                $before = $isCreate ? null : $this->auditState($rule);

                $rule->fill([
                    'word' => $this->word,
                    'scope' => $this->scope,
                    'level' => CensorLevel::from($this->level),
                    'is_active' => $this->isActive,
                ]);
                $rule->save();

                AdminAudit::record(
                    'forbidden_words',
                    $isCreate ? 'rule_created' : 'rule_updated',
                    'censor',
                    $rule->id,
                    $isCreate
                        ? $this->auditState($rule)
                        : ['before' => $before, 'after' => $this->auditState($rule)]
                );

                // Mark the shared pointer pending before this transaction commits; the
                // index store's DB version-row lock prevents a concurrent rebuild from
                // publishing a snapshot until the updated rule rows are committed.
                return app(ForbiddenWordIndexStore::class)->markPending();
            });
        } catch (Throwable $exception) {
            report($exception);
            $this->flash(__('admin/forbidden_words.flash.save_failed'), 'error');

            return;
        }

        $this->resetRuleForm();
        $this->forgetLegacyCensorCaches();
        $this->rebuildAfterCommit($version, __('admin/forbidden_words.flash.rule_saved'));
    }

    public function deleteRule(int $id): void
    {
        $this->authorize('admin.moderation.rules.manage');

        try {
            $version = DB::transaction(function () use ($id): int {
                $rule = Censor::query()->findOrFail($id);
                $before = $this->auditState($rule);
                $ruleId = $rule->id;
                $rule->delete();

                AdminAudit::record('forbidden_words', 'rule_deleted', 'censor', $ruleId, [
                    'before' => $before,
                ]);

                return app(ForbiddenWordIndexStore::class)->markPending();
            });
        } catch (Throwable $exception) {
            report($exception);
            $this->flash(__('admin/forbidden_words.flash.save_failed'), 'error');

            return;
        }

        if ($this->editingId === $id) {
            $this->resetRuleForm();
        }

        $this->forgetLegacyCensorCaches();
        $this->rebuildAfterCommit($version, __('admin/forbidden_words.flash.rule_deleted'));
    }

    public function saveSettings(): void
    {
        $this->authorize('admin.moderation.rules.manage');
        $this->resetValidation();

        $this->validate([
            'enabled' => ['required', 'boolean'],
            'mode' => ['required', 'in:observe,block'],
        ]);

        try {
            $version = DB::transaction(function (): int {
                $settings = app(ForbiddenWordSettings::class);
                $before = ['enabled' => $settings->enabled, 'mode' => $settings->mode];
                $settings->enabled = $this->enabled;
                $settings->mode = $this->mode;
                $settings->save();

                AdminAudit::record('forbidden_words', 'settings_updated', changes: [
                    'before' => $before,
                    'after' => ['enabled' => $settings->enabled, 'mode' => $settings->mode],
                ]);

                return app(ForbiddenWordIndexStore::class)->markPending($this->enabled, $this->mode);
            });
        } catch (Throwable $exception) {
            report($exception);
            $this->flash(__('admin/forbidden_words.flash.settings_failed'), 'error');

            return;
        }

        $this->rebuildAfterCommit($version, __('admin/forbidden_words.flash.settings_saved'));
    }

    public function rebuildIndex(): void
    {
        $this->authorize('admin.moderation.rules.manage');

        try {
            $indexStore = app(ForbiddenWordIndexStore::class);
            $version = $indexStore->markPending();
            $indexStore->rebuild($version);

            if (! $indexStore->isReady()) {
                $this->flash(__('admin/forbidden_words.flash.rebuild_pending'), 'warning');

                return;
            }

            $this->flash(__('admin/forbidden_words.flash.rebuild_complete'));
        } catch (Throwable $exception) {
            report($exception);
            $this->flash(__('admin/forbidden_words.flash.rebuild_failed'), 'warning');
        }
    }

    public function render()
    {
        $this->authorize('admin.moderation.rules.view');

        $rules = Censor::query()
            ->when(in_array($this->scopeFilter, Censor::SCOPES, true), fn (Builder $query) => $query->where('scope', $this->scopeFilter))
            ->when(in_array($this->levelFilter, ['banned', 'warning', 'replaced'], true), fn (Builder $query) => $query->where('level', $this->levelFilter))
            ->when($this->activeOnly, fn (Builder $query) => $query->active())
            ->when(trim($this->search) !== '', function (Builder $query): void {
                $term = trim($this->search);
                $query->where('word', 'like', '%'.$term.'%');
            })
            ->orderByDesc('id')
            ->paginate(20);

        $changeLogs = AdminConfigChangeLog::query()
            ->where('config_key', 'forbidden_words')
            ->with('admin')
            ->orderByDesc('id')
            ->limit(12)
            ->get();

        $ruleStats = [
            'total' => Censor::query()->count(),
            'active' => Censor::query()->where('is_active', true)->count(),
        ];
        $indexStore = app(ForbiddenWordIndexStore::class);
        $indexReady = $indexStore->isReady();
        $readyVersion = $indexReady ? $indexStore->readyVersion() : null;
        $observeStats = null;
        if ($this->enabled && $this->mode === 'observe' && $readyVersion !== null) {
            try {
                $observeStats = app(ForbiddenWordTelemetry::class)->todaySummary($readyVersion);
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        return view('livewire.admin.config.forbidden-words', [
            'rules' => $rules,
            'changeLogs' => $changeLogs,
            'indexReady' => $indexReady,
            'readyVersion' => $readyVersion,
            'ruleStats' => $ruleStats,
            'observeStats' => $observeStats,
        ]);
    }

    private function rebuildAfterCommit(int $version, string $successMessage): void
    {
        try {
            $indexStore = app(ForbiddenWordIndexStore::class);
            $indexStore->rebuild($version);

            if (! $indexStore->isReady()) {
                $this->flash(__('admin/forbidden_words.flash.rebuild_pending'), 'warning');

                return;
            }

            $this->flash($successMessage);
        } catch (Throwable $exception) {
            report($exception);
            $this->flash(__('admin/forbidden_words.flash.rebuild_failed'), 'warning');
        }
    }

    private function forgetLegacyCensorCaches(): void
    {
        foreach (['censor_report_banned_words_v1', 'censor_banned_words'] as $key) {
            try {
                Cache::forget($key);
            } catch (Throwable $exception) {
                // Cache invalidation is best-effort; the versioned matcher rebuild is authoritative.
                report($exception);
            }
        }
    }

    /** @return array{word: string, scope: string, level: string, is_active: bool} */
    private function auditState(Censor $rule): array
    {
        return [
            'word' => (string) $rule->word,
            'scope' => $rule->scope,
            'level' => $rule->level->value,
            'is_active' => $rule->is_active,
        ];
    }

    private function resetRuleForm(): void
    {
        $this->editingId = null;
        $this->word = '';
        $this->scope = Censor::SCOPE_POSTS;
        $this->level = CensorLevel::BANNED->value;
        $this->isActive = true;
        $this->formOpen = false;
        $this->resetValidation();
    }

    private function flash(string $content, string $type = 'success'): void
    {
        $this->flashContent = $content;
        $this->flashType = $type;
    }
}
