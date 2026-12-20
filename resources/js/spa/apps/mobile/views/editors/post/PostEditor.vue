<template>
    <div class="mobile-composer mobile-post-composer desktop-composer-modal" :inert="!!postHasPoll || state.isGifPickerOpen">
        <ComposerToolbar :title="$t('editor.new_post')" :disabled="isBusy" @close="leaveEditor" />
        <main class="night-editor desktop-composer">
            <form class="desktop-composer__form" :aria-busy="isBusy" @submit.prevent>
                <div class="desktop-composer__body">
                    <div class="desktop-composer__byline">
                        <AvatarSmall :avatar-src="userData.avatar_url" />
                        <span class="desktop-composer__author">{{ userData.name }}</span>
                        <div class="desktop-composer__writing-tools">
                            <button type="button" :aria-label="$t('labels.text_formatting')" :title="$t('labels.text_formatting')"
                                :disabled="state.postSubmitting" @click="state.isCheatSheetOpen = true">
                                <SvgIcon name="type-01" type="line" aria-hidden="true" />
                            </button>
                            <button type="button" :aria-label="$t('dd.add_reaction')" :title="$t('dd.add_reaction')"
                                :aria-expanded="state.isEmojiPickerOpen" :disabled="state.postSubmitting" @click.stop="state.isEmojiPickerOpen = !state.isEmojiPickerOpen">
                                <SvgIcon name="face-smile" type="line" aria-hidden="true" />
                            </button>
                            <a :href="$link('guide_links.publication_rules')" target="_blank" rel="noopener noreferrer"
                                :aria-label="$t('editor.publication_guidelines')" :title="$t('editor.publication_guidelines')">
                                <SvgIcon name="arrow-up-right" type="line" aria-hidden="true" />
                            </a>
                        </div>
                    </div>
                    <div class="desktop-composer__writing-area">
                        <textarea ref="contentInput" v-model="postData.content"
                            :aria-label="$t('pages.post_story')" :aria-invalid="!!fieldErrors.content"
                            :aria-describedby="fieldErrors.content ? contentErrorId : undefined" :disabled="state.postSubmitting"
                            :placeholder="$t('editor.post_text_input_placeholder')" />
                        <TagEditor v-model="postData.content" :input="contentInput" :disabled="state.postSubmitting" />
                    </div>
                    <p v-if="fieldErrors.content" :id="contentErrorId" class="ds-field-error" role="alert">{{ [].concat(fieldErrors.content)[0] }}</p>
                    <div v-if="state.isEmojiPickerOpen" class="desktop-composer__picker">
                        <EmojisPicker compact @pick="insertEmoji" @close="state.isEmojiPickerOpen = false" />
                    </div>

                    <EditorTabs v-model="activeEditorSection" desktop />
                    <section v-if="activeEditorSection === 'image'" class="desktop-composer__media" :aria-busy="state.isLoading">
                        <div class="desktop-composer__media-tools" role="group" :aria-label="$t('pages.media_section')">
                            <button v-for="option in mediaActionOptions" :key="option.value" type="button"
                                class="desktop-composer__media-tool" :data-media="option.value"
                                :disabled="option.disabled" @click="handleMediaAction(option.value)">
                                <SvgIcon :name="option.icon" :type="option.type || 'solid'" aria-hidden="true" />
                                <span>{{ option.label }}</span>
                            </button>
                        </div>
                        <div v-if="postHasMedia" class="ios-editor-media-preview">
                            <PostImagePreview v-if="PostTypeUtils.isImage(postData.type)" :post-media="postMedia" @delete="deletePostMedia" />
                            <PostVideoPreview v-else-if="PostTypeUtils.isVideo(postData.type)" :post-media="postMedia" @delete="deletePostMedia" />
                            <PostDocumentPreview v-else-if="PostTypeUtils.isDocument(postData.type) || PostTypeUtils.isAudio(postData.type)" :post-media="postMedia" @delete="deletePostMedia" />
                            <PostGifPreview v-else-if="PostTypeUtils.isGif(postData.type)" :post-media="postMedia" @delete="deletePostMedia" />
                        </div>
                    </section>
                    <PostComplianceFields v-else-if="activeEditorSection === 'compliance'" v-model:rating="marks.contentRating"
                        v-model:ai-generated="marks.isAiGenerated" hide-rating :disabled="state.postSubmitting" />
                    <PostPublishingFields v-else-if="activeEditorSection === 'schedule'" :post-data="postData" :disabled="state.postSubmitting" />
                    <CollectionSelector v-show="activeEditorSection === 'collection'" class="ios-editor-collection desktop-composer__collections"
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
                    <p v-if="state.uploadProgress" class="desktop-composer__status" role="progressbar"
                        :aria-label="$t('labels.uploading')" :aria-valuenow="state.uploadProgress" aria-valuemin="0" aria-valuemax="100">
                        {{ $t('labels.uploading') }} {{ state.uploadProgress }}%
                    </p>
                    <p v-else-if="state.isLoading || draftStatus" class="desktop-composer__status" role="status">
                        {{ $t(state.isLoading ? 'pages.loading' : draftStatus) }}
                    </p>
                    <div class="desktop-composer__actions">
                        <DsButton variant="secondary" size="lg" :disabled="isBusy || state.isLoading" @click="saveDraftWithToast">
                            {{ $t('pages.save_draft') }}
                        </DsButton>
                        <PublishControls desktop :scheduled="!!postData.scheduled_at" :publishing="state.postSubmitting"
                            :submit="submitForm" :disabled="isBusy || state.isLoading" />
                    </div>
                </footer>
                <div class="hidden">
                    <input ref="imageFileInput" type="file" accept="image/*" @change="onImageSelect">
                    <input ref="videoFileInput" type="file" accept="video/*" @change="onVideoSelect">
                    <input ref="audioFileInput" type="file" accept="audio/*" @change="onAudioSelect">
                    <input ref="documentFileInput" type="file" @change="onDocumentSelect">
                </div>
            </form>
        </main>
        <DsModal v-model="state.isCheatSheetOpen" :title="$t('labels.text_formatting')" :close-label="$t('pages.close')">
            <MarkdownCheatSheet />
        </DsModal>
    </div>

    <GIFPicker v-if="state.isGifPickerOpen" @select="selectGif" @close="state.isGifPickerOpen = false" />
    <PollEditor v-if="postHasPoll && !state.isLoading" :submit="submitForm" :error="validationError" />
</template>


<script>
    import PostComplianceFields from '@/kernel/vue/components/posts/PostComplianceFields.vue';
    import PostPublishingFields from '@/kernel/vue/components/editor/PostPublishingFields.vue';
    import { DsButton, DsModal } from '@/kernel/vue/components/design/index.js';
    import EditorTabs from '@/kernel/vue/components/editor/EditorTabs.vue';
    import PublishControls from '@/kernel/vue/components/editor/PublishControls.vue';
    import { useI18n } from 'vue-i18n';
    import { applyInitialPostDraft, useEditorDraft } from '@/kernel/vue/composables/editor-draft/index.js';
    import TagEditor from '@/kernel/vue/components/tags/TagEditor.vue';
    import CollectionSelector from '@/kernel/vue/components/collections/CollectionSelector.vue';
	import { defineComponent, reactive, ref, defineAsyncComponent, computed, onBeforeUnmount, onMounted, nextTick, useId, watch } from 'vue';
	import { onBeforeRouteLeave, useRouter, useRoute } from 'vue-router';
	import { useInputHandlers } from '@/kernel/vue/composables/input/index.js';
	import { colibriAPI } from '@/kernel/services/api-client/native/index.js';
	import { usePostEditorStore } from '@M/store/timeline/editor.store.js';
	import { useAuthStore } from '@M/store/auth/auth.store.js';
	import { PostTypeUtils, PostType } from '@/kernel/enums/post/post.type.js';
	import { checkFileSize } from '@/kernel/services/upload-limits/index.js';
    import { useTimelineStore } from '@M/store/timeline/timeline.store.js';

	import ComposerToolbar from '@M/views/editors/parts/ComposerToolbar.vue';
	import AvatarSmall from '@M/components/general/avatars/AvatarSmall.vue';

    const pendingDraftSaves = new Map();

	export default defineComponent({
		setup: function() {
			const postEditorStore = usePostEditorStore();
            const mentionName = postEditorStore.mentionName;
            postEditorStore.finishEditing();
            if (mentionName) {
                postEditorStore.mentionName = mentionName;
                postEditorStore.resetDraftPost();
            }
            const { t } = useI18n();
			const imageFileInput = ref(null);
			const videoFileInput = ref(null);
			const audioFileInput = ref(null);
            const documentFileInput = ref(null);
            const selectedCollectionIds = ref([]);
			const contentInput = ref(null);
			const authStore = useAuthStore();
            const userId = authStore.userData?.id;
			let disposed = false;
            const isActive = () => !disposed && authStore.userData?.id === userId;
			const router = useRouter();
            const route = useRoute();
            const activeEditorSection = ref(['collection', 'compliance', 'schedule'].includes(route.query.section) ? route.query.section : 'image');
            const validationError = ref(null);
            const fieldErrors = ref({});
            const contentErrorId = `post-content-${useId()}`;
            const { draftStatus, draftError, saveDraft, restoreDraft, clearDraft, applyRestoredDraft, saveBeforeClose } =
                useEditorDraft(postEditorStore, authStore, { preserveEdits: true });
			const { autoResize, insertSymbolAtCaret } = useInputHandlers();
            const timelineStore = useTimelineStore();

			const postData = computed(() => {
                return postEditorStore.draftPost;
            });

			const userData = computed(() => {
				return authStore.userData || {};
			});
            watch(() => postData.value.content, () => autoResize(contentInput.value), { flush: 'post' });
            const postCollectionsStorageKey = computed(() => `mariawk:post-editor:collections:${userData.value?.id || 'guest'}`);
            const mediaActionOptions = computed(() => [
                { value: 'image', icon: 'image-05', label: t('editor.main_menu.image.title'), disabled: postMediaButtonStatus(PostType.IMAGE) },
                { value: 'video', icon: 'video-recorder', label: t('editor.main_menu.video.title'), disabled: postMediaButtonStatus(PostType.VIDEO) },
                { value: 'poll', icon: 'bar-chart-12', label: t('editor.main_menu.poll.title'), disabled: postMediaButtonStatus(PostType.POLL) },
                { value: 'audio', icon: 'music-note-01', label: t('editor.main_menu.audio.title'), disabled: postMediaButtonStatus(PostType.AUDIO) },
                { value: 'document', icon: 'sticker-square', label: t('editor.main_menu.document.title'), disabled: postMediaButtonStatus(PostType.DOCUMENT) },
                { value: 'gif', icon: 'gif', type: 'line', label: t('editor.main_menu.gif.title'), disabled: postMediaButtonStatus(PostType.GIF) }
            ]);

			const state = reactive({
                isLoading: true,
				postSubmitting: false,
				uploadProgress: 0,
				isGifPickerOpen: false,
				isCheatSheetOpen: false,
                isEmojiPickerOpen: false,
			});
            const isBusy = computed(() => state.postSubmitting || !!state.uploadProgress);
            onBeforeRouteLeave(() => !isBusy.value);
            onBeforeUnmount(() => {
                disposed = true;
                // Capture local edits without making the outgoing route wait for storage.
                const save = saveBeforeClose().catch(() => toastError(t('pages.draft_failed'))).finally(() => {
                    if (pendingDraftSaves.get(userId) === save) pendingDraftSaves.delete(userId);
                });
                pendingDraftSaves.set(userId, save);
                postEditorStore.mentionName = null;
            });
            const postMediaButtonStatus = postType => {
                if (state.isLoading || isBusy.value) return true;
                if (PostTypeUtils.isText(postData.value.type)) return false;
                if (PostTypeUtils.isImage(postData.value.type) && PostTypeUtils.isImage(postType)) return false;
                return Boolean(postData.value.type);
            };

			const validatePost = (message) => {
				validationError.value = message;
                toastError(message);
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

                return formData;
            }

            async function loadAttachments() {
                try {
                    await postEditorStore.fetchDraftPost({
                        initial: true,
                        isActive,
                        applyInitial: draft => applyRestoredDraft(canRestore => applyInitialPostDraft(postEditorStore, draft, canRestore)),
                    });
                } catch (error) {
                    if (isActive()) toastError(error.response?.data?.message || t('pages.draft_failed'));
                }
            }

			onMounted(async function() {
                const attachmentsReady = loadAttachments();
                void restoreDraft({
                    after: attachmentsReady,
                    previousSave: pendingDraftSaves.get(userId),
                    onLocalReady: async () => {
                        // Mention/quote entry points skip the general draft, but still need its attachments.
                        await attachmentsReady;
                        if (isActive()) state.isLoading = false;
                    },
                });
                await nextTick();
                if (!isActive()) return;
                autoResize(contentInput.value);
                if (route.query.section === 'collection') {
                    contentInput.value?.closest('.mobile-post-composer')?.querySelector('.ios-editor-collection input[type="search"]')?.focus({ preventScroll: true });
                }
            });

            const updateMedia = async (request, failure = 'pages.upload_failed') => {
                if (state.isLoading || state.uploadProgress || state.postSubmitting) return;
                const post = postData.value;
                validationError.value = '';
                state.uploadProgress = 1;
                try {
                    if (await request() === false || post !== postData.value) return;
                    await postEditorStore.fetchDraftPost();
                } catch (error) {
                    validatePost(error.response?.data?.message || __t(failure));
                } finally {
                    state.uploadProgress = 0;
                    resetFileInputTags();
                }
            };

            const uploadMedia = (mediaFile, type = 'image') => {
                if (!mediaFile) return;
                return updateMedia(async () => {
                    const sizeCheck = await checkFileSize(mediaFile, type);
                    if (!sizeCheck.ok) {
                        validatePost(sizeCheck.message);
                        return false;
                    }
                    const formData = new FormData();
                    formData.append(type, mediaFile);
                    return colibriAPI().postEditor().with(formData).withHeaders({
                        'Content-Type': 'multipart/form-data'
                    }).uploadProgress(({ loaded, total }) => {
                        if (total) state.uploadProgress = Math.max(1, Math.round(loaded / total * 100));
                    }).sendTo(`media/${type}/upload`);
                });
            };

            const selectImage = () => imageFileInput.value.click();
            const createPoll = () => updateMedia(() => colibriAPI().postEditor().sendTo('poll/create'));

            const handleMediaAction = action => {
                activeEditorSection.value = 'image';
                const actions = {
                    image: selectImage,
                    video: () => videoFileInput.value.click(),
                    audio: () => audioFileInput.value.click(),
                    document: () => documentFileInput.value.click(),
                    poll: createPoll,
                    gif: () => { state.isGifPickerOpen = true; }
                };
                actions[action]?.();
            };

            const saveDraftWithToast = async () => {
                await saveDraft();
                if (draftError.value) toastError(__t(draftError.value));
                else toastSuccess(__t(draftStatus.value || 'pages.draft_saved'));
            };

            const submitForm = async (poll = null) => {
                if (state.postSubmitting || state.uploadProgress || state.isLoading) return false;
                state.postSubmitting = true;
                validationError.value = '';
                fieldErrors.value = {};
                try {
                    const data = getFormSubmitData();
                    if (poll) {
                        data.content = poll.question;
                        data.poll_options = poll.options;
                    }
                    const response = await colibriAPI().postEditor().with(data).sendTo('create');
                    clearDraft();

					leaveEditor();

                    if (!data.scheduled_at) timelineStore.prependPost(response.data.data);

                    toastSuccess(t(data.scheduled_at ? 'editor.post_scheduled' : 'toast.post_published'));
                    return true;
                } catch (error) {
                    fieldErrors.value = error.response?.data?.errors || {};
                    validatePost(error.response?.data?.message || __t('pages.publish_failed'));
                    return false;
                } finally {
                    state.postSubmitting = false;
                }
            }

			const resetFileInputTags = () => {
                for (const input of [imageFileInput, videoFileInput, audioFileInput, documentFileInput]) {
                    if (input.value) input.value.value = '';
                }
            }

			const leaveEditor = () => {
                if (window.history.state?.back) router.back();
                else router.replace({ name: 'home_index' });
            }

            return {
                marks: postEditorStore.marks,
                draftStatus, draftError, fieldErrors, contentErrorId,
                activeEditorSection, mediaActionOptions, handleMediaAction, isBusy,
                selectedCollectionIds, postCollectionsStorageKey, saveDraftWithToast,
				leaveEditor: leaveEditor,
				state: state,
				PostTypeUtils: PostTypeUtils,
				userData: userData,
				submitForm: submitForm,
				validationError: validationError,
				postData: postData,
				contentInput: contentInput,
				videoFileInput: videoFileInput,
				imageFileInput: imageFileInput,
				audioFileInput: audioFileInput,
                documentFileInput,
                insertEmoji: symbol => {
                    const input = contentInput.value;
                    if (!input) return;
                    postData.value.content = insertSymbolAtCaret(input, symbol);
                    state.isEmojiPickerOpen = false;
                },
				onImageSelect: function(event) {
					uploadMedia(event.target.files[0], 'image');
				},
				onAudioSelect: function(event) {
					uploadMedia(event.target.files[0], 'audio');
				},
				onVideoSelect: function(event) {
					uploadMedia(event.target.files[0], 'video');
				},
                onDocumentSelect: event => uploadMedia(event.target.files[0], 'document'),
				postHasMedia: computed(() => {
					return postData.value.relations?.media?.length;
				}),
				postHasPoll: computed(() => {
					return postData.value.relations?.poll;
				}),
				postMedia: computed(() => {
					return postData.value.relations.media;
				}),
                selectGif: ({ id }) => {
                    state.isGifPickerOpen = false;
                    return updateMedia(() => colibriAPI().postEditor().with({ id }).sendTo('gif/create'));
                },
				deletePostMedia: ({ id }) => updateMedia(() => colibriAPI().postEditor().with({ id }).delete('media/delete'), 'pages.media_delete_failed'),
			};
		},
		components: {
            TagEditor, CollectionSelector, PostComplianceFields, PostPublishingFields,
            DsButton, DsModal, EditorTabs, PublishControls, ComposerToolbar, AvatarSmall,
            EmojisPicker: defineAsyncComponent(() => import('@D/components/emojis/EmojisPicker.vue')),
			MarkdownCheatSheet: defineAsyncComponent(() => {
				return import('@/kernel/vue/components/cheat-sheets/MarkdownCheatSheet.vue');
			}),
			PostImagePreview: defineAsyncComponent(() => {
				return import('@M/views/editors/post/parts/preview/PostImagePreview.vue');
			}),
			PostVideoPreview: defineAsyncComponent(() => {
				return import('@M/views/editors/post/parts/preview/PostVideoPreview.vue');
			}),
			PostDocumentPreview: defineAsyncComponent(() => {
				return import('@M/views/editors/post/parts/preview/PostDocumentPreview.vue');
			}),
			PostGifPreview: defineAsyncComponent(() => {
				return import('@M/views/editors/post/parts/preview/PostGifPreview.vue');
			}),
			GIFPicker: defineAsyncComponent(() => {
                return import('@M/components/gif/GIFPicker.vue');
            }),
			PollEditor: defineAsyncComponent(() => {
                return import('@M/views/editors/post/parts/poll/PollEditor.vue');
            }),
		}
	});
</script>

<style src="../../../../desktop/components/timeline/editor/desktop-composer.css"></style>
<style src="./mobile-post-composer.css"></style>
