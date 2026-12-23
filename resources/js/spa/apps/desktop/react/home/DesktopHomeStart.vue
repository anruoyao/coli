<template>
    <div ref="host"></div>
</template>

<script>
import { defineComponent, onBeforeUnmount, onMounted, ref } from 'vue';
import { createElement } from 'react';
import { createRoot } from 'react-dom/client';
import DesktopHomeStart from './DesktopHomeStart.tsx';

const appRoot = document.getElementById('colibriplus-desktop-app');
export const desktopHomeEntry = appRoot?.hasAttribute('data-desktop-home') ?? false;

function mountHomeStart(host) {
    const embeds = window.BackendEmbeds;
    const features = embeds?.config?.features;
    const root = createRoot(host);

    root.render(createElement(DesktopHomeStart, {
        signedIn: appRoot.dataset.authenticated === '1',
        title: appRoot.dataset.homeLabel,
        storiesLabel: appRoot.dataset.storiesLabel,
        loadingLabel: appRoot.dataset.loadingLabel,
        logo: embeds?.assets?.logos?.url,
        appName: embeds?.config?.app?.name,
        navCount: 6 + Number(Boolean(features?.marketplace?.enabled)) + Number(Boolean(features?.jobs?.enabled)),
    }));

    return () => root.unmount();
}

export function previewDesktopHome() {
    const host = document.createElement('div');
    appRoot.prepend(host);
    const unmount = mountHomeStart(host);

    return () => {
        unmount();
        host.remove();
    };
}

export default defineComponent({
    setup() {
        const host = ref(null);
        let unmount;

        onMounted(() => { unmount = mountHomeStart(host.value); });
        onBeforeUnmount(() => unmount?.());

        return { host };
    },
});
</script>
