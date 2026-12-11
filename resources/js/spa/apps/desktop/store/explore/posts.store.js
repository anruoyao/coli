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
			update: [],
			filter: {
				page: 1
			}
		}
	},
    actions: {
		updateFeed: async function() {
            await colibriAPI().explore().params({
                filter: {
                    onset: this.posts.at(0).id
                }
            }).sendTo('posts').then((response) => {
                this.update = response.data.data;
            }).catch((error) => {
                if(error.response) {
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
				filter: this.filter
			}).sendTo('posts');
		},
		fetchPosts: async function() {
            this.error = false;
			await this.makeLoadRequest().then((response) => {
				this.posts = response.data.data;
			});
		},
		loadMorePosts: async function() {
            this.error = false;
			return await this.makeLoadRequest().then((response) => {
				let posts = response.data.data;
				
				if (posts.length) {	
					this.posts = this.posts.concat(posts);
					return true;
				}

				return false;
			}).catch(() => {
                this.error = true;
                this.filter.page = Math.max(1, this.filter.page - 1);
				return false;
			});
		},
		getLastPostId: function() {
			return this.posts.at(-1).id;
		},
		resetFilter: function() {
			this.filter = {
				page: 1
			};
		}
    }
});

export { useExplorePostsStore };