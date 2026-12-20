const menu = document.getElementById('admin-navigation');
const menuButton = document.getElementById('admin-navigation-open');
const navigationPanel = document.getElementById('admin-navigation-panel');
const sidebar = navigationPanel?.parentElement;
const narrowLayout = window.matchMedia('(max-width: 900px)');
const shortcuts = document.getElementById('admin-shortcuts');
const account = document.getElementById('admin-account');
const jump = document.getElementById('admin-jump');
const query = document.getElementById('admin-jump-query');
const empty = document.getElementById('admin-jump-empty');
const resultList = document.getElementById('admin-jump-results');
const normalize = value => value.normalize('NFKC').trim().toLowerCase();
const results = [...(jump?.querySelectorAll('[data-search-keywords]') ?? [])].map(row => ({
    row,
    link: row.querySelector('a'),
    searchText: normalize(`${row.textContent} ${row.dataset.searchKeywords}`).replace(/\s+/gu, ' '),
}));

const modalIsOpen = () => document.querySelector('dialog[open], [role="dialog"][data-open]');
const visibleResults = () => results.filter(result => !result.row.hidden);

function filterResults() {
    const words = normalize(query.value).split(/\s+/u).filter(Boolean);
    for (const { row, searchText } of results) {
        row.hidden = !words.every(word => searchText.includes(word));
    }
    empty.hidden = visibleResults().length > 0;
    resultList.hidden = !empty.hidden;
    resultList.scrollTop = 0;
}

function openJump() {
    if (!jump || !query || modalIsOpen()) return false;
    query.value = '';
    filterResults();
    jump.showModal();
    query.focus();
    return true;
}

function openShortcuts() {
    if (!shortcuts || modalIsOpen()) return false;
    shortcuts.showModal();
    return true;
}

if (/Mac|iPhone|iPad/u.test(navigator.platform)) {
    document.querySelectorAll('[data-admin-jump-key]').forEach(key => { key.textContent = '⌘ K'; });
}

query?.addEventListener('input', filterResults);
jump?.addEventListener('keydown', event => {
    if (event.isComposing || event.keyCode === 229 || event.altKey || event.metaKey || event.ctrlKey) return;
    const visible = visibleResults();
    if (visible.length === 0) return;
    if (event.key === 'Enter' && event.target === query) {
        event.preventDefault();
        visible[0].link.click();
    }
    if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
        const current = visible.findIndex(result => result.link === document.activeElement);
        if (current === -1 && event.target !== query) return;
        event.preventDefault();
        const next = current + (event.key === 'ArrowDown' ? 1 : -1);
        if (next < 0 && current === 0) query.focus();
        else if (next < 0) visible.at(-1).link.focus();
        else if (next < visible.length) visible[next].link.focus();
    }
});

document.addEventListener('click', event => {
    if (!(event.target instanceof Element)) return;
    if (menu && navigationPanel && event.target.closest('#admin-navigation-open') && !modalIsOpen()) {
        menu.append(navigationPanel);
        menu.showModal();
        menuButton?.setAttribute('aria-expanded', 'true');
        menu.querySelector('.admin-nav-close')?.focus();
    }
    if (event.target.closest('#admin-shortcuts-button')) openShortcuts();
    if (event.target.closest('#admin-jump-open')) openJump();
    event.target.closest('[data-close-dialog]')?.closest('dialog')?.close();
    if (account?.open && !account.contains(event.target)) account.open = false;
    for (const dialog of [menu, jump]) {
        if (!dialog?.open || event.target !== dialog) continue;
        const { left, right, top, bottom } = dialog.getBoundingClientRect();
        if (event.clientX < left || event.clientX > right || event.clientY < top || event.clientY > bottom) dialog.close();
    }
});

menu?.addEventListener('close', () => {
    sidebar?.append(navigationPanel);
    menuButton?.setAttribute('aria-expanded', 'false');
});
narrowLayout.addEventListener('change', event => {
    if (!event.matches && menu?.open) menu.close();
});

document.addEventListener('keydown', event => {
    if (event.defaultPrevented || event.isComposing || event.keyCode === 229 || event.repeat) return;
    if (event.key === 'Escape' && account?.open && account.contains(document.activeElement)) {
        account.open = false;
        account.querySelector('summary')?.focus();
    }
    if (!event.altKey && !event.shiftKey && (event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
        if (openJump()) event.preventDefault();
        return;
    }
    if (event.key === '?' && !event.ctrlKey && !event.metaKey && !event.altKey &&
        !event.target.closest?.('input, textarea, select, [role="combobox"], [contenteditable]')) {
        if (openShortcuts()) event.preventDefault();
    }
});
