<script setup>
import SettingsNavbar from './parts/SettingsNavbar.vue';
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
    </div>
</template>
