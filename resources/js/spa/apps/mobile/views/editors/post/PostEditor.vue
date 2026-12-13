<template>
    <div class="night-editor night-editor--mobile flex flex-col fixed inset-0 z-50 bg-bg-pr" :inert="!!postHasPoll || state.isGifPickerOpen" :class="{ 'pb-5': $isStandalone() }">
        <div class="shrink-0">
            <Toolbar :title="$t('editor.new_post')" @close="leaveEditor" />
        </div>
        <Border height="h-2" opacity="opacity-60" />
        <div v-if="state.isLoading" class="p-4"><DsSkeleton variant="rect" height="160px" :label="$t('pages.loading')" /></div>
        <div v-else class="night-editor-scroll flex-1 overflow-y-auto">
            <section id="editor-content" class="night-editor-section">
                <h2>{{ $t('pages.story_section') }}</h2>
                <label class="night-editor-label" :for="contentId">{{ $t('pages.post_story') }}</label>
                <textarea
                    :id="contentId"
                    ref="contentInput"
                    v-model="postData.content"
                    :aria-invalid="!!fieldErrors.content"
                    :aria-describedby="fieldErrors.content ? contentId + '-error' : undefined"
                    :disabled="state.postSubmitting"
                    class="ios-editor-textarea resize-none w-full leading-normal bg-transparent text-title-3 text-lab-pr2 outline-hidden placeholder:font-light placeholder:text-title-3"
                    :placeholder="$t('editor.post_text_input_placeholder')"
                    @input="textInputHandler"
                />
                <TagEditor v-model="postData.content" :input="contentInput" :disabled="state.postSubmitting" />
                <p v-if="fieldErrors.content" :id="contentId + '-error'" class="ds-field-error" role="alert">{{ [].concat(fieldErrors.content)[0] }}</p>
            </section>

            <EditorTabs v-model="activeEditorSection" />
            <section v-show="activeEditorSection === 'image'" id="editor-media" class="night-editor-section">
                <h2>{{ $t('pages.media_section') }}</h2>
                <button
                    v-if="!postHasMedia"
                    type="button"
                    class="night-upload-trigger ios-editor-image"
                    :disabled="postMediaButtonStatus(PostType.IMAGE)"
                    @click="selectImage"
                >
                    <span>{{ $t('pages.upload_images') }}</span>
                    <span class="ds-muted">{{ $t('pages.upload_caption') }}</span>
                </button>
                <div v-if="postHasMedia" class="ios-editor-media-preview">
                    <template v-if="PostTypeUtils.isImage(postData.type)">
                        <PostImagePreview :post-media="postMedia" @delete="deletePostMedia" />
                    </template>
                    <template v-if="PostTypeUtils.isVideo(postData.type)">
                        <PostVideoPreview :post-media="postMedia" @delete="deletePostMedia" />
                    </template>
                    <template v-else-if="PostTypeUtils.isDocument(postData.type) || PostTypeUtils.isAudio(postData.type)">
                        <PostDocumentPreview :post-media="postMedia" @delete="deletePostMedia" />
                    </template>
                    <template v-else-if="PostTypeUtils.isGif(postData.type)">
                        <PostGifPreview :post-media="postMedia" @delete="deletePostMedia" />
                    </template>
                </div>
            </section>

            <section v-show="activeEditorSection === 'collection'" id="editor-collections" class="night-editor-section">
                    <CollectionSelector
                        class="ios-editor-collection"
                        v-model="selectedCollectionIds"
                        :storage-key="postCollectionsStorageKey"
                        :disabled="state.postSubmitting"
                    />
            </section>

            <section v-if="activeEditorSection === 'compliance'" id="editor-compliance" class="night-editor-section">
                <PostComplianceFields v-model:rating="marks.contentRating" v-model:ai-generated="marks.isAiGenerated" :disabled="state.postSubmitting" />
            </section>

            <section v-if="activeEditorSection === 'schedule'" id="editor-schedule" class="night-editor-section">
                <PostPublishingFields :post-data="postData" :disabled="state.postSubmitting" />
            </section>
        </div>

        <div v-if="state.uploadProgress" class="ios-editor-upload-progress" role="progressbar" :aria-label="$t('labels.uploading')" :aria-valuenow="state.uploadProgress" aria-valuemin="0" aria-valuemax="100">
            <div class="flex"><div class="flex-1 bg-fill-tr h-1"><div class="bg-green-900 min-w-10 h-full" :style="{ width: state.uploadProgress + '%' }"></div></div></div>
        </div>
        <div class="ios-editor-footer shrink-0 px-6 pt-4 pb-4 mb-safe-bottom">
            <div class="night-editor-tools mb-2">
                <div class="ios-editor-action-group" role="group" :aria-label="$t('pages.media_section')">
                    <button v-for="option in mediaActionOptions" :key="option.value" type="button"
                        :aria-label="option.label" :title="option.label" :disabled="option.disabled"
                        @click="handleMediaAction(option.value)">
                        <SvgIcon :name="option.icon" :type="option.type || 'solid'" classes="size-5" />
                    </button>
                </div>
                <PrimaryIconButton :aria-label="$t('labels.text_formatting')" @click="toggleCheatSheet" iconName="type-01" iconType="line" buttonColor="text-lab-pr3" />
            </div>

            <div class="night-editor-actions">
                <DsButton variant="secondary" :disabled="state.postSubmitting || state.isLoading || !!state.uploadProgress" @click="saveDraftWithToast">
                    {{ $t('pages.save_draft') }}
                </DsButton>
                <PublishControls :submit="submitForm" :disabled="state.isLoading || !!state.uploadProgress || state.postSubmitting" />
                <p v-if="draftStatus" class="night-editor-status" role="status">{{ $t(draftStatus) }}</p>
                <p v-if="draftError" class="ds-field-error" role="alert">{{ $t(draftError) }}</p>
            </div>
            <p v-if="validationError" class="ds-field-error mb-2" role="alert">{{ validationError }}</p>
            <p v-if="userData.is_author" class="text-par-s text-lab-sc">{{ $t('editor.post_privacy') }}</p>
            <p v-else class="text-par-s text-lab-sc">{{ $t('editor.post_author_note') }} <a :href="$getRoute('become_author')" class="hover:underline text-brand-900">{{ $t('labels.learn_more') }}</a></p>
        </div>
        <SensitivePostTape v-if="isSensitivePost" />

        <div class="hidden">
            <input ref="imageFileInput" type="file" accept="image/*" @change="onImageSelect">
            <input ref="videoFileInput" type="file" accept="video/*" @change="onVideoSelect">
            <input ref="audioFileInput" type="file" accept="audio/*" @change="onAudioSelect">
        </div>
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
    import { DsButton, DsModal, DsSkeleton } from '@/kernel/vue/components/design/index.js';
    import EditorTabs from '@/kernel/vue/components/editor/EditorTabs.vue';
    import PublishControls from '@/kernel/vue/components/editor/PublishControls.vue';
    import { useI18n } from 'vue-i18n';
    import { useEditorDraft } from '@/kernel/vue/composables/editor-draft/index.js';
    import TagEditor from '@/kernel/vue/components/tags/TagEditor.vue';
    import CollectionSelector from '@/kernel/vue/components/collections/CollectionSelector.vue';
	import { defineComponent, reactive, ref, defineAsyncComponent, computed, onMounted, nextTick, useId } from 'vue';
	import { useRouter, useRoute } from 'vue-router';
	import { useInputHandlers } from '@/kernel/vue/composables/input/index.js';
	import { colibriAPI } from '@/kernel/services/api-client/native/index.js';
	import { usePostEditorStore } from '@M/store/timeline/editor.store.js';
	import { useAuthStore } from '@M/store/auth/auth.store.js';
	import { PostTypeUtils, PostType } from '@/kernel/enums/post/post.type.js';
	import { checkFileSize } from '@/kernel/services/upload-limits/index.js';
    import { useTimelineStore } from '@M/store/timeline/timeline.store.js';

	import Toolbar from '@M/components/layout/Toolbar.vue';
	import PrimaryIconButton from '@M/components/inter-ui/buttons/PrimaryIconButton.vue';
	import Border from '@/kernel/vue/components/general/Border.vue';

	export default defineComponent({
		setup: function() {
			const postEditorStore = usePostEditorStore();
            const { t } = useI18n();
			const imageFileInput = ref(null);
			const videoFileInput = ref(null);
			const audioFileInput = ref(null);
            const selectedCollectionIds = ref([]);
			const contentInput = ref(null);
			const authStore = useAuthStore();
			const router = useRouter();
            const route = useRoute();
            const activeEditorSection = ref(['collection', 'compliance', 'schedule'].includes(route.query.section) ? route.query.section : 'image');
            const validationError = ref(null);
            const fieldErrors = ref({});
            const contentId = `post-content-${useId()}`;
            const { draftStatus, draftError, saveDraft, restoreDraft, clearDraft } = useEditorDraft(postEditorStore, authStore);
			const { autoResize } = useInputHandlers();
            const timelineStore = useTimelineStore();

			const postData = computed(() => {
                return postEditorStore.draftPost;
            });

			const userData = computed(() => {
				return authStore.userData;
			});
            const postCollectionsStorageKey = computed(() => `mariawk:post-editor:collections:${userData.value?.id || 'guest'}`);
            const mediaActionOptions = computed(() => [
                { value: 'image', icon: 'image-01', type: 'line', label: t('editor.main_menu.image.title'), disabled: postMediaButtonStatus(PostType.IMAGE) },
                { value: 'video', icon: 'video-recorder', label: t('editor.main_menu.video.title'), disabled: postMediaButtonStatus(PostType.VIDEO) },
                { value: 'audio', icon: 'music-note-01', label: t('editor.main_menu.audio.title'), disabled: postMediaButtonStatus(PostType.AUDIO) },
                { value: 'poll', icon: 'bar-chart-12', label: t('editor.main_menu.poll.title'), disabled: postMediaButtonStatus(PostType.POLL) },
                { value: 'gif', icon: 'gif', type: 'line', label: t('editor.main_menu.gif.title'), disabled: postMediaButtonStatus(PostType.GIF) }
            ]);

			const state = reactive({
                isLoading: true,
				postSubmitting: false,
				uploadProgress: 0,
				isGifPickerOpen: false,
				isCheatSheetOpen: false,
			});
            const postMediaButtonStatus = postType => {
                if (state.isLoading || state.postSubmitting || state.uploadProgress) return true;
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

			onMounted(async function() {
                try {
                    await postEditorStore.fetchDraftPost({ initial: true });
                    await restoreDraft();
                } catch (error) {
                    toastError(error.response?.data?.message || __t('pages.draft_failed'));
                } finally {
                    state.isLoading = false;
                }
                await nextTick();
                const section = route.query.section;
                const selector = { image: '.ios-editor-image:not(:disabled)', collection: '.ios-editor-collection input[type="search"]' }[section];
                if (typeof selector === 'string') document.querySelector(`.night-editor--mobile ${selector}`)?.focus();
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
					postEditorStore.finishEditing();

					autoResize(contentInput.value);

					leaveEditor();

                    timelineStore.prependPost(response.data.data);

					toastSuccess(__t('toast.post_published'));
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
                for (const input of [imageFileInput, videoFileInput, audioFileInput]) {
                    if (input.value) input.value.value = '';
                }
            }

			const leaveEditor = () => {
                if (window.history.state?.back) router.back();
                else router.replace({ name: 'home_index' });
            }

            return {
                marks: postEditorStore.marks,
                draftStatus, draftError, fieldErrors, contentId,
                activeEditorSection, mediaActionOptions, selectImage, handleMediaAction,
                selectedCollectionIds, postCollectionsStorageKey, saveDraftWithToast,
				leaveEditor: leaveEditor,
				state: state,
				PostTypeUtils: PostTypeUtils,
				PostType: PostType,
				userData: userData,
				submitForm: submitForm,
				validationError: validationError,
				postData: postData,
				contentInput: contentInput,
				videoFileInput: videoFileInput,
				imageFileInput: imageFileInput,
				audioFileInput: audioFileInput,
                isSensitivePost: computed(() => postEditorStore.isSensitive),
				toggleCheatSheet: () => {
					state.isCheatSheetOpen = ! state.isCheatSheetOpen;
				},
				textInputHandler: function() {
					autoResize(contentInput.value);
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
				postMediaButtonStatus: postMediaButtonStatus,
                deletePostMedia: ({ id }) => updateMedia(() => colibriAPI().postEditor().with({ id }).delete('media/delete'), 'pages.media_delete_failed'),
				toggleGifPicker: () => {
					state.isGifPickerOpen = ! state.isGifPickerOpen;
				}
			};
		},
		components: {
            TagEditor, CollectionSelector, PostComplianceFields, PostPublishingFields, DsSkeleton,
            DsButton, DsModal, EditorTabs, PublishControls,
			Toolbar: Toolbar,
			PrimaryIconButton: PrimaryIconButton,
			Border: Border,
			SensitivePostTape: defineAsyncComponent(() => {
				return import('@/kernel/vue/components/editor/SensitivePostTape.vue');
			}),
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
