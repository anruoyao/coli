<template>
    <section class="overflow-hidden rounded-2xl border border-bord-pr bg-bg-pr">
        <div class="relative aspect-[3/1] min-h-36 overflow-hidden bg-fill-qt sm:min-h-48">
            <ProgressiveImageLoader
                v-if="collection.cover"
                v-bind:base64Image="collection.cover.lqip_base64"
                v-bind:src="collection.cover.source_url || collection.cover.thumbnail_url"
                class="block size-full object-cover"
                alt="Collection cover"
            ></ProgressiveImageLoader>
            <div v-else class="flex size-full items-center justify-center text-brand-900">
                <SvgIcon name="folder-code" classes="size-14"></SvgIcon>
            </div>
            <span class="absolute right-4 top-4 rounded-full bg-black/65 px-3 py-1 text-cap-s font-medium text-white">
                {{ visibilityLabel }}
            </span>
        </div>

        <div class="h-1 bg-fill-qt">
            <div class="h-full bg-brand-900 transition-[width] duration-150" v-bind:style="{ width: `${progress}%` }"></div>
        </div>

        <div class="p-4 sm:p-6">
            <template v-if="! state.isEditing">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                    <div class="min-w-0">
                        <h1 class="break-words text-title-2 font-bold text-lab-pr2 sm:text-title-1">{{ collection.title }}</h1>
                        <RouterLink
                            v-if="collection.owner"
                            v-bind:to="{ name: 'profile_index', params: { id: collection.owner.username } }"
                            class="mt-2 inline-flex max-w-full items-center gap-2 text-par-s text-lab-sc hover:text-brand-900"
                        >
                            <img
                                v-if="collection.owner.avatar_url"
                                v-bind:src="collection.owner.avatar_url"
                                class="size-6 rounded-full object-cover"
                                alt="Author avatar"
                            >
                            <span class="truncate">{{ collection.owner.name }} · @{{ collection.owner.username }}</span>
                        </RouterLink>
                    </div>
                    <div class="flex shrink-0 flex-wrap gap-2">
                        <button
                            v-if="canFollow"
                            type="button"
                            class="rounded-full border px-4 py-2 text-par-s font-semibold transition-colors"
                            v-bind:class="collection.is_following ? 'border-bord-pr text-lab-pr' : 'border-brand-900 bg-brand-900 text-white'"
                            v-bind:disabled="followLoading"
                            v-on:click="$emit('follow')"
                        >
                            {{ collection.is_following ? $t('collection.unfollow') : $t('collection.follow') }}
                        </button>
                        <button type="button" class="rounded-full border border-bord-pr px-4 py-2 text-par-s font-semibold text-lab-pr" v-on:click="$emit('share')">
                            <span class="inline-flex items-center gap-1.5"><SvgIcon name="share-06" classes="size-4"></SvgIcon>{{ $t('collection.share') }}</span>
                        </button>
                        <button
                            v-if="canEdit"
                            type="button"
                            class="rounded-full border border-bord-pr px-4 py-2 text-par-s font-semibold text-lab-pr"
                            v-on:click="startEditing"
                        >
                            {{ $t('collection.edit') }}
                        </button>
                    </div>
                </div>
                <p v-if="collection.description" class="mt-4 whitespace-pre-line break-words text-par-m text-lab-pr">{{ collection.description }}</p>
                <div class="mt-5 flex flex-wrap gap-x-5 gap-y-2 text-par-s text-lab-sc">
                    <span>{{ collection.posts_count || 0 }} {{ $t('collection.posts') }}</span>
                    <span>{{ collection.followers_count || 0 }} {{ $t('collection.followers') }}</span>
                    <span v-if="collection.published_at">{{ $t('collection.published') }} <TimeAgo v-bind:timestamp="collection.published_at"></TimeAgo></span>
                </div>
                <p class="mt-3 text-cap-s text-lab-sc">{{ $t('collection.reading_progress') }} {{ Math.round(progress) }}%</p>
            </template>

            <form v-else class="space-y-3" v-on:submit.prevent="save">
                <input v-model="state.title" type="text" maxlength="255" class="w-full rounded-xl border border-bord-pr bg-fill-qt px-3 py-2.5 text-par-m text-lab-pr outline-none focus:border-brand-900" v-bind:placeholder="$t('collection.title_placeholder')">
                <textarea v-model="state.description" rows="4" maxlength="10000" class="w-full rounded-xl border border-bord-pr bg-fill-qt px-3 py-2.5 text-par-m text-lab-pr outline-none focus:border-brand-900" v-bind:placeholder="$t('collection.description_placeholder')"></textarea>
                <select v-model="state.visibility" class="w-full rounded-xl border border-bord-pr bg-fill-qt px-3 py-2.5 text-par-m text-lab-pr outline-none focus:border-brand-900">
                    <option value="public">{{ $t('collection.visibility.public') }}</option>
                    <option value="unlisted">{{ $t('collection.visibility.unlisted') }}</option>
                    <option value="private">{{ $t('collection.visibility.private') }}</option>
                    <option value="paid">{{ $t('collection.visibility.paid') }}</option>
                    <option value="members_only">{{ $t('collection.visibility.members_only') }}</option>
                </select>
                <div class="flex gap-2">
                    <button type="submit" class="rounded-full bg-brand-900 px-4 py-2 text-par-s font-semibold text-white disabled:opacity-60" v-bind:disabled="saving || ! state.title.trim()">
                        {{ saving ? $t('collection.saving') : $t('collection.save') }}
                    </button>
                    <button type="button" class="rounded-full border border-bord-pr px-4 py-2 text-par-s font-semibold text-lab-pr" v-on:click="state.isEditing = false">
                        {{ $t('collection.cancel') }}
                    </button>
                </div>
            </form>
        </div>
    </section>
</template>

<script>
    import { computed, defineComponent, reactive, watch } from 'vue';
    import ProgressiveImageLoader from '@/kernel/vue/components/media/image/ProgressiveImageLoader.vue';

    export default defineComponent({
        emits: ['follow', 'share', 'save'],
        props: {
            collection: {
                type: Object,
                required: true
            },
            progress: {
                type: Number,
                default: 0
            },
            canFollow: {
                type: Boolean,
                default: false
            },
            canEdit: {
                type: Boolean,
                default: false
            },
            followLoading: {
                type: Boolean,
                default: false
            },
            saving: {
                type: Boolean,
                default: false
            }
        },
        setup: function(props, context) {
            const state = reactive({
                isEditing: false,
                title: '',
                description: '',
                visibility: 'private'
            });

            const syncForm = function() {
                state.title = props.collection.title || '';
                state.description = props.collection.description || '';
                state.visibility = props.collection.visibility || 'private';
            };

            const startEditing = function() {
                syncForm();
                state.isEditing = true;
            };

            const save = function() {
                context.emit('save', {
                    title: state.title.trim(),
                    description: state.description.trim(),
                    visibility: state.visibility
                });
            };

            watch(() => props.collection, syncForm, { immediate: true });

            return {
                state: state,
                startEditing: startEditing,
                save: save,
                visibilityLabel: computed(() => {
                    return __t(`collection.visibility.${props.collection.visibility}`);
                })
            };
        },
        components: {
            ProgressiveImageLoader: ProgressiveImageLoader
        }
    });
</script>
