@if($paginator->hasPages())
    <nav class="admin-pagination" aria-label="{{ __('admin/workspace.pagination') }}">
        @if($paginator->onFirstPage())
            <span aria-disabled="true">{{ __('admin/workspace.previous') }}</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev">{{ __('admin/workspace.previous') }}</a>
        @endif
        @foreach($elements ?? [] as $element)
            @if(is_string($element))
                <span aria-hidden="true">{{ $element }}</span>
            @else
                @foreach($element as $page => $url)
                    @if($page === $paginator->currentPage())
                        <span aria-current="page">{{ $page }}</span>
                    @else
                        <a href="{{ $url }}" aria-label="{{ __('admin/workspace.page', ['page' => $page]) }}">{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach
        @if($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next">{{ __('admin/workspace.next') }}</a>
        @else
            <span aria-disabled="true">{{ __('admin/workspace.next') }}</span>
        @endif
    </nav>
@endif
