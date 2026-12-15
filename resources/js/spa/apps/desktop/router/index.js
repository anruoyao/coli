import { createRouter, createWebHistory, START_LOCATION } from 'vue-router';
import { Layouts } from '@D/core/constants/layouts.js';
import { useAuthStore } from '@D/store/auth/auth.store.js';
import { colibriEventBus } from '@/kernel/events/bus/index.js';
import { appBootPromise } from '@D/bootstrap/boot-state.js';

const Router = createRouter({
	history: createWebHistory(),
    scrollBehavior(to, from, savedPosition) {
        if (savedPosition) {
            return { top: savedPosition.top };
        }
    },
	routes: [
        { path: '/events', name: 'events_index', component: () => import('@D/react/features/DesktopUtilityReactHost.vue'), meta: { layout: Layouts.MAIN, publicEvent: true } },
        { path: '/events/:slug', name: 'event_show', component: () => import('@D/react/features/DesktopUtilityReactHost.vue'), meta: { layout: Layouts.MAIN, publicEvent: true } },
        { path: '/contests/:slug', name: 'contest_show', component: () => import('@D/react/features/DesktopUtilityReactHost.vue'), meta: { layout: Layouts.MAIN, publicEvent: true } },
        {
            path: '/creator/analytics',
            component: () => import('@D/react/features/DesktopUtilityReactHost.vue'),
            meta: { layout: Layouts.MAIN, auth: true },
            name: 'creator_analytics'
        },
        {
            path: '/creator/calendar',
            component: () => import('@D/react/features/DesktopUtilityReactHost.vue'),
            meta: { layout: Layouts.MAIN, auth: true },
            name: 'creator_calendar'
        },
        {
            path: '/creator/earnings',
            component: () => import('@D/react/features/DesktopUtilityReactHost.vue'),
            meta: { layout: Layouts.MAIN, auth: true },
            name: 'creator_earnings'
        },
        {
			path: '/bookmarks',
			component: function() {
                return import('@D/react/content/bookmarks/DesktopBookmarksReactHost.vue');
            },
            meta: {
                layout: Layouts.MAIN,
                auth: true,
            },
            name: 'bookmarks_index'
		},
        {
			path: '/',
			component: function() {
				return import('@D/react/home/DesktopHomeReactHost.vue');
			},
			alias: '/home',
            meta: {
                layout: Layouts.MAIN,
                auth: true
            },
            name: 'home_index'
		},
        {
            path: '/commissions',
            component: () => import('@D/react/commissions/DesktopCommissionsReactHost.vue'),
            meta: { layout: Layouts.MAIN, auth: false },
            name: 'commissions_index',
        },
        {
            path: '/commissions/dashboard',
            component: () => import('@D/react/commissions/DesktopCommissionsReactHost.vue'),
            meta: { layout: Layouts.MAIN, auth: true },
            name: 'commissions_dashboard',
        },
        {
            path: '/commissions/:uuid',
            component: () => import('@D/react/commissions/DesktopCommissionsReactHost.vue'),
            meta: { layout: Layouts.MAIN, auth: false },
            name: 'commissions_show',

        },
        {
			path: '/jobs',
			component: function () {
                return import('@D/react/jobs/DesktopJobsReactHost.vue');
            },
			alias: '/jobs',
            meta: {
                layout: Layouts.MAIN,
                auth: true,
                feature: 'jobs',
            },
            name: 'jobs_index'
		},
        {
            path: '/saved/jobs',
            component: function() {
                return import('@D/react/jobs/DesktopJobsReactHost.vue');
            },
            name: 'saved_jobs',
            meta: {
                layout: Layouts.MAIN,
                auth: true,
                feature: 'jobs',
            }
        },
        {
            path: '/jobs/:job_id',
            component: function() {
                return import('@D/react/jobs/DesktopJobsReactHost.vue');
            },
            meta: {
                layout: Layouts.MAIN,
                auth: true,
                feature: 'jobs',
            },
            name: 'jobs_show',

        },
        {
			path: '/marketplace',
			component: function() {
                return import('@D/react/marketplace/DesktopMarketplaceReactHost.vue');
            },
            meta: {
                layout: Layouts.MAIN,
                auth: true,
                feature: 'marketplace'
            },
            name: 'marketplace_index',
		},
        {

			path: '/marketplace/product/:product_id',
			component: function() {
                return import('@D/react/content/marketplace/DesktopMarketplaceContentReactHost.vue');
            },
            meta: {
                layout: Layouts.MAIN,
                auth: true,
                feature: 'marketplace'
            },
            name: 'marketplace_show',
		},
        {
            path: '/saved/products',
            component: function() {
                return import('@D/react/content/marketplace/DesktopMarketplaceContentReactHost.vue');
            },
            name: 'saved_products',
            meta: {
                layout: Layouts.MAIN,
                auth: true,
                feature: 'marketplace',
            }
        },
        {
			path: '/messenger',
			component: function() {
                return import('@D/react/NestedRouteHost.vue');
            },
			alias: '/messenger',
            meta: {
                sectionName: 'messenger',
                layout: Layouts.MESSENGER,
                auth: true,
                fluidLayout: true
            },
            name: 'messenger_index',
            redirect: {
                name: 'messenger_inbox'
            },
            children: [
                {
                    path: 'archive',
                    component: function() {
                        return import('@D/react/messenger/DesktopMessengerReactHost.vue');
                    },
                    name: 'messenger_archive',
                    meta: {
                        archive: true
                    }
                },
                {
                    path: 'inbox',
                    component: function() {
                        return import('@D/react/messenger/DesktopMessengerReactHost.vue');
                    },
                    name: 'messenger_inbox',
                },
                {
                    path: 'group/create',
                    component: function() {
                        return import('@D/react/messenger/DesktopMessengerReactHost.vue');
                    },
                    name: 'messenger_group_create',
                },
                {
                    path: 'group/:chat_id/edit',
                    component: function() {
                        return import('@D/react/messenger/DesktopMessengerReactHost.vue');
                    },
                    name: 'messenger_group_edit',

                },
                {
                    path: 'group/:chat_id/show',
                    component: function() {
                        return import('@D/react/messenger/DesktopMessengerReactHost.vue');
                    },
                    name: 'messenger_group_show',

                },
                {
                    path: 'c/:chat_id',
                    component: function() {
                        return import('@D/react/messenger/DesktopMessengerReactHost.vue');
                    },
                    name: 'messenger_chat'
                }
            ]
		},
        {
            path: '/notifications',
            component: () => import('@D/react/notifications/DesktopNotificationsReactHost.vue'),

            meta: { layout: Layouts.FLAT, auth: true, fluidLayout: true },
            name: 'notifications_index',
        },
        {
			path: '/settings',
			component: function() {
                return import('@D/react/NestedRouteHost.vue');
            },
			alias: '/settings',
            meta: {
                sectionName: 'settings',
                layout: Layouts.FLAT,
                auth: true,
                fluidLayout: true
            },
            name: 'settings_index',
            redirect: {
                name: 'settings_account'
            },
            children: [
                {
                    path: 'account-settings',
                    component: function() {
                        return import('@D/react/settings/DesktopAccountSettingsReactHost.vue');
                    },
                    name: 'settings_account'
                },
                {
                    path: 'authorship',
                    component: function() {
                        return import('@D/react/settings-remaining/DesktopSettingsRemainingReactHost.vue');
                    },
                    name: 'settings_authorship'
                },
                {
                    path: 'credentials',
                    component: function() {
                        return import('@D/react/settings-remaining/DesktopSettingsRemainingReactHost.vue');
                    },
                    name: 'settings_credentials'
                },
                {
                    path: 'email',
                    component: function() {
                        return import('@D/react/settings-remaining/DesktopSettingsRemainingReactHost.vue');
                    },
                    name: 'settings_email'
                },
                {
                    path: 'confirm-email',
                    component: function() {
                        return import('@D/react/settings-remaining/DesktopSettingsRemainingReactHost.vue');
                    },
                    name: 'settings_email_confirm'
                },
                {
                    path: 'phone',
                    component: function() {
                        return import('@D/react/settings-remaining/DesktopSettingsRemainingReactHost.vue');
                    },
                    name: 'settings_phone'
                },
                {
                    path: 'confirm-phone',
                    component: function() {
                        return import('@D/react/settings-remaining/DesktopSettingsRemainingReactHost.vue');
                    },
                    name: 'settings_phone_confirm'
                },
                {
                    path: 'password',
                    component: function() {
                        return import('@D/react/settings-remaining/DesktopSettingsRemainingReactHost.vue');
                    },
                    name: 'settings_password'
                },
                {
                    path: 'notifications',
                    component: function() {
                        return import('@D/react/settings-remaining/DesktopSettingsRemainingReactHost.vue');
                    },
                    name: 'settings_notifications'
                },
                {
                    path: 'push-notifications',
                    component: function() {
                        return import('@D/react/settings-remaining/DesktopSettingsRemainingReactHost.vue');
                    },
                    name: 'settings_push_notifications'
                },
                {
                    path: 'email-notifications',
                    component: function() {
                        return import('@D/react/settings-remaining/DesktopSettingsRemainingReactHost.vue');
                    },
                    name: 'settings_email_notifications'
                },
                {
                    path: 'privacy',
                    component: function() {
                        return import('@D/react/settings-remaining/DesktopSettingsRemainingReactHost.vue');
                    },
                    name: 'settings_privacy'
                },
                {
                    path: 'content',
                    component: () => import('@D/react/settings-remaining/DesktopSettingsRemainingReactHost.vue'),
                    name: 'settings_content'
                },
                {
                    path: 'language',
                    component: function() {
                        return import('@D/react/settings-remaining/DesktopSettingsRemainingReactHost.vue');
                    },
                    name: 'settings_language'
                },
                {
                    path: 'social-media',
                    component: function() {
                        return import('@D/react/settings-remaining/DesktopSettingsRemainingReactHost.vue');
                    },
                    name: 'settings_social_media'
                },
                {
                    path: 'theme',
                    meta: {
                        feature: 'dark_theme',
                    },
                    component: function() {
                        return import('@D/react/settings-remaining/DesktopSettingsRemainingReactHost.vue');
                    },
                    name: 'settings_theme'
                },
                {
                    path: 'personal-info',
                    component: function() {
                        return import('@D/react/settings-remaining/DesktopSettingsRemainingReactHost.vue');
                    },
                    name: 'settings_personal_info'
                },
                {
                    path: 'birthdate',
                    component: function() {
                        return import('@D/react/settings-remaining/DesktopSettingsRemainingReactHost.vue');
                    },
                    name: 'settings_birthdate'
                },
                {
                    path: 'city',
                    component: function() {
                        return import('@D/react/settings-remaining/DesktopSettingsRemainingReactHost.vue');
                    },
                    name: 'settings_city'
                },
                {
                    path: 'country',
                    component: function() {
                        return import('@D/react/settings-remaining/DesktopSettingsRemainingReactHost.vue');
                    },
                    name: 'settings_country'
                },
                {
                    path: 'verification',
                    component: function() {
                        return import('@D/react/settings-remaining/DesktopSettingsRemainingReactHost.vue');
                    },
                    name: 'settings_verification'
                },
                {
                    path: 'sessions',
                    component: function() {
                        return import('@D/react/settings-remaining/DesktopSettingsRemainingReactHost.vue');
                    },
                    name: 'settings_sessions'
                },
                {
                    path: 'blocked',
                    component: function() {
                        return import('@D/react/settings-remaining/DesktopSettingsRemainingReactHost.vue');
                    },
                    name: 'settings_blocked'
                },
                {
                    path: 'actions',
                    component: function() {
                        return import('@D/react/settings-remaining/DesktopSettingsRemainingReactHost.vue');
                    },
                    name: 'settings_actions'
                },
                {
                    path: 'hotkeys',
                    component: function() {
                        return import('@D/react/settings-remaining/DesktopSettingsRemainingReactHost.vue');
                    },
                    name: 'settings_hotkey'
                },
                {
                    path: 'api',
                    component: function() {
                        return import('@D/react/settings-remaining/DesktopSettingsRemainingReactHost.vue');
                    },
                    name: 'settings_api'
                }
            ]
		},
        {
            path: '/search',
            component: () => import('@D/react/search/DesktopSearchReactHost.vue'),
            meta: { layout: Layouts.MAIN, auth: false },
            name: 'search_index'
        },
        {
            path: '/tags/:slug',
            component: () => import('@D/react/content/discovery/DesktopDiscoveryReactHost.vue'),

            meta: { layout: Layouts.MAIN, auth: true },
            name: 'tag_show'
        },
        {
            path: '/collections/feed',
            component: function() {
                return import('@D/react/content/collections/DesktopCollectionsReactHost.vue');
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
                return import('@D/react/content/collections/DesktopCollectionsReactHost.vue');
            },

            meta: {
                layout: Layouts.MAIN,
                auth: true,
                hideHeader: false
            },
            name: 'collection_show'
        },
        {
            path: '/u/:username/collections',
            component: function() {
                return import('@D/react/content/collections/DesktopCollectionsReactHost.vue');
            },

            meta: {
                layout: Layouts.MAIN,
                auth: true,
                hideHeader: false
            },
            name: 'collections_user'
        },
        {
			path: '/publication/:hash_id',
			component: function() {
                return import('@D/react/content/publication/DesktopPublicationReactHost.vue');
            },
            meta: {
                layout: Layouts.MAIN,
                auth: true
            },
            name: 'publication_index'
		},
        {
			path: '/about-author',
			component: function() {
                return import('@D/react/features/DesktopUtilityReactHost.vue');
            },
            meta: {
                layout: Layouts.INFO,
                auth: false
            },
            name: 'mtl_index'
		},
        {
			path: '/live-stream',
			component: function() {
                return import('@D/react/features/DesktopUtilityReactHost.vue');
            },
            meta: {
                layout: Layouts.MAIN,
                auth: true
            },
            name: 'live_index'
		},
        {
			path: '/explore',
            name: 'explore_index',
			component: function() {
                return import('@D/react/NestedRouteHost.vue');
            },
            redirect: {
                name: 'explore_posts'
            },

            children: [
                {
                    path: 'posts',
                    component: function() {
                        return import('@D/react/content/discovery/DesktopDiscoveryReactHost.vue');
                    },
                    name: 'explore_posts'
                },
                {
                    path: 'people',
                    component: function() {
                        return import('@D/react/content/discovery/DesktopDiscoveryReactHost.vue');
                    },
                    name: 'explore_people'
                }
            ],
            meta: {
                layout: Layouts.MAIN,
                auth: true
            }
		},
        {
            path: '/wallet',
            component: function() {
                return import('@D/react/features/DesktopWalletReactHost.vue');
            },
            alias: '/wallet',
            meta: {
                layout: Layouts.MAIN,
                auth: true,
                feature: 'wallet'
            },
            name: 'wallet_index',
        },
        {
            path: '/stories/:story_uuid',
            component: function() {
                return import('@D/react/features/DesktopStoriesReactHost.vue');
            },
            name: 'stories_index',
            meta: {
                layout: Layouts.STORIES,
                auth: true
            },

        },
        {
			path: '/@:id([a-zA-Z0-9._]+)',
			component: function() {
                return import('@D/react/NestedRouteHost.vue');
            },
            meta: {
                layout: Layouts.MAIN,
                auth: true
            },
            name: 'profile_index',

            redirect: { name: 'profile_posts' },
            children: [
                {
                    path: 'posts:?',
                    component: function() {
                        return import('@D/react/content/profile/DesktopProfileReactHost.vue');
                    },
                    name: 'profile_posts'
                },
                {
                    path: 'media',
                    component: function() {
                        return import('@D/react/content/profile/DesktopProfileReactHost.vue');
                    },
                    name: 'profile_media'
                },
                {
                    path: 'info',
                    component: function() {
                        return import('@D/react/content/profile/DesktopProfileReactHost.vue');
                    },
                    name: 'profile_info'
                },
                {
                    path: 'collections',
                    component: function() {
                        return import('@D/react/content/profile/DesktopProfileReactHost.vue');
                    },
                    name: 'profile_collections'
                },
            ]
		},
        {
            path: '/bootstrap-error',
            name: 'bootstrap_error',
            component: function() {
                return import('@D/react/features/DesktopErrorsReactHost.vue');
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
                return import('@D/react/features/DesktopErrorsReactHost.vue');
            },
			meta: {
                layout: Layouts.MAIN,
                auth: true
            }
        },
	],
	linkActiveClass: 'active',
	linkExactActiveClass: 'active',
});

Router.beforeEach((to, from) => {
    let feature = to.meta.feature || null;

    if(feature) {
        if(! config(`features.${feature}.enabled`)) {
            return { name: 'error_404' };
        }
    }
});

/**
 * 全局访客守卫（desktop）：
 * - 等待 bootstrap 完成；
 * - 访客可访问路由（首页/文章/个人主页）直接放行；
 * - 访客命中其它 meta.auth 路由：首次导航重定向首页并弹登录引导；后续导航取消。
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

	if (Router.currentRoute.value === START_LOCATION) {
		return { name: 'home_index' };
	}

	return false;
});

export default Router;
