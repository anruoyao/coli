<template>
    <div class="night-page night-page--mobile night-profile">
	<template v-if="state.isLoading">
		<HeaderSkeleton></HeaderSkeleton>
	</template>
    <div v-else-if="state.error" class="night-feedback night-feedback--error" role="alert"><p>{{ $t('pages.error') }}</p><DsButton variant="secondary" @click="fetchProfile">{{ $t('pages.retry') }}</DsButton></div>
	<template v-else>
		<div class="night-profile-header">
			<div class="px-4 py-3">
				<ProfileControls :key="profileData.id"></ProfileControls>
			</div>
			<ProfileAvatar></ProfileAvatar>
		</div>
		<div class="mb-2 px-4">
			<ProfileBio></ProfileBio>
		</div>
		<div class="mb-3 px-4 empty:hidden">
			<ProfileOverview></ProfileOverview>
		</div>
		<CreatorMembershipPlans :username="profileData.username" :is-owner="profileData.meta?.is_owner" :guest="authStore.isGuest" />
		<div class="px-4">
			<ProfileMetrics></ProfileMetrics>
		</div>
		<section v-if="profileData.commission_reviews?.reviews_count" class="mt-4 border-t border-bord-pr px-4 pt-4">
			<div class="mb-2 flex items-center gap-2 text-par-m">
				<strong>{{ profileData.commission_reviews.average_rating }}</strong>
				<span class="text-amber-500">{{ '★'.repeat(Math.round(profileData.commission_reviews.average_rating)) }}</span>
				<span class="text-lab-sc">Commission reviews · {{ profileData.commission_reviews.reviews_count }}</span>
			</div>
			<article v-for="review in profileData.commission_reviews.reviews.slice(0, 3)" :key="review.created_at" class="border-t border-bord-pr py-2 text-par-m">
				<div class="flex items-center justify-between gap-2"><strong>{{ review.client.name }}</strong><span class="text-amber-500">{{ '★'.repeat(review.rating) }}</span></div>
				<p class="mt-1 whitespace-pre-line text-lab-sc">{{ review.comment }}</p>
			</article>
		</section>

		<div v-if="profileData.meta.permissions.can_follow || profileData.meta.permissions.can_message" class="px-4 py-3">
			<ProfileActions :key="profileData.id" />
		</div>

		<div v-if="! state.isLoading" class="block sticky top-0 bg-bg-pr z-20">
            <ProfileTabs :guest="authStore.isGuest" />
		</div>
		<div class="block border-t border-t-bord-pr">
			<RouterView :key="$route.fullPath + profileData.id"></RouterView>
		</div>
	</template>
    </div>
</template>

<script>
    import DsButton from '@/kernel/vue/components/design/DsButton.vue';
    import ProfileTabs from '@/kernel/vue/components/pages/ProfileTabs.vue';
	import { defineComponent, computed, ref, watch, provide, onMounted, onUnmounted, reactive } from 'vue';
	import { colibriAPI } from '@/kernel/services/api-client/native/index.js';
	import { colibriEventBus } from '@/kernel/events/bus/index.js';
	import { useAuthStore } from '@M/store/auth/auth.store.js';
	import { useRoute, useRouter } from 'vue-router';

	import HeaderSkeleton from '@M/views/profile/parts/skeletons/HeaderSkeleton.vue';
	import ProfileAvatar from '@M/views/profile/parts/ProfileAvatar.vue';
	import ProfileBio from '@M/views/profile/parts/ProfileBio.vue';
	import ProfileControls from '@M/views/profile/parts/controls/ProfileControls.vue';
	import ProfileOverview from '@M/views/profile/parts/ProfileOverview.vue';
	import ProfileMetrics from '@M/views/profile/parts/ProfileMetrics.vue';
	import DropdownButton from '@M/components/general/dropdowns/DropdownButton.vue';
	import ProfileActions from '@M/views/profile/parts/controls/ProfileActions.vue';
	import CreatorMembershipPlans from '@/kernel/vue/components/creator/CreatorMembershipPlans.vue';

	export default defineComponent({
		props: ['id'],
		setup: function(props) {
			const route = useRoute();
			const router = useRouter();
			const authStore = useAuthStore();

			const state = reactive({
				isLoading: true,
                error: false
			});

			const profileId = ref(props.id);

			watch(() => { return route.params.id; }, () => {
				if(route.params.id && route.params.id !== profileId.value) {
					profileId.value = route.params.id;
					fetchProfile();
				}
			});

            const profileData = ref({});
            let profileGeneration = 0;

			provide('profileData', profileData);

			onMounted(async () => {
				profileId.value = props.id;

                await fetchProfile();
            });

			const fetchProfile = async () => {
                const token = ++profileGeneration;
				state.isLoading = true;
                state.error = false;

				// 访客走访客 profile 端点（路径参数 username），登录用户走原端点
				const request = authStore.isGuest
					? colibriAPI().guest().getFrom(`profile/${props.id}`)
					: colibriAPI().userProfile().params({ id: props.id }).getFrom('profile');

				await request.then(function(response) {
                    if (token !== profileGeneration) return;
                    profileData.value = response.data.data;
                }).catch(function(error) {
                    if (token !== profileGeneration) return;
                    state.isLoading = false;
                    state.error = true;
                    if (error.response?.status !== 404) return;
                    router.push({
                        name: 'error_404',
                        params: {
                            id: route.path.substring(1).split('/')
                        },
                        query: route.query,
                        hash: route.hash
                    });
                });

                if (token === profileGeneration) state.isLoading = false;
            };

			// 访客登录成功后：无刷新以登录态重新加载主页
			const onLoginSucceeded = function() {
				fetchProfile();
			};

			colibriEventBus.on('auth:login-succeeded', onLoginSucceeded);

			onUnmounted(function() {
                profileGeneration++;
				colibriEventBus.off('auth:login-succeeded', onLoginSucceeded);
			});

			return {
                fetchProfile,
				authStore: authStore,
				state: state,
				profileData: profileData
			};
		},
		components: {
            ProfileTabs, DsButton,
			HeaderSkeleton: HeaderSkeleton,
			ProfileAvatar: ProfileAvatar,
			ProfileBio: ProfileBio,
			ProfileOverview: ProfileOverview,
			ProfileMetrics: ProfileMetrics,
            ProfileActions: ProfileActions,
			CreatorMembershipPlans,
			DropdownButton: DropdownButton,
			ProfileControls: ProfileControls
		}
	});
</script>
