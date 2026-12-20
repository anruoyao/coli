<div class="admin-toolbar-actions">
    <x-admin.button type="submit" name="filters" value="apply" variant="primary">{{ __('admin/ops_ui.actions.filter') }}</x-admin.button>
    <x-admin.button type="submit" name="filters" value="save">{{ __('admin/ops_ui.actions.save_filters') }}</x-admin.button>
    <a href="{{ route($listRoute, ['filters' => 'reset']) }}" class="admin-ops-button">{{ __('admin/ops_ui.actions.reset') }}</a>
    <a href="{{ route($exportRoute, $filters + ['filters' => 'apply']) }}" class="admin-ops-button">{{ __('admin/ops_ui.actions.export_csv') }}</a>
</div>
