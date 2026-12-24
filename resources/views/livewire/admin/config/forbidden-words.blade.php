<div class="flex flex-col gap-6">
    @if($flashContent)
        <div role="status" class="rounded-xl px-4 py-3 text-par-n {{ $flashType === 'warning' ? 'bg-amber-500/10 text-amber-900' : ($flashType === 'error' ? 'bg-red-500/10 text-red-900' : 'bg-green-500/10 text-green-900') }}">
            {{ $flashContent }}
        </div>
    @endif

    <section class="rounded-2xl border border-bord-pr bg-bg-pr p-5">
        <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="text-head-m text-lab-pr">{{ __('admin/forbidden_words.settings.title') }}</h2>
                <p class="mt-1 text-par-s text-lab-sc">{{ __('admin/forbidden_words.settings.description') }}</p>
            </div>
            <span class="rounded-full px-3 py-1 text-par-s {{ $indexReady ? 'bg-green-500/10 text-green-900' : 'bg-amber-500/10 text-amber-900' }}">
                {{ $indexReady ? __('admin/forbidden_words.index.ready_version', ['version' => $readyVersion]) : __('admin/forbidden_words.index.pending') }}
            </span>
        </div>

        @can('admin.moderation.rules.manage')
            <div class="grid gap-4 md:grid-cols-2">
                <label class="flex items-center gap-3 rounded-xl bg-fill-fv px-4 py-3">
                    <input type="checkbox" wire:model="enabled" class="size-4 rounded border-bord-pr text-brand-900">
                    <span class="text-par-n text-lab-pr">{{ __('admin/forbidden_words.settings.enabled') }}</span>
                </label>
                <label class="flex flex-col gap-2 text-par-n text-lab-pr">
                    <span>{{ __('admin/forbidden_words.settings.mode') }}</span>
                    <select wire:model="mode" class="h-11 rounded-xl border border-bord-pr bg-input-pr px-3 text-lab-pr">
                        <option value="observe">{{ __('admin/forbidden_words.mode.observe') }}</option>
                        <option value="block">{{ __('admin/forbidden_words.mode.block') }}</option>
                    </select>
                    @error('mode') <span class="text-red-700">{{ $message }}</span> @enderror
                </label>
            </div>
            <div class="mt-4 flex flex-wrap gap-2">
                <button type="button" wire:click="saveSettings" wire:loading.attr="disabled" class="rounded-xl bg-brand-900 px-4 py-2 text-par-n text-white disabled:opacity-50">
                    {{ __('admin/forbidden_words.actions.save_settings') }}
                </button>
                <button type="button" wire:click="rebuildIndex" wire:loading.attr="disabled" class="rounded-xl border border-bord-pr px-4 py-2 text-par-n text-lab-pr disabled:opacity-50">
                    {{ __('admin/forbidden_words.actions.rebuild_index') }}
                </button>
            </div>
        @else
            <dl class="grid gap-3 text-par-n md:grid-cols-2">
                <div><dt class="text-lab-sc">{{ __('admin/forbidden_words.settings.enabled') }}</dt><dd class="text-lab-pr">{{ $enabled ? __('admin/forbidden_words.common.yes') : __('admin/forbidden_words.common.no') }}</dd></div>
                <div><dt class="text-lab-sc">{{ __('admin/forbidden_words.settings.mode') }}</dt><dd class="text-lab-pr">{{ __('admin/forbidden_words.mode.'.$mode) }}</dd></div>
            </dl>
        @endcan
    </section>

    @if($observeStats)
        <section class="rounded-2xl border border-bord-pr bg-bg-pr p-5">
            <h2 class="text-head-m text-lab-pr">{{ __('admin/forbidden_words.telemetry.title') }}</h2>
            <p class="mt-1 text-par-s text-lab-sc">
                {{ __('admin/forbidden_words.telemetry.summary', ['scans' => $observeStats['scans'], 'matched' => $observeStats['matched_scans'], 'average' => $observeStats['average_ms']]) }}
            </p>
            <dl class="mt-4 grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($observeStats['entrypoints'] as $entrypoint => $stats)
                    <div class="rounded-xl bg-fill-fv px-4 py-3" wire:key="forbidden-observe-{{ $entrypoint }}">
                        <dt class="text-par-s text-lab-sc">{{ __('admin/forbidden_words.telemetry.entrypoints.'.$entrypoint) }}</dt>
                        <dd class="mt-1 text-par-n text-lab-pr">{{ __('admin/forbidden_words.telemetry.entrypoint_summary', ['scans' => $stats['scans'], 'matched' => $stats['matched_scans']]) }}</dd>
                    </div>
                @endforeach
            </dl>
        </section>
    @endif

    <section class="rounded-2xl border border-bord-pr bg-bg-pr p-5">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-head-m text-lab-pr">{{ __('admin/forbidden_words.rules.title') }}</h2>
                <p class="mt-1 text-par-s text-lab-sc">{{ __('admin/forbidden_words.rules.description') }}</p>
                <p class="mt-2 text-par-s text-lab-sc">
                    {{ __('admin/forbidden_words.rules.counts', ['total' => $ruleStats['total'], 'active' => $ruleStats['active']]) }}
                </p>
            </div>
            @can('admin.moderation.rules.manage')
                <button type="button" wire:click="startCreate" class="rounded-xl bg-brand-900 px-4 py-2 text-par-n text-white">
                    {{ __('admin/forbidden_words.actions.add_rule') }}
                </button>
            @endcan
        </div>

        @if($formOpen)
            @can('admin.moderation.rules.manage')
                <div class="mb-5 rounded-xl border border-bord-pr bg-fill-fv p-4">
                    <h3 class="mb-4 text-par-l text-lab-pr">
                        {{ $editingId ? __('admin/forbidden_words.actions.edit_rule') : __('admin/forbidden_words.actions.add_rule') }}
                    </h3>
                    <div class="grid gap-4 md:grid-cols-2">
                        <label class="flex flex-col gap-2 text-par-n text-lab-pr md:col-span-2">
                            <span>{{ __('admin/forbidden_words.fields.word') }}</span>
                            <input type="text" maxlength="255" wire:model="word" autocomplete="off" class="h-11 rounded-xl border border-bord-pr bg-input-pr px-3 text-lab-pr">
                            @error('word') <span class="text-red-700">{{ $message }}</span> @enderror
                        </label>
                        <label class="flex flex-col gap-2 text-par-n text-lab-pr">
                            <span>{{ __('admin/forbidden_words.fields.scope') }}</span>
                            <select wire:model="scope" class="h-11 rounded-xl border border-bord-pr bg-input-pr px-3 text-lab-pr">
                                @foreach(['posts', 'reports', 'all'] as $scopeOption)
                                    <option value="{{ $scopeOption }}">{{ __('admin/forbidden_words.scope.'.$scopeOption) }}</option>
                                @endforeach
                            </select>
                            @error('scope') <span class="text-red-700">{{ $message }}</span> @enderror
                        </label>
                        <label class="flex flex-col gap-2 text-par-n text-lab-pr">
                            <span>{{ __('admin/forbidden_words.fields.level') }}</span>
                            <select wire:model="level" class="h-11 rounded-xl border border-bord-pr bg-input-pr px-3 text-lab-pr">
                                @foreach(['banned', 'warning', 'replaced'] as $levelOption)
                                    <option value="{{ $levelOption }}">{{ __('admin/forbidden_words.level.'.$levelOption) }}</option>
                                @endforeach
                            </select>
                            @error('level') <span class="text-red-700">{{ $message }}</span> @enderror
                        </label>
                        <label class="flex items-center gap-3 text-par-n text-lab-pr md:col-span-2">
                            <input type="checkbox" wire:model="isActive" class="size-4 rounded border-bord-pr text-brand-900">
                            <span>{{ __('admin/forbidden_words.fields.active') }}</span>
                        </label>
                    </div>
                    <div class="mt-4 flex gap-2">
                        <button type="button" wire:click="saveRule" wire:loading.attr="disabled" class="rounded-xl bg-brand-900 px-4 py-2 text-par-n text-white disabled:opacity-50">
                            {{ __('buttons.save_changes') }}
                        </button>
                        <button type="button" wire:click="cancelEditing" class="rounded-xl border border-bord-pr px-4 py-2 text-par-n text-lab-pr">
                            {{ __('admin/forbidden_words.actions.cancel') }}
                        </button>
                    </div>
                </div>
            @endcan
        @endif

        <div class="mb-4 grid gap-3 md:grid-cols-4">
            <input type="search" wire:model.live.debounce.300ms="search" placeholder="{{ __('admin/forbidden_words.filters.search') }}" class="h-11 rounded-xl border border-bord-pr bg-input-pr px-3 text-par-n text-lab-pr">
            <select wire:model.live="scopeFilter" class="h-11 rounded-xl border border-bord-pr bg-input-pr px-3 text-par-n text-lab-pr">
                <option value="">{{ __('admin/forbidden_words.filters.all_scopes') }}</option>
                @foreach(['posts', 'reports', 'all'] as $scopeOption)
                    <option value="{{ $scopeOption }}">{{ __('admin/forbidden_words.scope.'.$scopeOption) }}</option>
                @endforeach
            </select>
            <select wire:model.live="levelFilter" class="h-11 rounded-xl border border-bord-pr bg-input-pr px-3 text-par-n text-lab-pr">
                <option value="">{{ __('admin/forbidden_words.filters.all_levels') }}</option>
                @foreach(['banned', 'warning', 'replaced'] as $levelOption)
                    <option value="{{ $levelOption }}">{{ __('admin/forbidden_words.level.'.$levelOption) }}</option>
                @endforeach
            </select>
            <label class="flex h-11 items-center gap-2 rounded-xl border border-bord-pr px-3 text-par-n text-lab-pr">
                <input type="checkbox" wire:model.live="activeOnly" class="size-4 rounded border-bord-pr text-brand-900">
                {{ __('admin/forbidden_words.filters.active_only') }}
            </label>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[620px] text-left text-par-n">
                <thead class="border-b border-bord-pr text-lab-sc">
                    <tr>
                        <th class="px-3 py-3 font-medium">{{ __('admin/forbidden_words.fields.word') }}</th>
                        <th class="px-3 py-3 font-medium">{{ __('admin/forbidden_words.fields.scope') }}</th>
                        <th class="px-3 py-3 font-medium">{{ __('admin/forbidden_words.fields.level') }}</th>
                        <th class="px-3 py-3 font-medium">{{ __('admin/forbidden_words.fields.active') }}</th>
                        @can('admin.moderation.rules.manage') <th class="px-3 py-3 font-medium">{{ __('admin/forbidden_words.fields.actions') }}</th> @endcan
                    </tr>
                </thead>
                <tbody class="divide-y divide-bord-pr">
                    @forelse($rules as $rule)
                        <tr wire:key="forbidden-rule-{{ $rule->id }}">
                            <td class="max-w-md break-words px-3 py-3 text-lab-pr">{{ $rule->word }}</td>
                            <td class="px-3 py-3 text-lab-pr">{{ __('admin/forbidden_words.scope.'.$rule->scope) }}</td>
                            <td class="px-3 py-3 text-lab-pr">{{ __('admin/forbidden_words.level.'.$rule->level->value) }}</td>
                            <td class="px-3 py-3 text-lab-pr">{{ $rule->is_active ? __('admin/forbidden_words.common.yes') : __('admin/forbidden_words.common.no') }}</td>
                            @can('admin.moderation.rules.manage')
                                <td class="px-3 py-3">
                                    <div class="flex gap-2">
                                        <button type="button" wire:click="startEditing({{ $rule->id }})" class="text-brand-900 underline">{{ __('admin/forbidden_words.actions.edit') }}</button>
                                        <button type="button" wire:click="deleteRule({{ $rule->id }})" wire:confirm="{{ __('admin/forbidden_words.actions.confirm_delete') }}" class="text-red-700 underline">{{ __('admin/forbidden_words.actions.delete') }}</button>
                                    </div>
                                </td>
                            @endcan
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-3 py-8 text-center text-lab-sc">{{ __('admin/forbidden_words.rules.empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $rules->links() }}</div>
    </section>

    <section class="rounded-2xl border border-bord-pr bg-bg-pr p-5">
        <h2 class="mb-3 text-head-m text-lab-pr">{{ __('admin/forbidden_words.audit.title') }}</h2>
        <p class="mb-4 text-par-s text-lab-sc">{{ __('admin/forbidden_words.audit.description') }}</p>
        <div class="flex flex-col gap-2">
            @forelse($changeLogs as $log)
                <div wire:key="forbidden-audit-{{ $log->id }}" class="flex flex-wrap items-center justify-between gap-3 rounded-xl bg-fill-fv px-4 py-3">
                    <div>
                        <div class="text-par-n text-lab-pr">{{ __('admin/forbidden_words.audit.actions.'.$log->action, [], app()->getLocale()) }}</div>
                        @if($log->subject_id)
                            <div class="text-par-s text-lab-sc">{{ __('admin/forbidden_words.audit.rule_id', ['id' => $log->subject_id]) }}</div>
                        @endif
                        @if($log->changes)
                            <div class="break-all text-par-s text-lab-sc">{{ json_encode($log->changes, JSON_UNESCAPED_UNICODE) }}</div>
                        @endif
                    </div>
                    <div class="text-right text-par-s text-lab-sc">
                        <div>{{ $log->admin?->username ?? __('admin/forbidden_words.audit.system') }}</div>
                        <div>{{ $log->created_at?->timezone(config('app.timezone'))->format('Y-m-d H:i') }}</div>
                    </div>
                </div>
            @empty
                <div class="rounded-xl border border-dashed border-bord-pr px-4 py-6 text-center text-par-n text-lab-sc">{{ __('admin/forbidden_words.audit.empty') }}</div>
            @endforelse
        </div>
    </section>
</div>
