<template>
    <header class="ios-desktop-global-bar" :aria-label="$t('labels.search')">
        <div v-if="titleKey" class="feed-heading">
            <h1>{{ $t(titleKey) }}</h1>
            <ScrollTopButton v-if="route.name === 'home_index'" inline />
        </div>
        <form v-if="titleKey" class="feed-search" role="search" @submit.prevent="openSearch()">
            <button type="submit" :aria-label="$t('labels.search')">
                <SvgIcon name="search-lg" classes="size-5" />
            </button>
            <input v-model="query" type="search" :aria-label="$t('labels.search')" :placeholder="$t('pages.search_placeholder')">
        </form>
        <div v-else class="ios-desktop-global-bar__search">
            <GlassSearch
                v-model="query"
                :items="searchItems"
                :label="$t('labels.search')"
                :placeholder="$t('pages.search_placeholder')"
                :empty="$t('pages.search_empty')"
                @select="openSearch"
            />
        </div>
        <div class="ios-desktop-global-bar__actions">
            <button class="ios-icon-button" type="button" :aria-label="$t('labels.notifications')" @click="openNotifications">
                <SvgIcon name="bell-01" type="line" classes="size-icon-normal" />
                <BadgeCounter v-if="unreadCount.raw" :count="unreadCount.formatted" />
            </button>
            <RouterLink v-if="!authStore.isGuest" class="ios-desktop-avatar" :to="{ name: 'profile_index', params: { id: userData.username } }" :aria-label="$t('labels.my_profile')">
                <img :src="userData.avatar_url" :alt="userData.username" width="40" height="40" loading="lazy" decoding="async">
            </RouterLink>
            <button v-else class="ios-desktop-avatar ios-desktop-avatar--guest" type="button" :aria-label="$t('buttons.login')" @click="requestGate">
                <SvgIcon name="user-01" type="line" classes="size-icon-normal" />
            </button>
        </div>
    </header>
</template>

<script setup>
import { computed, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { GlassSearch } from '@thegw/liquidglass-vue';
import { useAuthStore } from '@D/store/auth/auth.store.js';
import { useNotificationsStore } from '@D/store/notifications/notifications.store.js';
import { colibriEventBus } from '@/kernel/events/bus/index.js';
import BadgeCounter from '@D/components/general/counters/BadgeCounter.vue';
import ScrollTopButton from '@D/components/inter-ui/buttons/ScrollTopButton.vue';

const router = useRouter();
const route = useRoute();
const titleKey = computed(() => {
    if (route.name === 'home_index') return 'labels.home';
    if (route.matched.some(record => record.name === 'explore_index')) return 'labels.explore';
    return '';
});
const authStore = useAuthStore();
const notificationsStore = useNotificationsStore();
const query = ref('');
const userData = computed(() => authStore.userData);
const unreadCount = computed(() => notificationsStore.unreadCount);
const searchItems = computed(() => {
    const value = query.value.trim();
    return value ? [{ value, label: value }] : [];
});

function openSearch(value = query.value) {
    const q = String(value || query.value).trim();
    router.push({ name: 'search_index', query: q ? { q } : undefined });
}

function openNotifications() {
    if (authStore.isGuest) {
        requestGate();
        return;
    }
    notificationsStore.openNotifications();
}

function requestGate() {
    colibriEventBus.emit('auth-gate:request', {});
}
</script>
