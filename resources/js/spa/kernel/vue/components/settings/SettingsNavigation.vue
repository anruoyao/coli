<script setup>
import { computed, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import { useRoute } from 'vue-router';
import { GlassAccordion } from '@thegw/liquidglass-vue';

const props = defineProps({ mobile: Boolean, showTheme: Boolean });
const { t } = useI18n();
const route = useRoute();
const optics = { refraction: .15, dispersion: 0, cursorLight: false, borderAlpha: .12 };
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
    { label: 'labels.security', links: [
        ...(!props.mobile ? [['settings_credentials', 'settings.account_credentials']] : []),
        ['settings_sessions', 'settings.active_sessions'], ['settings_actions', 'settings.account_actions'],
    ] },
    { label: 'settings.advanced_settings', links: !props.mobile ? [
        ['settings_hotkey', 'settings.hotkeys_settings'], ['settings_api', 'settings.api_for_developers'],
    ] : [] },
].filter(group => group.links.length).map(({ label, links }) => ({ value: label, title: t(label), links, content: '' })));
const expanded = ref(groups.value.map(group => group.value));
watch(() => route.name, name => {
    const active = groups.value.find(group => group.links.some(([link]) => link === name));
    if (active && !expanded.value.includes(active.value)) expanded.value.push(active.value);
});
</script>

<template>
    <div class="settings-navigation">
        <div class="settings-navigation-content">
            <slot name="header" />
            <nav :aria-label="t('labels.account_settings')">
                <RouterLink v-if="showTheme" :to="{ name: 'settings_theme' }" class="settings-nav-link" active-class="settings-nav-active">{{ t('settings.theme_settings') }}</RouterLink>
                <RouterLink :to="{ name: 'settings_language' }" class="settings-nav-link" active-class="settings-nav-active">{{ t('settings.language_settings') }}</RouterLink>
                <GlassAccordion v-model="expanded" :items="groups" multiple variant="tiles" :bounce="false" :blur="0" :optics="optics" tempo="quick">
                    <template v-for="group in groups" :key="group.value" #[group.value]>
                        <RouterLink v-for="[name, label] in group.links" :key="name" :to="{ name }" class="settings-nav-link" active-class="settings-nav-active">
                            {{ t(label) }}
                        </RouterLink>
                    </template>
                </GlassAccordion>
            </nav>
            <slot />
        </div>
    </div>
</template>
