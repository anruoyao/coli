@extends('adminLayout::index')

@section('pageContent')
    <x-admin.title :titleText="__('admin/ops_ui.users.overview')">
        <div class="mt-4 flex flex-wrap items-center justify-between gap-4">
            <x-entity.header :avatarUrl="$userData->avatar_url" :name="$userData->name" :caption="'@'.$userData->username.' · #'.$userData->id" />
            <div class="flex gap-3 flex-wrap">
                <a class="admin-ops-button" href="{{ route('admin.users.index') }}">{{ __('admin/ops_ui.users.all_users') }}</a>
                <a class="admin-ops-button" href="{{ route('admin.users.show', $userData->id) }}">{{ __('admin/ops_ui.users.account_details') }}</a>
                <a class="admin-ops-button" href="{{ $userData->profile_url }}">{{ __('admin/ops_ui.users.public_profile') }}</a>
            </div>
        </div>
    </x-admin.title>
    <x-content width="w-full">
        <dl class="grid grid-cols-2 md:grid-cols-4 gap-4">
            @foreach([
                'fields.type' => $userData->type->label(),
                'fields.status' => __('admin/ops_ui.status.'.$userData->status->value),
                'fields.joined' => $userData->getCreatedAt()->getFormatted(),
                'users.last_active' => $userData->last_active ? $userData->getLastActive()->getTimeAgo() : '—',
                'fields.email' => hide_email_address($userData->email),
                'users.posts' => $userData->posts_count,
                'users.sections.collections' => $userData->collections_count,
                'users.followers' => $userData->followers_count,
            ] as $label => $value)
                <div><dt class="text-par-s text-lab-sc">{{ __('admin/ops_ui.'.$label) }}</dt><dd class="font-medium admin-ops-copy">{{ $value }}</dd></div>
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
                    <label class="grid gap-1">{{ __('admin/ops_ui.fields.reason') }}<input name="reason" maxlength="255" required class="admin-ops-input"></label>
                    @php($action = config('admin_operations.dual_review') ? ($ban ? 'ban_review' : 'unban_review') : ($ban ? 'ban_account' : 'unban_account'))
                    <x-ui.buttons.pill type="submit" size="sm" :btnText="__('admin/ops_ui.users.'.$action)" />
                </form>
            @endunless
        @endcan
    </x-content>
    <nav class="admin-toolbar admin-glass my-4" aria-label="{{ __('admin/ops_ui.users.navigation') }}">
        @foreach(['posts', 'collections', 'finance', 'reports', 'devices', 'history', 'appeals'] as $key)
            @if($key !== 'finance' || me()->can('admin.finance.view'))
                <a href="{{ route('admin.users.overview', ['userId' => $userData->id, 'section' => $key]) }}" class="admin-ops-button {{ $section === $key ? 'text-brand-900' : '' }}" @if($section === $key) aria-current="page" @endif>{{ __('admin/ops_ui.users.sections.'.$key) }}</a>
            @endif
        @endforeach
    </nav>
    <x-content width="w-full">
        @if($section === 'finance')
            @include('admin::operations.user-finance')
        @elseif($section === 'appeals')
            @include('admin::operations.user-appeals')
        @elseif($section === 'devices')
            @include('admin::operations.user-devices')
        @else
            @php($headings = match($section) {
                'posts' => ['users.post', 'fields.status', 'users.comments', 'fields.created'],
                'collections' => ['users.collection', 'fields.status', 'users.visibility', 'users.posts', 'fields.created'],
                'reports' => ['users.report', 'users.direction', 'users.reporter', 'fields.status', 'fields.created'],
                'history' => ['fields.action', 'users.admin', 'fields.details', 'fields.created'],
            })
            <div class="overflow-x-auto"><table class="admin-ops-table">
                <thead><tr>@foreach($headings as $label)<th scope="col">{{ __('admin/ops_ui.'.$label) }}</th>@endforeach</tr></thead>
                <tbody>
                    @forelse($rows as $row)
                        <tr>
                            @switch($section)
                                @case('posts')
                                    <td>
                                        @php($title = \Illuminate\Support\Str::limit(strip_tags($row->title ?: $row->content), 110) ?: __('admin/ops_ui.users.untitled_post', ['id' => $row->id]))
                                        @if(me()->can('admin.posts.manage') && $row->status->value === 'active')<a class="text-brand-900 underline" href="{{ route('admin.posts.show', $row->id) }}">{{ $title }}</a>@else{{ $title }}@endif
                                    </td><td>{{ __('admin/ops_ui.status.'.$row->status->value) }}</td><td>{{ $row->comments_count }}</td><td>{{ $row->created_at?->getFormatted() }}</td>
                                    @break
                                @case('collections')
                                    <td>@can('admin.collections.manage')<a class="text-brand-900 underline" href="{{ route('admin.collections.show', $row->id) }}">{{ $row->title }}</a>@else{{ $row->title }}@endcan</td><td>{{ __('admin/collections.statuses.'.$row->status->value) }}</td><td>{{ __('admin/collections.visibilities.'.$row->visibility->value) }}</td><td>{{ $row->posts_count }}</td><td>{{ $row->created_at?->toDateTimeString() }}</td>
                                    @break
                                @case('reports')
                                    @php($reportType = \App\Enums\Report\ReportType::tryFrom((string) $row->getRawOriginal('type'))?->label() ?? $row->getRawOriginal('type'))
                                    <td>@can('admin.moderation.view')<a class="text-brand-900 underline" href="{{ route('admin.moderation.reports', ['report', $row->id]) }}">#{{ $row->id }} · {{ $reportType }}</a>@else #{{ $row->id }} · {{ $reportType }} @endcan</td><td>{{ __($row->reporter_id === $userData->id ? 'admin/ops_ui.users.filed_by_account' : 'admin/ops_ui.users.filed_against_account') }}</td><td>{{ $row->reporter?->username }}</td><td>{{ $row->status->label() }}</td><td>{{ $row->created_at?->getFormatted() }}</td>
                                    @break
                                @case('history')
                                    <td>{{ $row->action }}</td><td>{{ $row->admin?->username ?? '—' }}</td><td class="admin-ops-copy">{{ json_encode($row->changes, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</td><td>{{ $row->created_at?->toDateTimeString() }}</td>
                                    @break
                            @endswitch
                        </tr>
                    @empty<tr><td colspan="{{ count($headings) }}">{{ __('admin/ops_ui.empty_records') }}</td></tr>@endforelse
                </tbody>
            </table></div>
            <div class="mt-4">{{ $rows->links('components.admin.pagination') }}</div>
        @endif
    </x-content>
@endsection
