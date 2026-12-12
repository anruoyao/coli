<template>
    <div class="night-page mx-auto max-w-5xl px-4 py-5">
        <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="night-eyebrow">Creator studio</p>
                <h1 class="text-title-3 text-lab-pr2">Content calendar</h1>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" class="border border-bord-pr rounded-lg px-3 py-2 text-par-s" @click="moveMonth(-1)">‹</button>
                <span class="min-w-28 text-center text-par-m text-lab-pr2">{{ monthLabel }}</span>
                <button type="button" class="border border-bord-pr rounded-lg px-3 py-2 text-par-s" @click="moveMonth(1)">›</button>
                <button type="button" class="border border-bord-pr rounded-lg px-3 py-2 text-par-s" @click="view = view === 'month' ? 'list' : 'month'">
                    {{ view === 'month' ? 'List' : 'Month' }}
                </button>
            </div>
        </div>

        <div v-if="state.error" class="night-feedback night-feedback--error">Unable to load calendar.</div>
        <div v-else-if="state.loading" class="py-12 text-center text-lab-sc">Loading…</div>
        <div v-else-if="view === 'month'" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
            <section v-for="day in days" :key="day.date" class="min-h-32 rounded-xl border border-bord-pr p-3">
                <h2 class="mb-2 text-par-m font-semibold text-lab-pr2">{{ day.label }}</h2>
                <CalendarItem v-for="item in day.items" :key="item.id" :item="item" @edit="editItem" @cancel="cancelItem" @publish="publishItem" />
                <p v-if="!day.items.length" class="text-par-s text-lab-sc">No content</p>
            </section>
        </div>
        <div v-else class="space-y-2">
            <CalendarItem v-for="item in items" :key="item.id" :item="item" @edit="editItem" @cancel="cancelItem" @publish="publishItem" />
            <p v-if="!items.length" class="py-12 text-center text-lab-sc">No content this month.</p>
        </div>
    </div>
</template>

<script>
import { computed, defineComponent, h, onMounted, reactive, ref } from 'vue';
import { colibriAPI } from '@/kernel/services/api-client/native/index.js';

const CalendarItem = defineComponent({
    props: { item: { type: Object, required: true } },
    emits: ['edit', 'cancel', 'publish'],
    setup(props, { emit }) {
        return () => h('article', { class: 'mb-2 rounded-lg bg-fill-tr p-3 last:mb-0' }, [
            h('div', { class: 'flex items-start justify-between gap-2' }, [
                h('span', { class: 'text-cap-s uppercase text-brand-900' }, props.item.kind),
                h('time', { class: 'text-cap-s text-lab-sc' }, props.item.scheduled_at || props.item.published_at || '')
            ]),
            h('p', { class: 'mt-1 line-clamp-3 text-par-s text-lab-pr2' }, props.item.content || 'Untitled draft'),
            h('div', { class: 'mt-2 flex flex-wrap gap-2' }, [
                props.item.can_edit ? h('button', { class: 'text-cap-s text-brand-900', onClick: () => emit('edit', props.item) }, 'Edit') : null,
                props.item.can_cancel ? h('button', { class: 'text-cap-s text-red-900', onClick: () => emit('cancel', props.item) }, 'Cancel') : null,
                props.item.can_publish ? h('button', { class: 'text-cap-s text-green-900', onClick: () => emit('publish', props.item) }, 'Publish now') : null
            ])
        ]);
    }
});

export default defineComponent({
    components: { CalendarItem },
    setup() {
        const currentMonth = ref(new Date());
        const view = ref('month');
        const items = ref([]);
        const state = reactive({ loading: true, error: false });

        const monthParam = () => `${currentMonth.value.getFullYear()}-${String(currentMonth.value.getMonth() + 1).padStart(2, '0')}`;
        const monthLabel = computed(() => currentMonth.value.toLocaleDateString(undefined, { month: 'long', year: 'numeric' }));
        const days = computed(() => {
            const grouped = new Map();
            items.value.forEach((item) => {
                if (! grouped.has(item.date)) grouped.set(item.date, []);
                grouped.get(item.date).push(item);
            });
            return [...grouped.entries()].map(([date, dayItems]) => ({
                date,
                label: new Date(`${date}T12:00:00`).toLocaleDateString(undefined, { weekday: 'short', month: 'short', day: 'numeric' }),
                items: dayItems
            }));
        });

        const fetchCalendar = async () => {
            state.loading = true;
            state.error = false;
            try {
                const response = await colibriAPI().contentTools().params({ month: monthParam() }).getFrom('creator/calendar');
                items.value = response.data.data || [];
            } catch {
                state.error = true;
            } finally {
                state.loading = false;
            }
        };

        const moveMonth = (offset) => {
            const next = new Date(currentMonth.value);
            next.setMonth(next.getMonth() + offset);
            currentMonth.value = next;
            fetchCalendar();
        };

        const editItem = async (item) => {
            const content = window.prompt('Edit content', item.content || '');
            if (content === null) return;
            if (item.draft_key) {
                await colibriAPI().contentTools().with({ payload: { content } }).putTo(`post/drafts/${encodeURIComponent(item.draft_key)}`);
            } else {
                await colibriAPI().postEditor().with({ content }).patchTo(item.id);
            }
            fetchCalendar();
        };

        const cancelItem = async (item) => {
            await colibriAPI().contentTools().sendTo(`creator/posts/${item.id}/cancel-schedule`);
            fetchCalendar();
        };

        const publishItem = async (item) => {
            await colibriAPI().contentTools().sendTo(`creator/posts/${item.id}/publish-now`);
            fetchCalendar();
        };

        onMounted(fetchCalendar);

        return { currentMonth, view, items, days, monthLabel, state, moveMonth, editItem, cancelItem, publishItem };
    }
});
</script>
