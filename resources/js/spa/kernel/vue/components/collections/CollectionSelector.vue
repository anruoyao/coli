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
            <div ref="collectionSelect" class="collection-select">
                <button
                    ref="collectionSelectTrigger"
                    type="button"
                    class="collection-select__trigger"
                    :disabled="disabled || state.isSaving || selectedIds.length >= 10"
                    aria-haspopup="listbox"
                    :aria-expanded="state.selectOpen"
                    :aria-label="$t('collection.add_to_collection')"
                    @click="toggleCollectionSelect"
                    @keydown="onCollectionTriggerKeydown"
                >
                    <span>{{ $t('collection.add_to_collection') }}</span>
                    <SvgIcon name="chevron-down" classes="size-4" aria-hidden="true" />
                </button>
                <Transition name="collection-select">
                    <div
                        v-if="state.selectOpen"
                        class="collection-select__menu"
                        role="listbox"
                        :aria-label="$t('collection.add_to_collection')"
                        @keydown="onCollectionListKeydown"
                    >
                        <button
                            v-for="item in filteredCollections"
                            :key="item.id"
                            type="button"
                            role="option"
                            class="collection-select__option"
                            :disabled="disabled || state.isSaving || selectedIds.length >= 10 || isSelected(item.id)"
                            :aria-selected="isSelected(item.id)"
                            @click="chooseCollection(item.id)"
                        >
                            <span class="collection-select__option-title">{{ item.title }}</span>
                            <span class="collection-select__option-count">{{ item.posts_count || 0 }} {{ $t('collection.posts') }}</span>
                        </button>
                    </div>
                </Transition>
            </div>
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
    import { computed, defineComponent, nextTick, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue';
    import { useCollectionsApi } from '@/kernel/vue/composables/collections/index.js';

    export default defineComponent({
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
            const collectionSelect = ref(null);
            const collectionSelectTrigger = ref(null);
            const state = reactive({
                collections: [],
                search: '',
                title: '',
                isLoading: false,
                isSaving: false,
                isCreating: false,
                selectOpen: false,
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

            const focusCollectionOption = index => {
                const options = [...(collectionSelect.value?.querySelectorAll('[role="option"]:not(:disabled)') || [])];
                if (!options.length) return;
                options[Math.max(0, Math.min(index, options.length - 1))].focus();
            };
            const openCollectionSelect = () => {
                if (props.disabled || state.isSaving || selectedIds.value.length >= 10) return;
                state.selectOpen = true;
                nextTick(() => focusCollectionOption(0));
            };
            const closeCollectionSelect = (restoreFocus = false) => {
                state.selectOpen = false;
                if (restoreFocus) nextTick(() => collectionSelectTrigger.value?.focus({ preventScroll: true }));
            };
            const toggleCollectionSelect = () => {
                if (state.selectOpen) closeCollectionSelect();
                else openCollectionSelect();
            };
            const chooseCollection = id => {
                if (props.disabled || state.isSaving || selectedIds.value.length >= 10 || isSelected(id)) return;
                choice.value = String(id);
                closeCollectionSelect(true);
            };
            const onCollectionTriggerKeydown = event => {
                if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                    event.preventDefault();
                    openCollectionSelect();
                } else if (event.key === 'Escape' && state.selectOpen) {
                    event.preventDefault();
                    closeCollectionSelect(true);
                }
            };
            const onCollectionListKeydown = event => {
                const options = [...(collectionSelect.value?.querySelectorAll('[role="option"]:not(:disabled)') || [])];
                const current = options.indexOf(document.activeElement);
                if (event.key === 'ArrowDown') {
                    event.preventDefault();
                    focusCollectionOption(current + 1);
                } else if (event.key === 'ArrowUp') {
                    event.preventDefault();
                    focusCollectionOption(current < 0 ? options.length - 1 : current - 1);
                } else if (event.key === 'Home') {
                    event.preventDefault();
                    focusCollectionOption(0);
                } else if (event.key === 'End') {
                    event.preventDefault();
                    focusCollectionOption(options.length - 1);
                } else if (event.key === 'Escape') {
                    event.preventDefault();
                    event.stopPropagation();
                    closeCollectionSelect(true);
                }
            };
            const closeOnOutsidePointer = event => {
                if (collectionSelect.value && !collectionSelect.value.contains(event.target)) closeCollectionSelect();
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
            onMounted(() => {
                document.addEventListener('pointerdown', closeOnOutsidePointer);
                loadCollections();
            });
            onBeforeUnmount(() => document.removeEventListener('pointerdown', closeOnOutsidePointer));

            const choice = computed({
                get: () => null,
                set: id => { if (id && !isSelected(id)) toggle(id); }
            });
            return {
                state, selectedIds, filteredCollections, isSelected, toggle, loadCollections, createCollection,
                collectionSelect, collectionSelectTrigger, toggleCollectionSelect, onCollectionTriggerKeydown,
                onCollectionListKeydown, chooseCollection
            };
        }
    });
</script>

<style>
.collection-select { position: relative; min-width: 0; }
.collection-select__trigger {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    width: 100%;
    min-width: 0;
    min-height: 44px;
    padding: 0 12px;
    color: var(--ds-text-primary);
    background: var(--ds-bg-1);
    border: 1px solid var(--ds-border-strong);
    border-radius: 12px;
    text-align: left;
    cursor: pointer;
    transition: background-color 160ms ease, border-color 160ms ease, box-shadow 160ms ease;
}
.collection-select__trigger:hover { background: var(--ds-bg-2); }
.collection-select__trigger:focus-visible { outline: 2px solid var(--ds-focus-ring); outline-offset: 2px; }
.collection-select__trigger:disabled { cursor: not-allowed; opacity: .55; }
.collection-select__trigger[aria-expanded="true"] { border-color: var(--ds-accent); }
.collection-select__menu {
    position: absolute;
    z-index: 80;
    inset: calc(100% + 6px) 0 auto;
    max-height: min(280px, 42dvh);
    overflow-y: auto;
    overscroll-behavior: contain;
    padding: 4px;
    color: var(--ds-text-primary);
    background: var(--ds-bg-1);
    border: 1px solid var(--ds-border-strong);
    border-radius: 12px;
    box-shadow: var(--ds-shadow-2);
    transform-origin: top center;
}
.collection-select__option {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    width: 100%;
    min-height: 44px;
    padding: 7px 10px;
    color: var(--ds-text-primary);
    background: transparent;
    border: 0;
    border-radius: 8px;
    text-align: left;
    cursor: pointer;
}
.collection-select__option:hover,
.collection-select__option:focus-visible { background: var(--ds-bg-2); outline: none; }
.collection-select__option:disabled { color: var(--ds-text-muted); cursor: not-allowed; opacity: .58; }
.collection-select__option-title { min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.collection-select__option-count { flex: none; color: var(--ds-text-secondary); font-size: 12px; }
.collection-select-enter-active,
.collection-select-leave-active { transition: opacity 150ms ease, transform 150ms cubic-bezier(.2, 0, 0, 1); }
.collection-select-enter-from,
.collection-select-leave-to { opacity: 0; transform: translateY(-4px) scale(.985); }
@media (prefers-reduced-motion: reduce) {
    .collection-select__trigger,
    .collection-select-enter-active,
    .collection-select-leave-active { transition-duration: .01ms; }
}
</style>
