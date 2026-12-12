<template>
    <div v-if="albumData" v-on:click.stop="closeLightbox" class="fixed inset-0 z-50 bg-black">
        <div class="fixed top-0 h-12 left-0 right-0 text-center flex items-center justify-center">
            <span class="text-par-m text-white font-mono opacity-60">{{ currentImageNumber + 1 }}/{{ imagesLength }}</span>
        </div>
        <div class="fixed top-12 left-0 right-0 bottom-12 overflow-hidden">
            <swiper-container ref="swiperElement" class="h-full w-full" v-on:swiperslidechange="handleSlideChange" init="true" slidesPerView="1" spaceBetween="0" allowTouchMove="true" effect="slide" speed="200">
                <swiper-slide v-for="image in albumData.images" v-bind:key="image" class="size-full">
                    <img v-bind:src="image" alt="Image" class="size-full object-contain" v-bind:style="{ transform: `scale(${zoom})` }" v-on:dblclick.stop="toggleZoom" v-on:click.stop>
                </swiper-slide>
            </swiper-container>
        </div>
        <div v-if="albumData.albumName" class="fixed bottom-0 left-0 right-0 h-12 flex items-center justify-center">
            <span class="text-cap-s text-white opacity-60">{{ albumData.albumName }}</span>
        </div>
    </div>
</template>

<script>
    import { computed, defineComponent, onMounted, onUnmounted, ref, watch } from 'vue';
    import { register  } from 'swiper/element/bundle';

    register();

    import { useLightboxStore } from '@M/store/lightbox/lightbox.store.js';

    export default defineComponent({
        setup: function() {
            const lightboxStore = useLightboxStore();
            const currentImageNumber = ref(0);
            const swiperElement = ref(null);
            const zoom = ref(1);

            const closeLightbox = () => {
                lightboxStore.remove();
            };
            const toggleZoom = () => {
                zoom.value = zoom.value === 1 ? 2 : 1;
            };
            const preload = () => {
                const images = albumData.value?.images || [];
                images.slice(Math.max(0, currentImageNumber.value - 1), currentImageNumber.value + 2).forEach((source) => {
                    const image = new Image();
                    image.src = source;
                });
            };
            const slidePrev = () => swiperElement.value?.swiper?.slidePrev();
            const slideNext = () => swiperElement.value?.swiper?.slideNext();
            const onKeydown = (event) => {
                if (event.key === 'Escape') closeLightbox();
                if (event.key === 'ArrowLeft') slidePrev();
                if (event.key === 'ArrowRight') slideNext();
            };
            onMounted(() => {
                window.addEventListener('keydown', onKeydown);
                preload();
            });
            onUnmounted(() => window.removeEventListener('keydown', onKeydown));

            const albumData = computed(() => {
                return lightboxStore.albumData;
            });

            watch([albumData, currentImageNumber], () => {
                zoom.value = 1;
                preload();
            }, { deep: true });

            return {
                albumData: albumData,
                swiperElement: swiperElement,
                currentImageNumber: currentImageNumber,
                zoom: zoom,
                toggleZoom: toggleZoom,
                imagesLength: computed(() => albumData.value?.images?.length || 0),
                handleSlideChange: function(event) {
                    currentImageNumber.value = event.target.swiper.activeIndex;
                },
                closeLightbox: closeLightbox
            }
        }
    });
</script>