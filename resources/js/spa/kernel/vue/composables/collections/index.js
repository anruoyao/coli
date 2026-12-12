import { computed, reactive } from 'vue';
import { defineStore } from 'pinia';
import { colibriAPI } from '@/kernel/services/api-client/native/index.js';

function collectionResponse(response) {
    return response.data.data;
}

function paginationResponse(response) {
    return response.data.meta || {
        current_page: 1,
        per_page: 20,
        has_more: false
    };
}

export function useCollectionsApi() {
    return {
        list: function(params = {}) {
            return colibriAPI().collections().params(params).getFrom('');
        },
        forUser: function(username, params = {}) {
            return colibriAPI().collectionUsers().params(params).getFrom(`${encodeURIComponent(username)}/collections`);
        },
        feed: function(params = {}) {
            return colibriAPI().collections().params(params).getFrom('feed');
        },
        show: function(slug, params = {}) {
            return colibriAPI().collections().params(params).getFrom(slug);
        },
        create: function(payload) {
            return colibriAPI().collections().with(payload).sendTo('');
        },
        update: function(slug, payload) {
            return colibriAPI().collections().with(payload).patchTo(slug);
        },
        addPost: function(slug, postId, payload = {}) {
            return colibriAPI().collections().with(payload).sendTo(`${slug}/posts/${postId}`);
        },
        follow: function(slug) {
            return colibriAPI().collections().sendTo(`${slug}/follow`);
        },
        unfollow: function(slug) {
            return colibriAPI().collections().delete(`${slug}/follow`);
        }
    };
}

export function useCollectionProgress() {
    const progress = reactive({ value: 0 });

    const update = function() {
        const documentHeight = document.documentElement.scrollHeight - window.innerHeight;

        progress.value = documentHeight > 0
            ? Math.min(100, Math.max(0, (window.scrollY / documentHeight) * 100))
            : 0;
    };

    return {
        progress: computed(() => progress.value),
        update: update
    };
}

export function createCollectionsStore(storeId) {
    return defineStore(storeId, {
        state: function() {
            return {
                collection: null,
                collections: [],
                pagination: {
                    current_page: 1,
                    per_page: 20,
                    has_more: false
                },
                isLoading: false,
                isLoadingMore: false,
                error: null
            };
        },
        actions: {
            reset: function() {
                this.collection = null;
                this.collections = [];
                this.pagination = {
                    current_page: 1,
                    per_page: 20,
                    has_more: false
                };
                this.isLoading = false;
                this.isLoadingMore = false;
                this.error = null;
            },
            fetchCollection: async function(slug, options = {}) {
                const page = options.page || 1;
                this.isLoading = page === 1;
                this.isLoadingMore = page > 1;
                this.error = null;

                try {
                    const response = await useCollectionsApi().show(slug, { page: page, per_page: options.per_page || 100 });
                    const collection = collectionResponse(response);

                    if (page === 1 || ! this.collection) {
                        this.collection = collection;
                    } else {
                        this.collection.posts = (this.collection.posts || []).concat(collection.posts || []);
                    }
                    this.pagination = paginationResponse(response);

                    return this.collection;
                } catch (error) {
                    this.error = error;
                    throw error;
                } finally {
                    this.isLoading = false;
                    this.isLoadingMore = false;
                }
            },
            loadMoreCollection: async function(slug) {
                if (this.isLoadingMore || ! this.pagination.has_more) {
                    return false;
                }

                await this.fetchCollection(slug, {
                    page: (this.pagination.current_page || 1) + 1,
                    per_page: this.pagination.per_page || 100
                });

                return true;
            },
            fetchCollections: async function(options = {}) {
                const page = options.page || 1;
                const request = options.username
                    ? useCollectionsApi().forUser(options.username, { page: page, per_page: options.per_page || 20 })
                    : options.feed
                        ? useCollectionsApi().feed({ page: page, per_page: options.per_page || 20 })
                        : useCollectionsApi().list({ page: page, per_page: options.per_page || 20 });

                this.isLoading = page === 1;
                this.isLoadingMore = page > 1;
                this.error = null;

                try {
                    const response = await request;
                    const collections = collectionResponse(response) || [];

                    this.collections = page === 1
                        ? collections
                        : this.collections.concat(collections);
                    this.pagination = paginationResponse(response);

                    return collections;
                } catch (error) {
                    this.error = error;
                    throw error;
                } finally {
                    this.isLoading = false;
                    this.isLoadingMore = false;
                }
            },
            loadMore: async function(options = {}) {
                if (this.isLoadingMore || ! this.pagination.has_more) {
                    return false;
                }

                const nextPage = (this.pagination.current_page || 1) + 1;

                try {
                    await this.fetchCollections({
                        ...options,
                        page: nextPage
                    });

                    return true;
                } catch (error) {
                    return false;
                }
            },
            followCollection: async function(slug) {
                const response = await useCollectionsApi().follow(slug);
                const collection = collectionResponse(response);

                this.replaceCollection(collection);

                return collection;
            },
            unfollowCollection: async function(slug) {
                const response = await useCollectionsApi().unfollow(slug);
                const data = collectionResponse(response);

                if (this.collection?.slug === slug) {
                    this.collection.followers_count = data.followers_count;
                    this.collection.is_following = false;
                }

                const listItem = this.collections.find((item) => item.slug === slug);
                if (listItem) {
                    listItem.followers_count = data.followers_count;
                    listItem.is_following = false;
                }

                return data;
            },
            createCollection: async function(payload) {
                const response = await useCollectionsApi().create(payload);
                const collection = collectionResponse(response);

                this.collections.unshift(collection);

                return collection;
            },
            addPostToCollection: async function(slug, postId, payload = {}) {
                const response = await useCollectionsApi().addPost(slug, postId, payload);
                const collection = collectionResponse(response);

                this.replaceCollection(collection);

                return collection;
            },
            updateCollection: async function(slug, payload) {
                const response = await useCollectionsApi().update(slug, payload);
                const collection = collectionResponse(response);

                this.replaceCollection(collection);

                return collection;
            },
            replaceCollection: function(collection) {
                if (! collection) {
                    return;
                }

                if (this.collection?.slug === collection.slug || this.collection?.id === collection.id) {
                    this.collection = {
                        ...this.collection,
                        ...collection
                    };
                }

                const index = this.collections.findIndex((item) => item.slug === collection.slug || item.id === collection.id);
                if (index !== -1) {
                    this.collections[index] = {
                        ...this.collections[index],
                        ...collection
                    };
                }
            }
        }
    });
}
