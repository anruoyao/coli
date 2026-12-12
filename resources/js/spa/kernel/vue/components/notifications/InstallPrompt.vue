<template>
    <aside v-if="visible" class="fixed bottom-4 left-4 right-4 z-50 mx-auto flex max-w-lg items-center justify-between gap-4 rounded-xl border border-bord-pr bg-bg-pr p-4 shadow-xl">
        <span class="text-par-n text-lab-pr">{{ $t('notifs.install_app') }}</span>
        <div class="flex shrink-0 gap-2">
            <button v-if="installEvent" type="button" class="rounded-md bg-brand-900 px-3 py-2 text-par-s text-white" @click="install">{{ $t('notifs.install') }}</button>
            <button type="button" class="px-3 py-2 text-par-s text-lab-sc" :aria-label="$t('notifs.dismiss_install')" @click="dismiss">{{ $t('notifs.dismiss_install') }}</button>
        </div>
    </aside>
</template>

<script setup>
import { onMounted, onUnmounted, ref } from 'vue';

const visible = ref(false);
const installEvent = ref(null);
const storageKey = 'mariawk:pwa-install-dismissed';
function onInstallPrompt(event) {
    event.preventDefault();
    installEvent.value = event;
    if (localStorage.getItem(storageKey) !== 'true') visible.value = true;
}
function dismiss() {
    localStorage.setItem(storageKey, 'true');
    visible.value = false;
}
async function install() {
    await installEvent.value.prompt();
    installEvent.value = null;
    visible.value = false;
}
onMounted(() => window.addEventListener('beforeinstallprompt', onInstallPrompt));
onUnmounted(() => window.removeEventListener('beforeinstallprompt', onInstallPrompt));
</script>
