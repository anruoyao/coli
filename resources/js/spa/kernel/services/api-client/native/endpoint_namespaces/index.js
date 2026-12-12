export default {
    translations: function() {
        this.namespace = 'translations';

        return this;
    },
    bootstrap: function() {
        this.namespace = 'bootstrap';

        return this;
    },
    guest: function() {
        // 访客公开只读 API（v1）：未登录 boot 与访客视图统一走该 namespace
        this.namespace = 'guest/v1';

        return this;
    },
    admin: function() {
        this.namespace = 'admin';

        return this;
    },
    stories: function() {
        this.namespace = 'stories';

        return this;
    },
    wallet: function() {
        this.namespace = 'wallet';

        return this;
    },
    messenger: function() {
        this.namespace = 'messenger';

        return this;
    },
    userAuth: function() {
        this.namespace = 'auth';

        return this;
    },
    userTimeline: function() {
        this.namespace = 'timeline';

        return this;
    },
    configs: function() {
        this.namespace = 'configs';

        return this;
    },
    userSettings: function() {
        this.namespace = 'settings';

        return this;
    },
    userProfile: function() {
        this.namespace = 'profile';

        return this;
    },
    relations: function() {
        this.namespace = 'relations';

        return this;
    },
    marketplace: function() {
        this.namespace = 'marketplace';

        return this;
    },
    jobs: function() {
        this.namespace = 'jobs';

        return this;
    },
    commissions: function() {
        this.namespace = 'commissions';

        return this;
    },
    bookmarks: function() {
        this.namespace = 'bookmarks';

        return this;
    },
    recommendations: function() {
        this.namespace = 'recommendations';

        return this;
    },
    explore: function() {
        this.namespace = 'explore';

        return this;
    },
    search: function() {
        this.namespace = 'v1/search';

        return this;
    },
    notifications: function() {
        this.namespace = 'notifications';

        return this;
    },
    autocompletes: function() {
        this.namespace = 'autocompletes';

        return this;
    },
    translator: function() {
        this.namespace = 'translator';

        return this;
    },
    feedback: function() {
        this.namespace = 'feedback';

        return this;
    },
    ads: function() {
        this.namespace = 'ads';

        return this;
    },
    tips: function() {
        this.namespace = 'tips';

        return this;
    },
    postEditor: function() {
        this.namespace = 'post/editor';

        return this;
    },
    storyEditor: function() {
        this.namespace = 'story/editor';

        return this;
    },
    pins: function() {
        this.namespace = 'pins';

        return this;
    },
    ai: function() {
        this.namespace = 'ai';

        return this;
    },
    tags: function() {
        this.namespace = 'v1/tags';

        return this;
    },
    collections: function() {
        this.namespace = 'v1/collections';

        return this;
    },
    collectionUsers: function() {
        this.namespace = 'v1/users';

        return this;
    },
    contentTools: function() {
        this.namespace = 'v1';

        return this;
    },
    creatorEconomy: function() {
        this.namespace = 'v1';

        return this;
    }
}
