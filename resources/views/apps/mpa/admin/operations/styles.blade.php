<style>
    .admin-ops-table { width: 100%; border-collapse: collapse; text-align: start; font-size: .875rem; }
    .admin-ops-table th, .admin-ops-table td { padding: .75rem; border-bottom: 1px solid var(--color-bord-tr); text-align: start; vertical-align: top; }
    .admin-ops-table th { color: var(--color-lab-sc); font-weight: 600; }
    .admin-ops-input { min-height: 2.5rem; padding: .45rem .7rem; border: 1px solid var(--color-bord-sc); border-radius: .55rem; background: var(--color-input-pr); color: var(--color-lab-pr); }
    .admin-ops-button { min-height: 2.5rem; padding: .45rem .8rem; border: 1px solid var(--color-bord-sc); border-radius: .55rem; cursor: pointer; }
    .admin-ops-button:hover { border-color: var(--color-brand-900); }
    .admin-trend { display: flex; gap: .2rem; align-items: end; height: 4rem; margin-top: .5rem; }
    .admin-trend span { flex: 1; height: var(--bar-height); background: var(--color-brand-900); border-radius: .15rem .15rem 0 0; }
    .admin-ops-dialog { position: fixed; border: 1px solid var(--color-bord-sc); padding: 1.5rem; border-radius: 1rem; background: var(--color-bg-pr); color: var(--color-lab-pr); margin: auto; max-width: min(38rem, 95vw); width: 100%; }
    .admin-ops-dialog::backdrop { background: rgb(0 0 0 / .52); }
    .admin-ops-drawer { margin: 0 0 0 auto; inset: 0 0 0 auto; height: 100%; max-height: 100%; border-radius: 0; overflow: auto; }
    .admin-ops-table tr[data-selected="true"] { outline: 2px solid var(--color-brand-900); outline-offset: -2px; }
    .admin-ops-copy { overflow-wrap: anywhere; white-space: pre-wrap; }
</style>
