import { inject, ref } from 'vue';
import { useRouter } from 'vue-router';
import { colibriAPI } from '@/kernel/services/api-client/native/index.js';

export function useProfileMessage() {
    const profile = inject('profileData');
    const router = useRouter();
    const sending = ref(false);

    async function sendMessage() {
        if (sending.value || !profile.value.meta.permissions.can_message) return;
        sending.value = true;
        try {
            const { data } = await colibriAPI().messenger().with({ user_id: profile.value.id }).sendTo('chats/create');
            await router.push({ name: 'messenger_chat', params: { chat_id: data.data.chat_id } });
        } catch (error) {
            toastError(error.response?.data?.message || __t('pages.error'));
        } finally {
            sending.value = false;
        }
    }

    return { sending, sendMessage };
}
