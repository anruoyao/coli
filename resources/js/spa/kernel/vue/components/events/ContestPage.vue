<script setup>
import { computed, onMounted, onScopeDispose, ref, watch } from 'vue';
import { useRoute } from 'vue-router';
import { DsButton, DsCard, DsEmptyState, DsSkeleton, DsTabs } from '@/kernel/vue/components/design';
import { colibriEventBus } from '@/kernel/events/bus/index.js';
import EventImage from './EventImage.vue';
import EventPageList from './EventPageList.vue';
import ContestSubmission from './ContestSubmission.vue';
import ContestJudge from './ContestJudge.vue';
import { dateTime, eventRequest, labels, useEventPages } from './eventApi';
import './events.css';

const props = defineProps({ slug: { type: String, required: true } });
const route = useRoute();
const scoreFormat = new Intl.NumberFormat(window.BackendEmbeds?.locale || 'en', { maximumFractionDigits: 5 });
const formatScore = score => scoreFormat.format(score);
const path = `contests/${encodeURIComponent(props.slug)}`;
const controller = new AbortController();
const contest = ref(null);
const tab = ref('entries');
const loading = ref(true);
const loadError = ref(false);
const actionError = ref('');
const busyEntry = ref(null);
let refreshing = false;
const entries = useEventPages(`${path}/entries`);
const rankings = useEventPages(`${path}/rankings`);
const tabs = computed(() => {
    const items = [{ value: 'entries', label: labels.entries }, { value: 'ranking', label: labels.ranking }];
    if (contest.value?.is_judge) items.push({ value: 'judge', label: labels.judge });
    return items;
});
const timeline = computed(() => contest.value ? [
    [labels.start, contest.value.starts_at], [labels.deadline, contest.value.entry_deadline], [labels.end, contest.value.ends_at]
] : []);

async function loadContest(background = false) {
    try {
        const previous = contest.value;
        const result = await eventRequest(path, { signal: controller.signal });
        if (previous?.is_judge && !result.data.is_judge && tab.value === 'judge') tab.value = 'entries';
        contest.value = result.data;
        loadError.value = false;
    } catch (exception) {
        if (controller.signal.aborted) return;
        if (!background || exception.response?.status === 404) {
            loadError.value = true;
            contest.value = null;
        }
    } finally {
        loading.value = false;
    }
}

watch(tab, value => {
    const list = value === 'ranking' ? rankings : entries;
    if (value !== 'judge') list.load(list.state.page ? 'refresh' : 'next');
});

async function refresh() {
    if (document.hidden || busyEntry.value || refreshing || !contest.value || contest.value.status === 'completed') return;
    refreshing = true;
    try {
        await loadContest(true);
        if (!contest.value) return;
        if (tab.value === 'entries') await entries.load('refresh');
        if (tab.value === 'ranking') await rankings.load('refresh');
    } finally {
        refreshing = false;
    }
}

function signIn() {
    colibriEventBus.emit('auth-gate:request', { returnTo: route.fullPath });
}

async function vote(entry) {
    if (busyEntry.value) return;
    if (!contest.value.signed_in) return signIn();
    busyEntry.value = entry.id;
    actionError.value = '';
    try {
        const result = await eventRequest(`${path}/entries/${entry.id}/vote`, {
            method: entry.voted ? 'delete' : 'put', signal: controller.signal
        });
        const current = entries.state.items.find(item => item.id === entry.id);
        if (current) Object.assign(current, result.data);
    } catch (exception) {
        if (!controller.signal.aborted) actionError.value = exception.response?.data?.message ?? labels.action_error;
    } finally {
        busyEntry.value = null;
        entries.load('refresh');
    }
}

function retry() {
    loading.value = true;
    loadContest();
    if (!entries.state.page) entries.load();
}

let timer;
const channel = `contests.${props.slug}`;
onMounted(() => {
    retry();
    window.ColibriBRD?.channel(channel).listen('.contest.results.changed', refresh);
    timer = setInterval(refresh, 6000);
});
onScopeDispose(() => {
    controller.abort();
    clearInterval(timer);
    window.ColibriBRD?.leaveChannel(channel);
});
</script>

<template>
    <main class="events-page">
        <DsSkeleton v-if="loading" width="100%" height="210px" variant="rect" />
        <DsEmptyState v-else-if="loadError" :title="labels.load_error" :action-label="labels.retry" @action="retry" />
        <template v-else-if="contest">
            <RouterLink class="events-link" :to="{ name: 'event_show', params: { slug: contest.event.slug } }">{{ contest.event.title }}</RouterLink>
            <EventImage v-if="contest.cover" class="events-detail-image" :src="contest.cover" />
            <p class="events-meta">{{ labels[contest.status] }}</p>
            <h1>{{ contest.title }}</h1>
            <p v-if="contest.brief" class="events-prose">{{ contest.brief }}</p>
            <dl class="events-timeline">
                <div v-for="[label, date] in timeline" :key="label"><dt>{{ label }}</dt><dd>{{ dateTime(date) }}</dd></div>
            </dl>
            <details v-if="contest.rules" class="events-rules">
                <summary>{{ labels.rules }}</summary>
                <p class="events-prose">{{ contest.rules }}</p>
            </details>
            <ContestSubmission v-if="contest.signed_in && (contest.accepts_entries || contest.my_entries.length)"
                :path="path" :contest="contest" @changed="loadContest()" />
            <DsButton v-else-if="!contest.signed_in && (contest.accepts_entries || contest.accepts_votes)" @click="signIn">
                {{ labels.sign_in }}
            </DsButton>
            <DsTabs v-model="tab" class="events-section" :items="tabs" :label="labels.contests">
                <template #default="{ item }">
                    <template v-if="item.value === 'entries'">
                        <p v-if="actionError" class="events-error" role="alert">{{ actionError }}</p>
                        <EventPageList :state="entries.state" :empty="labels.empty_entries" @load="entries.load()">
                            <div class="events-grid">
                                <DsCard v-for="entry in entries.state.items" :key="entry.id" as="article">
                                    <RouterLink :to="{ name: 'publication_index', params: { hash_id: entry.post_hash } }">
                                        <EventImage :src="entry.cover" />
                                        <div class="events-card-copy">
                                            <h3>{{ entry.title }}</h3>
                                            <p class="events-meta">{{ entry.author }}</p>
                                        </div>
                                    </RouterLink>
                                    <div class="events-card-actions">
                                        <span class="events-meta">{{ labels.votes }} {{ entry.public_votes }}</span>
                                        <DsButton v-if="contest.accepts_votes" variant="secondary" size="sm"
                                            :aria-pressed="entry.voted" :loading="busyEntry === entry.id" :disabled="busyEntry !== null" @click="vote(entry)">
                                            {{ entry.voted ? labels.unvote : labels.vote }}
                                        </DsButton>
                                    </div>
                                </DsCard>
                            </div>
                        </EventPageList>
                    </template>
                    <template v-else-if="item.value === 'ranking'">
                        <p class="events-meta">{{ contest.status === 'completed' ? labels.locked : labels.live }} · {{ labels.judge_weight }} {{ contest.judge_weight }}%</p>
                        <EventPageList :state="rankings.state" :empty="labels.empty_entries" @load="rankings.load()">
                            <div class="events-table-wrap">
                                <table class="events-ranking">
                                    <thead><tr>
                                        <th scope="col">{{ labels.rank }}</th><th scope="col">{{ labels.title }}</th>
                                        <th scope="col">{{ labels.judge_score }}</th><th scope="col">{{ labels.votes }}</th><th scope="col">{{ labels.combined }}</th>
                                    </tr></thead>
                                    <tbody><tr v-for="row in rankings.state.items" :key="row.id">
                                        <td>{{ row.rank }}</td><th scope="row">{{ row.title }}</th><td>{{ formatScore(row.judge_score) }}</td>
                                        <td>{{ row.public_votes }}</td><td>{{ formatScore(row.combined_score) }}</td>
                                    </tr></tbody>
                                </table>
                            </div>
                        </EventPageList>
                    </template>
                    <ContestJudge v-else-if="tab === 'judge'" :path="path" :open="contest.accepts_scores" @saved="rankings.load('refresh')" />
                </template>
            </DsTabs>
        </template>
    </main>
</template>
