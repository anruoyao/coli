<template>
	<ActionSheet v-on:close="$emit('close')">
        <div class="h-full overflow-y-auto">
            <ActionSheetReactions @add="$emit('add', $event)" />
            <ReactionsPicker @add="$emit('add', $event)" />
        </div>
	</ActionSheet>
</template>

<script>
    import ActionSheetReactions from '@M/components/general/sheets/ActionSheetReactions.vue';

	import ActionSheet from '@M/components/general/sheets/ActionSheet.vue';
    import ReactionsPicker from '@M/components/reactions/ReactionsPicker.vue';

	export default {
		emits: ['close', 'add'],
		components: {
            ActionSheetReactions,
			ActionSheet: ActionSheet,
			ReactionsPicker: ReactionsPicker
		}
	}
</script>
