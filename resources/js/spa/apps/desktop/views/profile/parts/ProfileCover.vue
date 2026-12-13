<template>
	<div class="relative overflow-hidden cursor-pointer aspect-[5/2] bg-fill-fv">
		<button type="button" class="block size-full" :aria-label="$t('pages.view_cover')" @click="lightboxCover"><img width="1200" height="480" loading="lazy" decoding="async" class="size-full object-cover" v-bind:src="profileData.cover_url" alt=""></button>
		<button type="button" :aria-label="$t('pages.back')" v-on:click="goBack" class="cursor-pointer absolute top-4 left-4 bg-black/70 hover:bg-black/30 smoothing size-11 inline-flex-center rounded-full">
			<SvgIcon name="arrow-left" classes="size-icon-small text-white/90"></SvgIcon>
		</button>
	</div>
</template>

<script>
    import { defineComponent, inject } from 'vue';
	import { useLightboxStore } from '@D/store/lightbox/lightbox.store.js';
	import { useRouter } from 'vue-router';

	import PrimaryIconButton from '@D/components/inter-ui/buttons/PrimaryIconButton.vue';

    export default defineComponent({
		setup: function() {
			const profileData = inject('profileData');
			const lightboxStore = useLightboxStore();
			const router = useRouter();
			
			return {
				profileData: profileData,
				lightboxCover: function() {
					lightboxStore.add({
						albumName: `${profileData.value.name} ${profileData.value.caption}`,
						images: [profileData.value.cover_url]
					});
				},
				goBack: function() {
					if (window.history.length > 1) router.back();
					else router.push({ name: 'home_index' });
				}
			}
		},
		components: {
			PrimaryIconButton: PrimaryIconButton
		}
    });
</script>
