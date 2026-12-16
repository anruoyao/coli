<template>
    <div class="night-editor night-editor--desktop desktop-composer" ref="composer" @keydown.esc="closeMenu">
        <form class="desktop-composer__form" :aria-busy="state.postSubmitting" @submit.prevent>
            <div class="desktop-composer__body" @drop.prevent="handleFileDrop" @dragover="onFileDragOver" @dragleave="onFileDragLeave">
                <div class="desktop-composer__byline">
                    <AvatarSmall :avatar-src="userData.avatar_url" />
                    <span class="desktop-composer__author">{{ userData.name }}</span>
                    <div class="desktop-composer__writing-tools">
                        <MediaCreateButton icon-name="type-01" :aria-label="$t('labels.text_formatting')" :title="$t('labels.text_formatting')" @click="openCheatSheetPanel" />
                        <button type="button" :aria-label="$t('dd.add_reaction')" :title="$t('dd.add_reaction')"
                            :aria-expanded="state.emojisMenu.status" :disabled="state.postSubmitting" @click.stop="toggleMenu(state.emojisMenu)">
                            <SvgIcon name="face-smile" type="line" aria-hidden="true" />
                        </button>
                        <div class="relative inline-flex">
                            <MediaCreateButton icon-name="circle-dots" :aria-label="$t('pages.post_actions')" :title="$t('pages.post_actions')"
                                :aria-expanded="state.moreMenu.status" @click.stop="toggleMenu(state.moreMenu)" />
                            <div v-if="state.moreMenu.status" class="desktop-composer__more">
                                <DropdownMenu v-outside-click="state.moreMenu.close" @click="state.moreMenu.close">
                                    <a :href="$link('guide_links.publication_rules')" target="_blank" rel="noopener noreferrer">
                                        <DropdownMenuItem icon-name="arrow-up-right" :text-label="$t('editor.publication_guidelines')" />
                                    </a>
                                </DropdownMenu>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="desktop-composer__writing-area">
                    <textarea
                        ref="postTextInputField"
                        v-model="postData.content"
                        :aria-label="$t('pages.post_story')"
                        :aria-invalid="!!fieldErrors.content"
                        :aria-describedby="fieldErrors.content ? contentErrorId : undefined"
                        :disabled="state.postSubmitting"
                        :placeholder="postTextInputPlaceholder"
                        @paste="onMediaPaste"
                        @input="textInputHandler"
                    ></textarea>
                    <TagEditor v-model="postData.content" :input="postTextInputField" :disabled="state.postSubmitting" />
                    <MentionsPicker @select="selectMention" classes="desktop-composer__mentions" />
                </div>
                <p v-if="fieldErrors.content" :id="contentErrorId" class="ds-field-error" role="alert">{{ [].concat(fieldErrors.content)[0] }}</p>
                <div v-if="state.emojisMenu.status" class="desktop-composer__picker">
                    <EmojisPicker @pick="insertPostEmoji" @close="state.emojisMenu.close" />
                </div>
                <EditorTabs v-model="section" desktop />
                <div v-if="section === 'image'" class="desktop-composer__media" :aria-busy="state.isLoadingAttachments">
                    <div class="desktop-composer__media-tools" role="group" :aria-label="$t('pages.media_section')">
                        <MediaCreateButton v-for="tool in mediaTools" :key="tool.type" class="desktop-composer__media-tool"
                            :data-media="tool.key" :icon-name="tool.icon" :icon-type="tool.iconType"
                            :title="$t(`editor.main_menu.${tool.key}.title`)" :aria-expanded="tool.menu?.status"
                            :disabled="postMediaButtonStatus(tool.type)" @click.stop="tool.action">
                            <span>{{ $t(`editor.main_menu.${tool.key}.title`) }}</span>
                        </MediaCreateButton>
                    </div>
                    <div v-if="state.recorderMenu.status" class="desktop-composer__picker">
                        <PostRecordingForm @uploaded="onAudioRecorded" @close="state.recorderMenu.close" />
                    </div>
                    <div v-if="state.gifMenu.status" class="desktop-composer__picker">
                        <PostGifForm v-outside-click="state.gifMenu.close" @select="selectGif" />
                    </div>
                <template v-if="state.isDragging">
                    <MediaFileDropper @click="state.isDragging = false" />
                </template>
                <template v-else>
                    <div v-if="postHasMedia">
                        <template v-if="PostTypeUtils.isImage(postData.type)">
                            <div class="overflow-hidden">
                                <div class="grid grid-cols-3 gap-1">
                                    <div v-for="mediaItem in postMedia" v-bind:key="mediaItem.id" class="relative rounded-md overflow-hidden border border-bord-card">
                                        <MediaBlurOverlay v-if="mediaItem.deleted"></MediaBlurOverlay>

                                        <div v-else class="absolute top-2 right-2 inline-block">
                                            <MediaDeleteButton v-on:click="deletePostMedia(mediaItem)"></MediaDeleteButton>
                                        </div>

                                        <img width="400" height="400" loading="lazy" decoding="async" v-bind:src="mediaItem.source_url" class="w-full aspect-square h-full object-cover bg-fill-tr" alt="Image">
                                    </div>
                                </div>
                            </div>
                        </template>
                        <template v-else-if="PostTypeUtils.isVideo(postData.type)">
                            <PostVideoPreview
                                v-for="mediaItem in postMedia" v-bind:key="mediaItem.id"
                                v-bind:mediaItem="mediaItem"
                            v-on:delete="deletePostMedia"></PostVideoPreview>
                        </template>
                        <template v-else-if="PostTypeUtils.isGif(postData.type)">
                            <PostGifPreview v-bind:postMedia="postMedia" v-on:delete="deletePostMedia"></PostGifPreview>
                        </template>
                        <template v-else-if="PostTypeUtils.isDocument(postData.type) || PostTypeUtils.isAudio(postData.type)">
                            <PostDocumentPreview v-bind:postMedia="postMedia" v-on:delete="deletePostMedia"></PostDocumentPreview>
                        </template>
                    </div>
                    <div v-else-if="postHasPoll">
                        <PostPollForm :is-loading="!!state.postMediaUploadProgress" @remove="deletePostPoll" />
                    </div>
                    <div v-else-if="postHasLinkSnapshot">
                        <PostLinkSnapshotPreview
                            v-bind:key="postLinkSnapshot.id"
                            v-on:delete="deletePostLinkSnapshot"
                        v-bind:linkSnapshot="postLinkSnapshot"></PostLinkSnapshotPreview>
                    </div>
                    <div v-if="postHasQuotedPost">
                        <PublicationQuote v-bind:quotedPost="quotedPost" v-bind:key="quotedPost.id"></PublicationQuote>
                    </div>
                </template>
                </div>
                <PostComplianceFields v-else-if="section === 'compliance'" v-model:rating="marks.contentRating"
                    v-model:ai-generated="marks.isAiGenerated" hide-rating :disabled="state.postSubmitting" />
                <PostPublishingFields v-else-if="section === 'schedule'" :post-data="postData" :disabled="state.postSubmitting" />
                <CollectionSelector v-if="hasOpenedCollections" v-show="section === 'collection'" class="ios-editor-collection desktop-composer__collections"
                    v-model="selectedCollectionIds" :storage-key="postCollectionsStorageKey" :disabled="state.postSubmitting" />
                <p class="desktop-composer__privacy">
                    <SvgIcon name="globe-01" classes="size-4" aria-hidden="true" />
                    <span v-if="userData.is_author">{{ $t('editor.post_privacy') }}</span>
                    <span v-else>{{ $t('editor.post_author_note') }} <a :href="$getRoute('become_author')">{{ $t('labels.learn_more') }}</a></span>
                </p>
            </div>
            <footer class="desktop-composer__footer">
                <p v-if="validationError" class="ds-field-error" role="alert">{{ validationError }}</p>
                <p v-if="draftError" class="ds-field-error" role="alert">{{ $t(draftError) }}</p>
                <p v-if="state.postMediaUploadProgress" class="desktop-composer__status" role="progressbar"
                    :aria-label="$t('labels.uploading')" :aria-valuenow="state.postMediaUploadProgress" aria-valuemin="0" aria-valuemax="100">
                    {{ $t('labels.uploading') }} {{ state.postMediaUploadProgress }}%
                </p>
                <p v-else-if="isPreparingDraft || draftStatus" class="desktop-composer__status" role="status">
                    {{ $t(isPreparingDraft ? 'pages.loading' : draftStatus) }}
                </p>
                <div class="desktop-composer__actions">
                    <DsButton variant="secondary" size="lg" :disabled="isBusy || isPreparingDraft" @click="saveDraftWithToast">{{ $t('pages.save_draft') }}</DsButton>
                    <PublishControls desktop :scheduled="!!postData.scheduled_at" :publishing="state.postSubmitting"
                        :submit="submitForm" :disabled="isBusy || isPreparingDraft" />
                </div>
            </footer>
            <div class="hidden">
                <input v-on:change="onImageSelect" type="file" accept="image/*" ref="postImageFileInput">
                <input v-on:change="onVideoSelect" type="file" accept="video/*" ref="postVideoFileInput">
                <input v-on:change="onDocumentSelect" type="file" ref="postDocumentFileInput">
                <input v-on:change="onAudioSelect" type="file" accept="audio/*" ref="postAudioFileInput">
            </div>
        </form>
        <CheatSheetsPanel />
    </div>
</template>

<script>
    import EditorTabs from '@/kernel/vue/components/editor/EditorTabs.vue';
    import PublishControls from '@/kernel/vue/components/editor/PublishControls.vue';
    import PostComplianceFields from '@/kernel/vue/components/posts/PostComplianceFields.vue';
    import PostPublishingFields from '@/kernel/vue/components/editor/PostPublishingFields.vue';
    import DsButton from '@/kernel/vue/components/design/DsButton.vue';
    import { useEditorDraft } from '@/kernel/vue/composables/editor-draft/index.js';
    import TagEditor from '@/kernel/vue/components/tags/TagEditor.vue';
    import CollectionSelector from '@/kernel/vue/components/collections/CollectionSelector.vue';
    import { defineComponent, defineAsyncComponent, onMounted, onBeforeUnmount, ref, reactive, computed, nextTick, useId, watch } from 'vue';
    import { useI18n } from 'vue-i18n';
    import { PostTypeUtils, PostType } from '@/kernel/enums/post/post.type.js';

    import { colibriAPI } from '@/kernel/services/api-client/native/index.js';
    import { colibriEventBus } from '@/kernel/events/bus/index.js';
    import { imagePasteHandler } from '@/kernel/events/image-paste/index.js';
    import { useCheatSheet } from '@D/core/composables/cheat-sheet/index.js';
    import CheatSheetsPanel from '@D/components/layout/parts/cheat-sheets/CheatSheetsPanel.vue';
    import { useInputHandlers } from '@/kernel/vue/composables/input/index.js';
    import { useAuthStore } from '@D/store/auth/auth.store.js';
    import { useTimelineStore } from '@D/store/timeline/timeline.store.js';
    import { usePostEditorStore } from '@D/store/timeline/editor.store.js';
    import { useMenu } from '@/kernel/vue/composables/menu/index.js';

    import MediaCreateButton from '@D/components/timeline/editor/buttons/MediaCreateButton.vue';

    import MentionsPicker from '@D/components/mentions/MentionsPicker.vue';
    import DropdownMenu from '@D/components/general/dropdowns/parts/DropdownMenu.vue';
    import DropdownMenuItem from '@D/components/general/dropdowns/parts/DropdownMenuItem.vue';
    import AvatarSmall from '@D/components/general/avatars/AvatarSmall.vue';

    export default defineComponent({
        props: { initialSection: String, previousDraftSave: Promise },
        emits: ['busy-change'],
        setup: function(props, context) {
            const section = ref(props.initialSection || 'image');
            const composer = ref(null);
            const postImageFileInput = ref(null);
            const postDocumentFileInput = ref(null);
            const postVideoFileInput = ref(null);
            const postAudioFileInput = ref(null);
            const postTextInputField = ref(null);
            const ignoredLinkSnapshots = ref([]);

            const { openCheatSheetPanel } = useCheatSheet();
            const { autoResize, insertSymbolAtCaret, matchMention, matchLink, completeText } = useInputHandlers();
            const { locale } = useI18n();

            const authStore = useAuthStore();
            const timelineStore = useTimelineStore();
            const postEditorStore = usePostEditorStore();
            const userData = computed(() => {
                return authStore.userData || {};
            });
            const postCollectionsStorageKey = `mariawk:post-editor:collections:${userData.value.id || 'guest'}`;
            const selectedCollectionIds = ref([]);
            try {
                const remembered = JSON.parse(localStorage.getItem(postCollectionsStorageKey) || '[]');
                if (Array.isArray(remembered)) selectedCollectionIds.value = remembered.map(Number).filter(Boolean).slice(0, 10);
            } catch { /* The editor also works when storage is unavailable. */ }
            const hasOpenedCollections = ref(section.value === 'collection');

            const postData = computed(() => {
                return postEditorStore.draftPost;
            });

            const { draftStatus, draftError, saveDraft, restoreDraft, clearDraft, applyRestoredDraft, saveBeforeClose } = useEditorDraft(postEditorStore, authStore, { preserveEdits: true });
            context.expose({ saveBeforeClose });
            const validationError = ref('');
            const fieldErrors = ref({});
            const contentErrorId = `post-content-${useId()}`;
            const state = reactive({
                isLoadingAttachments: true,
                isRestoringLocalDraft: true,
                postSubmitting: false,
                postMediaUploadProgress: 0,
                isDragging: false,
                isFetchingLinkPreview: false,
                needsLinkPreview: false,
                moreMenu: useMenu(),
                emojisMenu: useMenu(),
                recorderMenu: useMenu(),
                gifMenu: useMenu()
            });
            const isBusy = computed(() => state.postSubmitting || !!state.postMediaUploadProgress);
            const isPreparingDraft = computed(() => state.isLoadingAttachments || state.isRestoringLocalDraft);
            watch(isBusy, busy => context.emit('busy-change', busy), { flush: 'sync' });
            let disposed = false;
            let attachmentsReady;
            onBeforeUnmount(() => { disposed = true; });
            const postHasLinkSnapshot = computed(() => Boolean(postData.value.relations?.link_snapshot));

            const resizeText = () => autoResize(postTextInputField.value);
            watch(() => postData.value.content, resizeText, { flush: 'post' });

            function loadLinkPreview() {
                if (state.isLoadingAttachments) {
                    state.needsLinkPreview = true;
                    return;
                }
                state.needsLinkPreview = false;
                if (isBusy.value || postHasLinkSnapshot.value || state.isFetchingLinkPreview) return;
                const link = matchLink(postTextInputField.value);
                const post = postData.value;
                if (!PostTypeUtils.isText(post.type) || !link || ignoredLinkSnapshots.value.includes(link)) return;

                state.isFetchingLinkPreview = true;
                colibriAPI().postEditor().with({ url: link }).sendTo('link/preview').then(response => {
                    if (!disposed && postData.value === post) postEditorStore.setLinkSnapshot(response.data.data);
                }).catch(() => {
                    // Link previews are optional and do not prevent publishing.
                }).finally(() => { state.isFetchingLinkPreview = false; });
            }

            const textInputHandler = function() {
                const mentionMatch = matchMention(postTextInputField.value);

                if(mentionMatch) {
                    colibriEventBus.emit('editor:mention-input', mentionMatch.username);
                }

                loadLinkPreview();
            }

            const resetFileInputTags = () => {
                for (const input of [postImageFileInput, postDocumentFileInput, postVideoFileInput, postAudioFileInput]) {
                    if (input.value) input.value.value = '';
                }
            }

            function applyInitialDraft(draft) {
                if (!draft || disposed) return;
                applyRestoredDraft(canRestore => {
                    const post = postData.value;
                    post.id = draft.id;
                    post.type = draft.type;
                    post.relations = draft.relations || {};
                    if (canRestore('content') && !postEditorStore.mentionName && draft.content != null) post.content = draft.content;
                    for (const field of ['license', 'scheduled_at', 'shot_metadata']) {
                        if (canRestore(field) && draft[field] !== undefined) post[field] = draft[field];
                    }
                    if (canRestore('contentRating') && ['general', 'sensitive', 'nsfw'].includes(draft.content_rating)) {
                        postEditorStore.marks.contentRating = draft.content_rating;
                    }
                    if (canRestore('isAiGenerated') && typeof draft.ai_generated === 'boolean') {
                        postEditorStore.marks.isAiGenerated = draft.ai_generated;
                    }
                });
            }

            async function loadAttachments() {
                try {
                    await postEditorStore.fetchDraftPost({ initial: true, applyInitial: applyInitialDraft });
                } catch (error) {
                    if (!disposed) toastError(error.response?.data?.message || __t('pages.draft_failed'));
                } finally {
                    state.isLoadingAttachments = false;
                }
            }

            onMounted(async () => {
                attachmentsReady = loadAttachments();
                void restoreDraft({
                    after: attachmentsReady,
                    previousSave: props.previousDraftSave,
                    onLocalReady: async () => {
                        state.isRestoringLocalDraft = false;
                        await nextTick();
                        if (!disposed && state.needsLinkPreview) loadLinkPreview();
                    },
                });
                await nextTick();
                if (disposed) return;
                const collectionInput = props.initialSection === 'collection' && composer.value?.querySelector('input[type="search"]');
                (collectionInput || postTextInputField.value)?.focus({ preventScroll: true });
                resizeText();
            });

            const updateMedia = async (request, failure = 'pages.upload_failed') => {
                if (state.isLoadingAttachments) await attachmentsReady;
                if (disposed || isBusy.value) return;
                section.value = 'image';
                state.postMediaUploadProgress = 1;
                validationError.value = '';
                const post = postData.value;
                try {
                    await request();
                    if (post !== postData.value) return;
                    await postEditorStore.fetchDraftPost();
                } catch (error) {
                    validationError.value = error.response?.data?.message || __t(failure);
                    toastError(validationError.value);
                } finally {
                    state.postMediaUploadProgress = 0;
                    resetFileInputTags();
                }
            };

            const uploadPostMedia = (mediaFile, type = 'image') => {
                if (!mediaFile) return;
                const formData = new FormData();
                formData.append(type, mediaFile);
                return updateMedia(() => colibriAPI().postEditor().with(formData).withHeaders({
                    'Content-Type': 'multipart/form-data'
                }).uploadProgress(({ loaded, total }) => {
                    if (total) state.postMediaUploadProgress = Math.max(1, Math.round(loaded / total * 100));
                }).sendTo(`media/${type}/upload`));
            }

            const getFormSubmitData = () => {
                let formData = {
                    content: postData.value.content,
                    content_rating: postEditorStore.marks.contentRating,
                    ai_generated: postEditorStore.isAiGenerated,
                    collections: selectedCollectionIds.value,
                    license: postData.value.license || null,
                    scheduled_at: postData.value.scheduled_at || null,
                    shot_metadata: postData.value.shot_metadata || null
                };

                if(PostTypeUtils.isPoll(postData.value.type)) {
                    formData['poll_options'] = postData.value.relations.poll.choices;
                }

                if(postEditorStore.quotedPost) {
                    formData['quoted_post_id'] = postEditorStore.quotedPost.id;
                }

                return formData;
            }

            const submitForm = async () => {
                if (disposed || isPreparingDraft.value || isBusy.value) return false;
                state.postSubmitting = true;
                validationError.value = '';
                fieldErrors.value = {};

                try {
                    const formData = getFormSubmitData();
                    const response = await colibriAPI().postEditor().with(formData).sendTo('create');
                    if (disposed) return true;
                    timelineStore.prependPost(response.data.data);

                    autoResize(postTextInputField.value);

                    clearDraft();
                    const scheduledMessage = locale.value.startsWith('zh') ? '已安排发布' : 'Post scheduled';
                    toastSuccess(formData.scheduled_at ? scheduledMessage : __t('toast.post_published'));

                    colibriEventBus.emit('post-editor:close');
                    return true;
                } catch (error) {
                    if (disposed) return false;
                    validationError.value = error.response?.data?.message || __t('pages.publish_failed');
                    toastError(validationError.value);
                    fieldErrors.value = error.response?.data?.errors || {};

                    if(PostTypeUtils.isPoll(postData.value.type)) {
                        postEditorStore.validatePollOptions(fieldErrors.value);
                    }
                    return false;
                } finally {
                    state.postSubmitting = false;
                    if (fieldErrors.value.content) nextTick(() => postTextInputField.value?.focus());
                }
            }

            const selectDocument = () => {
                postDocumentFileInput.value.click();
            }

            const selectImage = () => {
                postImageFileInput.value.click();
            }

            const selectAudio = () => {
                postAudioFileInput.value.click();
            }

            const selectVideo = () => {
                postVideoFileInput.value.click();
            }

            const createPoll = () => updateMedia(() => colibriAPI().postEditor().sendTo('poll/create'));
            const selectGif = ({ id }) => {
                state.gifMenu.close();
                return updateMedia(() => colibriAPI().postEditor().with({ id }).sendTo('gif/create'));
            };

            const menus = [state.moreMenu, state.emojisMenu, state.gifMenu, state.recorderMenu];
            const closeMenu = event => {
                if (!menus.some(menu => menu.status)) return;
                event?.preventDefault();
                event?.stopPropagation();
                menus.forEach(menu => menu.close());
            };

            const toggleMenu = menu => {
                const open = menu.status;
                closeMenu();
                if (!open) menu.open();
            };
            watch(section, value => {
                closeMenu();
                if (value === 'collection') hasOpenedCollections.value = true;
            });

            const mediaTools = [
                { key: 'image', type: PostType.IMAGE, icon: 'image-05', iconType: 'solid', action: selectImage },
                { key: 'video', type: PostType.VIDEO, icon: 'video-recorder', iconType: 'solid', action: selectVideo },
                { key: 'poll', type: PostType.POLL, icon: 'bar-chart-12', iconType: 'solid', action: createPoll },
                { key: 'audio', type: PostType.AUDIO, icon: 'music-note-01', iconType: 'solid', action: selectAudio },
                { key: 'document', type: PostType.DOCUMENT, icon: 'sticker-square', iconType: 'solid', action: selectDocument },
                { key: 'recording', type: PostType.RECORDING, icon: 'recording-02', menu: state.recorderMenu, action: () => toggleMenu(state.recorderMenu) },
                { key: 'gif', type: PostType.GIF, icon: 'gif', menu: state.gifMenu, action: () => toggleMenu(state.gifMenu) },
            ];

            return {
                composer, closeMenu, toggleMenu, isBusy, isPreparingDraft, mediaTools, hasOpenedCollections,
                marks: postEditorStore.marks,
                section, draftStatus, draftError, validationError, fieldErrors, contentErrorId,
                saveDraftWithToast: async () => {
                    await saveDraft();
                    if (draftError.value) toastError(__t(draftError.value));
                    else toastSuccess(__t(draftStatus.value || 'pages.draft_saved'));
                },
                state: state,
                userData: userData,
                postData: postData,
                selectedCollectionIds: selectedCollectionIds,
                postCollectionsStorageKey,
                textInputHandler: textInputHandler,
                postTextInputField: postTextInputField,
                PostTypeUtils: PostTypeUtils,
                openCheatSheetPanel: openCheatSheetPanel,
                onImageSelect: (event) => {
                    uploadPostMedia(event.target.files[0], 'image');
                },
                onAudioSelect: (event) => {
                    uploadPostMedia(event.target.files[0], 'audio');
                },
                onVideoSelect: (event) => {
                    uploadPostMedia(event.target.files[0], 'video');
                },
                onDocumentSelect: (event) => {
                    uploadPostMedia(event.target.files[0], 'document');
                },
                onAudioRecorded: (audioFile) => {
                    state.recorderMenu.close();

                    uploadPostMedia(audioFile, 'audio');
                },
                onMediaPaste: (event) => {
                    imagePasteHandler(event, (imageFile) => {
                        uploadPostMedia(imageFile, 'image');
                    });
                },
                submitForm: submitForm,
                deletePostMedia: ({ id }) => updateMedia(() => colibriAPI().postEditor().with({ id }).delete('media/delete'), 'pages.media_delete_failed'),
                deletePostLinkSnapshot: () => {
                    ignoredLinkSnapshots.value.push(postData.value.relations.link_snapshot.url);

                    colibriAPI().postEditor().delete('link/delete').then(() => {
                        postEditorStore.deleteLinkSnapshot();
                    }).catch(error => toastError(error.response?.data?.message || __t('pages.media_delete_failed')));
                },
                deletePostPoll: () => updateMedia(() => colibriAPI().postEditor().delete('poll/delete'), 'pages.media_delete_failed'),
                postHasMedia: computed(() => {
                    return postData.value.relations?.media?.length;
                }),
                postHasPoll: computed(() => {
                    return postData.value.relations?.poll;
                }),
                postHasLinkSnapshot,
                postHasQuotedPost: computed(() => {
                    return postEditorStore.quotedPost !== null;
                }),
                postMedia: computed(() => {
                    return postData.value.relations.media;
                }),
                quotedPost: computed(() => {
                    return postEditorStore.quotedPost;
                }),
                postLinkSnapshot: computed(() => {
                    return postData.value.relations.link_snapshot;
                }),
                selectGif: selectGif,
                postImageFileInput: postImageFileInput,
                postVideoFileInput: postVideoFileInput,
                postDocumentFileInput: postDocumentFileInput,
                postAudioFileInput: postAudioFileInput,
                postTextInputPlaceholder: computed(() => {
                    if(PostTypeUtils.isPoll(postData.value.type)) {
                        return __t('editor.post_poll_input_placeholder');
                    }
                    else{
                        return __t('editor.post_text_input_placeholder');
                    }
                }),
                postMediaButtonStatus: (postType = null) => {
                    if (state.isLoadingAttachments || isBusy.value) {
                        return true;
                    }
                    else if(state.recorderMenu.status && PostTypeUtils.isRecording(postType)) {
                        return false;
                    }
                    else if(state.recorderMenu.status) {
                        return true;
                    }
                    else{
                        if(PostTypeUtils.isText(postData.value.type)) {
                            return false;
                        }
                        else{
                            if (PostTypeUtils.isImage(postData.value.type) && PostTypeUtils.isImage(postType)) {
                                return false;
                            }

                            return !!postData.value.type;
                        }
                    }
                },
                insertPostEmoji: (emojiSymbol) => {
                    postData.value.content = insertSymbolAtCaret(postTextInputField.value, emojiSymbol);
                    postTextInputField.value.focus();
                },
                onFileDragOver: event => {
                    if (isBusy.value || !event.dataTransfer.types.includes('Files')) return;
                    event.preventDefault();
                    section.value = 'image';
                    state.isDragging = true;
                },
                onFileDragLeave: event => {
                    if (!event.currentTarget.contains(event.relatedTarget)) state.isDragging = false;
                },
                handleFileDrop: (event) => {
                    state.isDragging = false;

					const droppedFile = event.dataTransfer.files[0];

					if (droppedFile) {
						if (droppedFile.type.startsWith('image')) {
                            uploadPostMedia(droppedFile, 'image');
                        }
                        else if(droppedFile.type.startsWith('video')) {
                            uploadPostMedia(droppedFile, 'video');
                        }
					}
                },
                selectMention: (username) => {
					let mentionMatch = matchMention(postTextInputField.value);

					if(mentionMatch) {
						postData.value.content = completeText(postTextInputField.value, {
							completable: `@${username}`,
							start: mentionMatch.start,
							end: mentionMatch.end
						});

						postTextInputField.value.focus();
					}
                }
            };
        },
        components: {
            EditorTabs, PublishControls, TagEditor, CollectionSelector, PostComplianceFields, PostPublishingFields, DsButton, CheatSheetsPanel,
            MediaCreateButton: MediaCreateButton,
            DropdownMenu: DropdownMenu,
            AvatarSmall: AvatarSmall,
            DropdownMenuItem: DropdownMenuItem,
            MentionsPicker: MentionsPicker,
            MediaDeleteButton: defineAsyncComponent(() => {
                return import('@D/components/timeline/editor/buttons/MediaDeleteButton.vue');
            }),
            MediaBlurOverlay: defineAsyncComponent(() => {
                return import('@D/components/timeline/editor/animations/MediaBlurOverlay.vue');
            }),
            PostPollForm: defineAsyncComponent(() => {
                return import('@D/components/timeline/editor/poll/PostPollForm.vue');
            }),
            PostGifForm: defineAsyncComponent(() => {
                return import('@D/components/timeline/editor/gif/PostGifForm.vue');
            }),
            PostRecordingForm: defineAsyncComponent(() => {
                return import('@D/components/timeline/editor/recording/PostRecordingForm.vue');
            }),
            PostGifPreview: defineAsyncComponent(() => {
                return import('@D/components/timeline/editor/preview/gif/PostGifPreview.vue');
            }),
            PostDocumentPreview: defineAsyncComponent(() => {
                return import('@D/components/timeline/editor/preview/document/PostDocumentPreview.vue');
            }),
            PostVideoPreview: defineAsyncComponent(() => {
                return import('@D/components/timeline/editor/preview/video/PostVideoPreview.vue');
            }),
            MediaFileDropper: defineAsyncComponent(() => {
                return import('@D/components/timeline/editor/parts/MediaFileDropper.vue');
            }),
            EmojisPicker: defineAsyncComponent(() => {
                return import('@D/components/emojis/EmojisPicker.vue');
            }),
            PublicationQuote: defineAsyncComponent(() => {
                return import('@D/components/timeline/feed/parts/quote/PublicationQuote.vue');
            }),
            PostLinkSnapshotPreview: defineAsyncComponent(() => {
                return import('@D/components/timeline/editor/preview/link/PostLinkSnapshotPreview.vue');
            })
        }
    });
</script>
