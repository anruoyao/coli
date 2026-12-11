<dialog id="admin-shortcuts" class="admin-ops-dialog" aria-labelledby="admin-shortcuts-title">
    <h2 id="admin-shortcuts-title" class="font-bold mb-4">Keyboard shortcuts</h2>
    <dl class="grid grid-cols-2 gap-3 mb-4">
        <dt><kbd>?</kbd></dt><dd>Open shortcut help</dd>
        <dt><kbd>Esc</kbd></dt><dd>Close dialog or preview</dd>
        @can('admin.moderation.view')
            <dt><kbd>J</kbd> / <kbd>K</kbd></dt><dd>Next / previous moderation item</dd>
            @can('admin.moderation.decide')
                <dt><kbd>A</kbd></dt><dd>Open approval form</dd>
                <dt><kbd>R</kbd></dt><dd>Open rejection form</dd>
            @endcan
        @endcan
    </dl>
    <form method="dialog"><button class="admin-ops-button">Close</button></form>
</dialog>
<script>
    (() => {
        const help = document.getElementById('admin-shortcuts');
        document.getElementById('admin-shortcuts-button').addEventListener('click', () => help.showModal());
        document.addEventListener('keydown', event => {
            if (event.key !== '?' || event.ctrlKey || event.metaKey || event.altKey || event.repeat ||
                event.target.closest('input, textarea, select, [contenteditable]') || document.querySelector('dialog[open]')) return;
            event.preventDefault();
            help.showModal();
        });
    })();
</script>
