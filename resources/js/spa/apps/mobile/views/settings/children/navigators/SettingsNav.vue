<script setup>
import { colibriEventBus } from '@/kernel/events/bus/index.js';

const showAttribution = !window.HIDE_AUTHOR_ATTRIBUTION;
const groups = [
    {
        id: 'account',
        label: 'settings.personal_info_and_verification',
        links: [
            { name: 'settings_account', label: 'settings.your_account', icon: 'user-01' },
        ],
    },
    {
        id: 'privacy',
        label: 'settings.settings_and_privacy',
        links: [
            { name: 'settings_privacy', label: 'settings.account_privacy', icon: 'shield-02' },
            { name: 'settings_content', label: 'compliance.preferences', icon: 'settings-04' },
            { name: 'settings_blocked', label: 'settings.blocked_people', icon: 'slash-circle-01' },
        ],
    },
    {
        id: 'notifications',
        label: 'labels.notifications',
        links: [
            { name: 'settings_notifications', label: 'settings.notification_settings', icon: 'bell-01' },
            { name: 'settings_push_notifications', label: 'settings.push_notifications', icon: 'notification-box' },
            { name: 'settings_email_notifications', label: 'settings.email_notifications', icon: 'mail-04' },
        ],
    },
    {
        id: 'security',
        label: 'labels.security',
        links: [
            { name: 'settings_sessions', label: 'settings.active_sessions', icon: 'monitor-04' },
            { name: 'settings_actions', label: 'settings.account_actions', icon: 'settings-01' },
        ],
    },
];
</script>

<template>
    <div class="mobile-settings">
        <header class="mobile-settings-header">
            <RouterLink class="mobile-settings-back" :to="{ name: 'home_index' }" :aria-label="$t('pages.back')">
                <SvgIcon name="arrow-left" classes="size-5" aria-hidden="true" />
            </RouterLink>
            <h1>{{ $t('labels.account_settings') }}</h1>
        </header>

        <nav class="mobile-settings-nav" :aria-label="$t('labels.account_settings')">
            <ul class="mobile-settings-card">
                <li v-if="$config('features.dark_theme.enabled')">
                    <RouterLink :to="{ name: 'settings_theme' }" class="mobile-settings-row" active-class="mobile-settings-row-active">
                        <span class="mobile-settings-icon" aria-hidden="true">
                            <SvgIcon type="line" name="moon-02" classes="size-5" />
                        </span>
                        <span class="mobile-settings-label">{{ $t('settings.theme_settings') }}</span>
                        <SvgIcon name="chevron-right" classes="mobile-settings-chevron" aria-hidden="true" />
                    </RouterLink>
                </li>
                <li>
                    <RouterLink :to="{ name: 'settings_language' }" class="mobile-settings-row" active-class="mobile-settings-row-active">
                        <span class="mobile-settings-icon" aria-hidden="true">
                            <SvgIcon type="line" name="translate-01" classes="size-5" />
                        </span>
                        <span class="mobile-settings-label">{{ $t('settings.language_settings') }}</span>
                        <SvgIcon name="chevron-right" classes="mobile-settings-chevron" aria-hidden="true" />
                    </RouterLink>
                </li>
            </ul>

            <details v-for="group in groups" :key="group.id" class="mobile-settings-section" open>
                <summary class="mobile-settings-section-heading">
                    <h2 :id="`mobile-settings-${group.id}`">{{ $t(group.label) }}</h2>
                    <SvgIcon name="chevron-down" classes="mobile-settings-section-chevron" aria-hidden="true" />
                </summary>
                <ul class="mobile-settings-card" :aria-labelledby="`mobile-settings-${group.id}`">
                    <li v-for="link in group.links" :key="link.name">
                        <RouterLink :to="{ name: link.name }" class="mobile-settings-row" active-class="mobile-settings-row-active">
                            <span class="mobile-settings-icon" aria-hidden="true">
                                <SvgIcon type="line" :name="link.icon" classes="size-5" />
                            </span>
                            <span class="mobile-settings-label">{{ $t(link.label) }}</span>
                            <SvgIcon name="chevron-right" classes="mobile-settings-chevron" aria-hidden="true" />
                        </RouterLink>
                    </li>
                </ul>
            </details>

            <ul class="mobile-settings-card mobile-settings-account">
                <li>
                    <a class="mobile-settings-row" :href="$getRoute('user_linker_index')">
                        <span class="mobile-settings-icon" aria-hidden="true">
                            <SvgIcon type="line" name="users-01" classes="size-5" />
                        </span>
                        <span class="mobile-settings-label">{{ $t('labels.account_switcher.button') }}</span>
                        <SvgIcon name="chevron-right" classes="mobile-settings-chevron" aria-hidden="true" />
                    </a>
                </li>
                <li>
                    <button class="mobile-settings-row mobile-settings-logout" type="button" @click="colibriEventBus.emit('auth:logout')">
                        <span class="mobile-settings-icon" aria-hidden="true">
                            <SvgIcon name="log-out-01" classes="size-5" />
                        </span>
                        <span class="mobile-settings-label">{{ $t('labels.logout') }}</span>
                    </button>
                </li>
            </ul>
        </nav>

        <footer class="mobile-settings-footer">
            <a :href="$getRoute('help_center')">{{ $t('labels.help_center') }}</a>
            <a :href="$getRoute('privacy_policy')">{{ $t('labels.privacy_policy') }}</a>
            <a :href="$getRoute('terms_of_use')">{{ $t('labels.terms') }}</a>
            <a :href="$getRoute('cookies_policy')">{{ $t('labels.cookies_policy') }}</a>
            <a :href="$getRoute('api_developers')">{{ $t('labels.api_developers') }}</a>
            <a href="/dmca">{{ $t('compliance.dmca_title') }}</a>
            <span class="mobile-settings-copyright">{{ $config('app.name') }} © {{ new Date().getFullYear() }}</span>
            <a v-if="showAttribution" href="https://www.terla.me" target="_blank" rel="noopener">Created by Mansur Terla</a>
        </footer>
    </div>
</template>

<style scoped>
.mobile-settings {
    min-width: 0;
    padding: 0 4px 12px;
    color: var(--ds-text-primary);
}

.mobile-settings-header {
    display: flex;
    align-items: center;
    gap: 12px;
    min-height: 60px;
    margin-bottom: 20px;
}

.mobile-settings-header h1 {
    min-width: 0;
    font-size: 1.5rem;
    font-weight: 700;
    line-height: 1.3;
    overflow-wrap: anywhere;
}

.mobile-settings-back {
    display: grid;
    flex: none;
    place-items: center;
    width: 44px;
    height: 44px;
    border: 1px solid var(--ds-border);
    border-radius: 50%;
    background: var(--ds-surface);
}

.mobile-settings-nav {
    display: grid;
    gap: 16px;
}

.mobile-settings-card {
    min-width: 0;
    margin: 0;
    padding: 0;
    overflow: hidden;
    border: 1px solid color-mix(in srgb, var(--ds-border) 65%, transparent);
    border-radius: 18px;
    background: var(--ds-surface);
    list-style: none;
}

.mobile-settings-card > li + li {
    position: relative;
}

.mobile-settings-card > li + li::before {
    position: absolute;
    inset-block-start: 0;
    inset-inline: 58px 14px;
    height: 1px;
    background: color-mix(in srgb, var(--ds-border) 55%, transparent);
    content: '';
    pointer-events: none;
}

.mobile-settings-row {
    display: flex;
    align-items: center;
    gap: 12px;
    width: 100%;
    min-height: 58px;
    padding: 11px 14px;
    color: var(--ds-text-primary);
    text-align: start;
    cursor: pointer;
    -webkit-tap-highlight-color: transparent;
    transition: background-color 150ms ease;
}

.mobile-settings-icon {
    display: grid;
    flex: none;
    place-items: center;
    width: 32px;
    height: 32px;
    border-radius: 10px;
    background: var(--ds-bg-2);
    color: var(--ds-text-secondary);
}

.mobile-settings-label {
    flex: 1;
    min-width: 0;
    font-size: .9375rem;
    font-weight: 500;
    line-height: 1.45;
    overflow-wrap: anywhere;
}

.mobile-settings-chevron {
    flex: none;
    width: 16px;
    height: 16px;
    color: var(--ds-text-muted);
}

.mobile-settings-section {
    min-width: 0;
}

.mobile-settings-section-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    min-height: 44px;
    padding: 0 8px 4px;
    border-radius: 10px;
    color: var(--ds-text-secondary);
    cursor: pointer;
    list-style: none;
    -webkit-tap-highlight-color: transparent;
}

.mobile-settings-section-heading::-webkit-details-marker {
    display: none;
}

.mobile-settings-section-heading h2 {
    min-width: 0;
    font-size: .8125rem;
    font-weight: 650;
    line-height: 1.5;
    overflow-wrap: anywhere;
}

.mobile-settings-section-chevron {
    flex: none;
    width: 14px;
    height: 14px;
    transform: rotate(-90deg);
    transition: transform 150ms ease;
}

.mobile-settings-section[open] .mobile-settings-section-chevron {
    transform: rotate(0);
}

.mobile-settings-account {
    margin-top: 8px;
}

.mobile-settings-logout,
.mobile-settings-logout .mobile-settings-icon {
    color: var(--ds-danger);
}

.mobile-settings-footer {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 0 16px;
    padding: 18px 8px 0;
    color: var(--ds-text-secondary);
    font-size: .75rem;
    line-height: 1.5;
    overflow-wrap: anywhere;
}

.mobile-settings-footer a {
    display: inline-flex;
    align-items: center;
    min-width: 44px;
    min-height: 44px;
}

.mobile-settings-copyright {
    flex-basis: 100%;
    padding-top: 8px;
}

.mobile-settings-row-active {
    background: var(--ds-accent-subtle);
    color: var(--ds-accent);
}

.mobile-settings :is(a, button, summary):focus-visible {
    outline: 2px solid var(--ds-focus-ring);
    outline-offset: -4px;
}

.mobile-settings :is(.mobile-settings-row, .mobile-settings-back):active {
    background: var(--ds-surface-hover);
}

@media (hover: hover) {
    .mobile-settings :is(.mobile-settings-row, .mobile-settings-back):hover {
        background: var(--ds-surface-hover);
    }

    .mobile-settings-section-heading:hover,
    .mobile-settings-footer a:hover {
        color: var(--ds-text-primary);
    }
}

@media (max-width: 360px) {
    .mobile-settings {
        padding-inline: 0;
    }

    .mobile-settings-row {
        gap: 10px;
        padding-inline: 12px;
    }

    .mobile-settings-card > li + li::before {
        inset-inline: 54px 12px;
    }
}

@media (prefers-reduced-motion: reduce) {
    .mobile-settings-row,
    .mobile-settings-section-chevron {
        transition: none;
    }
}
</style>
