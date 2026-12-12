<script setup>
import ContestPage from './ContestPage.vue';
</script>

<template>
    <ContestPage :key="$route.params.slug" :slug="$route.params.slug" />
</template>
