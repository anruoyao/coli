<template>
    <div v-if="!authStore.isGuest" class="sidebar-account">
        <RouterLink class="ios-sidebar-user-card" :to="{ name: 'profile_index', params: { id: userData.username } }">
            <img :src="userData.avatar_url" :alt="userData.username" width="40" height="40" loading="lazy" decoding="async">
            <span class="ios-sidebar-user-card__copy">
                <strong>{{ userData.name || userData.username }}</strong>
                <small>@{{ userData.username }}</small>
            </span>
        </RouterLink>
        <SidebarAccountMenu v-if="$route.name === 'home_index' || $route.matched.some(record => record.name === 'explore_index')" />
    </div>
    <button v-else class="ios-sidebar-user-card ios-sidebar-user-card--guest" type="button" :aria-label="$t('buttons.login')" @click="requestGate">
        <span class="ios-sidebar-user-card__guest"><SvgIcon name="log-in-02" type="line" classes="size-icon-normal" /></span>
        <span class="ios-sidebar-user-card__copy"><strong>{{ $t('buttons.login') }}</strong></span>
        <SvgIcon name="arrow-up-right" type="line" classes="size-icon-small" />
    </button>
</template>

<script setup>
import { computed } from 'vue';
import { useAuthStore } from '@D/store/auth/auth.store.js';
import { colibriEventBus } from '@/kernel/events/bus/index.js';
import SidebarAccountMenu from './SidebarAccountMenu.vue';

const authStore = useAuthStore();
const userData = computed(() => authStore.userData);
const requestGate = () => colibriEventBus.emit('auth-gate:request', {});
</script>
