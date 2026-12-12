<template>
    <RouterLink class="flex min-h-11 items-center gap-2" :to="{ name: 'profile_index', params: { id: user.username } }">
        <AvatarSmall class="shrink-0" :avatarSrc="user.avatar_url" />
        <div class="min-w-0">
            <div class="flex items-center gap-1">
                <h3 class="text-par-n font-semibold truncate" :title="user.name">{{ user.name }}</h3>
                <VerificationBadge v-if="user.verified" class="shrink-0" />
                <SvgIcon v-if="isPinned" name="pin-02" classes="size-4 shrink-0 text-brand-900" />
                <span v-if="postData.is_ad" class="text-cap-s shrink-0 text-lab-sc">{{ $t('labels.ad') }}</span>
            </div>
            <p class="flex gap-1 text-par-s text-lab-sc">
                <span class="truncate" :title="`@${user.username}`">@{{ user.username }}</span>
                <span class="shrink-0">· {{ postData.date.time_ago }}</span>
            </p>
        </div>
    </RouterLink>
</template>

<script setup>
import { computed } from 'vue';
import AvatarSmall from '@M/components/general/avatars/AvatarSmall.vue';

const props = defineProps({ postData: { type: Object, required: true }, isPinned: Boolean });
const user = computed(() => props.postData.relations.user);
</script>
