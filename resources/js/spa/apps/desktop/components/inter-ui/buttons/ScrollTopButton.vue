<template>
    <button v-if="inline && showScrollTopButton" type="button" class="feed-scroll-top ios-icon-button"
        :aria-label="topLabel" :title="topLabel" @click="scrollToTop">
        <SvgIcon name="chevron-up" classes="size-6" />
    </button>
    <Teleport v-else-if="showScrollTopButton" to="body">
        <div class="feed-scroll-top fixed bottom-6 right-6 size-14">
            <PrimaryFabButton iconName="chevron-up" v-on:click="scrollToTop"></PrimaryFabButton>
        </div>
    </Teleport>
</template>

<script>
	import { defineComponent, ref, onMounted, onUnmounted } from 'vue';
	import PrimaryFabButton from '@D/components/inter-ui/buttons/PrimaryFabButton.vue';

	export default defineComponent({
		props: { inline: Boolean },
		computed: {
			topLabel() {
				return this.$i18n.locale.startsWith('zh') ? '回到顶部' : 'Back to top';
			}
		},
		setup: function() {
			const showScrollTopButton = ref(false);

			onMounted(() => {
				scrollHandler();
				window.addEventListener('scroll', scrollHandler, { passive: true });
			});
			

            const scrollHandler = () => {
                showScrollTopButton.value = (window.scrollY > 1200);
            }

            onUnmounted(() => {
                window.removeEventListener('scroll', scrollHandler);
            });

			return {
				showScrollTopButton: showScrollTopButton,
				scrollToTop: () => {
                    window.scrollTo({
                        top: 0,
                        behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth'
                    });
                }
			};
		},
		components: {
			PrimaryFabButton: PrimaryFabButton
		}
	});
</script>
