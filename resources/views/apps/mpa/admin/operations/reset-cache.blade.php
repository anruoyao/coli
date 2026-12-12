@can('admin.cache.manage')
    <form method="POST" action="{{ route('admin.cache.reset') }}">
        @csrf
        <x-admin.button type="submit">{{ __('admin/labels.reset_cache') }}</x-admin.button>
    </form>
@endcan
