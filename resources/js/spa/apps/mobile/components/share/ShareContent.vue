<template>
	<div>
		<div class="flex gap-1 overflow-x-auto px-4 hidden-scroll">
			<button type="button" class="w-20 shrink-0" @click="copyLink">
				<ShareMediaItem
					iconName="link-01"
					iconType="line"
				v-bind:buttonText="$t('labels.copy_link')"></ShareMediaItem>
			</button>

			<a v-for="mediaItem in mediaOptions" v-bind:href="mediaItem.url + link" target="_blank" class="w-20 shrink-0">
				<ShareMediaItem v-bind:iconName="mediaItem.icon" v-bind:buttonText="mediaItem.name"></ShareMediaItem>
			</a>
		</div>
	</div>
</template>

<script>
	import { defineComponent } from 'vue';
	import { copyPostText } from '@/kernel/vue/components/timeline/copyPostText.js';

	import ShareMediaItem from '@M/components/share/ShareMediaItem.vue';

	export default defineComponent({
		emits: ['close'],
		props: {
			mediaOptions: {
				type: Array,
				required: true
			},
			link: {
				type: String,
				required: true
			}
		},
		setup: function(props, context) {
			return {
				copyLink: () => {
					copyPostText(props.link, 'toast.share_copied');
					context.emit('close');
				}
			};
		},
		components: {
			ShareMediaItem: ShareMediaItem
		}
	});
</script>
