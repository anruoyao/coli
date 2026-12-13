import { GlassTabs } from '@glass/glass-tabs.tsx';
import { Switch } from '@glass/controls/Switch.tsx';
import { mountGlassIsland, mountGlassSurface } from '@/kernel/services/liquid-glass/islands.js';
import { installGlassToaster, toast } from '@/kernel/services/liquid-glass/toast.js';

function enhanceTheme(form) {
    const button = form.querySelector('button');
    const theme = form.elements.namedItem('theme');
    if (!button || !theme) return;
    const host = document.createElement('div');
    host.className = 'glass-switch admin-theme-switch';
    form.append(host);
    mountGlassIsland(host, Switch, {
        label: 'Dark mode', checked: theme.value === 'light', lensScale: 1.2,
        color: getComputedStyle(form).getPropertyValue('--ds-accent-solid').trim() || '#1766cf',
        onChange: () => form.requestSubmit(),
    });
    button.hidden = true;
}

function enhanceRange(element) {
    const links = [...element.querySelectorAll('a')];
    const current = links.find(link => link.hasAttribute('aria-current'));
    if (!current) return;
    const host = document.createElement('div');
    host.className = 'admin-segments-island';
    element.after(host);
    mountGlassIsland(host, GlassTabs, {
        className: 'admin-segments', 'aria-label': element.getAttribute('aria-label'), size: 'lg',
        value: current.href, options: links.map(link => ({ value: link.href, label: link.textContent.trim() })),
        highlightClassName: 'admin-segment-highlight',
        onValueChange: url => {
            if (url && url !== current.href) window.location.assign(url);
        },
    });
    element.hidden = true;
}

export function enhanceGlass() {
    const notice = document.querySelector('[data-admin-glass="notice"]');
    if (notice) {
        installGlassToaster({ offset: 80, maxVisible: 1 });
        toast.success({ title: notice.textContent.trim() });
    }
    for (const element of document.querySelectorAll('.admin-glass')) {
        mountGlassSurface(element, { blur: 20, tint: 0.9, swell: false, pull: false });
    }
    for (const button of document.querySelectorAll('[data-admin-glass="button"] > button, .admin-nav-close')) {
        mountGlassSurface(button, { material: 'tinted', pull: false });
    }
    document.querySelectorAll('[data-admin-glass="theme"]').forEach(enhanceTheme);
    document.querySelectorAll('[data-admin-glass="range"]').forEach(enhanceRange);
}
