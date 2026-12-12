<template>
    <RouterLink
        v-if="!authStore.isGuest"
        class="ios-sidebar-user-card"
        :to="{ name: 'profile_index', params: { id: userData.username } }"
    >
        <img :src="userData.avatar_url" :alt="userData.username" width="44" height="44" loading="lazy" decoding="async">
        <span class="ios-sidebar-user-card__copy">
            <strong>{{ userData.name || userData.username }}</strong>
            <small>@{{ userData.username }}</small>
        </span>
        <SvgIcon name="chevron-down" type="line" classes="size-icon-small" />
    </RouterLink>
    <button v-else class="ios-sidebar-user-card" type="button" @click="requestGate">
        <span class="ios-sidebar-user-card__guest"><SvgIcon name="user-01" type="line" classes="size-icon-normal" /></span>
        <span class="ios-sidebar-user-card__copy"><strong>{{ $t('buttons.login') }}</strong></span>
        <SvgIcon name="arrow-up-right" type="line" classes="size-icon-small" />
    </button>
</template>

<script setup>
import { computed } from 'vue';
import { useAuthStore } from '@D/store/auth/auth.store.js';
import { colibriEventBus } from '@/kernel/events/bus/index.js';

const authStore = useAuthStore();
const userData = computed(() => authStore.userData);
const requestGate = () => colibriEventBus.emit('auth-gate:request', {});
</script>
