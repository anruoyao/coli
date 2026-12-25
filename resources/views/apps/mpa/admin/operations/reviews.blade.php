@extends('adminLayout::index')

@section('pageContent')
    <x-admin.title :titleText="__('admin/ops_ui.reviews.title')" />
    <div class="admin-toolbar">
        <nav class="admin-segments" aria-label="{{ __('admin/ops_ui.reviews.title') }}">
            @foreach(\App\Services\Admin\AdminReviews::FILTERS as $option)
                <a href="{{ route('admin.reviews.index', $option === 'all' ? [] : ['filter' => $option]) }}" @if($option === $filter) aria-current="page" @endif>{{ __('admin/ops_ui.reviews.filters.'.$option) }}</a>
            @endforeach
        </nav>
    </div>
    <x-content width="w-full">
        @forelse($reviews as $review)
            <article class="rounded-xl border border-bord-sc p-4 mb-4">
                <h2 class="font-medium">{{ __('admin/ops_ui.reviews.actions')[$review->action] ?? $review->action }} · #{{ $review->id }}</h2>
                <p class="text-lab-sc text-par-s mb-2">{{ __('admin/ops_ui.reviews.requested_by', ['user' => $review->username ?? __('admin/ops_ui.reviews.deleted_account')]) }} · {{ $review->created_at }}</p>
                <details>
                    <summary class="admin-caption">{{ __('admin/ops_ui.reviews.details') }}</summary>
                    <pre class="admin-ops-copy text-par-s">{{ json_encode(json_decode($review->payload, true), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
                </details>
                @if($review->action === 'creator_withdrawal' && ($withdrawalId = data_get(json_decode($review->payload, true), 'id')) && me()->can('admin.finance.view'))
                    <a class="underline" href="{{ route('admin.cashouts.creators.show', $withdrawalId) }}">{{ __('admin/ops_ui.reviews.actions.creator_withdrawal') }} #{{ $withdrawalId }}</a>
                @endif
                @if($review->requester_id === me()->id)
                    <p class="mt-3 text-lab-sc">{{ __('admin/ops_ui.reviews.waiting') }}</p>
                @else
                    <form method="POST" action="{{ route('admin.reviews.resolve', $review->id) }}" class="flex flex-wrap gap-3 items-end mt-3">
                        @csrf
                        <label class="grid gap-1">{{ __('admin/ops_ui.reviews.note') }}<input name="reason" maxlength="1000" required class="admin-ops-input"></label>
                        <button name="decision" value="approve" class="admin-ops-button">{{ __('admin/ops_ui.actions.approve') }}</button>
                        <button name="decision" value="reject" class="admin-ops-button">{{ __('admin/ops_ui.actions.reject') }}</button>
                    </form>
                @endif
            </article>
        @empty<p class="text-lab-sc">{{ __('admin/ops_ui.reviews.empty') }}</p>@endforelse
        {{ $reviews->links('components.admin.pagination') }}
    </x-content>
@endsection
