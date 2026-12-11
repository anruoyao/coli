@can('admin.cache.manage')
    <form method="POST" action="{{ route('admin.cache.reset') }}">
        @csrf
        <x-ui.buttons.pill type="submit" size="sm" :btnText="__('admin/labels.reset_cache')" />
    </form>
@endcan
