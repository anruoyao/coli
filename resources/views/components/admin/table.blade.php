@if(isset($filter))
    <div class="admin-toolbar admin-glass">{{ $filter }}</div>
@endif
<div class="admin-table-scroll" tabindex="0" role="region" aria-label="{{ $label ?? __('admin/workspace.table') }}">
    <table class="admin-ops-table">
        {{ $slot }}
    </table>
</div>
