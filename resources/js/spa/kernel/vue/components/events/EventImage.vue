<script setup>
import { ref, watch } from 'vue';
import { labels } from './eventApi';

const props = defineProps({ src: String });
const failed = ref(false);
watch(() => props.src, () => { failed.value = false; });
</script>

<template>
    <div class="events-image">
        <img v-if="src && !failed" :src="src" alt="" loading="lazy" decoding="async" @error="failed = true">
        <span v-else class="events-placeholder">{{ labels.no_cover }}</span>
    </div>
</template>
