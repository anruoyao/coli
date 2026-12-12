<template>
	<AvatarRightSided v-bind:linkRoute="{ name: 'profile_index', params: { id: postData.relations.user.username } }"
		v-bind:avatarSrc="postData.relations.user.avatar_url"
		v-bind:name="postData.relations.user.name"
		:caption="`@${postData.relations.user.username} · ${postData.date.time_ago}`"
		v-bind:showPin="isPinned"
		v-bind:badgeText="postData.is_ad ? $t('labels.ad') : ''"
	v-bind:verified="postData.relations.user.verified"></AvatarRightSided>
</template>

<script>
	import { defineComponent, ref, computed } from 'vue';

	import AvatarRightSided from '@M/components/general/avatars/sided/small/AvatarRightSided.vue';

	export default defineComponent({
		props: {
			isPinned: {
				type: Boolean,
				default: false
			},
			postData: {
				type: Object,
				required: true
			}
		},
		setup: (props) => {
			const postData = ref(props.postData);

			return {
				isPinned: computed(() => {
					return props.isPinned;
				}),
				postUserCaption: computed(() => {
                    return `${postData.value.relations.user.caption} · ${postData.value.date.time_ago}`;
                }),
			}
		},
		components: {
			AvatarRightSided: AvatarRightSided
		}
	})
</script>
