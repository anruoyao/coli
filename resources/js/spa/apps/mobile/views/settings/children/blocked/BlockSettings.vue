<script setup>
import { useRelationsStore } from '@M/store/relations/relations.store.js';
import PeopleListItemSkeleton from '@M/components/people/PeopleListItemSkeleton.vue';
import AvatarRightSided from '@M/components/general/avatars/sided/small/AvatarRightSided.vue';
import TimelineEmptyState from '@M/components/timeline/state/TimelineEmptyState.vue';
import SettingsBlockedUsers from '@/kernel/vue/components/settings/SettingsBlockedUsers.vue';

const relations = useRelationsStore();
</script>

<template>
    <SettingsBlockedUsers :relations="relations" :avatar="AvatarRightSided">
        <template #loading><PeopleListItemSkeleton v-for="i in 7" :key="i" /></template>
        <template #empty><TimelineEmptyState :desc="$t('settings.forms.blocked.no_blocked_users')" /></template>
    </SettingsBlockedUsers>
</template>
