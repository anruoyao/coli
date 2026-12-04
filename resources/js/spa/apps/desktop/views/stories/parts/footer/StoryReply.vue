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
            v-bind:userId="playerState.storyAuthor.id"
            v-bind:payload="storySnapshotPayload"
            v-on:close="state.isReplyFormOpen = false"
        ></ChatLauncher>
    </div>
</template>

<script>
    import { defineComponent, inject, reactive, computed } from 'vue';

    import ChatLauncher from '@D/components/inter-ui/chat/ChatLauncher.vue';
    import StoryShareButton from '@D/views/stories/parts/StoryShareButton.vue';

    export default defineComponent({
        setup: function() {
            const playerState = inject('playerState');
            const state = reactive({
                isReplyFormOpen: false
            });

            return {
                playerState: playerState,
                state: state,
                storySnapshotPayload: computed(() => ({
                    type: 'story',
                    id: playerState.frameData.id
                })),
                openReplyForm: () => {
                    state.isReplyFormOpen = true;
                }
            }
        },
        components: {
            ChatLauncher: ChatLauncher,
            StoryShareButton: StoryShareButton
        }
    });
</script>
