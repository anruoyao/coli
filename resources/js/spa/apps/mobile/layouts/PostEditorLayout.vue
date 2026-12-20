<template>
	<div ref="page">
		<RouterView />
	</div>
</template>

<script setup>
import { nextTick, onMounted, ref } from 'vue';

const page = ref(null);
onMounted(async () => {
    await nextTick();
    if (page.value?.contains(document.activeElement)) return;
    page.value?.querySelector('.composer-toolbar h1')?.focus({ preventScroll: true });
});
</script>

<style>
@media (prefers-reduced-motion: no-preference) {
    .mobile-composer-page-enter-active { transition: opacity 180ms ease-out, transform 180ms cubic-bezier(.2, .75, .3, 1); }
    .mobile-composer-page-leave-active {
        position: fixed;
        inset: 0;
        z-index: var(--ds-z-modal);
        pointer-events: none;
        transition: opacity 140ms ease-in, transform 140ms ease-in;
    }
    .mobile-composer-page-enter-from,
    .mobile-composer-page-leave-to { opacity: 0; transform: translateY(6px); }
}
</style>
