<script setup>
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { GlassCard } from '@thegw/liquidglass-vue';

const props = defineProps({ mobile: Boolean, showTheme: Boolean });
const { t } = useI18n();
const useGlass = !window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const optics = { refraction: .4, dispersion: 0, cursorLight: false, borderAlpha: .18 };
const groups = computed(() => [
    { label: 'settings.personal_info_and_verification', links: [
        ['settings_account', 'settings.your_account'],
        ...(!props.mobile ? [
            ['settings_personal_info', 'settings.personal_info'], ['settings_authorship', 'settings.authorship'],
            ['settings_verification', 'settings.account_verification'], ['settings_social_media', 'settings.social_media_settings'],
        ] : []),
    ] },
    { label: 'settings.settings_and_privacy', links: [
        ['settings_privacy', 'settings.account_privacy'], ['settings_content', 'compliance.preferences'],
        ['settings_blocked', 'settings.blocked_people'],
    ] },
    { label: 'labels.notifications', links: [
        ['settings_notifications', 'settings.notification_settings'],
        ['settings_push_notifications', 'settings.push_notifications'], ['settings_email_notifications', 'settings.email_notifications'],
    ] },
    { label: 'settings.theme_settings', links: props.showTheme ? [['settings_theme', 'settings.theme_settings']] : [] },
    { label: 'settings.language_settings', links: [['settings_language', 'settings.language_settings']] },
    { label: 'labels.security', links: [
        ...(!props.mobile ? [['settings_credentials', 'settings.account_credentials']] : []),
        ['settings_sessions', 'settings.active_sessions'], ['settings_actions', 'settings.account_actions'],
    ] },
    { label: 'settings.advanced_settings', links: !props.mobile ? [
        ['settings_hotkey', 'settings.hotkeys_settings'], ['settings_api', 'settings.api_for_developers'],
    ] : [] },
].filter(group => group.links.length));
</script>

<template>
    <div class="settings-navigation">
        <GlassCard v-if="useGlass" class="settings-navigation-glass" aria-hidden="true" :live="false" :swell="false" :blur="12" :optics="optics" />
        <div class="settings-navigation-content">
            <slot name="header" />
            <nav :aria-label="t('labels.account_settings')">
                <section v-for="group in groups" :key="group.label" class="settings-nav-section">
                    <h2 v-if="group.links.length > 1">{{ t(group.label) }}</h2>
                    <RouterLink v-for="[name, label] in group.links" :key="name" :to="{ name }" class="settings-nav-link" active-class="settings-nav-active" exact-active-class="settings-nav-active">
                        {{ t(label) }}
                    </RouterLink>
                </section>
            </nav>
            <slot />
        </div>
    </div>
</template>
