<template>
    <button type="button" class="block w-full relative overflow-hidden cursor-pointer aspect-[5/2] bg-fill-fv mb-4"
        :aria-label="$t('pages.view_cover')" @click="lightbox(profileData.cover_url)">
        <img width="750" height="300" loading="lazy" decoding="async" class="size-full object-cover" :src="profileData.cover_url" alt="">
    </button>
	<div class="flex items-center gap-3 px-4">
		<button type="button" :aria-label="$t('pages.view_avatar')" @click="lightbox(profileData.avatar_url)" class="cursor-pointer">
			<AvatarLarge v-bind:avatarSrc="profileData.avatar_url"></AvatarLarge>
		</button>

		<div class="block">
			<h1 class="text-title-2 font-semibold leading-none text-lab-pr2 mb-1">
				{{ profileData.name }} <VerificationBadge size="sm" v-if="profileData.verified"></VerificationBadge> <span v-if="profileData.membership_badge" class="inline-flex rounded-full bg-brand-50 px-2 py-0.5 align-middle text-cap-s font-semibold text-brand-900">Member</span>
			</h1>
			<p class="text-par-n text-lab-sc">
				<span class="inline-flex items-center gap-1">
					<span>{{ profileData.caption }}</span>
				</span>
			</p>
		</div>
	</div>
</template>

<script>
    import { defineComponent, inject } from 'vue';
	import { useLightboxStore } from '@M/store/lightbox/lightbox.store.js';

	import AvatarLarge from '@M/components/general/avatars/AvatarLarge.vue';

    export default defineComponent({
		setup: function() {
			const profileData = inject('profileData');
			const lightboxStore = useLightboxStore();

			return {
				profileData: profileData,
				lightbox: function(image) {
					lightboxStore.add({
						albumName: `${profileData.value.name} ${profileData.value.caption}`,
						images: [image]
					});
				}
			}
		},
		components: {
			AvatarLarge: AvatarLarge
		}
    });
</script>
