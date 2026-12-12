@extends('adminLayout::index')

@section('pageContent')
    <x-admin.title titleText="Second review" />
    <x-content width="w-full">
        @forelse($reviews as $review)
            <article class="rounded-xl border border-bord-sc p-4 mb-4">
                <h2 class="font-medium">{{ ucfirst(str_replace('_', ' ', $review->action)) }} · #{{ $review->id }}</h2>
                <p class="text-lab-sc text-par-s mb-2">Requested by {{ $review->username ?? 'deleted account' }} · {{ $review->created_at }}</p>
                <pre class="admin-ops-copy text-par-s">{{ json_encode(json_decode($review->payload, true), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
                @if($review->requester_id === me()->id)
                    <p class="mt-3 text-lab-sc">Waiting for another administrator.</p>
                @else
                    <form method="POST" action="{{ route('admin.reviews.resolve', $review->id) }}" class="flex flex-wrap gap-3 items-end mt-3">
                        @csrf
                        <label class="grid gap-1">Review note<input name="reason" maxlength="1000" required class="admin-ops-input"></label>
                        <button name="decision" value="approve" class="admin-ops-button">Approve</button>
                        <button name="decision" value="reject" class="admin-ops-button">Reject</button>
                    </form>
                @endif
            </article>
        @empty<p class="text-lab-sc">No requests are waiting for a second review.</p>@endforelse
        {{ $reviews->links('components.admin.pagination') }}
    </x-content>
@endsection
