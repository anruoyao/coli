<template>
	<button
		type="button"
		class="story-composer__dropzone"
		:class="{ 'is-dragging': state.isDragging }"
		:aria-label="$t('story.story_drop_zone.title')"
		@drop.prevent="handleFileDrop"
		@dragenter.prevent="state.isDragging = true"
		@dragover.prevent="state.isDragging = true"
		@dragleave.prevent="handleDragLeave"
		@dragend.prevent="state.isDragging = false"
		@click="$emit('select')"
	>
		<span class="story-composer__drop-icon" aria-hidden="true">
			<svg viewBox="0 0 48 48" fill="none">
				<path d="M24 5 12.5 16.5h7.2V27h8.6V16.5h7.2L24 5Z" fill="currentColor" />
				<path d="M10 28.5h28v11H10z" stroke="currentColor" stroke-width="2.4" stroke-linejoin="round" />
				<path d="M17 34h.01M23 34h.01" stroke="currentColor" stroke-width="3" stroke-linecap="round" />
			</svg>
		</span>
		<strong>{{ $t('story.story_drop_zone.title') }}</strong>
		<span class="story-composer__drop-description">{{ $t('story.story_drop_zone.desc') }}</span>
		<span class="story-composer__drop-action">{{ $t('story.editor.choose_media') }}</span>
	</button>
</template>

<script>
	import { defineComponent, reactive } from 'vue';

	export default defineComponent({
		emits: ['select', 'upload'],
		setup: function(props, context) {
			const state = reactive({
				isDragging: false
			});

			return {
				state: state,
				handleDragLeave: (event) => {
					if (!event.currentTarget.contains(event.relatedTarget)) state.isDragging = false;
				},
				handleFileDrop: (event) => {
					state.isDragging = false;

					const droppedFiles = event.dataTransfer?.files;

					if (droppedFiles?.length) {
						context.emit('upload', droppedFiles[0]);
					}
				}
			};
		}
	});
</script>
