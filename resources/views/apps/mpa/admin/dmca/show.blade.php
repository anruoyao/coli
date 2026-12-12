@extends('adminLayout::index')

@section('pageContent')
    <x-admin.title :titleText="__('compliance.dmca_title').' #'.$complaint->id" />
    <x-content width="w-full">
        <a class="underline" href="{{ route('admin.dmca.index') }}">{{ __('compliance.back_to_queue') }}</a>
        <dl class="grid gap-2 mt-4">
            <dt>{{ __('table.labels.status') }}</dt><dd>{{ __('compliance.status.'.$complaint->status->value) }}</dd>
            <dt>{{ __('compliance.reporter_name') }}</dt><dd>{{ $complaint->reporter_name }}</dd>
            <dt>{{ __('compliance.reporter_email') }}</dt><dd>{{ $complaint->reporter_email }}</dd>
            <dt>{{ __('compliance.target_url') }}</dt><dd class="break-all">{{ $complaint->target_url }}</dd>
            @if($complaint->post)
                <dt>{{ __('table.labels.content') }}</dt><dd>#{{ $complaint->post_id }} · {{ $complaint->post->status->value }}</dd>
                <dd class="whitespace-pre-wrap break-words">{{ $complaint->post->content }}</dd>
            @endif
            <dt>{{ __('compliance.complaint_description') }}</dt><dd class="whitespace-pre-wrap break-words">{{ $complaint->description }}</dd>
            <dt>{{ __('compliance.attestation') }}</dt><dd>{{ $complaint->good_faith ? __('labels.yes') : __('labels.no') }}</dd>
            @if($complaint->handled_at)
                <dt>{{ __('compliance.handled_by') }}</dt><dd>{{ $complaint->handler?->username }} · {{ $complaint->handled_at }}</dd>
                <dt>{{ __('compliance.resolution') }}</dt><dd class="whitespace-pre-wrap break-words">{{ $complaint->resolution }}</dd>
            @endif
        </dl>
        @can('admin.moderation.decide')
            <form method="POST" action="{{ route('admin.dmca.decide', $complaint) }}" class="grid gap-3 my-5">
                @csrf
                <label class="grid gap-1">{{ __('compliance.resolution') }}<textarea name="resolution" maxlength="2000" required class="admin-ops-input">{{ old('resolution') }}</textarea></label>
                <div class="flex flex-wrap gap-2">
                    @if($complaint->status === \App\Enums\Compliance\DmcaStatus::PENDING)
                        <button name="action" value="accept" class="admin-ops-button">{{ __('compliance.accept') }}</button>
                        <button name="action" value="reject" class="admin-ops-button">{{ __('compliance.reject') }}</button>
                    @elseif($complaint->status === \App\Enums\Compliance\DmcaStatus::TAKEDOWN)
                        <button name="action" value="restore" class="admin-ops-button">{{ __('compliance.restore') }}</button>
                    @endif
                    <button name="action" value="note" class="admin-ops-button">{{ __('compliance.note') }}</button>
                </div>
            </form>
        @endcan
        <h2 class="font-semibold mt-6">{{ __('compliance.audit_history') }}</h2>
        <ul class="grid gap-2 mt-3">
            @foreach($history as $entry)
                <li>{{ __('compliance.status.'.$entry->action) }} · {{ $entry->admin?->username ?? __('compliance.public_reporter') }} · {{ $entry->created_at }}
                    @if(isset($entry->changes['resolution']))<p class="whitespace-pre-wrap break-words">{{ $entry->changes['resolution'] }}</p>@endif
                </li>
            @endforeach
        </ul>
        {{ $history->links('components.admin.pagination') }}
    </x-content>
@endsection
