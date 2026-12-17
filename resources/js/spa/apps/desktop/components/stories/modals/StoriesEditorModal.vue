<template>
	<DsModal
		class="desktop-story-composer-modal"
		:model-value="true"
		:title="$t('story.create_title')"
		:close-label="$t('labels.close')"
		:disabled="isBusy"
		@close="closeEditor"
	>
		<StoriesEditor @busy-change="isBusy = $event" />
	</DsModal>
</template>

<script>
	import { defineComponent, ref } from 'vue';
	import DsModal from '@/kernel/vue/components/design/DsModal.vue';
	import { useStoriesEditorStore } from '@D/store/stories/editor.store.js';
	import StoriesEditor from '@D/components/stories/editor/StoriesEditor.vue';

	export default defineComponent({
		setup() {
			const storiesEditorStore = useStoriesEditorStore();
			const isBusy = ref(false);

			return {
				isBusy,
				closeEditor: () => storiesEditorStore.closeEditor(),
			};
		},
		components: {
			DsModal,
			StoriesEditor,
		}
	});
</script>

<style src="./stories-editor.css"></style>
