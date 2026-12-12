<template>
	<div class="px-4 py-4 border-b border-b-bord-pr">
		<h5 class="text-lab-sc text-par-n mb-4">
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
                addReaction: (emojiItem) => {
                    context.emit('add', emojiItem.unified);
                }
            }
        }
    });
</script>
