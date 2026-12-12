@extends('adminLayout::index')

@section('pageContent')
    <x-admin.title :titleText="__('compliance.dmca_title')" />
    <form method="GET" action="{{ route('admin.dmca.index') }}" class="flex items-end gap-3 mb-4">
        <label class="grid gap-1">
            {{ __('table.labels.status') }}
            <select name="status" class="admin-ops-input">
                <option value="">{{ __('compliance.all_statuses') }}</option>
                @foreach(\App\Enums\Compliance\DmcaStatus::cases() as $option)
                    <option value="{{ $option->value }}" @selected($status === $option->value)>{{ __('compliance.status.'.$option->value) }}</option>
                @endforeach
            </select>
        </label>
        <button class="admin-ops-button">{{ __('compliance.filter') }}</button>
    </form>
    <x-admin.table>
        <x-table.thead>
            <x-table.th>#ID</x-table.th>
            <x-table.th>{{ __('compliance.reporter_name') }}</x-table.th>
            <x-table.th>{{ __('table.labels.status') }}</x-table.th>
            <x-table.th>{{ __('table.labels.created_at') }}</x-table.th>
        </x-table.thead>
        <x-table.tbody>
            @forelse($complaints as $complaint)
                <tr>
                    <td class="p-3"><a class="underline" href="{{ route('admin.dmca.show', $complaint) }}">#{{ $complaint->id }}</a></td>
                    <td class="p-3">{{ $complaint->reporter_name }}</td>
                    <td class="p-3">{{ __('compliance.status.'.$complaint->status->value) }}</td>
                    <td class="p-3">{{ $complaint->created_at }}</td>
                </tr>
            @empty
                <x-table.empty colspan="4" />
            @endforelse
        </x-table.tbody>
    </x-admin.table>
    {{ $complaints->links('components.admin.pagination') }}
@endsection
