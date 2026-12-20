@foreach(['wallet_transactions' => $rows, 'payments' => $payments, 'withdrawals' => $cashouts] as $sectionKey => $entries)
    <section class="mb-6">
        <h2 class="font-bold mb-2">{{ __('admin/ops_ui.finance.'.$sectionKey) }}</h2>
        <div class="overflow-x-auto"><table class="admin-ops-table">
            <thead><tr><th>ID</th><th>{{ __('admin/ops_ui.fields.type') }}</th><th>{{ __('admin/ops_ui.fields.amount') }}</th><th>{{ __('admin/ops_ui.fields.status') }}</th><th>{{ __('admin/ops_ui.fields.created') }}</th></tr></thead>
            <tbody>
                @forelse($entries ?? [] as $entry)
                    <tr><td>@if($sectionKey === 'withdrawals')<a class="text-brand-900 underline" href="{{ route('admin.cashouts.show', $entry->id) }}">#{{ $entry->id }}</a>@else #{{ $entry->id }} @endif</td>
                        <td>{{ $entry->transaction_type?->label() ?? $entry->payment_method ?? __('admin/ops_ui.finance.withdrawal') }}</td><td>{{ $entry->amount }} {{ strtoupper($entry->currency) }}</td><td>{{ $entry->status->label() }}</td><td>{{ $entry->created_at?->getFormatted() }}</td></tr>
                @empty<tr><td colspan="5">{{ __('admin/ops_ui.empty_records') }}</td></tr>@endforelse
            </tbody>
        </table></div>
        <div class="mt-3">{{ $entries?->links('components.admin.pagination') }}</div>
    </section>
@endforeach
