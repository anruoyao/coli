<template>
    <section class="space-y-3 border-t border-bord-pr pt-4" aria-labelledby="collection-selector-title">
        <div class="flex items-start justify-between gap-3">
            <div>
                <h2 id="collection-selector-title" class="text-par-m font-semibold text-lab-pr2">{{ $t('collection.add_to_collection') }}</h2>
                <p class="mt-1 text-cap-s text-lab-sc">{{ $t('collection.selector_help') }}</p>
            </div>
            <span class="shrink-0 text-cap-s tabular-nums text-lab-sc" aria-live="polite">{{ selectedIds.length }}/10</span>
        </div>

        <div class="flex gap-2">
            <input
                v-model="state.search"
                :disabled="disabled"
                @keydown.enter.prevent
                type="search"
                class="min-h-11 min-w-0 flex-1 rounded-lg border border-bord-pr bg-fill-qt px-3 text-par-s text-lab-pr outline-none focus:border-brand-900"
                v-bind:placeholder="$t('collection.search_placeholder')"
                v-bind:aria-label="$t('collection.search_placeholder')"
            >
            <button type="button" :disabled="disabled || state.isSaving || selectedIds.length >= 10" :aria-expanded="state.isCreating"
                class="min-h-11 shrink-0 rounded-lg border border-brand-900 px-3 text-par-s font-semibold text-brand-900 disabled:opacity-50" @click="state.isCreating = !state.isCreating">
                <span class="inline-flex items-center gap-1.5"><SvgIcon name="plus" classes="size-4"></SvgIcon>{{ $t('collection.new_collection') }}</span>
            </button>
        </div>

        <div v-if="state.isCreating" class="space-y-2 rounded-lg border border-bord-pr bg-bg-pr p-3">
            <input
                v-model="state.title"
                :disabled="disabled || state.isSaving"
                :aria-label="$t('collection.new_title_placeholder')"
                type="text"
                maxlength="255"
                class="min-h-11 w-full rounded-lg border border-bord-pr bg-fill-qt px-3 text-par-s text-lab-pr outline-none focus:border-brand-900"
                v-bind:placeholder="$t('collection.new_title_placeholder')"
                @keydown.enter.prevent="createCollection"
            >
            <div class="flex flex-wrap gap-2">
                <button type="button" class="min-h-11 rounded-lg bg-brand-900 px-4 text-par-s font-semibold text-white disabled:opacity-60" :disabled="disabled || state.isSaving || selectedIds.length >= 10 || !state.title.trim()" @click="createCollection">
                    {{ $t('collection.create_and_add') }}
                </button>
                <button type="button" class="min-h-11 rounded-lg border border-bord-pr px-4 text-par-s font-semibold text-lab-pr" v-on:click="state.isCreating = false">
                    {{ $t('collection.cancel') }}
                </button>
            </div>
        </div>

        <div v-if="state.isLoading" class="space-y-2" aria-busy="true">
            <div v-for="item in 3" v-bind:key="item" class="h-14 animate-pulse rounded-lg bg-fill-qt"></div>
        </div>
        <div v-else-if="state.error" class="rounded-lg border border-bord-pr p-4">
            <p class="text-par-s text-lab-sc">{{ $t('collection.load_failed') }}</p>
            <button type="button" class="mt-2 min-h-11 text-par-s font-semibold text-brand-900" v-on:click="loadCollections">{{ $t('collection.retry') }}</button>
        </div>
        <div v-else-if="! filteredCollections.length" class="rounded-lg border border-dashed border-bord-pr p-4 text-center text-par-s text-lab-sc">
            {{ state.search ? $t('collection.no_search_results') : $t('collection.no_collections') }}
        </div>
        <div v-else class="space-y-2">
            <SolidSelect v-model="choice" :disabled="disabled || state.isSaving || selectedIds.length >= 10" :label="$t('collection.add_to_collection')"
                :placeholder="$t('collection.add_to_collection')" :options="options" />
        </div>
        <div v-if="selectedIds.length" class="space-y-2">
            <button
                v-for="item in state.collections.filter(item => isSelected(item.id))"
                :disabled="disabled || state.isSaving"
                v-bind:key="item.id"
                type="button"
                class="flex min-h-14 w-full items-center gap-3 rounded-lg border px-3 text-left transition-colors focus-visible:outline-2 focus-visible:outline-brand-900"
                v-bind:class="isSelected(item.id) ? 'border-brand-900 bg-fill-qt' : 'border-bord-pr bg-bg-pr hover:border-brand-900'"
                v-bind:aria-pressed="isSelected(item.id)"
                v-on:click="toggle(item.id)"
            >
                <span class="flex size-9 shrink-0 items-center justify-center overflow-hidden rounded-md bg-fill-qt text-brand-900">
                    <img v-if="item.cover?.thumbnail_url || item.cover?.source_url" v-bind:src="item.cover.thumbnail_url || item.cover.source_url" loading="lazy" class="size-full object-cover" alt="" width="36" height="36" decoding="async">
                    <SvgIcon v-else name="folder-code" classes="size-4"></SvgIcon>
                </span>
                <span class="min-w-0 flex-1">
                    <span class="block truncate text-par-s font-medium text-lab-pr2">{{ item.title }}</span>
                    <span class="block text-cap-s text-lab-sc">{{ item.posts_count || 0 }} {{ $t('collection.posts') }}</span>
                </span>
                <span class="flex size-6 shrink-0 items-center justify-center rounded-full border" v-bind:class="isSelected(item.id) ? 'border-brand-900 bg-brand-900 text-white' : 'border-bord-pr text-transparent'" aria-hidden="true">
                    <SvgIcon name="check" classes="size-4"></SvgIcon>
                </span>
            </button>
        </div>
        <p v-if="state.message" class="text-par-s text-red-900" role="alert">{{ state.message }}</p>
    </section>
</template>

<script>
    import SolidSelect from "@/kernel/vue/components/design/SolidSelect.vue";
    import { computed, defineComponent, onMounted, reactive, watch } from 'vue';
    import { useCollectionsApi } from '@/kernel/vue/composables/collections/index.js';

    export default defineComponent({
        components: { SolidSelect },
        emits: ['update:modelValue'],
        props: {
            modelValue: {
                type: Array,
                default: () => []
            },
            storageKey: {
                type: String,
                default: 'mariawk:post-editor:collections'
            },
            disabled: Boolean
        },
        setup: function(props, context) {
            const api = useCollectionsApi();
            const state = reactive({
                collections: [],
                search: '',
                title: '',
                isLoading: false,
                isSaving: false,
                isCreating: false,
                error: false,
                message: ''
            });
            const selectedIds = computed(() => props.modelValue.map((id) => Number(id)).filter(Boolean));
            const filteredCollections = computed(() => {
                const search = state.search.trim().toLowerCase();
                return state.collections.filter((item) => ! search || item.title.toLowerCase().includes(search));
            });

            const persist = function(ids) {
                try {
                    localStorage.setItem(props.storageKey, JSON.stringify(ids));
                } catch (error) {
                    // Storage can be unavailable in private browsing contexts.
                }
            };

            const loadRemembered = function() {
                try {
                    const remembered = JSON.parse(localStorage.getItem(props.storageKey) || '[]');
                    if (! props.modelValue.length && Array.isArray(remembered)) {
                        context.emit('update:modelValue', remembered.map(Number).filter(Boolean).slice(0, 10));
                    }
                } catch (error) {
                    // Ignore malformed local state and keep the editor usable.
                }
            };

            const loadCollections = async function() {
                state.isLoading = true;
                state.error = false;
                state.message = '';
                try {
                    const response = await api.list({ page: 1, per_page: 100 });
                    state.collections = response.data.data || [];
                    loadRemembered();
                } catch (error) {
                    state.error = true;
                } finally {
                    state.isLoading = false;
                }
            };

            const isSelected = (id) => selectedIds.value.includes(Number(id));
            const toggle = function(id) {
                if (props.disabled || state.isSaving) return;
                const numericId = Number(id);
                const next = isSelected(numericId)
                    ? selectedIds.value.filter((item) => item !== numericId)
                    : [...selectedIds.value, numericId];
                if (next.length > 10) {
                    state.message = __t('collection.selection_limit');
                    return;
                }
                state.message = '';
                context.emit('update:modelValue', next);
                persist(next);
            };

            const createCollection = async function() {
                if (props.disabled || state.isSaving || selectedIds.value.length >= 10 || !state.title.trim()) return;
                state.isSaving = true;
                state.message = '';
                try {
                    const response = await api.create({ title: state.title.trim(), visibility: 'private' });
                    const collection = response.data.data;
                    state.collections.unshift(collection);
                    state.search = '';
                    state.title = '';
                    state.isCreating = false;
                    const next = [...selectedIds.value, Number(collection.id)].slice(0, 10);
                    context.emit('update:modelValue', next);
                    persist(next);
                    toastSuccess(__t('toast.forms.changes_saved'));
                } catch (error) {
                    state.message = error.response?.data?.message || __t('collection.action_failed');
                    toastError(state.message);
                } finally {
                    state.isSaving = false;
                }
            };

            watch(selectedIds, (ids) => persist(ids));
            onMounted(loadCollections);

            const options = computed(() => filteredCollections.value.map(item => ({
                value: String(item.id), label: item.title, disabled: isSelected(item.id) || selectedIds.value.length >= 10
            })));
            const choice = computed({
                get: () => null,
                set: id => { if (id && !isSelected(id)) toggle(id); }
            });
            return { state, selectedIds, filteredCollections, isSelected, toggle, loadCollections, createCollection, options, choice };
        }
    });
</script>
