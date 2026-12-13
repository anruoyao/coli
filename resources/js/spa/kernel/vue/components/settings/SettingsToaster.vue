<script setup>
import { onMounted } from 'vue';
import { showSavedAfterReload } from './settings-feedback.js';

onMounted(showSavedAfterReload);
</script>

<template>
    <!-- Toast rendering is shared by the application bootstrap. -->
</template>
