<template>
    <div v-if="open" class="fixed inset-0 z-[80] flex items-end justify-center bg-black/70 p-3 sm:items-center" v-on:click.self="close">
        <div class="max-h-[85vh] w-full max-w-lg overflow-hidden rounded-2xl border border-bord-pr bg-bg-pr shadow-2xl">
            <div class="flex items-center justify-between border-b border-bord-pr px-4 py-3">
                <h2 class="text-title-3 font-semibold text-lab-pr2">{{ $t('collection.add_to_collection') }}</h2>
                <button type="button" class="text-lab-sc hover:text-lab-pr" v-on:click="close"><SvgIcon name="x" classes="size-5"></SvgIcon></button>
            </div>

            <div class="max-h-[65vh] overflow-y-auto p-4">
                <div v-if="state.isLoading" class="space-y-2">
                    <div v-for="item in 3" v-bind:key="item" class="h-12 animate-pulse rounded-xl bg-fill-qt"></div>
                </div>
                <div v-else-if="state.error" class="rounded-xl border border-bord-pr p-4 text-center">
                    <p class="text-par-s text-lab-sc">{{ $t('collection.load_failed') }}</p>
                    <button type="button" class="mt-3 text-par-s font-semibold text-brand-900" v-on:click="loadCollections">{{ $t('collection.retry') }}</button>
                </div>
                <div v-else-if="! state.collections.length && ! state.isCreating" class="py-8 text-center">
                    <p class="text-par-s text-lab-sc">{{ $t('collection.no_collections') }}</p>
                </div>
                <div v-else class="space-y-2">
                    <button
                        v-for="item in state.collections"
                        v-bind:key="item.id"
                        type="button"
                        class="flex w-full items-center gap-3 rounded-xl border border-bord-pr px-3 py-3 text-left transition-colors hover:border-brand-900 disabled:opacity-60"
                        v-bind:disabled="state.isSaving"
                        v-on:click="addTo(item)"
                    >
                        <span class="flex size-10 shrink-0 items-center justify-center overflow-hidden rounded-lg bg-fill-qt text-brand-900">
                            <img v-if="item.cover?.thumbnail_url || item.cover?.source_url" v-bind:src="item.cover.thumbnail_url || item.cover.source_url" loading="lazy" class="size-full object-cover" alt="Collection cover">
                            <SvgIcon v-else name="folder-code" classes="size-5"></SvgIcon>
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-par-m font-medium text-lab-pr2">{{ item.title }}</span>
                            <span class="block text-cap-s text-lab-sc">{{ item.posts_count || 0 }} {{ $t('collection.posts') }}</span>
                        </span>
                        <span v-if="state.savingSlug === item.slug" class="colibri-primary-animation"></span>
                        <SvgIcon v-else name="plus" classes="size-5 text-lab-sc"></SvgIcon>
                    </button>
                </div>

                <form v-if="state.isCreating" class="mt-4 space-y-3 rounded-xl border border-bord-pr p-3" v-on:submit.prevent="createAndAdd">
                    <input v-model="state.title" type="text" maxlength="255" class="w-full rounded-xl border border-bord-pr bg-fill-qt px-3 py-2.5 text-par-m text-lab-pr outline-none focus:border-brand-900" v-bind:placeholder="$t('collection.new_title_placeholder')" autofocus>
                    <div class="flex gap-2">
                        <button type="submit" class="rounded-full bg-brand-900 px-4 py-2 text-par-s font-semibold text-white disabled:opacity-60" v-bind:disabled="state.isSaving || ! state.title.trim()">{{ $t('collection.create_and_add') }}</button>
                        <button type="button" class="rounded-full border border-bord-pr px-4 py-2 text-par-s font-semibold text-lab-pr" v-on:click="state.isCreating = false">{{ $t('collection.cancel') }}</button>
                    </div>
                </form>

                <button v-if="! state.isCreating" type="button" class="mt-4 flex w-full items-center justify-center gap-2 rounded-xl border border-dashed border-brand-900 px-3 py-3 text-par-s font-semibold text-brand-900" v-on:click="state.isCreating = true">
                    <SvgIcon name="plus" classes="size-4"></SvgIcon>{{ $t('collection.new_collection') }}
                </button>
                <p v-if="state.errorMessage" class="mt-3 text-par-s text-red-900">{{ state.errorMessage }}</p>
            </div>
        </div>
    </div>
</template>

<script>
    import { defineComponent, reactive, watch } from 'vue';
    import { useCollectionsApi } from '@/kernel/vue/composables/collections/index.js';

    export default defineComponent({
        emits: ['close', 'added'],
        props: {
            open: {
                type: Boolean,
                default: false
            },
            postId: {
                type: [Number, String],
                required: true
            }
        },
        setup: function(props, context) {
            const state = reactive({
                collections: [],
                isLoading: false,
                isSaving: false,
                isCreating: false,
                savingSlug: '',
                title: '',
                error: null,
                errorMessage: ''
            });
            const api = useCollectionsApi();

            const loadCollections = async function() {
                state.isLoading = true;
                state.error = null;
                state.errorMessage = '';

                try {
                    const response = await api.list({ page: 1, per_page: 100 });
                    state.collections = response.data.data || [];
                } catch (error) {
                    state.error = error;
                } finally {
                    state.isLoading = false;
                }
            };

            const addTo = async function(collection) {
                state.isSaving = true;
                state.savingSlug = collection.slug;
                state.errorMessage = '';

                try {
                    await api.addPost(collection.slug, props.postId);
                    toastSuccess(__t('collection.added'));
                    context.emit('added', collection);
                    context.emit('close');
                } catch (error) {
                    state.errorMessage = error.response?.data?.message || __t('collection.action_failed');
                } finally {
                    state.isSaving = false;
                    state.savingSlug = '';
                }
            };

            const createAndAdd = async function() {
                state.isSaving = true;
                state.errorMessage = '';

                try {
                    const response = await api.create({
                        title: state.title.trim(),
                        visibility: 'private'
                    });
                    const collection = response.data.data;
                    await api.addPost(collection.slug, props.postId);
                    toastSuccess(__t('collection.added'));
                    context.emit('added', collection);
                    context.emit('close');
                } catch (error) {
                    state.errorMessage = error.response?.data?.message || __t('collection.action_failed');
                } finally {
                    state.isSaving = false;
                }
            };

            const close = function() {
                if (! state.isSaving) {
                    context.emit('close');
                }
            };

            watch(() => props.open, (open) => {
                if (open) {
                    state.isCreating = false;
                    state.title = '';
                    loadCollections();
                }
            }, { immediate: true });

            return {
                state: state,
                loadCollections: loadCollections,
                addTo: addTo,
                createAndAdd: createAndAdd,
                close: close
            };
        }
    });
</script>
