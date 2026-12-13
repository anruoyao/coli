import { defineStore } from 'pinia';
import { fetchDraftPost } from '@/kernel/vue/composables/editor-draft/index.js';
import { PostType } from '@/kernel/enums/post/post.type.js';

const usePostEditorStore = defineStore('mobile_post_editor_store', {
    state: function() {
		return {
            draftPost: {},
            preservedPostData: {

            },
            quotedPost: null,
            mentionName: null,
            initialType: PostType.TEXT,
            marks: {
                contentRating: 'general',
                isAiGenerated: false
            }
		}
	},
    getters: {
        pollChoices: (state) => {
            return state.draftPost.relations.poll.choices;
        },
        isSensitive: (state) => {
            return state.marks.contentRating !== 'general';
        },
        isAiGenerated: (state) => {
            return state.marks.isAiGenerated;
        }
    },
    actions: {
        fetchDraftPost,
        pollHasChoices: function() {
            return (this.draftPost?.relations?.poll?.choices?.length > 0);
        },
        setPollChoices: function(choicesArr) {
            this.draftPost.relations.poll.choices = choicesArr;
        },
        resetDraftPost: function() {
            this.draftPost = this.getDraftPostDefaultValue();
        },
        setDraftPost: function(postData) {
            this.draftPost = postData;
        },
        finishEditing: function() {
            this.initialType = PostType.TEXT;
            this.mentionName = null;
            this.marks.contentRating = 'general';
            this.marks.isAiGenerated = false;
            this.preservedPostData = {};
            this.resetDraftPost();
        },
        getDraftPostDefaultValue: function() {
            let content = '';

            if(this.mentionName) {
                content = `@${this.mentionName} `;
            }

            return {
                content: content,
                type: PostType.TEXT,
                relations: {},
                ...this.preservedPostData
            };
        }
    }
});

export { usePostEditorStore };
