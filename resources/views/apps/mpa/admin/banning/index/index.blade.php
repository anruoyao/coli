@extends('adminLayout::index')

@section('headerButtons')
    @include('admin::operations.reset-cache')
@endsection

@section('pageContent')
    <x-admin.title titleText=" {{ __('admin/ban.index_title') }}"></x-admin.title>

	<x-admin.table>
		<x-table.thead>
			<x-table.th>{{ __('table.labels.admin') }}</x-table.th>
			<x-table.th>{{ __('table.labels.type') }}</x-table.th>
			<x-table.th>{{ __('table.labels.content') }}</x-table.th>
			<x-table.th>{{ __('table.labels.added_at') }}</x-table.th>
			<x-table.th>{{ __('table.labels.expires_at') }}</x-table.th>
			<x-table.th>#ID</x-table.th>
			<x-table.th>{{ __('labels.table.actions') }}</x-table.th>
		</x-table.thead>
		<x-table.tbody>
			@if($blacklistedContent->isNotEmpty())
				@foreach ($blacklistedContent as $blacklistedContentData)
					@include('admin::banning.index.parts.blacklisted-content-item', [
						'blacklistedContentData' => $blacklistedContentData
					])
				@endforeach
			@else
				<x-table.empty colspan="8"></x-table.empty>
			@endif
		</x-table.tbody>
	</x-admin.table>

	@unless($blacklistedContent->isEmpty())
		<div class="mt-4">
			{{ $blacklistedContent->onEachSide(1)->withQueryString()->links('components.admin.pagination') }}
		</div>
	@endunless

	<div class="mt-4">
		<x-info.cache-notice></x-info.cache-notice>
	</div>
@endsection
