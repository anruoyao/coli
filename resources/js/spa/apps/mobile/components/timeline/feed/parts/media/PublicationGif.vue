<template>
    <div class="min-h-44 bg-fill-qt relative cursor-pointer overflow-hidden rounded-2xl border border-bord-card">
        <button type="button" class="block size-full" :aria-label="$t('pages.view_media')" @click="$emit('preview')">
            <img :src="mediaItem.source_url" :width="mediaItem.metadata?.width || 16" :height="mediaItem.metadata?.height || 9"
                class="block size-full object-cover" alt="GIF" />
        </button>

        <div class="absolute bottom-2 left-2 inline-block z-10">
            <GiphyAttribution></GiphyAttribution>
        </div>
    </div>
</template>

<script>
    import { defineComponent, computed } from 'vue';
    import GiphyAttribution from '@/kernel/vue/components/attributes/GiphyAttribution.vue';

    export default defineComponent({
        emits: ['preview'],
        props: {
            postMedia: {
                type: Array,
                default: {}
            }
        },
        setup: function(props) {
            const mediaItem = computed(() => {
                return props.postMedia[0];
            });
            
            return {
                mediaItem: mediaItem
            }
        },
        components: {
            GiphyAttribution: GiphyAttribution
        }
    });
</script>
