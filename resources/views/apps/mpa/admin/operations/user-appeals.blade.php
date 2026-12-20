<h2 class="font-bold mb-4">{{ __('admin/ops_ui.user_appeals.title') }}</h2>
@can('admin.users.manage')
    @if(in_array($userData->status->value, ['blocked', 'suspended'], true))
        <form method="POST" action="{{ route('admin.users.appeals.open', $userData->id) }}" class="grid gap-3 mb-5">
            @csrf
            <label class="grid gap-1">{{ __('admin/ops_ui.user_appeals.received') }}<textarea name="message" required maxlength="2000" rows="3" class="admin-ops-input">{{ old('message') }}</textarea></label>
            <div><x-ui.buttons.pill type="submit" size="sm" :btnText="__('admin/ops_ui.user_appeals.record')" /></div>
        </form>
    @endif
@endcan
@forelse($rows as $appeal)
    <article class="rounded-xl border border-bord-sc p-4 mb-4">
        <h3 class="font-medium">{{ __('admin/ops_ui.user_appeals.appeal_number', ['id' => $appeal->id]) }} · {{ __('admin/ops_ui.status')[$appeal->status] ?? $appeal->status }}</h3>
        <p class="text-lab-sc text-par-s">{{ $appeal->created_at }}</p>
        <p class="admin-ops-copy mt-2">{{ $appeal->message }}</p>
        @if($appeal->resolution)<p class="admin-ops-copy mt-2 text-lab-sc">{{ $appeal->resolution }}</p>@endif
        @can('admin.users.manage')
            @if($appeal->status === 'pending')
                <form method="POST" action="{{ route('admin.users.appeals.resolve', [$userData->id, $appeal->id]) }}" class="flex flex-wrap items-end gap-3 mt-4">
                    @csrf
                    <label class="grid gap-1">{{ __('admin/ops_ui.user_appeals.decision') }}<select class="admin-ops-input" name="decision"><option value="accepted">{{ __('admin/ops_ui.user_appeals.accept_unban') }}</option><option value="rejected">{{ __('admin/ops_ui.actions.reject') }}</option></select></label>
                    <label class="grid gap-1">{{ __('admin/ops_ui.fields.reason') }}<input class="admin-ops-input" name="reason" required maxlength="1000"></label>
                    <x-ui.buttons.pill type="submit" size="sm" :btnText="__(config('admin_operations.dual_review') ? 'admin/ops_ui.actions.request_review' : 'admin/ops_ui.user_appeals.resolve')" />
                </form>
            @endif
        @endcan
    </article>
@empty<p class="text-lab-sc">{{ __('admin/ops_ui.user_appeals.empty') }}</p>@endforelse
<div class="mt-3">{{ $rows->links('components.admin.pagination') }}</div>
