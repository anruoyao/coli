<template>
	<div class="w-sided-content">
		<div class="flex gap-6">
			<div class="min-w-content w-content">
				<slot name="content"></slot>
			</div>
			<aside class="ios-desktop-context-rail ios-desktop-context-rail--inline flex-1 max-w-content-side">
				<div class="block h-min sticky top-4">
					<div class="overflow-y-auto max-h-screen pb-12 hidden-scroll">
						<slot name="sidebar"></slot>
					</div>
				</div>
			</aside>
		</div>
	</div>
</template>