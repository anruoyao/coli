<script setup>
import { computed, inject, ref } from 'vue';
import { GlassButton } from '@thegw/liquidglass-vue';
import { colibriFollow } from '@/kernel/services/follows/index.js';

const emit = defineEmits(['changed']);
const profile = inject('profileData');
const relationship = ref(profile.value.meta.relationship.follow);
const pending = ref(false);
const label = computed(() => relationship.value.following ? 'labels.unfollow_button'
    : relationship.value.requested ? 'labels.follow_requested_button' : 'labels.follow_button');

async function follow() {
    if (pending.value) return;
    pending.value = true;
    try {
        const response = await colibriFollow().user(profile.value.id).follow();
        if (!response?.relationship?.follow) return toastError(response?.message || __t('pages.error'));
        relationship.value = response.relationship.follow;
        emit('changed');
    } finally {
        pending.value = false;
    }
}
</script>

<template>
    <GlassButton class="profile-follow" :class="{ 'is-following': relationship.following }" :disabled="pending"
        :aria-busy="pending" :pull="false" :swell="false" @click="follow">{{ $t(label) }}</GlassButton>
</template>

<style scoped>
.profile-follow[data-glass-host] { min-height: 44px; min-width: 88px; color: var(--ds-on-accent); background: var(--ds-accent-solid); }
.profile-follow.is-following[data-glass-host] { color: var(--ds-text-primary); background: var(--ds-surface); border-color: var(--ds-border-strong); }
</style>
