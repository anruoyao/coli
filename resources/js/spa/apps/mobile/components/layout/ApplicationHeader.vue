<template>
    <header class="ios-mobile-header sticky top-0 z-50" :class="{ 'ios-mobile-header--hidden': state.hideHeader }">
        <div v-glass="{ live: true, blur: 8, swell: false, pull: false }" class="glass-nav-material" aria-hidden="true"></div>
        <div class="ios-mobile-header__row">
            <button
                v-if="route.name !== 'home_index'"
                class="ios-icon-button ios-mobile-header__back"
                type="button"
                :aria-label="$t('pages.back')"
                @click="goBack"
            >
                <SvgIcon name="chevron-left" classes="size-icon-normal" />
            </button>
            <button v-else class="ios-mobile-header__home" type="button" @click="state.mainMenu.open">
                <span>{{ $t(titleKey) }}</span>
                <SvgIcon name="chevron-down" classes="size-icon-small" />
            </button>
            <h1 v-if="route.name !== 'home_index'" class="ios-mobile-header__title">{{ $t(titleKey) }}</h1>
            <div class="ios-mobile-header__actions">
                <NotificationsButton />
            </div>
        </div>
        <Soundbar />
    </header>

    <Teleport to="body">
        <HeaderMenu v-if="state.mainMenu.status" @close="state.mainMenu.close" />
    </Teleport>
</template>

<script setup>
import { computed, onMounted, onUnmounted, reactive } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useMenu } from '@/kernel/vue/composables/menu/index.js';
import NotificationsButton from '@M/components/layout/parts/NotificationsButton.vue';
import Soundbar from '@M/components/soundbar/Soundbar.vue';
import HeaderMenu from '@M/components/layout/parts/HeaderMenu.vue';

const route = useRoute();
const router = useRouter();
const state = reactive({ hideHeader: false, scrollPosition: 0, mainMenu: useMenu() });
const titleKeys = {
    explore_index: 'labels.explore',
    explore_posts: 'labels.explore',
    explore_people: 'labels.explore',
    commissions_index: 'labels.commissions',
    commissions_dashboard: 'labels.commissions',
    commissions_show: 'labels.commissions',
    events_index: 'labels.events',
    event_show: 'labels.events',
    contest_show: 'labels.events',
    messenger_index: 'labels.messages',
    messenger_inbox: 'labels.messages',
    creator_analytics: 'pages.creator_studio',
    creator_calendar: 'pages.creator_studio',
    creator_earnings: 'pages.creator_studio'
};
const titleKey = computed(() => titleKeys[route.name] || 'labels.home');

function goBack() {
    if (window.history.length > 1) router.back();
    else router.push({ name: 'home_index' });
}

function handleScroll() {
    const current = window.scrollY;
    state.hideHeader = current > state.scrollPosition && current > 50;
    state.scrollPosition = current;
}

onMounted(() => window.addEventListener('scroll', handleScroll, { passive: true }));
onUnmounted(() => window.removeEventListener('scroll', handleScroll));
</script>
