<script setup>
import { computed, ref } from 'vue';
import { GlassButton } from '@thegw/liquidglass-vue';
import { DsButton, DsInput, DsSelect } from '@/kernel/vue/components/design';
import EventPageList from './EventPageList.vue';
import { eventRequest, labels, useEventPages } from './eventApi';

const props = defineProps({ path: { type: String, required: true }, contest: { type: Object, required: true } });
const emit = defineEmits(['changed']);
const posts = useEventPages(`${props.path}/eligible-posts`);
const show = ref(false);
const title = ref('');
const postId = ref('');
const busy = ref(false);
const error = ref('');
const options = computed(() => posts.state.items.map(post => ({ value: post.id, label: post.label || `${labels.post} · ${post.hash}` })));

function toggle() {
    show.value = !show.value;
    if (show.value && posts.state.page === 0) posts.load();
}

async function update(entry = null) {
    if (busy.value) return;
    busy.value = true;
    error.value = '';
    try {
        if (entry) {
            await eventRequest(`${props.path}/entries/${entry.id}`, { method: 'delete' });
        } else {
            await eventRequest(`${props.path}/entries`, { method: 'post', data: { post_id: postId.value, title: title.value } });
            show.value = false;
            title.value = '';
            postId.value = '';
        }
        if (posts.state.page) posts.load('refresh');
        emit('changed');
    } catch (exception) {
        error.value = exception.response?.data?.message ?? labels.action_error;
    } finally {
        busy.value = false;
    }
}

function withdraw(entry) {
    if (window.confirm(labels.withdraw_confirm)) update(entry);
}
</script>

<template>
    <section class="events-section">
        <div class="events-calendar-header">
            <h2>{{ labels.own_entries }} <small class="events-meta">{{ contest.my_entries.length }}/{{ contest.max_entries_per_user }}</small></h2>
            <DsButton v-if="show" variant="secondary" :disabled="busy" aria-expanded="true" @click="toggle">{{ $t('labels.cancel') }}</DsButton>
            <GlassButton v-else-if="contest.accepts_entries && contest.my_entries.length < contest.max_entries_per_user"
                class="events-primary" :swell="false" :pull="false" :disabled="busy" aria-expanded="false" @click="toggle">
                {{ labels.submit }}
            </GlassButton>
        </div>
        <ul v-if="contest.my_entries.length" class="events-rows">
            <li v-for="entry in contest.my_entries" :key="entry.id">
                <span><strong>{{ entry.title }}</strong> · <span class="events-meta">{{ labels[entry.status] }}</span></span>
                <DsButton v-if="contest.accepts_entries && entry.status !== 'disqualified'" size="sm" variant="ghost" :disabled="busy" @click="withdraw(entry)">
                    {{ labels.withdraw }}
                </DsButton>
            </li>
        </ul>
        <p v-if="error" class="events-error" role="alert">{{ error }}</p>
        <form v-if="show && contest.accepts_entries" class="events-form" @submit.prevent="update()">
            <EventPageList :state="posts.state" :empty="labels.empty_posts" @load="posts.load()">
                <DsSelect v-model="postId" :label="labels.post" :placeholder="labels.choose_post" :options="options" required />
            </EventPageList>
            <template v-if="options.length">
                <DsInput v-model="title" :label="labels.title" maxlength="255" required />
                <GlassButton type="submit" class="events-primary" :pull="false" :swell="false" :disabled="busy" :aria-busy="busy">{{ labels.submit }}</GlassButton>
            </template>
        </form>
    </section>
</template>
