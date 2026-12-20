<dialog id="admin-shortcuts" class="admin-ops-dialog" aria-labelledby="admin-shortcuts-title">
    <h2 id="admin-shortcuts-title" class="font-bold mb-4">{{ __('admin/workspace.shortcuts') }}</h2>
    <dl class="grid grid-cols-2 gap-3 mb-4">
        <dt><kbd data-admin-jump-key>Ctrl K</kbd></dt><dd>{{ __('admin/workspace.jump') }}</dd>
        <dt><kbd>?</kbd></dt><dd>{{ __('admin/workspace.shortcut_help') }}</dd>
        <dt><kbd>Esc</kbd></dt><dd>{{ __('admin/workspace.shortcut_esc') }}</dd>
        @can('admin.moderation.view')
            <dt><kbd>J</kbd> / <kbd>K</kbd></dt><dd>{{ __('admin/workspace.shortcut_review') }}</dd>
            @can('admin.moderation.decide')
                <dt><kbd>A</kbd></dt><dd>{{ __('admin/workspace.shortcut_approve') }}</dd>
                <dt><kbd>R</kbd></dt><dd>{{ __('admin/workspace.shortcut_reject') }}</dd>
            @endcan
        @endcan
    </dl>
    <form method="dialog"><x-admin.button type="submit">{{ __('admin/workspace.close') }}</x-admin.button></form>
</dialog>
