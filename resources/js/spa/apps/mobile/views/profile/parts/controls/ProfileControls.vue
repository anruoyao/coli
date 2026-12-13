<script setup>
import { inject, ref } from 'vue';
import { useRouter } from 'vue-router';
import { GlassButton } from '@thegw/liquidglass-vue';
import { useRelationsStore } from '@M/store/relations/relations.store.js';
import { useAuthStore } from '@M/store/auth/auth.store.js';
import ActionSheet from '@M/components/general/sheets/ActionSheet.vue';
import NotificationsButton from '@M/components/layout/parts/NotificationsButton.vue';
import ProfileEditor from './ProfileEditor.vue';
import ProfileMenu from '@/kernel/vue/components/pages/ProfileMenu.vue';

const profile = inject('profileData');
const auth = useAuthStore();
const relations = useRelationsStore();
const router = useRouter();
const editing = ref(false);

function goBack() {
    if (window.history.length > 1) router.back();
    else router.push({ name: 'home_index' });
}
</script>

<template>
    <div class="night-profile-toolbar flex items-center gap-2">
        <button type="button" class="ios-icon-button" :aria-label="$t('pages.back')" @click="goBack">
            <SvgIcon name="chevron-left" classes="size-5" />
        </button>
        <span class="flex-1 truncate text-lab-pr2 font-medium text-par-l">{{ profile.username }}</span>
        <GlassButton v-if="profile.meta.is_owner" :swell="false" :pull="false" @click="editing = true">{{ $t('labels.edit_profile') }}</GlassButton>
        <NotificationsButton v-else />
        <ProfileMenu mobile :guest="auth.isGuest" :relations="relations" @edit="editing = true" />
    </div>
    <ActionSheet v-if="editing && profile.meta.is_owner" :is-muted="true" @close="editing = false">
        <ProfileEditor @close="editing = false" />
    </ActionSheet>
</template>
