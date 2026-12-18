<template>
	<div class="story-composer__author-row">
		<div class="story-composer__avatar">
			<AvatarExtraSmall v-bind:avatarSrc="userData.avatar_url"></AvatarExtraSmall>
		</div>
		<div class="story-composer__author-copy">
			<strong>
				{{ userData.name }}
				<VerificationBadge v-if="userData.verification?.status" size="xs"></VerificationBadge>
			</strong>
			<small>@{{ userData.username }}</small>
		</div>
	</div>
</template>

<script setup>
	import AvatarExtraSmall from '@D/components/general/avatars/AvatarExtraSmall.vue';
	defineProps({ userData: { type: Object, required: true } });
</script>
