<template>
	<div class="ds-overlay-layer fixed inset-0 z-[600] overflow-y-auto">
		<slot></slot>
	</div>
</template>

<script>
	import { defineComponent, onMounted, onUnmounted} from 'vue';

	export default defineComponent({
		setup: function() {
			onMounted(() => {
				freezeScroll();
			});

			onUnmounted(() => {
				unfreezeScroll();
			});
		}
	});
</script>