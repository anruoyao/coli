<template>
    <DsModal :model-value="open" :title="$t('collection.add_to_collection')" :close-label="$t('collection.cancel')" :disabled="state.isSaving" @close="close">
            <div class="max-h-[65vh] overflow-y-auto p-4">
                <div v-if="state.isLoading" class="space-y-2">
                    <div v-for="item in 3" v-bind:key="item" class="h-12 animate-pulse rounded-lg bg-fill-qt"></div>
                </div>
                <div v-else-if="state.error" class="rounded-lg border border-bord-pr p-4 text-center">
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
                        class="flex w-full items-center gap-3 rounded-lg border border-bord-pr px-3 py-3 text-left transition-colors hover:border-brand-900 disabled:opacity-60"
                        v-bind:disabled="state.isSaving"
                        v-on:click="addTo(item)"
                    >
                        <span class="flex size-10 shrink-0 items-center justify-center overflow-hidden rounded-lg bg-fill-qt text-brand-900">
                            <img v-if="item.cover?.thumbnail_url || item.cover?.source_url" v-bind:src="item.cover.thumbnail_url || item.cover.source_url" loading="lazy" class="size-full object-cover" alt="" width="40" height="40" decoding="async">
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

                <form v-if="state.isCreating" class="mt-4 space-y-3 rounded-lg border border-bord-pr p-3" v-on:submit.prevent="createAndAdd">
                    <input v-model="state.title" :aria-label="$t('collection.new_title_placeholder')" type="text" maxlength="255" class="w-full rounded-lg border border-bord-pr bg-fill-qt px-3 py-2.5 text-par-m text-lab-pr outline-none focus:border-brand-900" v-bind:placeholder="$t('collection.new_title_placeholder')" autofocus>
                    <div class="flex gap-2">
                        <button type="submit" class="rounded-full bg-brand-900 px-4 py-2 text-par-s font-semibold text-white disabled:opacity-60" v-bind:disabled="state.isSaving || ! state.title.trim()">{{ $t('collection.create_and_add') }}</button>
                        <button type="button" class="rounded-full border border-bord-pr px-4 py-2 text-par-s font-semibold text-lab-pr" v-on:click="state.isCreating = false">{{ $t('collection.cancel') }}</button>
                    </div>
                </form>

                <button v-if="! state.isCreating" type="button" class="mt-4 flex w-full items-center justify-center gap-2 rounded-lg border border-dashed border-brand-900 px-3 py-3 text-par-s font-semibold text-brand-900" v-on:click="state.isCreating = true">
                    <SvgIcon name="plus" classes="size-4"></SvgIcon>{{ $t('collection.new_collection') }}
                </button>
                <p v-if="state.errorMessage" role="alert" class="mt-3 ds-field-error">{{ state.errorMessage }}</p>
            </div>
    </DsModal>
</template>

<script>
    import DsModal from '@/kernel/vue/components/design/DsModal.vue';
    import { defineComponent, reactive, watch } from 'vue';
    import { useCollectionsApi } from '@/kernel/vue/composables/collections/index.js';

    export default defineComponent({
        components: { DsModal },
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
