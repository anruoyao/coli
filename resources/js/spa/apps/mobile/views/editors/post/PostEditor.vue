<template>
	<div class="night-editor night-editor--mobile flex flex-col fixed inset-0 z-50 bg-bg-pr" v-bind:class="{ 'pb-5': $isStandalone() }">
		<div class="shrink-0">
			<Toolbar v-bind:title="$t('editor.new_post')" v-on:close="leaveEditor"></Toolbar>
		</div>
		<Border height="h-2" opacity="opacity-60"></Border>
        <div v-if="state.isLoading" class="p-4"><DsSkeleton variant="rect" height="160px" :label="$t('cosplay.loading')" /></div>
		<div v-else class="night-editor-scroll flex-1 overflow-y-auto">
            <header class="night-editor-header"><p class="night-eyebrow">{{ $t('pages.creator_studio') }}</p><h1>{{ $t('pages.create_title') }}</h1></header>
			<div class="flex flex-col">
                <section class="night-editor-section">
                    <label class="night-editor-label" :for="contentId">{{ $t('pages.story_section') }}</label>
					<textarea :id="contentId" :aria-invalid="!!fieldErrors.content" :aria-describedby="fieldErrors.content ? contentId + '-error' : undefined" :disabled="state.postSubmitting" ref="contentInput"
						v-model="postData.content"
						v-on:input="textInputHandler"
						class="resize-none w-full leading-normal bg-transparent text-title-3 text-lab-pr2 outline-hidden placeholder:font-light placeholder:text-title-3"
                    v-bind:placeholder="$t('editor.post_text_input_placeholder')"></textarea>
                    <TagEditor v-model="postData.content" :input="contentInput" :disabled="state.postSubmitting" />
                    <p v-if="fieldErrors.content" :id="contentId + '-error'" class="ds-field-error" role="alert">{{ [].concat(fieldErrors.content)[0] }}</p>
                </section>
                <section class="night-editor-section"><h2>{{ $t('pages.media_section') }}</h2>
                    <button v-if="!postHasMedia" type="button" class="night-upload-trigger" :disabled="postMediaButtonStatus(PostType.IMAGE)" @click="selectImage"><span>{{ $t('pages.upload_images') }}</span><span class="ds-muted">{{ $t('pages.upload_caption') }}</span></button>
                </section>
				<div class="shrink-0">
					<template v-if="postHasMedia">
						<template v-if="PostTypeUtils.isImage(postData.type)">
							<PostImagePreview v-bind:postMedia="postMedia" v-on:delete="deletePostMedia"></PostImagePreview>
						</template>
						<template v-if="PostTypeUtils.isVideo(postData.type)">
							<PostVideoPreview v-bind:postMedia="postMedia" v-on:delete="deletePostMedia"></PostVideoPreview>
						</template>
						<template v-else-if="PostTypeUtils.isDocument(postData.type) || PostTypeUtils.isAudio(postData.type)">
                            <PostDocumentPreview v-bind:postMedia="postMedia" v-on:delete="deletePostMedia"></PostDocumentPreview>
                        </template>

						<template v-else-if="PostTypeUtils.isGif(postData.type)">
                            <PostGifPreview v-bind:postMedia="postMedia" v-on:delete="deletePostMedia"></PostGifPreview>
                        </template>
					</template>

					<div v-if="isAiGeneratedPost" class="block px-6 pb-2">
						<div class="text-cap-s text-lab-sc font-medium">
							{{ $t('labels.ai_generated') }}
						</div>
					</div>
				</div>
                <section class="night-editor-section"><h2>{{ $t('pages.archive_section') }}</h2><CosplayArchiveFields v-model="cosplay" :errors="fieldErrors" /></section>

			</div>
		</div>
		<div v-if="state.uploadProgress" role="progressbar" :aria-label="$t('labels.uploading')" :aria-valuenow="state.uploadProgress" aria-valuemin="0" aria-valuemax="100">
			<div class="flex">
				<div class="flex-1 bg-fill-tr h-1">
					<div class="bg-green-900 min-w-10 h-full" v-bind:style="{ width: state.uploadProgress + '%' }"></div>
				</div>
			</div>
		</div>
		<div class="shrink-0 px-6 pt-4 pb-4 mb-safe-bottom">
			<div class="night-editor-tools mb-2">
				<PrimaryIconButton :aria-label="$t('editor.main_menu.image.title')" v-on:click="selectImage" v-bind:disabled="postMediaButtonStatus(PostType.IMAGE)" iconName="image-01" iconType="line" buttonColor="text-lab-pr3"></PrimaryIconButton>
				<PrimaryIconButton :aria-label="$t('editor.main_menu.video.title')" v-on:click="selectVideo" v-bind:disabled="postMediaButtonStatus(PostType.VIDEO)" iconName="video-recorder" iconType="line" buttonColor="text-lab-pr3"></PrimaryIconButton>
				<PrimaryIconButton :aria-label="$t('editor.main_menu.audio.title')" v-on:click="selectAudio" v-bind:disabled="postMediaButtonStatus(PostType.AUDIO)" iconName="music-note-01" iconType="line" buttonColor="text-lab-pr3"></PrimaryIconButton>
				<PrimaryIconButton :aria-label="$t('editor.main_menu.poll.title')" v-on:click="createPoll" v-bind:disabled="postMediaButtonStatus(PostType.POLL)" iconName="bar-chart-12" iconType="line" buttonColor="text-lab-pr3"></PrimaryIconButton>
				<PrimaryIconButton :aria-label="$t('editor.main_menu.gif.title')" v-on:click="toggleGifPicker" v-bind:disabled="postMediaButtonStatus(PostType.GIF)" iconName="gif" iconType="line" buttonColor="text-lab-pr3"></PrimaryIconButton>
				<PrimaryIconButton :aria-label="$t('labels.text_formatting')" v-on:click="toggleCheatSheet" iconName="type-01" iconType="line" buttonColor="text-lab-pr3"></PrimaryIconButton>
				<PrimaryIconButton :aria-label="$t('pages.post_actions')" v-on:click="toggleMarksMenu" iconType="line" v-bind:buttonColor="(isSensitivePost || isAiGeneratedPost) ? 'text-brand-900' : 'text-lab-pr3'" iconName="circle-dots"></PrimaryIconButton>


			</div>

			<div class="night-editor-actions">
                <DsButton variant="secondary" :disabled="state.postSubmitting || state.isLoading || !!state.uploadProgress" @click="saveDraft">{{ $t('pages.save_draft') }}</DsButton>
                <DsButton :loading="state.postSubmitting" :disabled="state.isLoading || !!state.uploadProgress" @click="submitForm">{{ $t('editor.publish') }}</DsButton>
                <p v-if="draftStatus" class="night-editor-status" role="status">{{ $t(draftStatus) }}</p>
                <p v-if="draftError" class="ds-field-error" role="alert">{{ $t(draftError) }}</p>
            </div>
            <p class="ds-field-error mb-2" role="alert" v-if="validationError">
				{{ validationError }}
			</p>

			<p  v-if="userData.is_author" class="text-par-s text-lab-sc">
				{{ $t('editor.post_privacy') }}
			</p>
			<p v-else class="text-par-s text-lab-sc">
				{{ $t('editor.post_author_note') }} <a v-bind:href="$getRoute('become_author')" class="hover:underline text-brand-900">{{ $t('labels.learn_more') }}</a>
			</p>
		</div>
		<SensitivePostTape v-if="isSensitivePost"></SensitivePostTape>

		<div class="hidden">
			<input v-on:change="onImageSelect" type="file" accept="image/*" ref="imageFileInput">
			<input v-on:change="onVideoSelect" type="file" accept="video/*" ref="videoFileInput">
			<input v-on:change="onAudioSelect" type="file" accept="audio/*" ref="audioFileInput">
		</div>
	</div>


	<GIFPicker v-on:select="selectGif" v-if="state.isGifPickerOpen" v-on:close="state.isGifPickerOpen = false"></GIFPicker>

	<PollEditor v-if="postHasPoll" v-on:leave="leaveEditor"></PollEditor>

	<ActionSheet v-if="state.isMarksMenuOpen" v-on:close="toggleMarksMenu" v-bind:isMuted="true">
		<div v-on:click.stop class="h-full overflow-y-auto">
			<div class="mb-4">
				<ActionSheetGroup>
					<ActionSheetItem
						v-on:click="markPostAsSensitive"
						iconName="alert-triangle"
					v-bind:textLabel="(isSensitivePost ? $t('editor.unmark_sensitive') : $t('editor.mark_sensitive'))"></ActionSheetItem>
					<ActionSheetItem
						v-on:click="markPostAsAiGenerated"
						iconName="cpu-chip-02"
					v-bind:textLabel="(isAiGeneratedPost ? $t('editor.unmark_ai_generated') : $t('editor.mark_ai_generated'))"></ActionSheetItem>
				</ActionSheetGroup>
			</div>
		</div>
	</ActionSheet>

	<div v-if="state.isCheatSheetOpen" class="fixed inset-0 z-50 flex flex-col justify-end" v-on:click="toggleCheatSheet">
		<div class="absolute inset-0 bg-black/40"></div>
		<div v-on:click.stop class="relative bg-bg-pr rounded-t-2xl max-h-[70vh] overflow-y-auto px-5 pt-5 pb-8 mb-safe-bottom">
			<div class="flex items-center justify-between mb-4">
				<h4 class="text-par-m font-semibold text-lab-pr2">
					{{ $t('labels.text_formatting') }}
				</h4>
				<PrimaryIconButton :aria-label="$t('labels.text_formatting')" v-on:click="toggleCheatSheet" iconName="x" buttonColor="text-lab-pr3"></PrimaryIconButton>
			</div>
			<MarkdownCheatSheet></MarkdownCheatSheet>
		</div>
	</div>
</template>


<script>
    import { DsButton, DsSkeleton } from '@/kernel/vue/components/design/index.js';
    import { useEditorDraft } from '@/kernel/vue/composables/editor-draft/index.js';
    import TagEditor from '@/kernel/vue/components/tags/TagEditor.vue';
    import CosplayArchiveFields from '@/kernel/vue/components/cosplay/CosplayArchiveFields.vue';
	import { defineComponent, reactive, ref, defineAsyncComponent, computed, onMounted, useId } from 'vue';
	import { useRouter } from 'vue-router';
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
	import ActionSheet from '@M/components/general/sheets/ActionSheet.vue';
	import ActionSheetItem from '@M/components/general/sheets/ActionSheetItem.vue';
	import ActionSheetGroup from '@M/components/general/sheets/ActionSheetGroup.vue';
	import Border from '@/kernel/vue/components/general/Border.vue';

	export default defineComponent({
		setup: function() {
			const postEditorStore = usePostEditorStore();
			const imageFileInput = ref(null);
			const videoFileInput = ref(null);
			const audioFileInput = ref(null);
			const contentInput = ref(null);
			const authStore = useAuthStore();
			const router = useRouter();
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

			const state = reactive({
                isLoading: true,
				postSubmitting: false,
				uploadProgress: 0,
				isGifPickerOpen: false,
				isMarksMenuOpen: false,
				isCheatSheetOpen: false,
			});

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
                    marks: {
                        is_sensitive: postEditorStore.isSensitive,
                        is_ai_generated: postEditorStore.isAiGenerated
                    }
                };

                if (postEditorStore.cosplay !== undefined) {
                    formData.cosplay = postEditorStore.cosplay;
                }

                return formData;
            }

			onMounted(async function() {
                await postEditorStore.fetchDraftPost();
                restoreDraft();
                state.isLoading = false;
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

			const submitForm = async () => {
                if (state.postSubmitting || state.uploadProgress || state.isLoading) return;
                state.postSubmitting = true;
                validationError.value = '';
                fieldErrors.value = {};

                await colibriAPI().postEditor().with(getFormSubmitData()).sendTo('create').then((response) => {
                    clearDraft();
					postEditorStore.finishEditing();

					autoResize(contentInput.value);

					leaveEditor();

                    timelineStore.prependPost(response.data.data);

					toastSuccess(__t('toast.post_published'));
                }).catch((error) => {
                    fieldErrors.value = error.response?.data?.errors || {};
                    validatePost(error.response?.data?.message || __t('pages.publish_failed'));
                });

                state.postSubmitting = false;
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
                draftStatus, draftError, saveDraft, fieldErrors, contentId,
                cosplay: computed({
                    get: () => postEditorStore.cosplay,
                    set: value => { postEditorStore.cosplay = value; }
                }),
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
				markPostAsSensitive: () => {
					postEditorStore.markPostAsSensitive();
					state.isMarksMenuOpen = false;
				},
				markPostAsAiGenerated: () => {
					postEditorStore.markPostAsAiGenerated();
					state.isMarksMenuOpen = false;
				},
				isSensitivePost: computed(() => {
					return postEditorStore.isSensitive;
				}),
				isAiGeneratedPost: computed(() => {
					return postEditorStore.isAiGenerated;
				}),
				toggleMarksMenu: () => {
					state.isMarksMenuOpen = ! state.isMarksMenuOpen;
				},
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
				postMediaButtonStatus: (postType = null) => {
					// Disable media button if post is being submitted
					if (state.postSubmitting || state.uploadProgress) {
						return true;
					}
					else {
						// For text posts, media button is always enabled
						if(PostTypeUtils.isText(postData.value.type)) {
							return false;
						}
						else {
							// For image posts, enable media button only if both
							// current and target types are images

							if (PostTypeUtils.isImage(postData.value.type) && PostTypeUtils.isImage(postType)) {
								return false;
							}

							// Otherwise disable if post type is set
							return !!postData.value.type;
						}
					}
				},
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
            TagEditor, CosplayArchiveFields, DsButton, DsSkeleton,
			Toolbar: Toolbar,
			PrimaryIconButton: PrimaryIconButton,
			ActionSheet: ActionSheet,
			ActionSheetItem: ActionSheetItem,
			ActionSheetGroup: ActionSheetGroup,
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
