<script setup>
import { computed, ref, watch } from 'vue';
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
const forDay = day => {
    const key = `${monthKey.value}-${pad(day)}`;
    return items.value.filter(item => item.starts_on <= key && item.ends_on >= key);
};
const selectedItems = computed(() => forDay(selected.value));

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
            <DsButton variant="secondary" :aria-label="labels.previous_month" @click="move(-1)">←</DsButton>
            <h2>{{ monthFormat.format(month) }}</h2>
            <DsButton variant="secondary" :aria-label="labels.next_month" @click="move(1)">→</DsButton>
        </header>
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
