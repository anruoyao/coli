const menu = document.getElementById('admin-navigation');
const menuButton = document.getElementById('admin-navigation-open');
const navigationPanel = document.getElementById('admin-navigation-panel');
const sidebar = navigationPanel.parentElement;
const narrowLayout = window.matchMedia('(max-width: 900px)');
const shortcuts = document.getElementById('admin-shortcuts');

function openShortcuts() {
    if (document.querySelector('dialog[open], [role="dialog"][data-open]')) return;
    if (shortcuts.dispatchEvent(new Event('admin:open-shortcuts', { cancelable: true }))) {
        shortcuts.showModal();
    }
}

document.addEventListener('click', event => {
    if (event.target.closest('#admin-navigation-open')) {
        menu.append(navigationPanel);
        menu.showModal();
        document.getElementById(menuButton.id).setAttribute('aria-expanded', 'true');
    }
    if (event.target.closest('#admin-shortcuts-button')) openShortcuts();
    const closeButton = event.target.closest('[data-close-dialog]');
    closeButton?.closest('dialog')?.close();
    if (event.target === menu) menu.close();
});

menu.addEventListener('close', () => {
    sidebar.append(navigationPanel);
    document.getElementById(menuButton.id).setAttribute('aria-expanded', 'false');
});
narrowLayout.addEventListener('change', event => {
    if (!event.matches && menu.open) menu.close();
});

document.addEventListener('keydown', event => {
    if (event.key !== '?' || event.ctrlKey || event.metaKey || event.altKey || event.repeat ||
        event.target.closest('input, textarea, select, button[role="combobox"], [contenteditable]')) return;
    event.preventDefault();
    openShortcuts();
});
