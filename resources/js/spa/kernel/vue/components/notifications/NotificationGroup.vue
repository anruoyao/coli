<template>
    <div>
        <button v-if="group.count > 1" type="button" class="w-full text-left px-4 py-2 text-par-s text-lab-pr font-medium"
            :aria-expanded="expanded" @click="expanded = !expanded">
            <span v-if="!group.is_read" class="inline-block size-1.5 rounded-full bg-brand-900 mr-1"></span>
            {{ summary }} <span aria-hidden="true">{{ expanded ? '▴' : '▾' }}</span>
        </button>
        <div v-if="group.count === 1 || expanded">
            <slot v-for="item in group.items" :key="item.id" :item="item"></slot>
        </div>
        <button v-if="!group.is_read" type="button" class="px-4 pb-2 text-par-s text-brand-900" @click="$emit('read', group.items.filter(item => !item.is_read).map(item => item.id))">
            {{ $t('notifs.mark_read') }}
        </button>
    </div>
</template>

<script setup>
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';

const props = defineProps({ group: { type: Object, required: true } });
defineEmits(['read']);
const expanded = ref(false);
const { t } = useI18n();
const summary = computed(() => {
    const group = props.group;
    if (group.type === 'post.reacted' && group.actor_count > 1) {
        return t('notifs.reacted_group', { count: group.actor_count });
    }
    return t('notifs.activity_group', { message: group.message, count: group.count });
});
</script>
