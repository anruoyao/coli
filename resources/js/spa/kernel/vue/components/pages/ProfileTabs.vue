<script setup>
defineProps({ guest: Boolean });
</script>

<template>
    <nav class="night-profile-tabs" :aria-label="$t('pages.profile_content')">
        <RouterLink :to="{ name: 'profile_posts' }">{{ $t('labels.posts') }}</RouterLink>
        <RouterLink :to="{ name: 'profile_collections' }">{{ $t('collection.title') }}</RouterLink>
        <RouterLink :to="{ name: 'profile_works' }">{{ $t('pages.character_works') }}</RouterLink>
        <RouterLink :to="{ name: 'profile_media' }">{{ $t('labels.media') }}</RouterLink>
        <RouterLink v-if="!guest" :to="{ name: 'profile_info' }">{{ $t('labels.info') }}</RouterLink>
    </nav>
</template>
