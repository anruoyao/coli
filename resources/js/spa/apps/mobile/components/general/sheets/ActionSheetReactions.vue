<template>
	<div class="px-6 pb-4 border-b border-b-bord-pr">
		<h5 class="text-lab-sc text-par-m mb-2">
			{{ $t('labels.leave_reaction') }}
		</h5>
		<div class="flex overflow-x-auto gap-1">
			<button v-for="reactionItem in reactionsList" :key="reactionItem.unified" type="button"
				:title="reactionItem.unified" class="size-11 shrink-0 cursor-pointer p-1.5" @click="addReaction(reactionItem)">
				<img class="w-full" :src="$asset(reactionItem.url)" loading="lazy" :alt="reactionItem.unified">
			</button>
		</div>
	</div>
</template>

<script>
    import { defineComponent, ref, onMounted } from 'vue';

    export default defineComponent({
        emits: ['add'],
        setup: function(props, context) {
            var reactionsList = ref([]);

			onMounted(() => {
				reactionsList.value = embedder('assets.emojis.animated');
			});

            return {
                reactionsList: reactionsList,
                getEmojiUrl: (image) => {
                    return embedder('links.assets.emoji') + "/" + image;
                },
                addReaction: (emojiItem) => {
                    context.emit('add', emojiItem.unified);
                }
            }
        }
    });
</script>
