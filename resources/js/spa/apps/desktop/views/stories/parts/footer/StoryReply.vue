<template>
    <div class="flex items-center gap-2 px-3">
        <div v-on:click="openReplyForm"
            class="smoothing border border-white px-4 h-8 flex items-center overflow-hidden rounded-full flex-1"
        v-bind:class="[state.isReplyFormOpen ? 'opacity-40 cursor-not-allowed' : 'opacity-70 cursor-pointer hover:opacity-100']">
            <span class="text-cap-l text-white leading-none block truncate">
                {{ state.isReplyFormOpen ? $t('story.reply_story_author_sending') : $t('story.reply_story_author', { name: playerState.storyAuthor.name }) }}
            </span>
        </div>
        <div class="shrink-0">
            <StoryShareButton></StoryShareButton>
        </div>
        <ChatLauncher
            v-if="state.isReplyFormOpen"
            v-bind:userId="replyTarget.author.id"
            v-bind:payload="replyTarget.payload"
            v-on:close="closeReplyForm"
        ></ChatLauncher>
    </div>
</template>

<script>
    import { defineComponent, inject, reactive, ref } from 'vue';
    import { colibriEventBus } from '@/kernel/events/bus/index.js';

    import ChatLauncher from '@D/components/inter-ui/chat/ChatLauncher.vue';
    import StoryShareButton from '@D/views/stories/parts/StoryShareButton.vue';

    export default defineComponent({
        setup: function() {
            const playerState = inject('playerState');
            const state = reactive({
                isReplyFormOpen: false
            });
            let wasPlayingBeforeReply = false;
            const replyTarget = ref(null);

            return {
                playerState: playerState,
                state: state,
                replyTarget: replyTarget,
                openReplyForm: () => {
                    if (state.isReplyFormOpen || ! playerState.frameData || ! playerState.storyAuthor) {
                        return;
                    }

                    wasPlayingBeforeReply = ! playerState.isPaused;
                    playerState.replyResumePlayback = wasPlayingBeforeReply;
                    playerState.replyFormOpen = true;
                    colibriEventBus.emit('story:pause');
                    replyTarget.value = {
                        author: { ...playerState.storyAuthor },
                        payload: {
                            type: 'story',
                            id: playerState.frameData.id
                        }
                    };
                    state.isReplyFormOpen = true;
                },
                closeReplyForm: () => {
                    state.isReplyFormOpen = false;
                    playerState.replyFormOpen = false;
                    replyTarget.value = null;

                    playerState.replyResumePlayback = false;
                    const shouldResumePlayback = wasPlayingBeforeReply;
                    wasPlayingBeforeReply = false;

                    playerState.resumeReplyPlayback(shouldResumePlayback);
                }
            }
        },
        components: {
            ChatLauncher: ChatLauncher,
            StoryShareButton: StoryShareButton
        }
    });
</script>
