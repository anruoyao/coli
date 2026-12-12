<template>
    <div v-if="state.mainMenu.status" class="w-80 block">
        <div class="popup-background-tr shadow-2xl rounded-2xl overflow-hidden leading-normal">
            <PanelHeader v-bind:title="$t('labels.leave_reaction')"></PanelHeader>
            <div class="grid grid-cols-5 gap-1 p-4 pt-0 max-h-72 overflow-y-auto">
                <button v-for="emojiItem in reactionsList" :key="emojiItem.unified" type="button" :title="emojiItem.unified"
                    @click="addReaction(emojiItem.unified)" class="size-11 cursor-pointer p-1.5">
                    <img class="w-full" :src="getEmojiUrl(emojiItem.image)" loading="lazy" :alt="emojiItem.unified">
                </button>
            </div>
        </div>
    </div>
    <div v-else class="popup-background-tr flex gap-2 py-2 px-2.5 border border-fill-qt max-h-72 overflow-y-auto shadow-2xl rounded-full overflow-hidden leading-none">
        <div class="flex flex-1 overflow-x-auto gap-1 w-80">
            <button v-for="reactionItem in animatedReactionsList" :key="reactionItem.unified" type="button"
                :title="reactionItem.unified" class="size-11 shrink-0 cursor-pointer p-1.5" @click="addReaction(reactionItem.unified)">
                <img class="w-full" :src="$asset(reactionItem.url)" loading="lazy" :alt="reactionItem.unified">
            </button>
        </div>
        <div class="shrink-0">
            <PrimaryIconButton :aria-label="$t('dd.add_reaction')" v-on:click.stop="state.mainMenu.open" iconName="plus" buttonColor="text-lab-sc"></PrimaryIconButton>
        </div>
    </div>
</template>

<script>
    import { defineComponent, onMounted, reactive, ref } from 'vue';
    import { smileysAndEmotionEmojis } from '@/assets/emojis/apple/categories/smileys-and-emotions.js';
    import { useMenu } from '@/kernel/vue/composables/menu/index.js';
    import PanelHeader from '@D/components/inter-ui/popups/parts/PanelHeader.vue';
    import PrimaryIconButton from '@D/components/inter-ui/buttons/PrimaryIconButton.vue';

    export default defineComponent({
        emits: ['add'],
        setup: function(_, context) {
            const state = reactive({
                mainMenu: useMenu()
            });

            var reactionsList = ref([]);
            var animatedReactionsList = embedder('assets.emojis.animated');

            onMounted(() => {
                reactionsList.value = smileysAndEmotionEmojis.emojis;
            });

            return {
                state: state,
                reactionsList: reactionsList,
                animatedReactionsList: animatedReactionsList,
                getEmojiUrl: (image) => {
                    return embedder('links.assets.emoji') + "/" + image;
                },
                addReaction: (reactionId) => {
                    context.emit('add', reactionId);
                }
            }
        },
        components: {
            PanelHeader: PanelHeader,
            PrimaryIconButton: PrimaryIconButton
        }
    });
</script>
