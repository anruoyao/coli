@foreach(['Wallet transactions' => $rows, 'Payments' => $payments, 'Withdrawals' => $cashouts] as $label => $entries)
    <section class="mb-6">
        <h2 class="font-bold mb-2">{{ $label }}</h2>
        <div class="overflow-x-auto"><table class="admin-ops-table">
            <thead><tr><th>ID</th><th>Type</th><th>Amount</th><th>Status</th><th>Created</th></tr></thead>
            <tbody>
                @forelse($entries ?? [] as $entry)
                    <tr><td>@if($label === 'Withdrawals')<a class="text-brand-900 underline" href="{{ route('admin.cashouts.show', $entry->id) }}">#{{ $entry->id }}</a>@else #{{ $entry->id }} @endif</td>
                        <td>{{ $entry->transaction_type?->value ?? $entry->payment_method ?? 'Withdrawal' }}</td><td>{{ $entry->amount }} {{ strtoupper($entry->currency) }}</td><td>{{ $entry->status->value }}</td><td>{{ $entry->created_at?->getFormatted() }}</td></tr>
                @empty<tr><td colspan="5">No records found.</td></tr>@endforelse
            </tbody>
        </table></div>
        <div class="mt-3">{{ $entries?->links('components.admin.pagination') }}</div>
    </section>
@endforeach
