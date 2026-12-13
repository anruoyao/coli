<script setup>
import { useRelationsStore } from '@D/store/relations/relations.store.js';
import PeopleListItemSkeleton from '@D/components/people/PeopleListItemSkeleton.vue';
import AvatarRightSided from '@D/components/general/avatars/sided/small/AvatarRightSided.vue';
import FluidEmptyState from '@D/components/page-states/empty/FluidEmptyState.vue';
import SettingsBlockedUsers from '@/kernel/vue/components/settings/SettingsBlockedUsers.vue';

const relations = useRelationsStore();
</script>

<template>
    <SettingsBlockedUsers :relations="relations" :avatar="AvatarRightSided">
        <template #loading><PeopleListItemSkeleton v-for="i in 7" :key="i" /></template>
        <template #empty><FluidEmptyState iconName="users-03" iconType="line" :text="$t('settings.forms.blocked.no_blocked_users')" /></template>
    </SettingsBlockedUsers>
</template>
