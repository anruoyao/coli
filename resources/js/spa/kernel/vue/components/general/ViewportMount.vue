<template>
    <div ref="container" class="ios-viewport-mount">
        <slot v-if="visible" />
    </div>
</template>

<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue';

const props = defineProps({ eager: Boolean });
const container = ref(null);
const visible = ref(props.eager);
let observer;

onMounted(() => {
    if (visible.value) return;
    if (!('IntersectionObserver' in window)) {
        visible.value = true;
        return;
    }

    observer = new IntersectionObserver(entries => {
        if (!entries[0]?.isIntersecting) return;
        visible.value = true;
        observer.disconnect();
    }, { rootMargin: '160px 0px' });

    observer.observe(container.value);
});

onBeforeUnmount(() => observer?.disconnect());
</script>
