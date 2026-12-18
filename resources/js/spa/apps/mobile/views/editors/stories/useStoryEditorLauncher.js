import { onMounted, onUnmounted } from 'vue';
import { useRouter } from 'vue-router';
import { colibriEventBus } from '@/kernel/events/bus/index.js';
import { useAuthStore } from '@M/store/auth/auth.store.js';

export function useStoryEditorLauncher() {
    const router = useRouter();
    const authStore = useAuthStore();

    function openEditor() {
        if (!authStore.authCheck) return colibriEventBus.emit('auth-gate:request', {});
        router.push({ name: 'story_editor' });
    }

    onMounted(() => colibriEventBus.on('story:create', openEditor));
    onUnmounted(() => colibriEventBus.off('story:create', openEditor));
}
