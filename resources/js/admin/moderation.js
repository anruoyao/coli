const form = document.getElementById('admin-moderation-form');

if (form) initializeModeration();

function initializeModeration() {
    const rows = [...form.querySelectorAll('[data-moderation-row]')];
    const drawer = document.getElementById('moderation-drawer');
    const decision = document.getElementById('moderation-decision');
    const checkboxes = rows.flatMap(row => [...row.querySelectorAll('input[type="checkbox"]')]);
    const selectAll = document.getElementById('moderation-select-all');
    const selection = document.getElementById('moderation-selection');
    const content = document.getElementById('moderation-preview-content');
    let active = -1;

    const selectedCount = () => checkboxes.filter(box => box.checked).length;
    function updateSelection() {
        const count = selectedCount();
        if (selection) selection.textContent = `${count} selected`;
        if (selectAll) {
            selectAll.checked = count > 0 && count === checkboxes.length;
            selectAll.indeterminate = count > 0 && count < checkboxes.length;
        }
    }

    function preview(index) {
        if (!rows[index]) return;
        rows[active]?.removeAttribute('data-selected');
        active = index;
        const row = rows[active];
        row.dataset.selected = 'true';
        row.scrollIntoView({ block: 'nearest' });
        const template = document.getElementById(row.querySelector('[data-preview]').dataset.preview);
        content.replaceChildren(template.content.cloneNode(true));
        if (!drawer.open) drawer.showModal();
    }

    function record(action) {
        if (!decision) return;
        if (selectedCount() === 0 && checkboxes[active]) checkboxes[active].checked = true;
        updateSelection();
        const count = selectedCount();
        if (!count) {
            selection.textContent = 'Select one or more items first';
            return;
        }
        if (drawer.open) drawer.close();
        document.getElementById('moderation-decision-value').value = action;
        document.getElementById('moderation-decision-title').textContent = `${action === 'approve' ? 'Approve' : 'Reject'} ${count} selected`;
        decision.showModal();
    }

    rows.forEach((row, index) => row.querySelector('[data-preview]').addEventListener('click', () => preview(index)));
    drawer.addEventListener('close', () => content.replaceChildren());
    checkboxes.forEach(box => box.addEventListener('change', updateSelection));
    selectAll?.addEventListener('change', () => {
        checkboxes.forEach(box => { box.checked = selectAll.checked; });
        updateSelection();
    });
    updateSelection();

    document.addEventListener('click', event => {
        const action = event.target.closest('[data-moderation-decision]');
        if (action) record(action.dataset.moderationDecision);
    });
    document.addEventListener('keydown', event => {
        if (event.defaultPrevented || event.repeat || event.ctrlKey || event.metaKey || event.altKey ||
            document.querySelector('dialog[open]:not(#moderation-drawer), [role="dialog"][data-open]') ||
            event.target.closest('input, select, textarea, [role="combobox"], [contenteditable]')) return;

        const key = event.key.toLowerCase();
        if (key === 'j' || key === 'k') {
            event.preventDefault();
            const next = active === -1 ? 0 : active + (key === 'j' ? 1 : -1);
            preview(Math.min(rows.length - 1, Math.max(0, next)));
        }
        if (key === 'a' || key === 'r') record(key === 'a' ? 'approve' : 'reject');
    });
}
