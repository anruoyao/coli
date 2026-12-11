<script>
    (() => {
        const rows = [...document.querySelectorAll('[data-moderation-row]')];
        const drawer = document.getElementById('moderation-drawer');
        const decision = document.getElementById('moderation-decision');
        const checkboxes = rows.map(row => row.querySelector('input[type=checkbox]')).filter(Boolean);
        const selectAll = document.getElementById('moderation-select-all');
        const selection = document.getElementById('moderation-selection');
        let active = -1;

        const selected = () => checkboxes.filter(box => box.checked);
        function updateSelection() {
            const count = selected().length;
            if (selection) selection.textContent = `${count} selected`;
            if (selectAll) {
                selectAll.checked = count > 0 && count === checkboxes.length;
                selectAll.indeterminate = count > 0 && count < checkboxes.length;
            }
        }
        function preview(index, open = true) {
            if (!rows[index]) return;
            rows[active]?.removeAttribute('data-selected');
            active = index;
            const row = rows[active];
            row.dataset.selected = 'true';
            row.scrollIntoView({block: 'nearest'});
            const template = document.getElementById(row.querySelector('[data-preview]').dataset.preview);
            document.getElementById('moderation-preview-content').replaceChildren(template.content.cloneNode(true));
            if (open && !drawer.open) drawer.showModal();
        }
        function record(action) {
            if (!decision) return;
            if (!selected().length && checkboxes[active]) checkboxes[active].checked = true;
            updateSelection();
            if (!selected().length) {
                selection.textContent = 'Select one or more items first';
                return;
            }
            if (drawer.open) drawer.close();
            document.getElementById('moderation-decision-value').value = action;
            document.getElementById('moderation-decision-title').textContent = `${action === 'approve' ? 'Approve' : 'Reject'} ${selected().length} selected`;
            decision.showModal();
        }
        rows.forEach((row, index) => row.querySelector('[data-preview]').addEventListener('click', () => preview(index)));
        updateSelection();
        checkboxes.forEach(box => box.addEventListener('change', updateSelection));
        selectAll?.addEventListener('change', () => {
            checkboxes.forEach(box => box.checked = selectAll.checked);
            updateSelection();
        });
        document.querySelectorAll('[data-decision]').forEach(button => button.addEventListener('click', () => record(button.dataset.decision)));
        document.querySelectorAll('[data-close-dialog]').forEach(button => button.addEventListener('click', () => button.closest('dialog').close()));
        document.addEventListener('keydown', event => {
            if (event.defaultPrevented || event.repeat || event.ctrlKey || event.metaKey || event.altKey || decision?.open ||
                document.getElementById('admin-shortcuts')?.open || event.target.closest('input, select, textarea, [contenteditable]')) return;
            const key = event.key.toLowerCase();
            if (key === 'j' || key === 'k') {
                event.preventDefault();
                const next = active === -1 ? 0 : active + (key === 'j' ? 1 : -1);
                preview(Math.min(rows.length - 1, Math.max(0, next)));
            }
            if (key === 'a' || key === 'r') record(key === 'a' ? 'approve' : 'reject');
        });
    })();
</script>
