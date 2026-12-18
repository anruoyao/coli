<template>
	<div class="story-composer" @click.capture="dismissEmojiPickerOutside" @focusout="dismissEmojiPickerOnFocusLeave" @keydown.esc="handleEmojiEscape">
		<form class="story-composer__form" v-on:submit.prevent="submitForm">
			<div class="story-composer__workspace">
				<section class="story-composer__preview-pane" :aria-label="$t('story.editor.preview_label')">
					<div class="story-composer__preview-heading">
						<span>{{ $t('story.editor.preview_label') }}</span>
						<span>{{ $t('story.editor.format_hint') }}</span>
					</div>
					<div class="story-composer__portrait" :class="{ 'is-empty': !storyMedia }">
						<template v-if="storyMedia">
							<img class="story-composer__media" :src="storyMedia.source_url" alt="">
							<DsIconButton
								class="story-composer__remove-media"
								:label="$t('story.editor.remove_media')"
								icon="x"
								variant="secondary"
								size="sm"
								:disabled="state.isSubmitting || state.isDeleting"
								v-on:click="deleteStoryMedia"
							/>
							<VideoDurationTime v-if="isVideo" class="story-composer__video-duration" :video-duration="storyMedia.duration" />
						</template>
						<div v-else-if="state.isUploading" class="story-composer__uploading" role="status">
							<span class="story-composer__upload-mark" aria-hidden="true"><i></i><i></i><i></i></span>
							<strong>{{ $t('labels.uploading') }}</strong>
							<div class="story-composer__progress" role="progressbar" :aria-label="$t('story.editor.upload_progress')" :aria-valuenow="uploadProgress" aria-valuemin="0" aria-valuemax="100">
								<span :style="{ width: `${uploadProgress}%` }"></span>
							</div>
							<small>{{ uploadProgress }}%</small>
						</div>
						<StoryDropper v-else v-on:select="selectStoryMedia" v-on:upload="handleMediaUpload" />
					</div>
				</section>

				<section class="story-composer__editor-pane">
					<StoryEditorHeader :user-data="userData" />
					<div class="story-composer__caption">
						<div class="story-composer__field-heading">
							<label :for="captionId">{{ $t('story.editor.caption_label') }}</label>
							<span>{{ contentLength }}/{{ contentMax }}</span>
						</div>
						<div class="story-composer__caption-field">
							<textarea
								:id="captionId"
								ref="storyTextInputField"
								v-model="storyData.content"
								:placeholder="$t('story.editor.add_caption')"
								:disabled="state.isSubmitting"
								@beforeinput="beforeStoryInput"
								@compositionstart="beginStoryComposition"
								@compositionend="finishStoryComposition"
								@input="textInputHandler"
							/>
							<button
								class="story-composer__emoji-button"
								ref="emojiButton"
								type="button"
								:aria-label="$t('story.editor.emoji_label')"
								:aria-expanded="state.isEmojisPickerOpen"
								:aria-controls="state.isEmojisPickerOpen ? emojiPickerId : undefined"
								:disabled="state.isSubmitting"
								@click.stop="state.isEmojisPickerOpen = !state.isEmojisPickerOpen"
							>
								<SvgIcon type="line" name="face-smile" />
							</button>
						</div>
						<div v-if="state.isEmojisPickerOpen" :id="emojiPickerId" class="story-composer__emoji-picker">
							<EmojisPicker compact v-on:pick="insertStoryEmoji" v-on:close="state.isEmojisPickerOpen = false" />
						</div>
						<MentionsPicker v-on:select="selectMention" classes="story-composer__mentions" />
					</div>
					<StoryPrivacyInfo />
					<div class="story-composer__actions">
						<DsButton
							class="story-composer__publish"
							:disabled="!isFormValid || state.isUploading || state.isDeleting || state.isSubmitting"
							:loading="state.isSubmitting"
							block
							variant="primary"
							size="lg"
							type="submit"
						>
							{{ $t('story.editor.publish_story') }}
						</DsButton>
					</div>
				</section>
			</div>
			<input v-on:change="handleMediaSelect" type="file" accept="image/*, video/*" ref="storyMediaFileInput" class="story-composer__file-input" tabindex="-1" aria-hidden="true">
		</form>
	</div>
</template>

<script>
	import { defineComponent, reactive, ref, computed, defineAsyncComponent, onMounted, useId } from 'vue';
	
	import { useInputHandlers } from '@/kernel/vue/composables/input/index.js';
	import { checkFileSize } from '@/kernel/services/upload-limits/index.js';
	import { colibriEventBus } from '@/kernel/events/bus/index.js';

	import DsButton from '@/kernel/vue/components/design/DsButton.vue';
	import DsIconButton from '@/kernel/vue/components/design/DsIconButton.vue';
	import StoryPrivacyInfo from './parts/StoryPrivacyInfo.vue';
	import StoryEditorHeader from './parts/StoryEditorHeader.vue';
	import StoryDropper from './parts/StoryDropper.vue';
	import MentionsPicker from '@D/components/mentions/MentionsPicker.vue';

	export default defineComponent({
		props: {
			editorStore: { type: Object, required: true },
			userData: { type: Object, required: true },
		},
		setup: function(props, context) {
			const storiesEditorStore = props.editorStore;
			const storyMediaFileInput = ref(null);
			const storyTextInputField = ref(null);
			const emojiButton = ref(null);
			const captionId = `story-caption-${useId()}`;
			const emojiPickerId = `story-emojis-${useId()}`;
			const state = reactive({
					isEmojisPickerOpen: false,
					isSubmitting: false,
					isUploading: false,
					isDeleting: false,
					isComposing: false,
					lastValidContent: storiesEditorStore.storyData.content,
					composition: null
				});

			const { autoResize, matchMention } = useInputHandlers();
			const storyData = computed(() => storiesEditorStore.storyData);
			onMounted(() => autoResize(storyTextInputField.value));
			const contentMax = Number(embedder('config.validation.story.content.max', 2200)) || 2200;
			const characterCount = value => Array.from(String(value || '')).length;
			const limitedReplacement = (value, start, end, insertion, atomic = false) => {
				const before = value.slice(0, start);
				const after = value.slice(end);
				const available = Math.max(0, contentMax - characterCount(before) - characterCount(after));
				const characters = Array.from(insertion);
				if (atomic && characters.length > available) return null;
				const accepted = characters.slice(0, available).join('');
				return { value: `${before}${accepted}${after}`, caret: before.length + accepted.length };
			};
			const setBusy = value => context.emit('busy-change', value);
			const updateMentionSuggestions = () => {
				const mentionMatch = matchMention(storyTextInputField.value);
				if (mentionMatch) colibriEventBus.emit('editor:mention-input', mentionMatch.username);
			};
			const commitCaption = (value, caret, suggest = true) => {
				const input = storyTextInputField.value;
				storyData.value.content = value;
				state.lastValidContent = value;
				if (!input) return;
				input.value = value;
				if (caret !== undefined) input.setSelectionRange(caret, caret);
				autoResize(input);
				if (suggest) updateMentionSuggestions();
			};

			const handleMediaUpload = async (file) => {
				if (!file || state.isUploading || state.isDeleting || state.isSubmitting) return;
				state.isUploading = true;
				setBusy(true);
				try {
					const type = file.type.startsWith('video/') ? 'video' : 'image';
					const sizeCheck = await checkFileSize(file, type);
					if (!sizeCheck.ok) {
						toastError(sizeCheck.message);
						return;
					}
					await storiesEditorStore.uploadMedia(file);
				} catch (e) {
					toastError(e.message);
				} finally {
					state.isUploading = false;
					setBusy(false);
				}
			}

			return {
				captionId,
				emojiPickerId,
				contentMax,
				contentLength: computed(() => Array.from(storyData.value.content).length),
				state: state,
				storyMedia: computed(() => {
					return storiesEditorStore.storyMedia;
				}),
				isVideo: computed(() => {
					return storiesEditorStore.storyMedia?.type === 'video';
				}),
				uploadProgress: computed(() => {
					return storiesEditorStore.uploadProgress;
				}),
				isFormValid: computed(() => {
					return storiesEditorStore.isFormValid;
				}),
				storyData: storyData,
				storyMediaFileInput,
				storyTextInputField: storyTextInputField,
				emojiButton,
				dismissEmojiPickerOutside: (event) => {
					if (state.isEmojisPickerOpen && !event.target.closest?.('.story-composer__emoji-button, .story-composer__emoji-picker')) {
						state.isEmojisPickerOpen = false;
					}
				},
				dismissEmojiPickerOnFocusLeave: (event) => {
					if (state.isEmojisPickerOpen && event.relatedTarget && !event.currentTarget.contains(event.relatedTarget)) {
						state.isEmojisPickerOpen = false;
					}
				},
				handleEmojiEscape: (event) => {
					if (!state.isEmojisPickerOpen || state.isComposing || event.isComposing) return;
					event.preventDefault();
					event.stopPropagation();
					state.isEmojisPickerOpen = false;
					emojiButton.value?.focus();
				},
				insertStoryEmoji: (emojiSymbol) => {
					const input = storyTextInputField.value;
					if (!input) return;
					const result = limitedReplacement(input.value, input.selectionStart, input.selectionEnd, emojiSymbol, true);
					if (result) commitCaption(result.value, result.caret);
					else toastError(__t('story.editor.caption_limit_reached'));
					state.isEmojisPickerOpen = false;
					input.focus();
				},
				submitForm: async () => {
					if (state.isSubmitting || state.isUploading || state.isDeleting || !storiesEditorStore.isFormValid) return;
					setBusy(true);
					try {
						state.isSubmitting = true;
						await storiesEditorStore.publishStory();

						toastSuccess(__t('toast.story.story_published'));

						storiesEditorStore.resetEditor();
					} catch (e) {
						toastError(e.message || __t('pages.error'));
						return;
					} finally {
						state.isSubmitting = false;
						setBusy(false);
					}
					context.emit('published');
				},
				deleteStoryMedia: async () => {
					if (state.isDeleting || state.isSubmitting || state.isUploading) return;
					state.isDeleting = true;
					setBusy(true);
					try {
						await storiesEditorStore.deleteMedia();
					} catch (e) {
						toastError(e.message);
					} finally {
						state.isDeleting = false;
						setBusy(false);
					}
				},
				selectStoryMedia: () => {
					storyMediaFileInput.value.click();
				},
				handleMediaUpload: handleMediaUpload,
				handleMediaSelect: async (event) => {
					const [file] = event.target.files || [];
					event.target.value = '';
					if (file) handleMediaUpload(file);
				},
				beforeStoryInput: (event) => {
					if (state.isComposing || event.isComposing || !event.cancelable || !event.inputType?.startsWith('insert')) return;
					const input = storyTextInputField.value;
					const insertion = event.data ?? event.dataTransfer?.getData('text/plain');
					if (!input || typeof insertion !== 'string') return;
					const raw = `${input.value.slice(0, input.selectionStart)}${insertion}${input.value.slice(input.selectionEnd)}`;
					if (characterCount(raw) <= contentMax) return;
					event.preventDefault();
					const result = limitedReplacement(input.value, input.selectionStart, input.selectionEnd, insertion);
					commitCaption(result.value, result.caret);
				},
				beginStoryComposition: () => {
					state.isComposing = true;
					const input = storyTextInputField.value;
					state.composition = input ? { value: input.value, start: input.selectionStart, end: input.selectionEnd } : null;
				},
				finishStoryComposition: (event) => {
					state.isComposing = false;
					const input = storyTextInputField.value;
					if (!input) return;
					if (characterCount(input.value) > contentMax && state.composition && typeof event.data === 'string') {
						const result = limitedReplacement(state.composition.value, state.composition.start, state.composition.end, event.data);
						commitCaption(result.value, result.caret);
					} else {
						state.lastValidContent = input.value;
						storyData.value.content = input.value;
						autoResize(input);
					}
					state.composition = null;
					updateMentionSuggestions();
				},
				textInputHandler: (event) => {
					if (state.isComposing || event?.isComposing) return;
					const input = storyTextInputField.value;
					if (characterCount(input.value) > contentMax) {
						const caret = Math.min(input.selectionStart, state.lastValidContent.length);
						commitCaption(state.lastValidContent, caret);
					} else {
						storyData.value.content = input.value;
						state.lastValidContent = input.value;
					}

					autoResize(storyTextInputField.value);
					updateMentionSuggestions();
				},
				selectMention: (username) => {
					const input = storyTextInputField.value;
					const mentionMatch = matchMention(input);
					if (!mentionMatch) return;

					const result = limitedReplacement(input.value, mentionMatch.start, mentionMatch.end, `@${username}`, true);
					if (result) commitCaption(result.value, result.caret, false);
					else toastError(__t('story.editor.caption_limit_reached'));
					input.focus();
				}
			};
		},
		components: {
			DsButton,
			DsIconButton,
			EmojisPicker: defineAsyncComponent(() => {
                return import('@D/components/emojis/EmojisPicker.vue');
            }),
			StoryPrivacyInfo: StoryPrivacyInfo,
			StoryEditorHeader: StoryEditorHeader,
			StoryDropper: StoryDropper,
			VideoDurationTime: defineAsyncComponent(() => {
                return import('@/kernel/vue/components/media/video/VideoDurationTime.vue');
            }),
			MentionsPicker: MentionsPicker
		},
		emits: ['busy-change', 'published']
	});
</script>

<style src="./story-composer.css"></style>
