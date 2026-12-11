@extends('adminLayout::index')

@section('pageContent')
    <x-page-title titleText="User 360" />
    <x-content width="w-full">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <x-entity.header :avatarUrl="$userData->avatar_url" :name="$userData->name" :caption="'@'.$userData->username.' · #'.$userData->id" />
            <div class="flex gap-3 flex-wrap">
                <a class="admin-ops-button" href="{{ route('admin.users.index') }}">All users</a>
                <a class="admin-ops-button" href="{{ route('admin.users.show', $userData->id) }}">Account details</a>
                <a class="admin-ops-button" href="{{ $userData->profile_url }}">Public profile</a>
            </div>
        </div>
        <dl class="grid grid-cols-2 md:grid-cols-4 gap-4 mt-5">
            @foreach(['Type' => $userData->type->label(), 'Status' => $userData->status->value, 'Joined' => $userData->getCreatedAt()->getFormatted(), 'Last active' => ($userData->last_active ? $userData->getLastActive()->getTimeAgo() : '—'), 'Email' => hide_email_address($userData->email), 'Posts' => $userData->posts_count, 'Collections' => $userData->collections_count, 'Followers' => $userData->followers_count] as $label => $value)
                <div><dt class="text-par-s text-lab-sc">{{ $label }}</dt><dd class="font-medium admin-ops-copy">{{ $value }}</dd></div>
            @endforeach
        </dl>
        @if($userData->bio)<p class="admin-ops-copy mt-4">{{ $userData->bio }}</p>@endif
        @if($userData->status_reason)<p class="admin-ops-copy mt-4 text-lab-sc">{{ $userData->status_reason }}</p>@endif
        @can('admin.users.manage')
            @unless($userData->id === me()->id || $userData->isRoot() || $userData->isAdmin())
                @php($ban = $userData->status->value === 'active')
                <form method="POST" action="{{ route('admin.users.status') }}" class="mt-5 flex items-end flex-wrap gap-3">
                    @csrf
                    <input type="hidden" name="ids[]" value="{{ $userData->id }}">
                    <input type="hidden" name="decision" value="{{ $ban ? 'ban' : 'unban' }}">
                    <label class="grid gap-1">Reason<input name="reason" maxlength="255" required class="admin-ops-input"></label>
                    <x-ui.buttons.pill type="submit" size="sm" :btnText="($ban ? 'Ban account' : 'Unban account').(config('admin_operations.dual_review') ? ' · request review' : '')" />
                </form>
            @endunless
        @endcan
    </x-content>
    <div class="my-4 flex flex-wrap gap-2">
        @foreach(['posts' => 'Works', 'collections' => 'Collections', 'finance' => 'Transactions & withdrawals', 'reports' => 'Reports', 'devices' => 'Devices & logins', 'history' => 'Action history', 'appeals' => 'Appeals'] as $key => $label)
            @if($key !== 'finance' || me()->can('admin.finance.view'))
                <a href="{{ route('admin.users.overview', ['userId' => $userData->id, 'section' => $key]) }}" class="admin-ops-button {{ $section === $key ? 'text-brand-900' : '' }}" @if($section === $key) aria-current="page" @endif>{{ $label }}</a>
            @endif
        @endforeach
    </div>
    <x-content width="w-full">
        @if($section === 'finance')
            @include('admin::operations.user-finance')
        @elseif($section === 'appeals')
            @include('admin::operations.user-appeals')
        @elseif($section === 'devices')
            @include('admin::operations.user-devices')
        @else
            @php($headings = match($section) {
                'posts' => ['Work', 'Character', 'Status', 'Comments', 'Created'],
                'collections' => ['Collection', 'Status', 'Visibility', 'Posts', 'Created'],
                'reports' => ['Report', 'Direction', 'Reporter', 'Status', 'Created'],
                'history' => ['Action', 'Admin', 'Details', 'Created'],
            })
            <div class="overflow-x-auto"><table class="admin-ops-table">
                <thead><tr>@foreach($headings as $label)<th scope="col">{{ $label }}</th>@endforeach</tr></thead>
                <tbody>
                    @forelse($rows as $row)
                        <tr>
                            @switch($section)
                                @case('posts')
                                    <td>
                                        @php($title = \Illuminate\Support\Str::limit(strip_tags($row->title ?: $row->content), 110) ?: 'Post #'.$row->id)
                                        @if(me()->can('admin.posts.manage') && $row->status->value === 'active')<a class="text-brand-900 underline" href="{{ route('admin.posts.show', $row->id) }}">{{ $title }}</a>@else{{ $title }}@endif
                                    </td><td>{{ $row->cosplayWork?->character?->name ?? '—' }}</td><td>{{ $row->status->value }}</td><td>{{ $row->comments_count }}</td><td>{{ $row->created_at?->getFormatted() }}</td>
                                    @break
                                @case('collections')
                                    <td>@can('admin.collections.manage')<a class="text-brand-900 underline" href="{{ route('admin.collections.show', $row->id) }}">{{ $row->title }}</a>@else{{ $row->title }}@endcan</td><td>{{ $row->status->value }}</td><td>{{ $row->visibility->value }}</td><td>{{ $row->posts_count }}</td><td>{{ $row->created_at?->toDateTimeString() }}</td>
                                    @break
                                @case('reports')
                                    <td>@can('admin.moderation.view')<a class="text-brand-900 underline" href="{{ route('admin.moderation.reports', ['report', $row->id]) }}">#{{ $row->id }} · {{ $row->getRawOriginal('type') }}</a>@else #{{ $row->id }} · {{ $row->getRawOriginal('type') }} @endcan</td><td>{{ $row->reporter_id === $userData->id ? 'Filed by account' : 'Against account or work' }}</td><td>{{ $row->reporter?->username }}</td><td>{{ $row->status->value }}</td><td>{{ $row->created_at?->getFormatted() }}</td>
                                    @break
                                @case('history')
                                    <td>{{ $row->action }}</td><td>{{ $row->admin?->username ?? '—' }}</td><td class="admin-ops-copy">{{ json_encode($row->changes, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</td><td>{{ $row->created_at?->toDateTimeString() }}</td>
                                    @break
                            @endswitch
                        </tr>
                    @empty<tr><td colspan="{{ count($headings) }}">No records found.</td></tr>@endforelse
                </tbody>
            </table></div>
            <div class="mt-4">{{ $rows->links('pagination.index') }}</div>
        @endif
    </x-content>
@endsection
