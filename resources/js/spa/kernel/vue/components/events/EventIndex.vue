<script setup>
import { ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { DsCard, DsTabs } from '@/kernel/vue/components/design';
import EventCalendar from './EventCalendar.vue';
import EventImage from './EventImage.vue';
import EventPageList from './EventPageList.vue';
import { dateTime, labels, useEventPages } from './eventApi';
import './events.css';

const route = useRoute();
const router = useRouter();
const view = ref(route.query.view === 'calendar' ? 'calendar' : 'list');
const tabs = [{ value: 'list', label: labels.list }, { value: 'calendar', label: labels.calendar }];
const events = useEventPages('events');
watch(() => route.query.view, value => { view.value = value === 'calendar' ? 'calendar' : 'list'; });
watch(view, value => {
    router.replace({ query: value === 'calendar' ? { view: 'calendar' } : {} });
    if (value === 'list' && !events.state.page) events.load();
}, { immediate: true });
</script>

<template>
    <main class="events-page">
        <h1>{{ labels.heading }}</h1>
        <DsTabs v-model="view" :items="tabs" :label="labels.heading">
            <template #default="{ item }">
                <EventPageList v-if="item.value === 'list'" :state="events.state" :empty="labels.empty_events" @load="events.load()">
                    <div class="events-grid">
                        <DsCard v-for="event in events.state.items" :key="event.slug" as="article">
                            <RouterLink :to="{ name: 'event_show', params: { slug: event.slug } }">
                                <EventImage :src="event.cover" />
                                <div class="events-card-copy">
                                    <p class="events-meta">
                                        <span v-if="event.is_featured" class="events-featured">{{ labels.featured }} · </span>{{ labels[event.type] }}
                                    </p>
                                    <h2>{{ event.title }}</h2>
                                    <time class="events-meta" :datetime="event.starts_at">{{ dateTime(event.starts_at) }}</time>
                                    <p v-if="event.location" class="events-meta">{{ event.location }}</p>
                                </div>
                            </RouterLink>
                        </DsCard>
                    </div>
                </EventPageList>
                <EventCalendar v-else-if="view === 'calendar'" />
            </template>
        </DsTabs>
    </main>
</template>
