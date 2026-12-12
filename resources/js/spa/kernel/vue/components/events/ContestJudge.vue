<script setup>
import { onMounted, reactive } from 'vue';
import { DsButton, DsCard, DsInput, DsTextarea } from '@/kernel/vue/components/design';
import EventPageList from './EventPageList.vue';
import { eventRequest, labels, useEventPages } from './eventApi';

const props = defineProps({ path: { type: String, required: true }, open: Boolean });
const emit = defineEmits(['saved']);
const entries = useEventPages(`${props.path}/judge`);
const forms = reactive({});

async function load() {
    await entries.load();
    for (const entry of entries.state.items) {
        forms[entry.id] ??= { score: entry.rating?.score ?? '', comment: entry.rating?.comment ?? '', busy: false, error: '', saved: false };
    }
}
onMounted(load);

async function save(entry) {
    const form = forms[entry.id];
    form.busy = true;
    form.error = '';
    form.saved = false;
    try {
        await eventRequest(`${props.path}/judge/${entry.id}`, { method: 'put', data: { score: form.score, comment: form.comment } });
        form.saved = true;
        emit('saved');
    } catch (exception) {
        form.error = exception.response?.data?.message ?? labels.action_error;
    } finally {
        form.busy = false;
    }
}
</script>

<template>
    <p v-if="!open" class="events-meta">{{ labels.scores_closed }}</p>
    <EventPageList :state="entries.state" :empty="labels.empty_entries" @load="load">
        <div class="events-judge-list">
            <DsCard v-for="entry in entries.state.items" :key="entry.id" as="article" class="events-card-copy">
                <RouterLink class="events-link" :to="{ name: 'publication_index', params: { hash_id: entry.post_hash } }">{{ entry.title }}</RouterLink>
                <form v-if="forms[entry.id]" class="events-form" @submit.prevent="save(entry)">
                    <DsInput v-model="forms[entry.id].score" :label="labels.score" type="number" min="0" max="10" step="0.01" :disabled="!open" required />
                    <DsTextarea v-model="forms[entry.id].comment" :label="labels.comment" :rows="2" maxlength="2000" :disabled="!open" />
                    <p v-if="forms[entry.id].error" class="events-error" role="alert">{{ forms[entry.id].error }}</p>
                    <p v-if="forms[entry.id].saved" class="events-meta" role="status">{{ labels.saved_score }}</p>
                    <DsButton v-if="open" type="submit" :loading="forms[entry.id].busy">{{ labels.save }}</DsButton>
                </form>
            </DsCard>
        </div>
    </EventPageList>
</template>
