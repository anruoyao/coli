import { defineStore } from 'pinia';
import { colibriAPI } from '@/kernel/services/api-client/native/index.js';

const useExplorePostsStore = defineStore('explore_posts_store', {
    // 让删除帖子事件自动从推荐流中移除对应帖子
    deleteAware: true,
    state: function() {
		return {
			updateAttempts: 0,
			posts: [],
            error: false,
            generation: 0,
			update: [],
			filter: {
				page: 1
			}
		}
	},
    actions: {
		updateFeed: async function() {
            if (!this.posts.length) return;
            const generation = this.generation;
            await colibriAPI().explore().params({
                filter: {
                    ...this.filter,
                    page: 1,
                    onset: this.posts.at(0).id
                }
            }).sendTo('posts').then((response) => {
                if (generation === this.generation) this.update = response.data.data;
            }).catch((error) => {
                if(generation === this.generation && error.response) {
                    this.update = [];
                }
            });
        },
		applyUpdate: function() {
            this.update.forEach((postItem) => {
                // Check if post already exists before adding
                const exists = this.posts.slice(0, this.update.length).some((post) => {
					return post.id === postItem.id;
				});

                if (! exists) {
                    this.posts.unshift(postItem);
                }
            });

            this.update = [];
        },
		makeLoadRequest: async function () {
			return await colibriAPI().explore().with({
				filter: { ...this.filter }
			}).sendTo('posts');
		},
		fetchPosts: async function() {
            this.error = false;
            const generation = this.generation;
            try {
                const response = await this.makeLoadRequest();
                if (generation === this.generation) this.posts = response.data.data;
            } catch (error) {
                if (generation === this.generation) this.error = true;
                throw error;
            }
		},
		loadMorePosts: async function() {
            this.error = false;
            const generation = this.generation;
			return await this.makeLoadRequest().then((response) => {
                if (generation !== this.generation) return true;
				let posts = response.data.data;
				
				if (posts.length) {	
					this.posts = this.posts.concat(posts);
					return true;
				}

				return false;
			}).catch(() => {
                if (generation !== this.generation) return true;
                this.error = true;
                this.filter.page = Math.max(1, this.filter.page - 1);
				return false;
			});
		},
		getLastPostId: function() {
			return this.posts.at(-1).id;
		},
        setSource: function(source = '', refresh = false) {
            if ((this.filter.source || '') === source && !refresh) return;
            this.generation++;
            this.posts = [];
            this.update = [];
            this.error = false;
            this.filter = source ? { page: 1, source } : { page: 1 };
        },
        resetFilter: function() {
            this.generation++;
            this.filter = this.filter.source ? { page: 1, source: this.filter.source } : { page: 1 };
        }
    }
});

export { useExplorePostsStore };