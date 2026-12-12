@extends('adminLayout::index')

@section('pageContent')
    <x-admin.title titleText=" {{ __('admin/reports.index_title') }}"></x-admin.title>

    <div class="mb-4 grid grid-cols-1 gap-3 sm:grid-cols-3">
        <x-content><span class="text-lab-sc">Pending</span><strong class="block text-title-3">{{ $pending }}</strong></x-content>
        <x-content><span class="text-lab-sc">SLA breached</span><strong class="block text-title-3 text-red-600">{{ $breached }}</strong></x-content>
        <x-content><span class="text-lab-sc">Urgent</span><strong class="block text-title-3">{{ $urgent }}</strong></x-content>
    </div>

	<x-admin.table>
		<x-table.thead>
			<x-table.th>{{ __('table.labels.reported_by') }}</x-table.th>
			<x-table.th>{{ __('table.labels.reason') }}</x-table.th>
			<x-table.th>{{ __('table.labels.content') }}</x-table.th>
			<x-table.th>{{ __('table.labels.status') }}</x-table.th>
			<x-table.th>Priority / SLA</x-table.th>
			<x-table.th>{{ __('table.labels.date') }}</x-table.th>
			<x-table.th>#ID</x-table.th>
			<x-table.th>{{ __('labels.table.actions') }}</x-table.th>
		</x-table.thead>
		<x-table.tbody>
			@if($reports->isNotEmpty())
				@foreach ($reports as $reportData)
					@include('admin::reports.index.parts.report-item', [
						'reportData' => $reportData
					])
				@endforeach
			@else
				<x-table.empty colspan="8"></x-table.empty>
			@endif
		</x-table.tbody>
	</x-admin.table>

	@unless($reports->isEmpty())
		<div class="mt-4">
			{{ $reports->onEachSide(1)->withQueryString()->links('components.admin.pagination') }}
		</div>
	@endunless
@endsection
