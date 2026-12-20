<template>
	<DsModal
		class="desktop-story-composer-modal"
		:model-value="storiesEditorStore.isOpen"
		:title="$t('story.create_title')"
		:close-label="$t('labels.close')"
		muted-close
		composer-motion
		:disabled="isBusy"
		@close="closeEditor"
	>
		<StoryComposer :editor-store="storiesEditorStore" :user-data="authStore.userData || {}"
			@busy-change="isBusy = $event" @published="closeEditor" />
	</DsModal>
</template>

<script>
	import { defineComponent, ref } from 'vue';
	import DsModal from '@/kernel/vue/components/design/DsModal.vue';
	import StoryComposer from '@/kernel/vue/components/stories/StoryComposer.vue';
	import { useAuthStore } from '@D/store/auth/auth.store.js';
	import { useStoriesEditorStore } from '@D/store/stories/editor.store.js';

	export default defineComponent({
		setup() {
			const storiesEditorStore = useStoriesEditorStore();
			const isBusy = ref(false);

			return {
				authStore: useAuthStore(),
				storiesEditorStore,
				isBusy,
				closeEditor: () => storiesEditorStore.closeEditor(),
			};
		},
		components: {
			DsModal,
			StoryComposer,
		}
	});
</script>
