<template>
	<Teleport to="body">
		<div ref="sheet" role="dialog" aria-modal="true" tabindex="-1" @keydown.esc.stop="close" v-on:click.stop.self="close" class="mobile-sheet fixed inset-0 z-100 flex flex-col bg-black/70 pt-14 bg-cover">
			<Transition name="slide-up">
				<div v-if="renderActionSheet" class="relative max-h-full flex flex-col mt-auto rounded-t-3xl"
				v-bind:class="[isMuted ? 'bg-bg-sc' : 'bg-bg-pr']">
					<div v-on:click.stop.self="close"
					v-on:touchstart.stop.self="close"
					v-on:touchmove.stop.self="close"
					v-on:touchend.stop.self="close"
					class="flex justify-center cursor-pointer h-14 shrink-0 items-center">
						<div class="w-1/10 h-[3px] bg-lab-sc rounded-full" v-bind:class="{'opacity-50': isLocked}"></div>
					</div>
					<div class="min-h-0 flex-auto overflow-y-auto overscroll-contain"
					v-bind:class="['mb-4', $isStandalone() ? 'pb-4' : 'pb-safe-bottom']">
						<slot></slot>
					</div>
				</div>
			</Transition>
		</div>
	</Teleport>
</template>

<script>
	import { defineComponent, ref, onMounted, onUnmounted } from 'vue';

	export default defineComponent({
		emits: ['close', 'click'],
		props: {
			isMuted: {
				type: Boolean,
				default: false
			},
			isLocked: {
				type: Boolean,
				default: false
			}
		},
		setup: function(props, context) {
			const sheet = ref(null);
			const trigger = document.activeElement;
			const renderActionSheet = ref(false);

			const close = function() {

				// If the action sheet is locked, do not close it.

				if(props.isLocked) {
					return false;
				}

				renderActionSheet.value = false;

				context.emit('close');
			}

			onMounted(function() {
				freezeScroll();

				sheet.value.focus({ preventScroll: true });
				renderActionSheet.value = true;
			});

			onUnmounted(function() {
				unfreezeScroll();
				if (document.activeElement === document.body) trigger?.focus({ preventScroll: true });
			});

			return {
				sheet,
				close: close,
				renderActionSheet: renderActionSheet
			};
		}
	});
</script>

<style scoped>
	.mobile-sheet :deep(button) { min-width: 44px; min-height: 44px; }
	.slide-up-enter-active,
	.slide-up-leave-active {
	  transition: transform 240ms ease-out, opacity 240ms ease-out;
	}
	.slide-up-enter-from, .slide-up-leave-to {
	  transform: translateY(8px);
	  opacity: 0;
	}
	@media (prefers-reduced-motion: reduce) {
		.slide-up-enter-active, .slide-up-leave-active { transition: none; }
	}
</style>
