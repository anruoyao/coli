import { eventRoutes } from '@/kernel/vue/components/events/eventRoutes';
import { createRouter, createWebHistory, START_LOCATION } from 'vue-router';

import { Layouts } from '@M/core/constants/layouts.js';
import { useAuthStore } from '@M/store/auth/auth.store.js';
import { colibriEventBus } from '@/kernel/events/bus/index.js';
import { appBootPromise } from '@M/bootstrap/boot-state.js';

const Router = createRouter({
	history: createWebHistory(),
    scrollBehavior(to, from, savedPosition) {
        if (savedPosition) {
            return { top: savedPosition.top };
        }
    },
	routes: [
        ...eventRoutes(Layouts.MAIN),
        {
            path: '/creator/analytics',
            component: () => import('@/kernel/vue/components/creator/CreatorAnalyticsDashboard.vue'),
            meta: { layout: Layouts.MAIN, auth: true },
            name: 'creator_analytics'
        },
        {
            path: '/creator/calendar',
            component: () => import('@/kernel/vue/components/creator/CreatorCalendar.vue'),
            meta: { layout: Layouts.MAIN, auth: true },
            name: 'creator_calendar'
        },
        {
            path: '/creator/earnings',
            component: () => import('@/kernel/vue/components/creator/CreatorEarningsDashboard.vue'),
            meta: { layout: Layouts.MAIN, auth: true },
            name: 'creator_earnings'
        },
        {
            path: '/wallet',
            component: function() {
                return import('@M/views/wallet/WalletIndex.vue');
            },
            alias: '/wallet',
            meta: {
                layout: Layouts.MAIN,
                auth: true,
                hideHeader: true
            },
            name: 'wallet_index',
        },
        {
            path: '/commissions',
            component: () => import('@M/views/commissions/CommissionsPage.vue'),
            meta: { layout: Layouts.MAIN, auth: false },
            name: 'commissions_index',
        },
        {
            path: '/commissions/dashboard',
            component: () => import('@M/views/commissions/CommissionsPage.vue'),
            meta: { layout: Layouts.MAIN, auth: true },
            name: 'commissions_dashboard',
        },
        {
            path: '/commissions/:uuid',
            component: () => import('@M/views/commissions/CommissionsPage.vue'),
            meta: { layout: Layouts.MAIN, auth: false },
            name: 'commissions_show',
            props: true,
        },
		{
			path: '/',
			component: () => {
				return import('@M/views/home/HomeIndex.vue');
			},
			alias: '/home',
            meta: {
                layout: Layouts.MAIN,
                auth: true
            },
            name: 'home_index'
		},
        {
			path: '/messenger',
			component: function() {
                return import('@M/views/messenger/MessengerIndex.vue');
            },
			alias: '/messenger',
            meta: {
                layout: Layouts.MESSENGER,
                auth: true
            },
            name: 'messenger_index',
            redirect: {
                name: 'messenger_inbox'
            },
            children: [
                {
                    path: 'inbox',
                    component: function() {
                        return import('@M/views/messenger/children/inbox/MessengerInbox.vue');
                    },
                    name: 'messenger_inbox'
                },
                {
                    path: 'c/:chat_id',
                    component: function() {
                        return import('@M/views/messenger/children/chat/MessengerChat.vue');
                    },
                    name: 'messenger_chat'
                },
                {
                    path: 'group/:chat_id/show',
                    component: function() {
                        return import('@M/views/messenger/children/group/MessengerGroup.vue');
                    },
                    name: 'messenger_group',
                    props: true,
                },
                {
                    path: 'groups',
                    component: function() {
                        return import('@M/views/messenger/children/chat/MessengerChat.vue');
                    },
                    name: 'messenger_groups_page'
                },
                {
                    path: 'archived',
                    component: function() {
                        return import('@M/views/messenger/children/chat/MessengerChat.vue');
                    },
                    name: 'messenger_archived_page'
                }
            ]
		},
        {
            path: '/notifications',
            component: () => import('@M/components/notifications/native/NotificationsModal.vue'),
            props: { standalone: true },
            meta: { layout: Layouts.MAIN, auth: true, hideHeader: true, hideNavbar: true },
            name: 'notifications_index',
        },
        {
			path: '/settings',
			component: function() {
                return import('@M/views/settings/SettingsIndex.vue');
            },
			alias: '/settings',
            meta: {
                layout: Layouts.MAIN,
                auth: true,
                hideHeader: true,
                hideNavbar: true
            },
            name: 'settings_index',
            redirect: {
                name: 'settings_navigator'
            },
            children: [
                {
                    path: 'nav',
                    component: function() {
                        return import('@M/views/settings/children/navigators/SettingsNav.vue');
                    },
                    name: 'settings_navigator'
                },
                {
                    path: 'blocked',
                    component: function() {
                        return import('@M/views/settings/children/blocked/BlockSettings.vue');
                    },
                    name: 'settings_blocked'
                },
                {
                    path: 'account-settings',
                    component: function() {
                        return import('@M/views/settings/children/account/AccountSettings.vue');
                    },
                    name: 'settings_account'
                },
                {
                    path: 'notifications',
                    component: function() {
                        return import('@M/views/settings/children/navigators/notifications/NotificationSettings.vue');
                    },
                    name: 'settings_notifications'
                },
                {
                    path: 'push-notifications',
                    component: function() {
                        return import('@M/views/settings/children/push_notifications/PushNotifications.vue');
                    },
                    name: 'settings_push_notifications'
                },
                {
                    path: 'email-notifications',
                    component: function() {
                        return import('@M/views/settings/children/email_notifications/EmailNotifications.vue');
                    },
                    name: 'settings_email_notifications'
                },
                {
                    path: 'privacy',
                    component: () => import('@D/views/settings/children/account_privacy/AccountPrivacy.vue'),
                    name: 'settings_privacy'
                },
                {
                    path: 'sessions',
                    component: () => import('@D/views/settings/children/sessions/SessionsSettings.vue'),
                    name: 'settings_sessions'
                },
                {
                    path: 'content',
                    component: () => import('@M/views/settings/children/content/ContentSettings.vue'),
                    name: 'settings_content'
                },
                {
                    path: 'language',
                    component: function() {
                        return import('@M/views/settings/children/language/LanguageSettings.vue');
                    },
                    name: 'settings_language'
                },
                {
                    path: 'theme',
                    component: function() {
                        return import('@M/views/settings/children/theme/ThemeSettings.vue');
                    },
                    name: 'settings_theme'
                },
                {
                    path: 'actions',
                    component: function() {
                        return import('@M/views/settings/children/actions/ActionSettings.vue');
                    },
                    name: 'settings_actions'
                },
            ]
		},
        {
            path: '/search',
            component: () => import('@/kernel/vue/components/search/SearchPage.vue'),
            meta: { layout: Layouts.MAIN, auth: false, hideHeader: true },
            name: 'search_index'
        },
        {
            path: '/tags/:slug',
            component: () => import('@M/views/tags/TagShow.vue'),
            props: true,
            meta: { layout: Layouts.MAIN, auth: true },
            name: 'tag_show'
        },
        {
            path: '/collections/feed',
            component: function() {
                return import('@M/views/collections/CollectionFeed.vue');
            },
            meta: {
                layout: Layouts.MAIN,
                auth: true
            },
            name: 'collections_feed'
        },
        {
            path: '/collections/:slug',
            component: function() {
                return import('@M/views/collections/CollectionShow.vue');
            },
            props: true,
            meta: {
                layout: Layouts.MAIN,
                auth: true,
                hideHeader: true
            },
            name: 'collection_show'
        },
        {
            path: '/u/:username/collections',
            component: function() {
                return import('@M/views/collections/CollectionUserIndex.vue');
            },
            props: true,
            meta: {
                layout: Layouts.MAIN,
                auth: true,
                hideHeader: true
            },
            name: 'collections_user'
        },
        {
			path: '/publication/:hash_id',
			component: function() {
                return import('@M/views/publication/PublicationIndex.vue');
            },
            props: true,
            meta: {
                layout: Layouts.MAIN,
                auth: true,
                hideHeader: true
            },
            name: 'publication_index'
		},
        {
			path: '/@:id([a-zA-Z0-9._]+)',
			component: function() {
                return import('@M/views/profile/ProfileIndex.vue');
            },
            meta: {
                layout: Layouts.MAIN,
                auth: true,
                hideHeader: true
            },
            name: 'profile_index',
            props: true,
            redirect: { name: 'profile_posts' },
            children: [
                {
                    path: 'posts:?',
                    component: function() {
                        return import('@M/views/profile/parts/tabs/ProfilePosts.vue');
                    },
                    name: 'profile_posts'
                },
                {
                    path: 'media',
                    component: function() {
                        return import('@M/views/profile/parts/tabs/ProfileMedia.vue');
                    },
                    name: 'profile_media'
                },
                {
                    path: 'info',
                    component: function() {
                        return import('@M/views/profile/parts/tabs/ProfileInfo.vue');
                    },
                    name: 'profile_info'
                },
                {
                    path: 'collections',
                    component: function() {
                        return import('@M/views/profile/parts/tabs/ProfileCollections.vue');
                    },
                    name: 'profile_collections'
                },
            ]
		},
        {
            path: '/new/post',
            name: 'post_editor',
            component: function() {
                return import('@M/views/editors/post/PostEditor.vue');
            },
            meta: {
                layout: Layouts.POST_EDITOR,
                auth: true,
            }
        },
        {
            path: '/new/story',
            name: 'story_editor',
            component: function() {
                return import('@M/views/editors/stories/StoriesEditor.vue');
            },
            meta: {
                layout: Layouts.FLAT,
                auth: true,
            }
        },
        {
            path: '/stories/:story_uuid',
            component: function() {
                return import('@M/views/stories/StoriesIndex.vue');
            },
            name: 'stories_index',
            meta: {
                layout: Layouts.FLAT,
                auth: true
            },
            props: true
        },
        {
			path: '/explore',
            name: 'explore_index',
			component: function() {
                return import('@M/views/explore/ExploreIndex.vue');
            },
            redirect: {
                name: 'explore_posts'
            },
            props: true,
            children: [
                {
                    path: 'posts',
                    component: function() {
                        return import('@M/views/explore/children/posts/ExplorePosts.vue');
                    },
                    name: 'explore_posts'
                },
                {
                    path: 'people',
                    component: function() {
                        return import('@M/views/explore/children/people/ExplorePeople.vue');
                    },
                    name: 'explore_people'
                }
            ],
            meta: {
                layout: Layouts.MAIN,
                auth: true,
            }
		},
        {
			path: '/bookmarks',
			component: function() {
                return import('@M/views/bookmarks/BookmarksIndex.vue');
            },
            meta: {
                layout: Layouts.MAIN,
                auth: true,
                hideHeader: true,
            },
            name: 'bookmarks_index'
		},
        {
            path: '/bootstrap-error',
            name: 'bootstrap_error',
            component: function() {
                return import('@M/views/errors/bootstrap/BootstrapError.vue');
            },
            meta: {
                layout: Layouts.FLAT,
                auth: false
            }
        },
        {
            path: '/:pathMatch(.*)*',
            name: 'error_404',
            component: function() {
                return import('@M/views/errors/err404/Error404.vue');
            },
			meta: {
                layout: Layouts.FLAT,
                auth: true
            }
        },
	]
});

/**
 * 全局访客守卫：
 * - 先等待 bootstrap 完成（初始深链直达时保证状态已知）；
 * - 访客可访问路由（首页/文章/个人主页）直接放行；
 * - 访客命中其它 meta.auth 路由：首次导航重定向首页并弹登录引导；
 *   后续导航取消并弹引导，停留原页面；
 * - 登录用户不受影响。
 */
const GUEST_ALLOWED_ROUTES = new Set([
    'home_index',
    'publication_index',
    'profile_index',
    'profile_posts',
    'profile_media',
    'profile_info',
    'collection_show',
    'tag_show',
    'collections_user',
    'profile_collections',
]);

Router.beforeEach(async (to) => {
	const authStore = useAuthStore();

	if (!authStore.isInitialized && appBootPromise) {
		await appBootPromise;
	}

    if (window.BackendEmbeds?.public_events_only && authStore.isGuest && !to.meta.publicEvent) {
        window.location.assign(to.fullPath);
        return false;
    }

	if (! to.meta?.auth || ! authStore.isGuest) {
		return true;
	}

	if (GUEST_ALLOWED_ROUTES.has(to.name)) {
		return true;
	}

	colibriEventBus.emit('auth-gate:request', {
		returnTo: to.fullPath,
	});

	// 首次导航（地址栏深链）没有可停留的当前页：改入首页并由面板覆盖。
	if (Router.currentRoute.value === START_LOCATION) {
		return { name: 'home_index' };
	}

	return false;
});

export default Router;
