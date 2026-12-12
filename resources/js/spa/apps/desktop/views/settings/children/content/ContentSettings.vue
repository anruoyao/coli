<script setup>
import ContentPreferences from '@/kernel/vue/components/posts/ContentPreferences.vue';
import PageTitle from '@D/components/layout/PageTitle.vue';
</script>

<template>
    <PageTitle :hasBack="true" :titleText="$t('compliance.preferences')" />
    <ContentPreferences />
</template>
