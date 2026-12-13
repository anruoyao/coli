<script setup>
import '../../../../../../css/design/account-settings.css';
</script>

<template>
    <div class="settings-page settings-page-mobile">
        <RouterView v-slot="{ Component, route }">
            <div v-if="route.name === 'settings_navigator'" class="settings-mobile-navigation">
                <component :is="Component" />
            </div>
            <main v-else class="settings-content">
                <component :is="Component" />
            </main>
        </RouterView>
    </div>
</template>
