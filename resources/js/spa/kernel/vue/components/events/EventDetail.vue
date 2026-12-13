<script setup>
import { watch, ref } from 'vue';
import { useRoute } from 'vue-router';
import { GlassButton } from '@thegw/liquidglass-vue';
import { DsCard, DsEmptyState, DsSkeleton } from '@/kernel/vue/components/design';
import EventImage from './EventImage.vue';
import EventPageList from './EventPageList.vue';
import { dateTime, eventRequest, labels } from './eventApi';
import './events.css';

const route = useRoute();
const event = ref(null);
const state = ref({ items: [], page: 0, more: false, loading: false, error: false });
let request;

async function load() {
    const list = state.value;
    if (list.loading) return;
    request = new AbortController();
    const signal = request.signal;
    list.loading = true;
    list.error = false;
    try {
        const result = await eventRequest(`events/${encodeURIComponent(route.params.slug)}`, { params: { page: list.page + 1 }, signal });
        event.value = result.data;
        list.items.push(...result.data.contests);
        list.page += 1;
        list.more = result.more;
    } catch (exception) {
        if (!signal.aborted) list.error = true;
    } finally {
        list.loading = false;
    }
}

watch(() => route.params.slug, (slug, _, onCleanup) => {
    event.value = null;
    state.value = { items: [], page: 0, more: false, loading: false, error: false };
    if (slug) load();
    onCleanup(() => request?.abort());
}, { immediate: true });
</script>

<template>
    <main class="events-page">
        <RouterLink class="events-link" :to="{ name: 'events_index' }">{{ labels.heading }}</RouterLink>
        <DsSkeleton v-if="!event && state.loading" width="100%" height="210px" variant="rect" />
        <DsEmptyState v-else-if="!event && state.error" :title="labels.load_error" :action-label="labels.retry" @action="load" />
        <template v-else-if="event">
            <EventImage v-if="event.cover" class="events-detail-image" :src="event.cover" />
            <h1>{{ event.title }}</h1>
            <p class="events-meta">{{ labels[event.type] }}<template v-if="event.location"> · {{ event.location }}</template></p>
            <dl class="events-timeline">
                <div><dt>{{ labels.start }}</dt><dd>{{ dateTime(event.starts_at) }}</dd></div>
                <div><dt>{{ labels.end }}</dt><dd>{{ dateTime(event.ends_at) }}</dd></div>
            </dl>
            <p v-if="event.description" class="events-prose">{{ event.description }}</p>
            <GlassButton v-if="event.registration_url" class="events-primary" :pull="false" :swell="false">
                <template #render="{ props, children }">
                    <a v-bind="props" :href="event.registration_url" target="_blank" rel="noopener noreferrer"><component :is="children" /></a>
                </template>
                {{ labels.register }}
            </GlassButton>
            <section class="events-section">
                <h2>{{ labels.contests }}</h2>
                <EventPageList :state="state" :empty="labels.empty_contests" @load="load">
                    <div class="events-grid">
                        <DsCard v-for="contest in state.items" :key="contest.slug" as="article">
                            <RouterLink :to="{ name: 'contest_show', params: { slug: contest.slug } }">
                                <EventImage :src="contest.cover ?? event.cover" />
                                <div class="events-card-copy">
                                    <p class="events-meta">{{ labels[contest.status] }}</p>
                                    <h3>{{ contest.title }}</h3>
                                    <time class="events-meta" :datetime="contest.starts_at">{{ dateTime(contest.starts_at) }}</time>
                                </div>
                            </RouterLink>
                        </DsCard>
                    </div>
                </EventPageList>
            </section>
        </template>
    </main>
</template>
