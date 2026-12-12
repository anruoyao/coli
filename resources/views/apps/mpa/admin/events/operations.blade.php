<section class="my-6 border-t border-bord-tr pt-4">
    <h2 class="mb-2 text-title-2 font-semibold">{{ __('events.entries') }}</h2>
    <x-admin.table>
        <x-table.thead>
            <x-table.th>{{ __('events.title') }}</x-table.th>
            <x-table.th>{{ __('events.status') }}</x-table.th>
            <x-table.th>{{ __('events.votes') }}</x-table.th>
            <x-table.th>{{ __('events.rank') }}</x-table.th>
            @if($editable)<x-table.th>{{ __('events.review') }}</x-table.th>@endif
        </x-table.thead>
        <x-table.tbody>
            @forelse($entries as $entry)
                <tr class="h-11 border-b border-bord-tr">
                    <td class="px-3">
                        @if($entry->post)
                            <a class="hover:underline" href="{{ $entry->post->url }}">{{ $entry->title }}</a>
                        @else
                            {{ $entry->title }}
                        @endif
                        @if($entry->user)<span class="text-lab-sc">{{ '@'.$entry->user->username }}</span>@endif
                    </td>
                    <td class="px-3">@include('admin::events.status', ['status' => $entry->status])</td>
                    <td class="px-3 tabular-nums">{{ $entry->public_votes }}</td>
                    <td class="px-3 tabular-nums">{{ $entry->rank ?? '—' }}</td>
                    @if($editable)
                        <td class="px-3 py-1">
                            <form action="{{ route('admin.events.contests.review', [$contest, $entry]) }}" method="POST" class="flex flex-wrap items-center gap-2"
                                  onsubmit="return confirm(this.dataset.confirm)" data-confirm="{{ __('events.review_confirm') }}">
                                @csrf
                                <select class="rounded-lg bg-input-pr px-2 py-1" required name="status" aria-label="{{ __('events.status') }}">
                                    <option value="">{{ __('events.status') }}</option>
                                    @foreach(['approved', 'rejected', 'disqualified'] as $status)
                                        @if($entry->status !== $status)<option value="{{ $status }}">{{ __('events.'.$status) }}</option>@endif
                                    @endforeach
                                </select>
                                <button class="text-brand-900 hover:underline" type="submit">{{ __('events.save') }}</button>
                            </form>
                        </td>
                    @endif
                </tr>
            @empty
                <x-table.empty :colspan="$editable ? 5 : 4" />
            @endforelse
        </x-table.tbody>
    </x-admin.table>
    {{ $entries->links('components.admin.pagination') }}
</section>
<section class="my-6 border-t border-bord-tr pt-4">
    <h2 class="mb-2 text-title-2 font-semibold">{{ __('events.judge') }}</h2>
    @if($editable)
        <form action="{{ route('admin.events.contests.judges.assign', $contest) }}" method="POST" class="mb-3 flex flex-wrap items-end gap-3">
            @csrf
            <label>{{ __('events.user_id') }}<input class="{{ $input }}" name="user_id" type="number" min="1" required></label>
            <label>{{ __('events.judge_weight_individual') }}<input class="{{ $input }}" name="weight" type="number" min="1" max="65535" value="1" required></label>
            <x-ui.buttons.pill type="submit" :btnText="__('events.assign')" />
        </form>
    @endif
    @foreach($judges as $judge)
        <div class="flex min-h-11 flex-wrap items-center gap-3 border-b border-bord-tr">
            <span>{{ '@'.$judge->username }} · {{ $judge->id }} · {{ __('events.judge_weight_individual') }} {{ $judge->pivot->weight }}</span>
            @if($editable)
                <form action="{{ route('admin.events.contests.judges.delete', [$contest, $judge]) }}" method="POST"
                      onsubmit="return confirm(this.dataset.confirm)" data-confirm="{{ __('events.remove_judge_confirm') }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="text-red-700 hover:underline dark:text-red-300">{{ __('events.remove_judge') }}</button>
                </form>
            @endif
        </div>
    @endforeach
</section>
@if(! $editable && $contest->status !== 'completed')
    <form method="POST" action="{{ route('admin.events.contests.settle', $contest) }}" class="my-6 border-t border-bord-tr pt-4"
          onsubmit="return confirm(this.dataset.confirm)" data-confirm="{{ __('events.settle_confirm') }}">
        @csrf
        <x-ui.buttons.pill type="submit" :btnText="__('events.settle')" />
    </form>
@endif
