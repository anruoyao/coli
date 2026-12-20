@extends('adminLayout::index')

@section('pageContent')
    <x-admin.title :titleText="__('admin/users.index_title')" />
    <div class="admin-toolbar admin-glass">
        <form method="GET" action="{{ route('admin.users.index') }}" aria-label="{{ __('admin/ops_ui.users.filters') }}">
            <x-admin.filter-field :label="__('admin/ops_ui.fields.search')" type="search" name="search" maxlength="100" :value="$filters['search'] ?? ''" />
            <x-admin.filter-field :label="__('admin/ops_ui.users.account_type')" name="type" :options="['' => __('admin/ops_ui.users.all_types'), 'author' => __('labels.author'), 'reader' => __('labels.reader')]" :value="$filters['type'] ?? ''" />
            <x-admin.filter-field :label="__('admin/ops_ui.fields.status')" name="status" :options="['' => __('admin/ops_ui.users.all_statuses'), 'active' => __('admin/ops_ui.status.active'), 'blocked' => __('admin/ops_ui.status.blocked'), 'suspended' => __('admin/ops_ui.status.suspended')]" :value="$filters['status'] ?? ''" />
            @include('admin::operations.filter-actions', ['listRoute' => 'admin.users.index', 'exportRoute' => 'admin.users.export'])
        </form>
    </div>
    <x-content width="w-full">
        <form method="POST" action="{{ route('admin.users.status') }}">
            @csrf
            @can('admin.users.manage')
                @if($users->isNotEmpty())
                    <fieldset class="flex flex-wrap items-end gap-3 mb-4">
                        <legend class="mb-2 font-medium">{{ __('admin/ops_ui.users.change_selected') }}</legend>
                        <select name="decision" aria-label="{{ __('admin/ops_ui.users.account_action') }}" class="admin-ops-input"><option value="ban">{{ __('admin/ops_ui.users.ban') }}</option><option value="unban">{{ __('admin/ops_ui.users.unban') }}</option></select>
                        <input name="reason" aria-label="{{ __('admin/ops_ui.fields.reason') }}" placeholder="{{ __('admin/ops_ui.fields.reason') }}" value="{{ old('reason') }}" maxlength="255" required class="admin-ops-input">
                        <x-ui.buttons.pill type="submit" size="sm" :btnText="__(config('admin_operations.dual_review') ? 'admin/ops_ui.actions.request_review' : 'admin/ops_ui.users.apply_selected')" />
                    </fieldset>
                @endif
            @endcan
            <div class="admin-table-scroll" tabindex="0" role="region" aria-label="{{ __('admin/ops_ui.users.accounts') }}"><table class="admin-ops-table">
                <thead><tr>@can('admin.users.manage')<th scope="col">{{ __('admin/ops_ui.users.select') }}</th>@endcan<th scope="col">{{ __('admin/ops_ui.users.account') }}</th><th scope="col">{{ __('admin/ops_ui.fields.email') }}</th><th scope="col">{{ __('admin/ops_ui.fields.type') }}</th><th scope="col">{{ __('admin/ops_ui.fields.status') }}</th><th scope="col">{{ __('admin/ops_ui.fields.joined') }}</th><th scope="col">{{ __('admin/ops_ui.fields.last_seen') }}</th></tr></thead>
                <tbody>
                    @forelse($users as $userData)
                        <tr>
                            @can('admin.users.manage')
                                <td>@unless($userData->id === me()->id || $userData->isRoot() || $userData->isAdmin())<label class="admin-check"><input type="checkbox" name="ids[]" value="{{ $userData->id }}" aria-label="{{ __('admin/ops_ui.users.select_account', ['username' => $userData->username]) }}"></label>@endunless</td>
                            @endcan
                            <td><x-table.avatar :avatarSrc="$userData->avatar_url" :name="$userData->name" :link="route('admin.users.overview', $userData->id)" /><span class="text-lab-sc">{{ '@'.$userData->username }} · #{{ $userData->id }}</span></td>
                            <td>{{ hide_email_address($userData->email) }}</td><td>{{ $userData->type->label() }}</td><td>{{ __('admin/ops_ui.status.'.$userData->status->value) }}</td><td>{{ $userData->getCreatedAt()->getFormatted() }}</td><td>{{ ($userData->last_active ? $userData->getLastActive()->getTimeAgo() : '—') }}</td>
                        </tr>
                    @empty<tr><td colspan="{{ me()->can('admin.users.manage') ? 7 : 6 }}">{{ __('admin/ops_ui.users.empty') }}</td></tr>@endforelse
                </tbody>
            </table></div>
        </form>
        <div class="mt-4">{{ $users->links('components.admin.pagination') }}</div>
    </x-content>
@endsection
