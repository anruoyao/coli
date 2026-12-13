<script setup>
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';

const props = defineProps({ group: { type: Object, required: true }, mobile: Boolean, pending: Boolean });
const emit = defineEmits(['read', 'delete']);
const expanded = ref(false);
const { t } = useI18n();
const summary = computed(() => props.group.type === 'post.reacted' && props.group.actor_count > 1
    ? t('notifs.reacted_group', { count: props.group.actor_count })
    : t('notifs.activity_group', { message: props.group.message, count: props.group.count }));
const showGroupRead = computed(() => !props.group.is_read && (!props.mobile || (props.group.count > 1 && !expanded.value)));
const hasDesktopDelete = computed(() => !props.mobile && props.group.count === 1);
const actionsFor = ref(null);
let start;
function swipe(event, id) {
    if (!start) return;
    const { clientX, clientY } = event.changedTouches[0];
    const dx = clientX - start.clientX;
    if (Math.abs(dx) > Math.max(42, Math.abs(clientY - start.clientY))) actionsFor.value = dx < 0 ? id : null;
    start = null;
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
            <template v-if="mobile">
                <div v-for="item in group.items" :key="item.id" @touchstart.passive="start = $event.touches[0]" @touchend="swipe($event, item.id)"
                    @keydown.esc="actionsFor === item.id && ($event.stopPropagation(), actionsFor = null)">
                    <div class="flex items-center">
                        <div class="min-w-0 flex-1"><slot :item="item" /></div>
                        <button type="button" class="ios-icon-button" :aria-expanded="actionsFor === item.id"
                            :aria-label="t(actionsFor === item.id ? 'notifs.hide_actions' : 'notifs.show_actions')"
                            @click="actionsFor = actionsFor === item.id ? null : item.id">
                            <SvgIcon name="dots-horizontal" classes="size-5" />
                        </button>
                    </div>
                    <div v-if="actionsFor === item.id" class="notification-group-actions">
                        <button v-if="!item.is_read" type="button" :disabled="pending" @click="emit('read', [item.id])">{{ t('notifs.mark_read') }}</button>
                        <button type="button" :disabled="pending" class="notification-delete" @click="emit('delete', item.id)">{{ t('notifs.delete') }}</button>
                    </div>
                </div>
            </template>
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
