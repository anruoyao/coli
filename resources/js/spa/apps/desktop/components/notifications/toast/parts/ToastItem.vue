<template>
	<div class="app-toast flex max-w-content justify-center" :class="toastStyle" :role="toastData.type === 'success' ? 'status' : 'alert'" :aria-live="toastData.type === 'success' ? 'polite' : 'assertive'">
		<div class="pl-5 pr-3">
			<div class="flex items-center leading-4">
				<div class="text-par-m pr-4 text-lab-pr flex-1 py-4">
					{{ toastData.text }}
				</div>
				<div class="text-lab-pr shrink-0">
					<PrimaryIconButton :ariaLabel="$t('labels.close')" v-on:click="$emit('dismiss', toastData.id)"></PrimaryIconButton>
				</div>
			</div>
		</div>
	</div>
</template>

<script>
	import { defineComponent, computed } from 'vue';

	import PrimaryIconButton from '@D/components/inter-ui/buttons/PrimaryIconButton.vue';

	export default defineComponent({
		props: {
			toastData: {
				type: Object,
				required: true
			}
		},
		emits: ['dismiss'],
		setup: function(props) {
			return {
				toastStyle: computed(() => {
					if(props.toastData.type === 'success') {
						return 'app-toast--success';
					}
					
					else {
						return 'app-toast--danger';
					}
				})
			};
		},
		components: {
			PrimaryIconButton: PrimaryIconButton
		}
	});
</script>