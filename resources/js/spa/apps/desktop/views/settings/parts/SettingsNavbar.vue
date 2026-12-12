<script setup>
import { useAuthStore } from '@D/store/auth/auth.store.js';
import { colibriEventBus } from '@/kernel/events/bus/index.js';
import SettingsNavigation from '@/kernel/vue/components/settings/SettingsNavigation.vue';
import AvatarRightSided from '@D/components/general/avatars/sided/small/AvatarRightSided.vue';
import ApplicationFooter from '@D/components/layout/ApplicationFooter.vue';

const auth = useAuthStore();
</script>

<template>
    <SettingsNavigation :show-theme="$config('features.dark_theme.enabled')">
        <template #header>
            <RouterLink class="settings-brand" :to="{ name: 'home_index' }">
                <img :src="$embedder('assets.logos.url')" alt="" width="28" height="28">
                <span>{{ $embedder('config.app.name') }}</span>
            </RouterLink>
            <div class="settings-nav-account">
                <h2>{{ $t('labels.account_settings') }}</h2>
                <AvatarRightSided :avatar-src="auth.userData.avatar_url" :name="auth.userData.name" :verified="auth.userData.verified"
                    :link-route="{ name: 'profile_index', params: { id: auth.userData.username } }" :caption="auth.userData.caption" />
                <button type="button" class="settings-button" @click="colibriEventBus.emit('account-switcher:open')">
                    {{ $t('labels.switch_account') }}
                </button>
            </div>
        </template>
        <div class="settings-footer"><ApplicationFooter /></div>
    </SettingsNavigation>
</template>
