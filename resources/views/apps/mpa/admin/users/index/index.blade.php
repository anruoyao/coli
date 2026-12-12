@extends('adminLayout::index')

@section('pageContent')
    <x-admin.title :titleText="__('admin/users.index_title')" />
    <div class="admin-toolbar admin-glass">
        <form method="GET" action="{{ route('admin.users.index') }}" aria-label="User filters">
            <x-admin.filter-field label="Search" type="search" name="search" maxlength="100" :value="$filters['search'] ?? ''" />
            <x-admin.filter-field label="Account type" name="type" :options="['' => 'All types', 'author' => 'Author', 'reader' => 'Reader']" :value="$filters['type'] ?? ''" />
            <x-admin.filter-field label="Status" name="status" :options="['' => 'All statuses', 'active' => 'Active', 'blocked' => 'Blocked', 'suspended' => 'Suspended']" :value="$filters['status'] ?? ''" />
            @include('admin::operations.filter-actions', ['listRoute' => 'admin.users.index', 'exportRoute' => 'admin.users.export'])
        </form>
    </div>
    <x-content width="w-full">
        <form method="POST" action="{{ route('admin.users.status') }}">
            @csrf
            @can('admin.users.manage')
                @if($users->isNotEmpty())
                    <fieldset class="flex flex-wrap items-end gap-3 mb-4">
                        <legend class="mb-2 font-medium">Change status for selected accounts</legend>
                        <select name="decision" aria-label="Account action" class="admin-ops-input"><option value="ban">Ban</option><option value="unban">Unban</option></select>
                        <input name="reason" aria-label="Reason" placeholder="Reason" value="{{ old('reason') }}" maxlength="255" required class="admin-ops-input">
                        <x-ui.buttons.pill type="submit" size="sm" :btnText="config('admin_operations.dual_review') ? 'Request second review' : 'Apply to selected'" />
                    </fieldset>
                @endif
            @endcan
            <div class="admin-table-scroll" tabindex="0" role="region" aria-label="User accounts"><table class="admin-ops-table">
                <thead><tr>@can('admin.users.manage')<th scope="col">Select</th>@endcan<th scope="col">Account</th><th scope="col">Email</th><th scope="col">Type</th><th scope="col">Status</th><th scope="col">Joined</th><th scope="col">Last seen</th></tr></thead>
                <tbody>
                    @forelse($users as $userData)
                        <tr>
                            @can('admin.users.manage')
                                <td>@unless($userData->id === me()->id || $userData->isRoot() || $userData->isAdmin())<label class="admin-check"><input type="checkbox" name="ids[]" value="{{ $userData->id }}" aria-label="Select {{ $userData->username }}"></label>@endunless</td>
                            @endcan
                            <td><x-table.avatar :avatarSrc="$userData->avatar_url" :name="$userData->name" :link="route('admin.users.overview', $userData->id)" /><span class="text-lab-sc">{{ '@'.$userData->username }} · #{{ $userData->id }}</span></td>
                            <td>{{ hide_email_address($userData->email) }}</td><td>{{ $userData->type->label() }}</td><td>{{ $userData->status->value }}</td><td>{{ $userData->getCreatedAt()->getFormatted() }}</td><td>{{ ($userData->last_active ? $userData->getLastActive()->getTimeAgo() : '—') }}</td>
                        </tr>
                    @empty<tr><td colspan="7">No matching accounts.</td></tr>@endforelse
                </tbody>
            </table></div>
        </form>
        <div class="mt-4">{{ $users->links('components.admin.pagination') }}</div>
    </x-content>
@endsection
