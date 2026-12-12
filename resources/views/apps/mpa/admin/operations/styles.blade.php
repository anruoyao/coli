<style>
    .admin-ui .admin-ops-table { width: 100%; border-collapse: collapse; text-align: start; font-size: var(--ds-font-caption); }
    .admin-ui .admin-ops-table th, .admin-ui .admin-ops-table td { padding: var(--ds-space-2) var(--ds-space-3); border-bottom: 1px solid var(--ds-border); text-align: start; vertical-align: middle; }
    .admin-ui .admin-ops-table th { color: var(--ds-text-secondary); font-weight: var(--ds-weight-semibold); }
    .admin-ui .admin-ops-input { min-height: 44px; padding: var(--ds-space-2) var(--ds-space-3); border: 1px solid var(--ds-border-strong); border-radius: var(--ds-radius-md); background: var(--ds-bg-2); color: var(--ds-text-primary); font: inherit; }
    .admin-ui .admin-ops-button { min-height: 44px; padding: var(--ds-space-2) var(--ds-space-3); border: 1px solid var(--ds-border-strong); border-radius: var(--ds-radius-md); background: var(--ds-surface); color: var(--ds-text-primary); cursor: pointer; }
    .admin-ui .admin-ops-button:hover { border-color: var(--ds-brand); }
    .admin-ui .admin-trend { display: flex; gap: var(--ds-space-1); align-items: end; height: var(--ds-space-16); margin-top: var(--ds-space-2); }
    .admin-ui .admin-trend span { flex: 1; height: var(--bar-height); background: var(--ds-brand-solid); border-radius: var(--ds-radius-sm) var(--ds-radius-sm) 0 0; }
    .admin-ui .admin-ops-dialog { position: fixed; border: 1px solid var(--ds-border); padding: var(--ds-space-5); border-radius: var(--ds-radius-lg); background: var(--ds-surface); color: var(--ds-text-primary); margin: auto; max-width: min(38rem, calc(100vw - var(--ds-space-8))); width: 100%; max-height: calc(100dvh - var(--ds-space-8)); overflow: auto; overscroll-behavior: contain; }
    .admin-ui .admin-ops-dialog::backdrop { background: var(--ds-overlay); }
    .admin-ui .admin-ops-drawer { margin: 0 0 0 auto; inset: 0 0 0 auto; height: 100dvh; max-height: 100dvh; border-radius: 0; }
    .admin-ui .admin-ops-table tr[data-selected="true"] { outline: var(--ds-focus-width) solid var(--ds-brand); outline-offset: -2px; }
    .admin-ui .admin-ops-copy { overflow-wrap: anywhere; white-space: pre-wrap; }
</style>
