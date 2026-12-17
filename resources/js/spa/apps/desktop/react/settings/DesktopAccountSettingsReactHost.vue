<template>
    <div ref="host" class="react-account-settings-host"></div>
</template>

<script setup>
import { onBeforeUnmount, onMounted, shallowRef, watchEffect } from 'vue';
import { createRoot } from 'react-dom/client';
import { createElement } from 'react';
import { useI18n } from 'vue-i18n';
import { useRouter } from 'vue-router';
import { useAuthStore } from '@D/store/auth/auth.store.js';
import AccountSettingsPage from './AccountSettingsPage.tsx';
import SettingsLayout from './SettingsLayout.tsx';

const host = shallowRef(null);
const root = shallowRef(null);
const router = useRouter();
const auth = useAuthStore();
const { t, locale } = useI18n({ useScope: 'global' });
const account = key => `settings.forms.account_settings.${key}`;
const chinese = () => locale.value.startsWith('zh');

watchEffect(() => {
    if (!root.value || !host.value) return;
    const baseUrl = window.embedder('links.base_url', `${window.location.origin}/`);

    const page = createElement(AccountSettingsPage, {
        baseUrl,
        back: () => router.push({ name: 'home_index' }),
        updateUser: (key, value) => auth.setProperty(key, value),
        labels: {
            eyebrow: chinese() ? '个人资料与账号' : 'PERSONAL INFORMATION & ACCOUNT',
            title: t('settings.your_account'),
            description: t(account('page_desc')),
            back: t('pages.back'),
            loading: t('labels.loading'),
            loadError: t('pages.error'),
            retry: t('pages.retry'),
            error: t('pages.error'),
            saved: t('toast.forms.changes_saved'),
            save: t('labels.save_changes'),
            saving: chinese() ? '正在保存…' : 'Saving…',
            profileUrl: chinese() ? '主页地址' : 'Profile URL',
            username: t(account('username')),
            usernamePlaceholder: t(account('username_placeholder')),
            usernameHelper: t(account('username_helper')),
            caption: t(account('caption')),
            captionPlaceholder: t(account('caption_placeholder')),
            captionHelper: t(account('caption_helper')),
            firstName: t(account('name')),
            firstNamePlaceholder: t(account('name_placeholder')),
            firstNameHelper: t(account('name_helper'), { days: 10 }),
            lastName: t(account('surname')),
            lastNamePlaceholder: t(account('surname_placeholder')),
            lastNameHelper: t(account('surname_helper')),
            bio: t(account('bio')),
            bioPlaceholder: t(account('bio_placeholder')),
            bioHelper: t(account('bio_helper')),
            website: t(account('website')),
            websitePlaceholder: t(account('website_placeholder')),
            websiteHelper: t(account('website_helper')),
            gender: t(account('gender')),
            genderHelper: t(account('gender_helper')),
            male: t(account('gender_male')),
            female: t(account('gender_female')),
            notSpecified: t(account('gender_not_specified')),
        },
    });

    root.value.render(createElement(SettingsLayout, {
        activeRoute: 'settings_account',
        showTheme: Boolean(window.config('features.dark_theme.enabled', false)),
        t: key => t(key),
        navigate: name => router.push({ name }),
    }, page));
});

onMounted(() => { root.value = createRoot(host.value); });
onBeforeUnmount(() => {
    root.value?.unmount();
    root.value = null;
});
</script>
