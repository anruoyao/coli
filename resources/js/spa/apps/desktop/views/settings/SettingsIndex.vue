<script setup>
import SettingsNavbar from './parts/SettingsNavbar.vue';
import SettingsToaster from '@/kernel/vue/components/settings/SettingsToaster.vue';
import '../../../../../../css/design/account-settings.css';
</script>

<template>
    <div class="settings-page">
        <div class="settings-layout">
            <aside class="settings-sidebar">
                <SettingsNavbar />
            </aside>
            <main class="settings-content">
                <RouterView />
            </main>
        </div>
        <SettingsToaster />
    </div>
</template>
