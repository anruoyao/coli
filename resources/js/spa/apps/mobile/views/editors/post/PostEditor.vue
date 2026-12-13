<template>
    <div class="night-editor night-editor--mobile flex flex-col fixed inset-0 z-50 bg-bg-pr" :class="{ 'pb-5': $isStandalone() }">
        <div class="shrink-0">
            <Toolbar :title="$t('editor.new_post')" @close="leaveEditor" />
        </div>
        <Border height="h-2" opacity="opacity-60" />
        <div v-if="state.isLoading" class="p-4"><DsSkeleton variant="rect" height="160px" :label="$t('pages.loading')" /></div>
        <div v-else class="night-editor-scroll flex-1 overflow-y-auto">
            <header class="night-editor-header">
                <p class="night-eyebrow">{{ $t('pages.creator_studio') }}</p>
                <h1>{{ $t('pages.create_title') }}</h1>
            </header>
            <GlassTabs
                v-model="activeEditorSection"
                :options="editorSections"
                :label="$t('pages.create_title')"
                size="md"
                class="ios-tabs ios-editor-tabs"
                highlight-class-name="ios-tab-selection"
                @update:model-value="scrollToEditorSection"
            />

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

            <section id="editor-media" class="night-editor-section">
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

            <section id="editor-collections" class="night-editor-section">
                <h2>{{ $t('collection.add_to_collection') }}</h2>
                <ViewportMount class="ios-editor-deferred" :eager="isCollectionFocusRequested">
                    <CollectionSelector
                        class="ios-editor-collection"
                        v-model="selectedCollectionIds"
                        :storage-key="postCollectionsStorageKey"
                        :disabled="state.postSubmitting"
                    />
                </ViewportMount>
            </section>

            <section id="editor-compliance" class="night-editor-section">
                <h2>{{ $t('compliance.rating') }}</h2>
                <ViewportMount class="ios-editor-deferred">
                    <PostComplianceFields v-model:rating="marks.contentRating" v-model:ai-generated="marks.isAiGenerated" :disabled="state.postSubmitting" />
                </ViewportMount>
            </section>

            <section id="editor-schedule" class="night-editor-section">
                <h2>Schedule</h2>
                <ViewportMount class="ios-editor-deferred">
                    <PostPublishingFields :post-data="postData" :disabled="state.postSubmitting" />
                </ViewportMount>
            </section>
        </div>

        <div v-if="state.uploadProgress" class="ios-editor-upload-progress" role="progressbar" :aria-label="$t('labels.uploading')" :aria-valuenow="state.uploadProgress" aria-valuemin="0" aria-valuemax="100">
            <div class="flex"><div class="flex-1 bg-fill-tr h-1"><div class="bg-green-900 min-w-10 h-full" :style="{ width: state.uploadProgress + '%' }"></div></div></div>
        </div>
        <div class="ios-editor-footer shrink-0 px-6 pt-4 pb-4 mb-safe-bottom">
            <div class="night-editor-tools mb-2">
                <ViewportMount class="ios-editor-action-group">
                    <GlassButtonGroup :options="mediaActionOptions" :label="$t('pages.media_section')" size="md" @select="handleMediaAction" />
                </ViewportMount>
                <PrimaryIconButton :aria-label="$t('labels.text_formatting')" @click="toggleCheatSheet" iconName="type-01" iconType="line" buttonColor="text-lab-pr3" />
            </div>

            <div class="night-editor-actions">
                <GlassButton type="button" class="ios-editor-save-button" :disabled="state.postSubmitting || state.isLoading || !!state.uploadProgress" @click="saveDraftWithToast">
                    {{ $t('pages.save_draft') }}
                </GlassButton>
                <GlassSlideToConfirm
                    :label="$t('editor.publish')"
                    :pending-label="$t('pages.loading')"
                    :success-label="$t('editor.publish')"
                    :error-label="$t('pages.publish_failed')"
                    :disabled="state.isLoading || !!state.uploadProgress || state.postSubmitting"
                    class="ios-editor-publish-slider"
                    :on-confirm="publishWithGlass"
                />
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
        <GlassToaster :toaster="editorToaster" side="top" align="end" :offset="72" :gather="false" :max-visible="2" />
        <GlassDialog v-model="state.isCheatSheetOpen" :title="$t('labels.text_formatting')" :modal="true" class="ios-editor-dialog">
            <MarkdownCheatSheet />
            <template #actions>
                <GlassButton type="button" @click="toggleCheatSheet">{{ $t('pages.close') }}</GlassButton>
            </template>
        </GlassDialog>
    </div>

    <GIFPicker v-if="state.isGifPickerOpen" @select="selectGif" @close="state.isGifPickerOpen = false" />
    <PollEditor v-if="postHasPoll" @leave="leaveEditor" />
</template>


<script>
    import PostComplianceFields from '@/kernel/vue/components/posts/PostComplianceFields.vue';
    import PostPublishingFields from '@/kernel/vue/components/editor/PostPublishingFields.vue';
    import { DsSkeleton } from '@/kernel/vue/components/design/index.js';
    import ViewportMount from '@/kernel/vue/components/general/ViewportMount.vue';
    import { createToaster, GlassButton, GlassButtonGroup, GlassDialog, GlassSlideToConfirm, GlassTabs, GlassToaster } from '@thegw/liquidglass-vue';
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
	import { colibriSounds } from '@/kernel/services/sounds/index.js';
	import { checkFileSize } from '@/kernel/services/upload-limits/index.js';
    import { useTimelineStore } from '@M/store/timeline/timeline.store.js';

	import Toolbar from '@M/components/layout/Toolbar.vue';
	import PrimaryIconButton from '@M/components/inter-ui/buttons/PrimaryIconButton.vue';
	import Border from '@/kernel/vue/components/general/Border.vue';

	export default defineComponent({
		setup: function() {
			const postEditorStore = usePostEditorStore();
            const { t } = useI18n();
            const editorToaster = createToaster({ duration: 3000 });
			const imageFileInput = ref(null);
			const videoFileInput = ref(null);
			const audioFileInput = ref(null);
            const selectedCollectionIds = ref([]);
            const activeEditorSection = ref('content');
			const contentInput = ref(null);
			const authStore = useAuthStore();
			const router = useRouter();
            const route = useRoute();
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
            const editorSections = computed(() => [
                { value: 'content', label: t('pages.story_section') },
                { value: 'media', label: t('pages.media_section') },
                { value: 'collections', label: t('collection.add_to_collection') },
                { value: 'compliance', label: t('compliance.rating') },
                { value: 'schedule', label: 'Schedule' }
            ]);
            const mediaActionOptions = computed(() => [
                { value: 'image', label: t('editor.main_menu.image.title'), disabled: postMediaButtonStatus(PostType.IMAGE) },
                { value: 'video', label: t('editor.main_menu.video.title'), disabled: postMediaButtonStatus(PostType.VIDEO) },
                { value: 'audio', label: t('editor.main_menu.audio.title'), disabled: postMediaButtonStatus(PostType.AUDIO) },
                { value: 'poll', label: t('editor.main_menu.poll.title'), disabled: postMediaButtonStatus(PostType.POLL) },
                { value: 'gif', label: t('editor.main_menu.gif.title'), disabled: postMediaButtonStatus(PostType.GIF) }
            ]);

			const state = reactive({
                isLoading: true,
				postSubmitting: false,
				uploadProgress: 0,
				isGifPickerOpen: false,
				isCheatSheetOpen: false,
			});
            const postMediaButtonStatus = postType => {
                if (state.postSubmitting || state.uploadProgress) return true;
                if (PostTypeUtils.isText(postData.value.type)) return false;
                if (PostTypeUtils.isImage(postData.value.type) && PostTypeUtils.isImage(postType)) return false;
                return Boolean(postData.value.type);
            };

			const validatePost = (message) => {
				// TODO: Add validation error to the editor store
				// Improve UX in future.

				validationError.value = message;


				try {
					colibriSounds.uiFeedback();

					navigator.vibrate([150, 50, 150]);

				} catch (error) {
					//
				}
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
                    await postEditorStore.fetchDraftPost();
                    restoreDraft();
                } catch (error) {
                    console.error('post editor init failed', error);
                } finally {
                    state.isLoading = false;
                }
                await nextTick();
                const section = route.query.section;
                const selector = { image: '.ios-editor-image:not(:disabled)', collection: '.ios-editor-collection input[type="search"]' }[section];
                if (typeof selector === 'string') document.querySelector(`.night-editor--mobile ${selector}`)?.focus();
            });

			const uploadMedia = async (mediaFile, type = 'image') => {
                if (!mediaFile || state.uploadProgress || state.postSubmitting) return;
                validationError.value = '';
                state.uploadProgress = 1;
				// 本地预检测：超出后台配置的上传大小限制时立即提示，避免无谓上传
				const sizeCheck = await checkFileSize(mediaFile, type);
				if (! sizeCheck.ok) {
                    state.uploadProgress = 0;
					validatePost(sizeCheck.message);
					return;
				}

                const formData = new FormData();
                formData.append(type, mediaFile);

                colibriAPI().postEditor().with(formData).withHeaders({
                    'Content-Type': 'multipart/form-data'
                }).uploadProgress((progressEvent) => {
                    state.uploadProgress = Math.round((progressEvent.loaded / progressEvent.total) * 100);
                }).sendTo(`media/${type}/upload`).then(async (response) => {

                    // Preserve the user's typed content: fetchDraftPost()
                    // would otherwise overwrite it with the server draft
                    postEditorStore.preservedPostData = {
                        content: postData.value.content
                    };

                    await postEditorStore.fetchDraftPost();

                    state.uploadProgress = 0;

                    resetFileInputTags();

                }).catch((error) => {
                    validatePost(error.response?.data?.message || __t('pages.upload_failed'));

                    state.uploadProgress = 0;

                    resetFileInputTags();
                });
            }

            const scrollToEditorSection = section => {
                activeEditorSection.value = section;
                nextTick(() => {
                    const behavior = window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth';
                    document.getElementById(`editor-${section}`)?.scrollIntoView({ behavior, block: 'start' });
                });
            };

            const handleMediaAction = action => {
                const actions = {
                    image: selectImage,
                    video: selectVideo,
                    audio: selectAudio,
                    poll: createPoll,
                    gif: () => { state.isGifPickerOpen = true; }
                };
                actions[action]?.();
            };

            const saveDraftWithToast = async () => {
                await saveDraft();
                if (draftError.value) editorToaster.error({ title: __t(draftError.value) });
                else editorToaster.success({ title: __t(draftStatus.value || 'pages.draft_saved') });
            };

            const publishWithGlass = async () => {
                const published = await submitForm();
                if (!published) throw new Error('Post publication failed');
            };

            const submitForm = async () => {
                if (state.postSubmitting || state.uploadProgress || state.isLoading) return false;
                state.postSubmitting = true;
                validationError.value = '';
                fieldErrors.value = {};
                let published = false;

                await colibriAPI().postEditor().with(getFormSubmitData()).sendTo('create').then((response) => {
                    clearDraft();
					postEditorStore.finishEditing();

					autoResize(contentInput.value);

					leaveEditor();

                    timelineStore.prependPost(response.data.data);

					toastSuccess(__t('toast.post_published'));
                    published = true;
                }).catch((error) => {
                    fieldErrors.value = error.response?.data?.errors || {};
                    validatePost(error.response?.data?.message || __t('pages.publish_failed'));
                });

                state.postSubmitting = false;
                return published;
            }

			const resetFileInputTags = () => {
                imageFileInput.value.value = '';
                videoFileInput.value.value = '';
                audioFileInput.value.value = '';
            }

			const leaveEditor = () => {
                router.go(-1);
            }

            return {
                marks: postEditorStore.marks,
                draftStatus, draftError, fieldErrors, contentId,
                editorToaster, editorSections, activeEditorSection, mediaActionOptions,
                isCollectionFocusRequested: computed(() => route.query.section === 'collection'),
                selectedCollectionIds, postCollectionsStorageKey, saveDraftWithToast, publishWithGlass,
                scrollToEditorSection, handleMediaAction,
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
				selectImage: function() {
					imageFileInput.value.click();
				},
				selectAudio: function() {
					audioFileInput.value.click();
				},
				selectVideo: function() {
					videoFileInput.value.click();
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
				selectGif: (gifItem) => {
				colibriAPI().postEditor().with({
					id: gifItem.id
				}).sendTo('gif/create').then((response) => {
					postEditorStore.preservedPostData = {
						content: postData.value.content
					};

					postEditorStore.fetchDraftPost();
				}).catch((error) => {
					validatePost(error.response?.data?.message || __t('pages.upload_failed'));
				});

				state.isGifPickerOpen = false;
			},
			createPoll: () => {
				colibriAPI().postEditor().sendTo('poll/create').then((response) => {
					postEditorStore.preservedPostData = {
						content: postData.value.content
					};

					postEditorStore.fetchDraftPost();
				}).catch((error) => {
					validatePost(error.response?.data?.message || __t('pages.upload_failed'));
				});
			},
				submitButtonStatus: computed(() => {
					return state.postSubmitting || state.uploadProgress;
				}),
				postMediaButtonStatus: postMediaButtonStatus,
				deletePostMedia: (mediaItem) => {
					mediaItem.deleted = true;

					colibriAPI().postEditor().with({
						id: mediaItem.id
					}).delete('media/delete').then((response) => {
						postEditorStore.preservedPostData = {
							content: postData.value.content
						};

                        postEditorStore.fetchDraftPost();
                    }).catch(error => {
                        mediaItem.deleted = false;
                        validationError.value = error.response?.data?.message || __t('pages.media_delete_failed');
                    });
				},
				toggleGifPicker: () => {
					state.isGifPickerOpen = ! state.isGifPickerOpen;
				}
			};
		},
		components: {
            TagEditor, CollectionSelector, PostComplianceFields, PostPublishingFields, DsSkeleton, ViewportMount,
            GlassButton, GlassButtonGroup, GlassDialog, GlassSlideToConfirm, GlassTabs, GlassToaster,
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
