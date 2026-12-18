<template>
	<div class="story-composer__privacy">
		<span class="story-composer__privacy-icon" aria-hidden="true">
			<svg viewBox="0 0 24 24" fill="none"><path d="M2.5 12s3.4-6 9.5-6 9.5 6 9.5 6-3.4 6-9.5 6-9.5-6-9.5-6Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/><circle cx="12" cy="12" r="2.7" stroke="currentColor" stroke-width="1.7"/></svg>
		</span>
		<span class="story-composer__privacy-copy">
			<strong>{{ $t('story.story_privacy_alert.title') }}</strong>
				<span>{{ $t('story.story_privacy_alert.desc', { app_name: $embedder('config.app.name') }) }}</span>
		</span>
	</div>
</template>
