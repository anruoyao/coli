<template>
    <CommissionsIndex :authStore="authStore"></CommissionsIndex>
</template>

<script>
import { defineComponent } from 'vue';
import { useAuthStore } from '@M/store/auth/auth.store.js';
import CommissionsIndex from '@/kernel/vue/components/commissions/CommissionsIndex.vue';

export default defineComponent({
    setup() {
        return { authStore: useAuthStore() };
    },
    components: { CommissionsIndex },
});
</script>
