<script setup>
import { inject, ref } from 'vue';
import { useRouter } from 'vue-router';
import { colibriAPI } from '@/kernel/services/api-client/native/index.js';
import { useRelationsStore } from '@D/store/relations/relations.store.js';
import { useAuthStore } from '@D/store/auth/auth.store.js';
import ProfileEditModal from '@D/views/profile/parts/modals/ProfileEditModal.vue';
import ProfileFollow from '@/kernel/vue/components/pages/ProfileFollow.vue';
import ProfileMenu from '@/kernel/vue/components/pages/ProfileMenu.vue';
import { useProfileMessage } from '@/kernel/vue/components/pages/useProfileMessage.js';

const profile = inject('profileData');
const auth = useAuthStore();
const relations = useRelationsStore();
const router = useRouter();
const editing = ref(false);
const { sending, sendMessage } = useProfileMessage();

async function applySanctions() {
    if (!profile.value.meta.permissions.can_sanction || !confirm('Are you sure you want to delete this user?')) return;
    try {
        await colibriAPI().admin().with({ user_id: profile.value.id }).delete('profile/delete');
        router.push({ name: 'home_index' });
    } catch (error) {
        toastError(error.response?.data?.message || __t('pages.error'));
    }
}
</script>

<template>
    <div class="night-profile-toolbar flex items-center gap-2">
        <ProfileMenu :relations="relations" :guest="auth.isGuest" :sending="sending" @message="sendMessage" @sanction="applySanctions" />
        <ProfileFollow v-if="profile.meta.permissions.can_follow" />
        <button v-if="profile.meta.is_owner" type="button" class="profile-secondary" @click="editing = true">{{ $t('labels.edit_profile') }}</button>
    </div>
    <ProfileEditModal v-if="editing" @close="editing = false" />
</template>
