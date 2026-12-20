const workbench = typeof document === 'undefined' ? null : document.getElementById('moderation-workbench');

if (workbench) initializeModeration(workbench);

export function moderationDecisionItems(rows, scope, previewedIndex) {
    if (scope === 'batch') return rows.filter(row => row.checkbox?.checked);
    if (scope === 'single' && rows[previewedIndex]) return [rows[previewedIndex]];
    return [];
}

function initializeModeration(workbench) {
    const copy = JSON.parse(workbench.dataset.copy);
    const format = (text, values) => text.replace(/:([a-z_]+)/g, (token, key) => values[key] ?? token);
    const rows = [...workbench.querySelectorAll('[data-moderation-row]')].map(row => ({
        row,
        item: row.dataset.item,
        kind: row.dataset.kind,
        label: row.dataset.label,
        opener: row.querySelector('[data-preview]'),
        checkbox: row.querySelector('input[type="checkbox"]'),
    }));
    const drawer = document.getElementById('moderation-drawer');
    const previewTitle = document.getElementById('moderation-preview-label');
    const content = document.getElementById('moderation-preview-content');
    const decision = document.getElementById('moderation-decision');
    const form = document.getElementById('admin-moderation-form');
    const batch = document.getElementById('moderation-batch');
    const selectAll = document.getElementById('moderation-select-all');
    const selection = document.getElementById('moderation-selection');
    const checkboxes = rows.map(row => row.checkbox).filter(Boolean);
    const draft = form ? JSON.parse(form.dataset.draft) : null;
    const draftKey = (scope, action, items) => JSON.stringify([scope, action, [...items].sort()]);
    let lastDraft = draft ? draftKey(draft.scope, draft.action, draft.items) : null;
    let active = -1;

    function updateSelection() {
        const count = moderationDecisionItems(rows, 'batch').length;
        if (selection) selection.textContent = format(copy.selected, { count });
        if (selectAll) {
            selectAll.checked = count > 0 && count === checkboxes.length;
            selectAll.indeterminate = count > 0 && count < checkboxes.length;
        }
    }

    function clearPreview() {
        content.querySelectorAll('audio[src], video[src]').forEach(media => {
            media.pause();
            media.removeAttribute('src');
            media.load();
        });
        content.replaceChildren();
    }

    function preview(index) {
        const entry = rows[index];
        if (!entry || (active === index && drawer.open)) return;
        const wasFocusedInContent = content.contains(document.activeElement);
        rows[active]?.row.removeAttribute('data-selected');
        active = index;
        entry.row.dataset.selected = 'true';
        entry.row.scrollIntoView({ block: 'nearest' });
        const template = document.getElementById(entry.opener.dataset.preview);
        clearPreview();
        content.append(template.content.cloneNode(true));
        previewTitle.textContent = format(copy.preview_position, { position: index + 1, total: rows.length });
        drawer.scrollTop = 0;

        const mediaDetails = content.querySelector('[data-preview-media]');
        mediaDetails?.addEventListener('toggle', () => {
            if (mediaDetails.open) {
                mediaDetails.querySelectorAll('[data-media-src]:not([src])').forEach(media => {
                    media.src = media.dataset.mediaSrc;
                });
            } else {
                mediaDetails.querySelectorAll('audio[src], video[src]').forEach(media => media.pause());
            }
        });

        if (!drawer.open) drawer.showModal();
        else if (wasFocusedInContent) drawer.querySelector('[data-close-dialog]').focus();
    }

    function record(action, scope) {
        if (!decision || decision.open || !copy[scope]?.[action]) return;
        const items = moderationDecisionItems(rows, scope, drawer.open ? active : -1);
        const count = items.length;
        if (!count) {
            if (scope === 'batch') selection.textContent = copy.select_first;
            return;
        }

        const nextDraft = draftKey(scope, action, items.map(row => row.item));
        if (nextDraft !== lastDraft) {
            for (const name of ['level', 'category', 'reason']) {
                const field = form.elements.namedItem(name);
                field.value = '';
                field.setCustomValidity('');
            }
        }
        lastDraft = nextDraft;

        const hiddenItems = document.createDocumentFragment();
        const counts = new Map();
        for (const item of items) {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'items[]';
            input.value = item.item;
            hiddenItems.append(input);
            counts.set(item.kind, (counts.get(item.kind) ?? 0) + 1);
        }
        document.getElementById('moderation-decision-value').value = action;
        document.getElementById('moderation-decision-scope').value = scope;
        document.getElementById('moderation-decision-items').replaceChildren(hiddenItems);
        document.getElementById('moderation-decision-title').textContent = format(copy[scope][action], { item: items[0].label, count });
        document.getElementById('moderation-decision-consequences').replaceChildren(...Array.from(counts, ([kind, count]) => {
            const consequence = document.createElement('li');
            consequence.textContent = format(copy.effects[action][kind], { count });
            return consequence;
        }));
        drawer.querySelectorAll('audio[src], video[src]').forEach(media => media.pause());
        decision.showModal();
    }

    rows.forEach(({ opener }, index) => opener.addEventListener('click', () => preview(index)));
    drawer.addEventListener('close', () => {
        if (!drawer.open) clearPreview();
    });
    checkboxes.forEach(box => box.addEventListener('change', updateSelection));
    selectAll?.addEventListener('change', () => {
        checkboxes.forEach(box => { box.checked = selectAll.checked; });
        updateSelection();
    });
    updateSelection();

    form?.addEventListener('invalid', event => {
        const field = event.target;
        if (field.validity.valueMissing && copy.required[field.name]) field.setCustomValidity(copy.required[field.name]);
    }, true);
    for (const eventName of ['input', 'change']) {
        form?.addEventListener(eventName, event => event.target.setCustomValidity?.(''));
    }
    form?.addEventListener('submit', event => {
        const reason = form.elements.namedItem('reason');
        reason.value = reason.value.trim();
        if (!form.reportValidity()) event.preventDefault();
    });

    document.addEventListener('click', event => {
        const button = event.target.closest?.('[data-moderation-decision]');
        if (button && drawer.contains(button)) record(button.dataset.moderationDecision, 'single');
        else if (button && batch.contains(button)) record(button.dataset.moderationDecision, 'batch');
    });
    document.addEventListener('keydown', event => {
        if (event.defaultPrevented || event.repeat || event.isComposing || event.keyCode === 229 ||
            event.ctrlKey || event.metaKey || event.altKey ||
            document.querySelector('dialog[open]:not(#moderation-drawer), [role="dialog"][data-open]') ||
            event.target.closest?.('input, select, textarea, audio, video, [role="combobox"], [contenteditable]')) return;

        const key = event.key.toLowerCase();
        if (rows.length > 0 && (key === 'j' || key === 'k')) {
            event.preventDefault();
            const next = active === -1 ? 0 : active + (key === 'j' ? 1 : -1);
            preview(Math.min(rows.length - 1, Math.max(0, next)));
        } else if (decision && (key === 'a' || key === 'r')) {
            event.preventDefault();
            record(key === 'a' ? 'approve' : 'reject', drawer.open ? 'single' : 'batch');
        }
    });
}
