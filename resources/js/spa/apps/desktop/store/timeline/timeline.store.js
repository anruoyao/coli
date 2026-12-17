import { defineStore } from 'pinia';
import { colibriAPI } from '@/kernel/services/api-client/native/index.js';

const useTimelineStore = defineStore('timeline_store', {
    // This is used to tell the postDeleteListener to listen to this store
    // This is used only for timeline stores, on desktop and mobile with the same logic.
    deleteAware: true,
    state: function() {
		return {
			posts: [],
            error: false,
            generation: 0,
            update: [],
			filter: {
				page: 1,
                onset: null
			}
		}
	},
    actions: {
        invalidateFeed: function() {
            this.generation++;
            this.$patch({ posts: [], error: false, update: [], filter: { page: 1, onset: null } });
        },
        updateFeed: async function() {
            let state = this;
            const generation = state.generation;

            await colibriAPI().userTimeline().params({
                filter: {
                    onset: state.posts.at(0).id
                }
            }).getFrom('feed').then((response) => {
                if (generation === state.generation) state.update = response.data.data;
            }).catch((error) => {
                if(generation === state.generation && error.response) {
                    state.update = [];
                }
            });
        },
        applyUpdate: function() {
            // Check if post already exists before adding
            // Otherwise, add the post to the beginning of the posts array.

            this.update.forEach((postItem) => {
                const exists = this.posts.slice(0, this.update.length).some((post) => {
                    return post.id === postItem.id;
                });
                
                if (! exists) {
                    this.posts.unshift(postItem);
                }
            });

            this.update = [];
        },
        initialLoad: async function() {
            this.error = false;
            let state = this;
            const generation = state.generation;

            if (! state.posts.length) {
                await this.load().then(function(response) {
                    if (generation === state.generation) state.posts = response.data.data;
                }).catch(function(error) {
                    if (generation !== state.generation) return;
                    state.error = true;
                    state.posts = [];
                });
            }
        },
        loadNextPage: async function() {
            this.filter.page += 1;
            const generation = this.generation;

            try {
                return await this.load();
            } catch (error) {
                if (generation === this.generation) this.filter.page -= 1;
                throw error;
            }
        },
        load: async function() {
            return await colibriAPI().userTimeline().params({
                filter: this.filter
            }).getFrom('feed');
        },
        appendPosts: function(posts) {
            this.posts = this.posts.concat(posts);
        },
        prependPost: function(postData) {
            this.posts.unshift(postData);

            return this.posts;
        },
        removePost: function(postId) {
            let postIndex = this.posts.findIndex((item) => {
                return item.id == postId;
            });

            if(postIndex !== -1) {
                this.posts.splice(postIndex, 1);
            }
        },
        setPostMedia: function(mediaData) {
            const postItem = this.posts.find((item) => {
                return item.id == mediaData.mediaable_id;
            });

            if(postItem?.relations?.media?.length) {
                let mediaIndex = postItem.relations.media.findIndex((item) => {
                    return item.id == mediaData.id;
                });

                if(mediaIndex !== -1) {
                    postItem.relations.media[mediaIndex] = mediaData;
                }
            }
        },
        setPostPollData: function(pollData) {
            const postItem = this.posts.find((item) => {
                return item.id == pollData.post_id;
            });

            if(postItem?.relations?.poll) {
                postItem.relations.poll = pollData;
            }
        }
    }
});

export { useTimelineStore };
