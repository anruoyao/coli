import { eventRoutes } from '@/kernel/vue/components/events/eventRoutes';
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
			path: '/bookmarks',
			component: function() {
                return import('@D/views/bookmarks/BookmarksIndex.vue');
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
				return import('@D/views/home/HomeIndex.vue');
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
            component: () => import('@D/views/commissions/CommissionsPage.vue'),
            meta: { layout: Layouts.MAIN, auth: false },
            name: 'commissions_index',
        },
        {
            path: '/commissions/dashboard',
            component: () => import('@D/views/commissions/CommissionsPage.vue'),
            meta: { layout: Layouts.MAIN, auth: true },
            name: 'commissions_dashboard',
        },
        {
            path: '/commissions/:uuid',
            component: () => import('@D/views/commissions/CommissionsPage.vue'),
            meta: { layout: Layouts.MAIN, auth: false },
            name: 'commissions_show',
            props: true,
        },
        {
			path: '/jobs',
			component: function () {
                return import('@D/views/jobs/children/board/JobsIndex.vue');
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
                return import('@D/views/jobs/children/saved/JobBookmarks.vue');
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
                return import('@D/views/jobs/children/job/JobShow.vue');
            },
            meta: {
                layout: Layouts.MAIN,
                auth: true,
                feature: 'jobs',
            },
            name: 'jobs_show',
            props: true
        },
        {
			path: '/marketplace',
			component: function() {
                return import('@D/views/marketplace/children/catalog/MarketplaceIndex.vue');
            },
            meta: {
                layout: Layouts.MAIN,
                auth: true,
                feature: 'marketplace'
            },
            name: 'marketplace_index',
		},
        {
            props: true,
			path: '/marketplace/product/:product_id',
			component: function() {
                return import('@D/views/marketplace/children/product/ProductShow.vue');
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
                return import('@D/views/marketplace/children/saved/ProductBookmarks.vue');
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
                return import('@D/views/messenger/MessengerIndex.vue');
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
                        return import('@D/views/messenger/children/archive/MessengerArchive.vue');
                    },
                    name: 'messenger_archive',
                    meta: {
                        archive: true
                    }
                },
                {
                    path: 'inbox',
                    component: function() {
                        return import('@D/views/messenger/children/inbox/MessengerInbox.vue');
                    },
                    name: 'messenger_inbox',
                },
                {
                    path: 'group/create',
                    component: function() {
                        return import('@D/views/messenger/children/group/MessengerGroupCreate.vue');
                    },
                    name: 'messenger_group_create',
                },
                {
                    path: 'group/:chat_id/edit',
                    component: function() {
                        return import('@D/views/messenger/children/group/MessengerGroupEdit.vue');
                    },
                    name: 'messenger_group_edit',
                    props: true,
                },
                {
                    path: 'group/:chat_id/show',
                    component: function() {
                        return import('@D/views/messenger/children/group/MessengerGroupShow.vue');
                    },
                    name: 'messenger_group_show',
                    props: true,
                },
                {
                    path: 'c/:chat_id',
                    component: function() {
                        return import('@D/views/messenger/children/chat/MessengerChat.vue');
                    },
                    name: 'messenger_chat'
                }
            ]
		},
        {
            path: '/notifications',
            component: () => import('@D/components/notifications/native/NotificationsModal.vue'),
            props: { standalone: true },
            meta: { layout: Layouts.FLAT, auth: true, fluidLayout: true },
            name: 'notifications_index',
        },
        {
			path: '/settings',
			component: function() {
                return import('@D/views/settings/SettingsIndex.vue');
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
                        return import('@D/views/settings/children/account/AccountSettings.vue');
                    },
                    name: 'settings_account'
                },
                {
                    path: 'authorship',
                    component: function() {
                        return import('@D/views/settings/children/authorship/AuthorshipSettings.vue');
                    },
                    name: 'settings_authorship'
                },
                {
                    path: 'credentials',
                    component: function() {
                        return import('@D/views/settings/children/navigators/credentials/CredentialSettings.vue');
                    },
                    name: 'settings_credentials'
                },
                {
                    path: 'email',
                    component: function() {
                        return import('@D/views/settings/children/email/EmailSettings.vue');
                    },
                    name: 'settings_email'
                },
                {
                    path: 'confirm-email',
                    component: function() {
                        return import('@D/views/settings/children/confirm_email/EmailConfirmation.vue');
                    },
                    name: 'settings_email_confirm'
                },
                {
                    path: 'phone',
                    component: function() {
                        return import('@D/views/settings/children/phone/PhoneSettings.vue');
                    },
                    name: 'settings_phone'
                },
                {
                    path: 'confirm-phone',
                    component: function() {
                        return import('@D/views/settings/children/confirm_phone/PhoneConfirmation.vue');
                    },
                    name: 'settings_phone_confirm'
                },
                {
                    path: 'password',
                    component: function() {
                        return import('@D/views/settings/children/password/PasswordSettings.vue');
                    },
                    name: 'settings_password'
                },
                {
                    path: 'notifications',
                    component: function() {
                        return import('@D/views/settings/children/navigators/notifications/NotificationSettings.vue');
                    },
                    name: 'settings_notifications'
                },
                {
                    path: 'push-notifications',
                    component: function() {
                        return import('@D/views/settings/children/push_notifications/PushNotifications.vue');
                    },
                    name: 'settings_push_notifications'
                },
                {
                    path: 'email-notifications',
                    component: function() {
                        return import('@D/views/settings/children/email_notifications/EmailNotifications.vue');
                    },
                    name: 'settings_email_notifications'
                },
                {
                    path: 'privacy',
                    component: function() {
                        return import('@D/views/settings/children/account_privacy/AccountPrivacy.vue');
                    },
                    name: 'settings_privacy'
                },
                {
                    path: 'content',
                    component: () => import('@D/views/settings/children/content/ContentSettings.vue'),
                    name: 'settings_content'
                },
                {
                    path: 'language',
                    component: function() {
                        return import('@D/views/settings/children/language/LanguageSettings.vue');
                    },
                    name: 'settings_language'
                },
                {
                    path: 'social-media',
                    component: function() {
                        return import('@D/views/settings/children/social_media/SocialMediaSettings.vue');
                    },
                    name: 'settings_social_media'
                },
                {
                    path: 'theme',
                    meta: {
                        feature: 'dark_theme',
                    },
                    component: function() {
                        return import('@D/views/settings/children/theme/ThemeSettings.vue');
                    },
                    name: 'settings_theme'
                },
                {
                    path: 'personal-info',
                    component: function() {
                        return import('@D/views/settings/children/navigators/personal_info/PersonalInfoSettings.vue');
                    },
                    name: 'settings_personal_info'
                },
                {
                    path: 'birthdate',
                    component: function() {
                        return import('@D/views/settings/children/birthdate/BirthdateSettings.vue');
                    },
                    name: 'settings_birthdate'
                },
                {
                    path: 'city',
                    component: function() {
                        return import('@D/views/settings/children/city/CitySettings.vue');
                    },
                    name: 'settings_city'
                },
                {
                    path: 'country',
                    component: function() {
                        return import('@D/views/settings/children/country/CountrySettings.vue');
                    },
                    name: 'settings_country'
                },
                {
                    path: 'verification',
                    component: function() {
                        return import('@D/views/settings/children/verification/Verification.vue');
                    },
                    name: 'settings_verification'
                },
                {
                    path: 'sessions',
                    component: function() {
                        return import('@D/views/settings/children/sessions/SessionsSettings.vue');
                    },
                    name: 'settings_sessions'
                },
                {
                    path: 'blocked',
                    component: function() {
                        return import('@D/views/settings/children/blocked/BlockSettings.vue');
                    },
                    name: 'settings_blocked'
                },
                {
                    path: 'actions',
                    component: function() {
                        return import('@D/views/settings/children/actions/ActionSettings.vue');
                    },
                    name: 'settings_actions'
                },
                {
                    path: 'hotkeys',
                    component: function() {
                        return import('@D/views/settings/children/hotkeys/HotkeySettings.vue');
                    },
                    name: 'settings_hotkey'
                },
                {
                    path: 'api',
                    component: function() {
                        return import('@D/views/settings/children/api/ApiSettings.vue');
                    },
                    name: 'settings_api'
                }
            ]
		},
        {
            path: '/search',
            component: () => import('@/kernel/vue/components/search/SearchPage.vue'),
            meta: { layout: Layouts.MAIN, auth: false },
            name: 'search_index'
        },
        {
            path: '/tags/:slug',
            component: () => import('@D/views/tags/TagShow.vue'),
            props: true,
            meta: { layout: Layouts.MAIN, auth: true },
            name: 'tag_show'
        },
        {
            path: '/collections/feed',
            component: function() {
                return import('@D/views/collections/CollectionFeed.vue');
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
                return import('@D/views/collections/CollectionShow.vue');
            },
            props: true,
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
                return import('@D/views/collections/CollectionUserIndex.vue');
            },
            props: true,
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
                return import('@D/views/publication/PublicationIndex.vue');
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
                return import('@D/views/mtl/MTLIndex.vue');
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
                return import('@D/views/live/LiveIndex.vue');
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
                return import('@D/views/explore/ExploreIndex.vue');
            },
            redirect: {
                name: 'explore_posts'
            },
            props: true,
            children: [
                {
                    path: 'posts',
                    component: function() {
                        return import('@D/views/explore/children/posts/ExplorePosts.vue');
                    },
                    name: 'explore_posts'
                },
                {
                    path: 'people',
                    component: function() {
                        return import('@D/views/explore/children/people/ExplorePeople.vue');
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
                return import('@D/views/wallet/WalletIndex.vue');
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
                return import('@D/views/stories/StoriesIndex.vue');
            },
            name: 'stories_index',
            meta: {
                layout: Layouts.STORIES,
                auth: true
            },
            props: true
        },
        {
			path: '/@:id([a-zA-Z0-9._]+)',
			component: function() {
                return import('@D/views/profile/ProfileIndex.vue');
            },
            meta: {
                layout: Layouts.MAIN,
                auth: true
            },
            name: 'profile_index',
            props: true,
            redirect: { name: 'profile_posts' },
            children: [
                {
                    path: 'posts:?',
                    component: function() {
                        return import('@D/views/profile/parts/tabs/ProfilePosts.vue');
                    },
                    name: 'profile_posts'
                },
                {
                    path: 'media',
                    component: function() {
                        return import('@D/views/profile/parts/tabs/ProfileMedia.vue');
                    },
                    name: 'profile_media'
                },
                {
                    path: 'info',
                    component: function() {
                        return import('@D/views/profile/parts/tabs/ProfileInfo.vue');
                    },
                    name: 'profile_info'
                },
                {
                    path: 'collections',
                    component: function() {
                        return import('@D/views/profile/parts/tabs/ProfileCollections.vue');
                    },
                    name: 'profile_collections'
                },
            ]
		},
        {
            path: '/bootstrap-error',
            name: 'bootstrap_error',
            component: function() {
                return import('@D/views/errors/bootstrap/BootstrapErrorIndex.vue');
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
                return import('@D/views/errors/err404/Error404Index.vue');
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
