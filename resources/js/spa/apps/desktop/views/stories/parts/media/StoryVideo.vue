<template>
    <div class="h-full w-full overflow-hidden">
        <StoryMediaLoader v-show="isLoading" v-bind:lqipBase64="frameData.media.lqip_base64"></StoryMediaLoader>
        <video v-show="! isLoading" ref="storyVideo" v-on:loadeddata="onLoaded" class="w-full h-full object-cover">
            <source v-bind:src="frameData.media.source_url" type="video/mp4">
        </video>
    </div>
</template>
<script>
    import { defineComponent, ref, inject, onMounted, watch, onBeforeUnmount } from 'vue';
    import { colibriEventBus } from '@/kernel/events/bus/index.js';
    import { mediaPlaybackAction } from '@D/views/stories/parts/media/storyPlaybackState.js';
    import StoryMediaLoader from '@D/views/stories/parts/media/StoryMediaLoader.vue';

    export default defineComponent({
        props: {
            frameData: {
                type: Object,
                required: true
            }
        },
        setup: function(props) {
            const storyVideo = ref(null);
            const isLoading = ref(true);
            const frameData = ref(props.frameData);
            const playerState = inject('playerState');
            
            onMounted(() => {
                if (localStorage.getItem('stories_videos_muted')) {
                    storyVideo.value.muted = true;
                }
                else{
                    storyVideo.value.muted = false;
                }

                watch(() => [playerState.isPaused, playerState.replyFormOpen], syncPlayback);

                colibriEventBus.on('story:unmute', unmuteVideo);

                colibriEventBus.on('story:mute', muteVideo);
            });

            onBeforeUnmount(() => {
                colibriEventBus.off('story:unmute', unmuteVideo);
                colibriEventBus.off('story:mute', muteVideo);
            });

            const muteVideo = () => {
                storyVideo.value.muted = true;
            }

            const unmuteVideo = () => {
                storyVideo.value.muted = false;
            }

            const syncPlayback = () => {
                if (! storyVideo.value || isLoading.value) {
                    return;
                }

                const action = mediaPlaybackAction({
                    ...playerState,
                    ready: ! isLoading.value,
                });

                if (action === 'play') {
                    storyVideo.value.play();
                } else if (action === 'pause') {
                    storyVideo.value.pause();
                }
            }

            return {
                isLoading: isLoading,
                frameData: frameData,
                storyVideo: storyVideo,
                onLoaded: () => {
                    isLoading.value = false;
                    playerState.mediaLoaded();

                    const action = mediaPlaybackAction({
                        ...playerState,
                        ready: true,
                    });

                    if (action === 'play') {
                        storyVideo.value.play();
                    } else {
                        storyVideo.value.pause();
                    }
                }
            }
        },
        components: {
            StoryMediaLoader: StoryMediaLoader
        }
    });
</script>