<template>
	<button type="button" class="feed-update">
		<div class="flex items-center shrink-0 ml-4" aria-hidden="true">
			<div v-for="postData in postsPreviews" :key="postData.relations.user.id" class="-ml-4">
				<AvatarSmall v-bind:avatarSrc="postData.relations.user.avatar_url"></AvatarSmall>
			</div>
		</div>
		<span>{{ $t('labels.new_posts') }} <BadgeCounter color="bg-fill-pr !text-lab-sc" :count="posts.length" /></span>
	</button>
</template>

<script>
    import { defineComponent, onMounted, computed, onUnmounted } from 'vue';

	import AvatarSmall from '@D/components/general/avatars/AvatarSmall.vue';
	import BadgeCounter from '@D/components/general/counters/BadgeCounter.vue';

	export default defineComponent({
		props: {
			posts: {
				type: Array,
				default: []
			}
		},
        setup: function(props) {
			return {
				postsPreviews: computed(() => {
					return [...new Set(props.posts.map(item => item.relations.user.id))]
						.map(id => props.posts.find(item => item.relations.user.id === id)).splice(0, 7);
				})
			}
		},
		components: {
			AvatarSmall: AvatarSmall,
			BadgeCounter: BadgeCounter
		}
	});
</script>
