<template>
	<div class="story-composer__author-row">
		<div class="story-composer__avatar">
			<AvatarExtraSmall v-bind:avatarSrc="userData.avatar_url"></AvatarExtraSmall>
		</div>
		<div class="story-composer__author-copy">
			<strong>
				{{ userData.name }}
				<VerificationBadge v-if="userData.verification.status" size="xs"></VerificationBadge>
			</strong>
			<small>@{{ userData.username }}</small>
		</div>
	</div>
</template>

<script>
	import { defineComponent, computed } from 'vue';
	import { useAuthStore } from '@D/store/auth/auth.store.js';

	import AvatarExtraSmall from '@D/components/general/avatars/AvatarExtraSmall.vue';

	export default defineComponent({
		setup: function() {
			const authStore = useAuthStore();
			const userData = computed(() => authStore.userData);

			return {
				userData: userData,
			};
		},
		components: {
			AvatarExtraSmall: AvatarExtraSmall
		}
	});
</script>
