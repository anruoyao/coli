<div class="admin-toolbar-actions">
    <x-admin.button type="submit" name="filters" value="apply" variant="primary">Filter</x-admin.button>
    <x-admin.button type="submit" name="filters" value="save">Save filters</x-admin.button>
    <a href="{{ route($listRoute, ['filters' => 'reset']) }}" class="admin-ops-button">Reset</a>
    <a href="{{ route($exportRoute, $filters + ['filters' => 'apply']) }}" class="admin-ops-button">Export CSV</a>
</div>
