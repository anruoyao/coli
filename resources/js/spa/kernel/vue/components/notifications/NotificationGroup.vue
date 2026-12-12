<script setup>
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { GlassSwipeList } from '@thegw/liquidglass-vue';

const props = defineProps({ group: { type: Object, required: true }, mobile: Boolean, pending: Boolean });
const emit = defineEmits(['read', 'delete']);
const expanded = ref(false);
const { t } = useI18n();
const summary = computed(() => props.group.type === 'post.reacted' && props.group.actor_count > 1
    ? t('notifs.reacted_group', { count: props.group.actor_count })
    : t('notifs.activity_group', { message: props.group.message, count: props.group.count }));
const showGroupRead = computed(() => !props.group.is_read && (!props.mobile || (props.group.count > 1 && !expanded.value)));
const hasDesktopDelete = computed(() => !props.mobile && props.group.count === 1);
const swipeItems = computed(() => props.group.items.map(notification => ({
    id: notification.id,
    title: [notification.actor?.name, notification.message].filter(Boolean).join(' '),
    description: '',
    notification,
    actions: [
        ...(!notification.is_read ? [{ id: 'read', label: t('notifs.mark_read'), color: 'var(--ds-accent-solid)', disabled: props.pending }] : []),
        { id: 'delete', label: t('notifs.delete'), color: 'var(--ds-danger-solid)', disabled: props.pending },
    ],
})));

function handleAction(action, item) {
    if (action.id === 'read') emit('read', [item.id]);
    else emit('delete', item.id);
}
</script>

<template>
    <article class="notification-group-card" :class="{ 'notification-group-unread': !group.is_read }">
        <button v-if="group.count > 1" type="button" class="notification-group-summary" :aria-expanded="expanded"
            @click="expanded = !expanded">
            <span v-if="!group.is_read" class="notification-unread-dot" role="img" :aria-label="t('notifs.unread')"></span>
            <span>{{ summary }}</span>
            <SvgIcon name="chevron-down" classes="notification-group-chevron" aria-hidden="true" />
        </button>
        <template v-if="group.count === 1 || expanded">
            <GlassSwipeList v-if="mobile" class="notification-swipe" :items="swipeItems" :live="false" :blur="0" :gap="0"
                :radius="12" :action-radius="12" :open-label="t('notifs.show_actions')" :close-label="t('notifs.hide_actions')" @action="handleAction">
                <template #leading="{ item }"><slot :item="item.notification" /></template>
            </GlassSwipeList>
            <div v-else v-for="item in group.items" :key="item.id" class="notification-desktop-item">
                <slot :item="item" />
                <div v-if="group.count > 1" class="notification-group-actions">
                    <button type="button" :disabled="pending" class="notification-delete" @click="emit('delete', item.id)">{{ t('notifs.delete') }}</button>
                </div>
            </div>
        </template>
        <div v-if="showGroupRead || hasDesktopDelete" class="notification-group-actions">
            <button v-if="showGroupRead" type="button" :disabled="pending"
                @click="emit('read', group.items.filter(item => !item.is_read).map(item => item.id))">{{ t('notifs.mark_read') }}</button>
            <button v-if="hasDesktopDelete" type="button" :disabled="pending" class="notification-delete" @click="emit('delete', group.items[0].id)">
                {{ t('notifs.delete') }}
            </button>
        </div>
    </article>
</template>
