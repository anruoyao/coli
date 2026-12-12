<template>
    <button v-if="hasPrev" type="button" @click.stop="slidePrev" class="outline-0 cursor-pointer size-12 inline-flex-center rounded-full bg-fill-pr hover:bg-fill-tr fixed top-half left-6 -translate-y-1/2">
        <div class="size-6 text-bg-sc opacity-40 -translate-x-px"><SvgIcon name="chevron-left"></SvgIcon></div>
    </button>
    <div @click="$emit('close')" class="select-none flex px-30 py-0 items-center justify-center h-full touch-pan-y">
        <div v-if="currentImageSource" class="block select-none max-w-lightbox-content bg-bg-pr" :class="currentImageGrow" @wheel.prevent="zoomImage">
            <div v-if="imageLoadFailed" class="text-center text-par-s text-red-900">Unable to load this image.</div>
            <img v-else ref="currentImageRef" class="shadow-md transition-transform duration-150" :class="currentImageGrow"
                :src="currentImageSource" :style="{ transform: `scale(${zoom})` }" :key="currentImageIndex"
                alt="Image" @click.stop @dblclick.stop="toggleZoom" @error="imageLoadFailed = true" @touchstart="touchStart" @touchend="touchEnd">
        </div>
    </div>
    <button v-if="hasNext" type="button" @click.stop="slideNext" class="outline-0 cursor-pointer size-12 inline-flex-center rounded-full bg-fill-pr hover:bg-fill-tr fixed top-half right-6 -translate-y-1/2">
        <div class="size-6 text-bg-sc opacity-40 translate-x-px"><SvgIcon name="chevron-right"></SvgIcon></div>
    </button>
    <div class="fixed top-6 left-6 2xl:top-8 2xl:right-8 inline-block leading-4">
        <span class="text-par-s text-white opacity-60">{{ $t('labels.images') }} {{ currentImageIndex + 1 }}/{{ imagesLength }}</span>
    </div>
</template>

<script>
import { computed, defineComponent, onMounted, onUnmounted, ref, watch } from 'vue';

export default defineComponent({
    props: { albumImages: { type: Array, default: () => [] } },
    emits: ['close'],
    setup(props) {
        const currentImageGrow = ref('w-full min-w-content');
        const currentImageRef = ref(null);
        const currentImageIndex = ref(0);
        const imageLoadFailed = ref(false);
        const zoom = ref(1);
        let touchStartX = 0;

        const hasPrev = computed(() => currentImageIndex.value > 0);
        const hasNext = computed(() => currentImageIndex.value < props.albumImages.length - 1);
        const preload = () => props.albumImages.slice(Math.max(0, currentImageIndex.value - 1), currentImageIndex.value + 2).forEach((source) => { const image = new Image(); image.src = source; });
        const resetImage = () => { imageLoadFailed.value = false; zoom.value = 1; currentImageGrow.value = 'w-full min-w-content'; preload(); };
        const slidePrev = () => { if (hasPrev.value) currentImageIndex.value -= 1; };
        const slideNext = () => { if (hasNext.value) currentImageIndex.value += 1; };
        const onKeydown = (event) => { if (event.key === 'ArrowLeft') slidePrev(); if (event.key === 'ArrowRight') slideNext(); };
        const toggleZoom = () => { zoom.value = zoom.value === 1 ? 2 : 1; };
        const zoomImage = (event) => { zoom.value = Math.max(1, Math.min(3, zoom.value + (event.deltaY < 0 ? 0.25 : -0.25))); };
        const touchStart = (event) => { touchStartX = event.changedTouches[0].screenX; };
        const touchEnd = (event) => { const delta = event.changedTouches[0].screenX - touchStartX; if (Math.abs(delta) < 40) return; delta > 0 ? slidePrev() : slideNext(); };

        watch(() => currentImageIndex.value, resetImage);
        onMounted(() => { document.body.classList.add('overflow-hidden'); window.addEventListener('keydown', onKeydown); resetImage(); });
        onUnmounted(() => { document.body.classList.remove('overflow-hidden'); window.removeEventListener('keydown', onKeydown); });

        return {
            currentImageRef, currentImageGrow, currentImageIndex, currentImageSource: computed(() => props.albumImages[currentImageIndex.value] || null),
            imageLoadFailed, zoom, hasPrev, hasNext, imagesLength: computed(() => props.albumImages.length), slidePrev, slideNext,
            toggleZoom, zoomImage, touchStart, touchEnd
        };
    }
});
</script>
