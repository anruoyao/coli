<script setup>
import { computed, onMounted, onUnmounted, ref, useId } from 'vue';
import { useI18n } from 'vue-i18n';
import DsModalCloseButton from '../design/DsModalCloseButton.vue';
import SolidTabs from '../design/SolidTabs.vue';
import { colibriEventBus } from '@/kernel/events/bus/index.js';
import NotificationGroup from './NotificationGroup.vue';
import '../../../../../../css/design/account-notifications.css';

const props = defineProps({ store: { type: Object, required: true }, mobile: Boolean, standalone: Boolean });
const emit = defineEmits(['close']);
const { t } = useI18n();
const headingId = useId();
const tab = ref('all');
const tabOptions = computed(() => [
    { value: 'all', label: t('labels.all') },
    { value: 'mentions', label: t('notifs.mentions') },
    { value: 'following', label: t('notifs.following') },
    { value: 'system', label: t('notifs.system') },
]);
const loading = ref(true);
const failed = ref(false);
const actionFailed = ref(false);
const working = ref(false);
const list = ref(null);
const dates = ['today', 'yesterday', 'this_week', 'this_month'];
let request = 0;
let loadedSource = null;
let refreshRequested = false;

const sections = computed(() => {
    const groups = props.store.notifications.filter((group) => {
        if (tab.value === 'following') return group.type.startsWith('user.follow') || group.type === 'collection.followed';
        if (tab.value === 'system') return group.type.startsWith('important.') || group.type === 'marketing.platform' || group.actor?.type === 'system';
        return true;
    });
    const buckets = Object.fromEntries([...dates, 'earlier'].map(date => [date, []]));
    for (const group of groups) {
        const bucket = dates.find(date => group.date[`is_${date}`]) || 'earlier';
        buckets[bucket].push(group);
    }
    return Object.entries(buckets).filter(([, groups]) => groups.length);
});

async function load() {
    const current = ++request;
    const source = tab.value === 'mentions' ? 'mentions' : 'all';
    loading.value = true;
    failed.value = false;
    const ok = await props.store.fetchNotifications(source);
    if (current !== request) return;
    failed.value = !ok;
    loadedSource = ok ? source : null;
    loading.value = false;
}

function select(value) {
    if (!value || tab.value === value) return;
    tab.value = value;
    list.value?.scrollTo({ top: 0 });
    const source = value === 'mentions' ? 'mentions' : 'all';
    if (loadedSource !== source || loading.value) refresh();
}

function refresh() {
    if (working.value) refreshRequested = true;
    else load();
}

async function act(callback) {
    if (working.value) return;
    working.value = true;
    actionFailed.value = false;
    try {
        actionFailed.value = !await callback();
    } finally {
        working.value = false;
        if (refreshRequested) {
            refreshRequested = false;
            load();
        }
    }
}

onMounted(() => {
    colibriEventBus.on('notifications:received', refresh);
    props.store.fetchUnreadCount();
    load();
});
onUnmounted(() => colibriEventBus.off('notifications:received', refresh));
</script>

<template>
    <section class="notification-center-v2" :aria-labelledby="headingId">
        <header class="notification-header">
            <div class="notification-heading">
                <h1 :id="headingId">{{ t('notifs.notifications_title') }}</h1>
                <span v-if="store.unreadCount.raw" class="ios-badge ios-badge--accent notification-count">
                    {{ t('notifs.unread_count', { count: store.unreadCount.formatted }) }}
                </span>
                <DsModalCloseButton v-if="!mobile && !standalone" :label="t('pages.close')" muted @click="emit('close')" />
                <button v-else type="button" class="notification-icon-button" :aria-label="t(standalone ? 'pages.back' : 'pages.close')" @click="emit('close')">
                    <SvgIcon :name="standalone ? 'arrow-left' : 'x'" classes="size-5" aria-hidden="true" />
                </button>
            </div>
            <div v-if="store.unreadCount.raw || !standalone" class="notification-toolbar">
                <button v-if="store.unreadCount.raw" type="button" :disabled="working || loading" @click="act(() => store.markRead())">
                    {{ t('notifs.mark_all_read') }}
                </button>
                <RouterLink v-if="!standalone" :to="{ name: 'notifications_index' }" @click="emit('close')">{{ t('notifs.open_center') }}</RouterLink>
            </div>
            <SolidTabs class="ios-tabs notification-tabs" :label="t('notifs.notifications_title')" :model-value="tab" :options="tabOptions"
                @update:model-value="select" />
        </header>
        <div ref="list" class="notification-list" :aria-busy="loading">
            <p v-if="actionFailed" class="notification-action-error" role="alert">{{ t('pages.error') }}</p>
            <div v-if="loading" class="notification-skeletons" role="status" :aria-label="t('labels.loading')">
                <div v-for="index in 4" :key="index" class="notification-skeleton" aria-hidden="true">
                    <span></span><span></span><span></span>
                </div>
            </div>
            <div v-else-if="failed" class="notification-empty-state">
                <p role="alert">{{ t('pages.error') }}</p>
                <button type="button" @click="load">{{ t('pages.retry') }}</button>
            </div>
            <div v-else-if="!sections.length" class="notification-empty-state" role="status">
                <SvgIcon name="bell-01" classes="size-8" aria-hidden="true" />
                <p>{{ t('notifs.no_notifications') }}</p>
            </div>
            <section v-for="[date, groups] in loading || failed ? [] : sections" :key="date" class="notification-date-section">
                <h2>{{ t(`notifs.date_sections.${date}`) }}</h2>
                <NotificationGroup v-for="group in groups" :key="group.id" :group="group" :mobile="mobile" :pending="working"
                    @read="ids => act(() => store.markRead(ids))" @delete="id => act(() => store.deleteNotification(id))">
                    <template #default="{ item }"><slot :item="item" /></template>
                </NotificationGroup>
            </section>
        </div>
        <slot name="footer" />
    </section>
</template>
