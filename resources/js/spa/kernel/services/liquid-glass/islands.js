import { createElement } from 'react';
import { createRoot } from 'react-dom/client';
import { createPortal, flushSync } from 'react-dom';
import { GlassLayer } from '@glass/glass-layer.tsx';
import { GlassLens } from '@glass/glass-lens.tsx';

const roots = new Map();
const surfaces = new Map();
let disconnectObserver;

function ensureDisconnectObserver() {
    if (disconnectObserver || typeof document === 'undefined' || !document.body) return;

    disconnectObserver = new MutationObserver(() => {
        for (const [host, island] of [...roots, ...surfaces]) {
            if (!host.isConnected) island.unmount();
        }
    });
    disconnectObserver.observe(document.body, { childList: true, subtree: true });
}

/**
 * Mount an upstream React glass component into a Vue or server-rendered host.
 * Vue owns the host element; React owns only the subtree inside it.
 */
export function mountGlassIsland(host, Component, props = {}) {
    if (!host) return { update() {}, unmount() {} };

    let island = roots.get(host);
    if (island && island.Component !== Component) {
        island.unmount();
        island = undefined;
    }

    if (!island) {
        const root = createRoot(host);
        island = {
            Component,
            root,
            update(nextProps = {}) {
                if (roots.get(host) !== island) return;
                flushSync(() => root.render(createElement(Component, nextProps)));
            },
            unmount() {
                if (roots.get(host) !== island) return;
                roots.delete(host);
                flushSync(() => root.unmount());
            },
        };
        roots.set(host, island);
        ensureDisconnectObserver();
    }

    island.update(props);
    return island;
}

export function mountGlassTree(host, render) {
    if (!host) return { update() {}, unmount() {} };

    let island = roots.get(host);
    if (island) island.unmount();

    const root = createRoot(host);
    island = {
        Component: null,
        root,
        update(nextRender = render) {
            if (roots.get(host) !== island) return;
            flushSync(() => root.render(nextRender()));
        },
        unmount() {
            if (roots.get(host) !== island) return;
            roots.delete(host);
            flushSync(() => root.unmount());
        },
    };
    roots.set(host, island);
    ensureDisconnectObserver();
    island.update(render);
    return island;
}

function prepareGlassHost(host) {
    const state = {
        hadHostAttribute: host.hasAttribute('data-glass-host'),
        hadLiquidAttribute: host.hasAttribute('data-liquid-glass'),
        position: host.style.position,
        isolation: host.style.isolation,
    };

    host.dataset.glassHost = '';
    host.dataset.liquidGlass = '';
    if (getComputedStyle(host).position === 'static') host.style.position = 'relative';
    if (getComputedStyle(host).isolation === 'auto') host.style.isolation = 'isolate';
    return state;
}

function restoreGlassHost(host, state) {
    if (!state.hadHostAttribute) delete host.dataset.glassHost;
    if (!state.hadLiquidAttribute) delete host.dataset.liquidGlass;
    host.style.position = state.position;
    host.style.isolation = state.isolation;
}

/**
 * Upstream measures the immediate parent of its canvas. Portal only that canvas into
 * an existing control, leaving its label, focus and events under the original owner.
 */
function mountGlassDecoration(host, Component, options = {}) {
    if (!host) return { update() {}, unmount() {} };

    let surface = surfaces.get(host);
    if (surface && surface.Component !== Component) {
        surface.unmount();
        surface = undefined;
    }
    if (!surface) {
        const state = prepareGlassHost(host);
        const root = createRoot(document.createElement('div'));
        const existing = new Set(host.children);
        let canvas;
        let previous;
        surface = {
            Component,
            update(nextOptions = {}) {
                if (surfaces.get(host) !== surface) return;
                if (previous && Object.keys(previous).length === Object.keys(nextOptions).length
                    && Object.keys(previous).every(key => previous[key] === nextOptions[key])) return;
                previous = nextOptions;
                flushSync(() => root.render(createPortal(createElement(Component, nextOptions), host)));
                canvas ??= [...host.children].find(child => child instanceof HTMLCanvasElement && !existing.has(child));
                if (canvas && host.firstChild !== canvas) host.prepend(canvas);
            },
            unmount() {
                if (surfaces.get(host) !== surface) return;
                surfaces.delete(host);
                // A Livewire morph can replace a decorated child before our observer runs.
                // Reattach it before React removes its portal, so the effect always cleans up.
                if (canvas && canvas.parentNode !== host) host.prepend(canvas);
                flushSync(() => root.unmount());
                restoreGlassHost(host, state);
            },
        };
        surfaces.set(host, surface);
        ensureDisconnectObserver();
    }

    surface.update(options);
    return surface;
}

export function mountGlassSurface(host, options) {
    return mountGlassDecoration(host, GlassLayer, options);
}

function glassDirective(Component) {
    const sync = (node, { value }) => {
        // Headless UI components may have a comment root while closed.
        if (!(node instanceof HTMLElement)) return;
        if (value === false) surfaces.get(node)?.unmount();
        else mountGlassDecoration(node, Component, value ?? {});
    };
    return {
        mounted: sync,
        updated: sync,
        beforeUnmount: node => surfaces.get(node)?.unmount(),
    };
}

export const liquidGlassDirective = glassDirective(GlassLayer);
export const liquidLensDirective = glassDirective(GlassLens);
