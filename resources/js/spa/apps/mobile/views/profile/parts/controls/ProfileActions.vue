<script setup>
import { inject } from 'vue';
import { colibriSounds } from '@/kernel/services/sounds/index.js';
import ProfileFollow from '@/kernel/vue/components/pages/ProfileFollow.vue';
import { useProfileMessage } from '@/kernel/vue/components/pages/useProfileMessage.js';

const profile = inject('profileData');
const { sending, sendMessage } = useProfileMessage();
</script>

<template>
    <div class="night-profile-toolbar flex gap-2">
        <ProfileFollow v-if="profile.meta.permissions.can_follow" class="flex-1" @changed="colibriSounds.uiFeedback()" />
        <button v-if="profile.meta.permissions.can_message" type="button" class="profile-secondary flex-1" :disabled="sending"
            :aria-busy="sending" @click="sendMessage">{{ $t('dd.user.send_message') }}</button>
    </div>
</template>
