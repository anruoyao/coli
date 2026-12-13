<script setup>
import { computed, nextTick, onBeforeUnmount, ref, watch } from 'vue';
import { GlassDateReel } from '@glass/glass-date-reel.tsx';
import { mountGlassIsland } from '@/kernel/services/liquid-glass/islands.js';
import { DsButton, DsEmptyState, DsSkeleton } from '@/kernel/vue/components/design';
import { eventRequest, labels, timeZone } from './eventApi';

const locale = window.BackendEmbeds?.locale || 'en';
const monthFormat = new Intl.DateTimeFormat(locale, { year: 'numeric', month: 'long' });
const dayFormat = new Intl.DateTimeFormat(locale, { dateStyle: 'full' });
const weekdayFormat = new Intl.DateTimeFormat(locale, { weekday: 'short' });
const localDate = new Intl.DateTimeFormat('en', { timeZone, year: 'numeric', month: 'numeric', day: 'numeric' });
const current = Object.fromEntries(localDate.formatToParts(new Date()).map(part => [part.type, Number(part.value)]));
const month = ref(new Date(current.year, current.month - 1, 1));
const selected = ref(current.day);
const items = ref([]);
const loading = ref(false);
const error = ref(false);
const pad = number => String(number).padStart(2, '0');
const monthKey = computed(() => `${month.value.getFullYear()}-${pad(month.value.getMonth() + 1)}`);
const weekdays = Array.from({ length: 7 }, (_, index) => weekdayFormat.format(new Date(2024, 0, index + 1)));
const blanks = computed(() => (month.value.getDay() + 6) % 7);
const days = computed(() => new Date(month.value.getFullYear(), month.value.getMonth() + 1, 0).getDate());
const selectedDate = computed(() => new Date(month.value.getFullYear(), month.value.getMonth(), selected.value));
const reelOpen = ref(false);
const reelToggle = ref(null);
const reelHost = ref(null);
let reelIsland;
const dateKey = computed({
    get: () => `${monthKey.value}-${pad(selected.value)}`,
    set(value) {
        if (!value) return;
        const [year, monthNumber, day] = value.split('-').map(Number);
        month.value = new Date(year, monthNumber - 1, 1);
        selected.value = day;
    },
});
const forDay = day => {
    const key = `${monthKey.value}-${pad(day)}`;
    return items.value.filter(item => item.starts_on <= key && item.ends_on >= key);
};
const selectedItems = computed(() => forDay(selected.value));

function closeReel() {
    reelOpen.value = false;
    reelIsland?.unmount();
    reelIsland = null;
    nextTick(() => reelToggle.value?.focus({ preventScroll: true }));
}

watch([reelOpen, dateKey], ([visible]) => {
    if (!visible) {
        reelIsland?.unmount();
        reelIsland = null;
        return;
    }
    const config = {
        value: dateKey.value,
        mode: 'date',
        locale,
        min: '2000-01-01',
        max: '2099-12-31',
        intro: false,
        'aria-label': labels.calendar,
        className: 'ios-events-date-reel',
        onValueChange: value => { dateKey.value = value; },
    };
    if (reelIsland) reelIsland.update(config);
    else reelIsland = mountGlassIsland(reelHost.value, GlassDateReel, config);
}, { flush: 'post' });

onBeforeUnmount(() => reelIsland?.unmount());

function move(offset) {
    selected.value = 1;
    month.value = new Date(month.value.getFullYear(), month.value.getMonth() + offset, 1);
}

const retry = ref(0);
watch([monthKey, retry], async ([value], _, onCleanup) => {
    const request = new AbortController();
    onCleanup(() => request.abort());
    loading.value = true;
    error.value = false;
    items.value = [];
    try {
        items.value = (await eventRequest('events/calendar', { params: { month: value }, signal: request.signal })).data;
    } catch (exception) {
        if (!request.signal.aborted) error.value = true;
    } finally {
        if (!request.signal.aborted) loading.value = false;
    }
}, { immediate: true });
</script>

<template>
    <section class="events-calendar" :aria-label="labels.calendar">
        <header class="events-calendar-header">
            <DsButton variant="secondary" :aria-label="labels.previous_month" :disabled="monthKey === '2000-01'" @click="move(-1)">←</DsButton>
            <h2>
                <button v-glass="{ material: 'tinted', pull: false }" ref="reelToggle" type="button" class="events-month" :aria-expanded="reelOpen" @click="reelOpen = !reelOpen">
                    <span>{{ monthFormat.format(month) }}</span>
                    <SvgIcon :name="reelOpen ? 'chevron-up' : 'chevron-down'" classes="size-4" aria-hidden="true" />
                </button>
            </h2>
            <DsButton variant="secondary" :aria-label="labels.next_month" :disabled="monthKey === '2099-12'" @click="move(1)">→</DsButton>
        </header>
        <div v-if="reelOpen" ref="reelHost" class="events-reel" @keydown.esc.stop="closeReel">
        </div>
        <div class="events-calendar-grid">
            <span v-for="weekday in weekdays" :key="weekday" class="events-meta">{{ weekday }}</span>
            <span v-for="blank in blanks" :key="`blank-${blank}`" aria-hidden="true" />
            <button v-for="day in days" :key="day" type="button" :aria-pressed="selected === day"
                :class="{ 'events-has-date': forDay(day).length }" @click="selected = day">{{ day }}</button>
        </div>
        <h3>{{ dayFormat.format(selectedDate) }}</h3>
        <DsSkeleton v-if="loading" width="100%" height="48px" variant="rect" />
        <DsEmptyState v-else-if="error" :title="labels.load_error" :action-label="labels.retry" @action="retry += 1" />
        <DsEmptyState v-else-if="!selectedItems.length" :title="labels.empty_day" />
        <ul v-else class="events-rows">
            <li v-for="item in selectedItems" :key="`${item.kind}-${item.slug}`">
                <RouterLink :to="{ name: item.kind === 'event' ? 'event_show' : 'contest_show', params: { slug: item.slug } }">{{ item.title }}</RouterLink>
                <span v-if="item.entry_deadline === `${monthKey}-${pad(selected)}`" class="events-meta">{{ labels.deadline }}</span>
            </li>
        </ul>
    </section>
</template>
