@if($paginator->hasPages())
    <nav class="admin-pagination mt-4" aria-label="{{ __('admin/system.pagination') }}">
        @if($paginator->previousPageUrl())
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev">{{ __('admin/system.previous') }}</a>
        @endif
        <span aria-current="page">{{ __('admin/system.page_number', ['page' => $paginator->currentPage()]) }}</span>
        @if($paginator->nextPageUrl())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next">{{ __('admin/system.next') }}</a>
        @endif
    </nav>
@endif
