<script setup>
import { computed, ref, watch } from 'vue';
import SensitiveContentAlert from '@D/components/media/SensitiveContentAlert.vue';

// The media ratio is stable while the native lazy image waits below the fold.
defineOptions({ inheritAttrs: false });
const props = defineProps({
    base64Image: { type: String, default: '' },
    src: { type: String, default: '' },
    isSensitive: Boolean,
    width: { type: [Number, String], default: 4 },
    height: { type: [Number, String], default: 5 }
});
const loading = ref(true);
const failed = ref(false);
const ratio = computed(() => `${Number(props.width) || 4} / ${Number(props.height) || 5}`);
watch(() => props.src, () => { loading.value = true; failed.value = false; });
</script>

<template>
    <div class="relative block w-full overflow-hidden bg-fill-fv" :style="{ aspectRatio: ratio }" :aria-busy="loading">
        <img v-if="loading && base64Image" :src="base64Image" alt="" aria-hidden="true" class="absolute inset-0 size-full object-cover">
        <img v-bind="$attrs" :src="src" :width="width" :height="height" :alt="$attrs.alt || ''" loading="lazy" decoding="async" class="absolute inset-0 size-full object-contain" @load="loading = false" @error="loading = false; failed = true">
        <span v-if="loading" class="absolute inset-0 ds-skeleton" aria-hidden="true"></span>
        <div v-if="failed" class="absolute inset-0 flex items-center justify-center bg-bg-pr p-4 text-center text-par-s text-lab-sc" role="status">{{ $t('pages.image_failed') }}</div>
        <div v-if="isSensitive" class="absolute inset-0"><SensitiveContentAlert /></div>
    </div>
</template>
