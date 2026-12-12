<script setup>
import ContentPreferences from '@/kernel/vue/components/posts/ContentPreferences.vue';
import Toolbar from '@M/components/layout/Toolbar.vue';
</script>

<template>
    <Toolbar @close="$router.back()" :title="$t('compliance.preferences')" />
    <ContentPreferences />
</template>
