<script setup>
import { colibriEventBus } from '@/kernel/events/bus/index.js';
import SettingsNavigation from '@/kernel/vue/components/settings/SettingsNavigation.vue';

const showAttribution = !window.HIDE_AUTHOR_ATTRIBUTION;
</script>

<template>
    <SettingsNavigation mobile :show-theme="$config('features.dark_theme.enabled')">
        <template #header>
            <header class="settings-heading">
                <RouterLink class="settings-back" :to="{ name: 'home_index' }" :aria-label="$t('pages.back')">
                    <SvgIcon name="arrow-left" classes="size-5" aria-hidden="true" />
                </RouterLink>
                <h1>{{ $t('labels.account_settings') }}</h1>
            </header>
        </template>
        <div class="settings-nav-account">
            <a class="settings-nav-link" :href="$getRoute('user_linker_index')">{{ $t('labels.account_switcher.button') }}</a>
            <button class="settings-nav-link" type="button" @click="colibriEventBus.emit('auth:logout')">{{ $t('labels.logout') }}</button>
        </div>
        <footer class="settings-footer">
            <a :href="$getRoute('help_center')">{{ $t('labels.help_center') }}</a>
            <a :href="$getRoute('privacy_policy')">{{ $t('labels.privacy_policy') }}</a>
            <a :href="$getRoute('terms_of_use')">{{ $t('labels.terms') }}</a>
            <a :href="$getRoute('cookies_policy')">{{ $t('labels.cookies_policy') }}</a>
            <a :href="$getRoute('api_developers')">{{ $t('labels.api_developers') }}</a>
            <a href="/dmca">{{ $t('compliance.dmca_title') }}</a>
            <span>{{ $config('app.name') }} © {{ new Date().getFullYear() }}</span>
            <a v-if="showAttribution" href="https://www.terla.me" target="_blank" rel="noopener">Created by Mansur Terla</a>
        </footer>
    </SettingsNavigation>
</template>
