@extends('documentLayout::index')

@section('pageContent')
    <main class="mx-auto w-full max-w-3xl px-4 py-10">
        <h1 class="mb-2 text-title-1 font-bold text-lab-pr2">Appeal tickets</h1>
        <p class="mb-6 text-par-s text-lab-sc">Submit an appeal or continue a conversation with the review team.</p>

        @if(session('status'))
            <div class="mb-4 rounded-xl border border-green-200 bg-green-50 p-3 text-par-s text-green-800" role="status">{{ session('status') }}</div>
        @endif
        @if($errors->any())
            <div class="mb-4 rounded-xl border border-red-200 bg-red-50 p-3 text-par-s text-red-800" role="alert">
                @foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach
            </div>
        @endif

        <section class="mb-8 rounded-2xl border border-bord-pr bg-bg-pr p-5">
            <h2 class="mb-4 text-par-m font-semibold text-lab-pr2">New appeal</h2>
            <form method="POST" action="{{ route('user.appeals.store') }}" class="grid gap-3">
                @csrf
                <label class="grid gap-1 text-par-s text-lab-pr2">Appeal type
                    <select name="type" required class="rounded-xl border border-bord-pr bg-bg-pr px-3 py-2">
                        <option value="ban" @selected(old('type', in_array(auth()->user()->status?->value, ['blocked', 'suspended'], true) ? 'ban' : 'other') === 'ban')>Account ban</option>
                        <option value="content" @selected(old('type') === 'content')>Content decision</option>
                        <option value="other" @selected(old('type') === 'other')>Other</option>
                    </select>
                </label>
                <label class="grid gap-1 text-par-s text-lab-pr2">Subject
                    <input name="subject" value="{{ old('subject') }}" maxlength="180" required class="rounded-xl border border-bord-pr bg-bg-pr px-3 py-2">
                </label>
                <label class="grid gap-1 text-par-s text-lab-pr2">Message
                    <textarea name="message" rows="5" minlength="10" maxlength="5000" required class="rounded-xl border border-bord-pr bg-bg-pr px-3 py-2">{{ old('message') }}</textarea>
                </label>
                <div><button type="submit" class="rounded-full bg-brand-900 px-5 py-2 text-par-s font-semibold text-white">Submit appeal</button></div>
            </form>
        </section>

        <section class="space-y-4">
            @forelse($tickets as $ticket)
                <article class="rounded-2xl border border-bord-pr bg-bg-pr p-5">
                    <header class="flex flex-wrap items-start justify-between gap-2">
                        <div><h2 class="font-semibold text-lab-pr2">{{ $ticket->subject }}</h2><p class="mt-1 text-cap-s text-lab-sc">#{{ $ticket->id }} · {{ ucfirst($ticket->type) }} · {{ ucfirst($ticket->status) }}</p></div>
                        <time class="text-cap-s text-lab-sc">{{ $ticket->created_at->format('Y-m-d H:i') }}</time>
                    </header>
                    <div class="mt-4 space-y-3">
                        @foreach($ticket->messages as $message)
                            <div class="rounded-xl p-3 {{ $message->sender_type === 'staff' ? 'bg-fill-qt' : 'bg-bg-sc' }}">
                                <div class="mb-1 flex justify-between gap-3 text-cap-s text-lab-sc"><span>{{ $message->sender_type === 'staff' ? 'Review team' : 'You' }}</span><time>{{ $message->created_at->format('Y-m-d H:i') }}</time></div>
                                <p class="whitespace-pre-wrap break-words text-par-s text-lab-pr2">{{ $message->message }}</p>
                            </div>
                        @endforeach
                    </div>
                    @if($ticket->resolution)
                        <p class="mt-4 rounded-xl border border-bord-pr p-3 text-par-s text-lab-sc">Resolution · {{ $ticket->resolution }}</p>
                    @endif
                    @if(in_array($ticket->status, ['open', 'reviewing'], true))
                        <form method="POST" action="{{ route('user.appeals.reply', $ticket->uuid) }}" class="mt-4 grid gap-2">
                            @csrf
                            <label for="reply-{{ $ticket->id }}" class="text-par-s font-medium text-lab-pr2">Add a reply</label>
                            <textarea id="reply-{{ $ticket->id }}" name="message" rows="3" maxlength="5000" required class="rounded-xl border border-bord-pr bg-bg-pr px-3 py-2"></textarea>
                            <div><button type="submit" class="rounded-full border border-bord-pr px-4 py-2 text-par-s font-semibold text-lab-pr">Send reply</button></div>
                        </form>
                    @endif
                </article>
            @empty
                <div class="rounded-2xl border border-bord-pr bg-bg-pr px-5 py-12 text-center text-par-s text-lab-sc">You have no appeal tickets yet.</div>
            @endforelse
        </section>
        <div class="mt-5">{{ $tickets->links('pagination.index') }}</div>
    </main>
@endsection
