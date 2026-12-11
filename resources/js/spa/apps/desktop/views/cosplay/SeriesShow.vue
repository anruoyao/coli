<template>
    <CatalogDetail :slug="slug" kind="series" />
</template>

<script setup>
import CatalogDetail from '@/kernel/vue/components/cosplay/CatalogDetail.vue';
defineProps({ slug: { type: String, required: true } });
</script>
