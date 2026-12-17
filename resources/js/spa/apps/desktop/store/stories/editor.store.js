import { defineStore } from 'pinia';
import { colibriAPI } from '@/kernel/services/api-client/native/index.js';
import { useStoriesStore } from '@D/store/stories/stories.store.js';

const useStoriesEditorStore = defineStore('stories_editor_store', {
	state: function() {
		return {
			opened: false,
			uploadProgress: 0,
			storyMedia: null,
			mediaDeleteFailed: false,
			storyData: {
				content: ''
			}
		}
	},
	getters: {
		isOpen: (state) => {
            return state.opened;
        },
		isFormValid: (state) => {
			return state.storyMedia !== null && !state.mediaDeleteFailed;
		}
	},
	actions: {
		openEditor: function() {
			this.opened = true;
		},
		closeEditor: function() {
			this.opened = false;
		},
		resetEditor: function() {
			this.uploadProgress = 0;
			this.storyMedia = null;
			this.mediaDeleteFailed = false;
			this.storyData = {
				content: ''
			}
		},
		publishStory: async function() {
			const state = this;
			const storiesStore = useStoriesStore();
			if (state.storyMedia) {
				await colibriAPI().storyEditor().with({
					content: state.storyData.content,
					media_id: state.storyMedia.id
				}).sendTo('create').then((response) => {
					if(response.data.data) {
						storiesStore.prependFeedItem(response.data.data);
					}
				}).catch((error) => {
					state.clearStaleMedia(error);
					throw new Error(error.response?.data?.message || error.message || 'Unable to publish story.');
				});
			}
		},
		uploadMedia: async function(mediaFile) {
			const formData = new FormData();
			const state = this;

			formData.append('media_file', mediaFile);
			
			await colibriAPI().storyEditor().with(formData).withHeaders({
				'Content-Type': 'multipart/form-data'
			}).uploadProgress((progressEvent) => {
				state.uploadProgress = Math.round((progressEvent.loaded / progressEvent.total) * 100);
			}).sendTo('media/upload').then((response) => {
				state.storyMedia = response.data.data;
				state.mediaDeleteFailed = false;
				state.uploadProgress = 0;
			}).catch((error) => {
				state.uploadProgress = 0;
				throw new Error(error.response?.data?.message || error.message || 'Unable to upload media.');
			});
		},
		deleteMedia: async function() {
			if (!this.storyMedia) return;

			try {
				await colibriAPI().storyEditor().with({ media_id: this.storyMedia.id }).delete('media/delete');
				this.storyMedia = null;
				this.mediaDeleteFailed = false;
			} catch (error) {
				this.mediaDeleteFailed = !this.clearStaleMedia(error);
				throw new Error(error.response?.data?.message || error.message || 'Unable to remove media.');
			}
		},
		clearStaleMedia: function(error) {
			if (error.response?.data?.reason !== 'story_media_changed') return false;
			this.storyMedia = null;
			this.mediaDeleteFailed = false;
			return true;
		}
	}
});

export { useStoriesEditorStore };
