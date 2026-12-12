<script setup>
defineProps({ title: String, description: String, back: String });
</script>

<template>
    <header class="settings-heading">
        <RouterLink class="settings-back" :to="{ name: back || 'settings_index' }" :aria-label="$t('pages.back')">
            <SvgIcon name="arrow-left" classes="size-5" aria-hidden="true" />
        </RouterLink>
        <div>
            <h1>{{ title }}</h1>
            <p v-if="description">{{ description }}</p>
        </div>
    </header>
</template>
