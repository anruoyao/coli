<template>
    <SidedContentLayout>
        <template v-slot:content>
            <TimelineContainer class="night-page night-page--desktop night-profile">
                <div class="block">
                    <div v-if="state.isLoading" class="block">
                        <HeaderSkeleton></HeaderSkeleton>
                    </div>
                    <div v-else-if="state.error" class="night-feedback night-feedback--error" role="alert"><p>{{ $t('pages.error') }}</p><DsButton variant="secondary" @click="fetchProfile">{{ $t('pages.retry') }}</DsButton></div>
                    <div v-else class="night-profile-header">
                        <div class="block">
                            <ProfileCover></ProfileCover>
                        </div>
                        <div class="p-4 pb-2">
                            <div class="flex justify-between items-start mb-2">
                                <div class="-mt-[78px]">
                                    <ProfileAvatar></ProfileAvatar>
                                </div>
                                <div class="shrink-0">
                                    <ProfileControls :key="profileData.id"></ProfileControls>
                                </div>
                            </div>
                            <ProfileName></ProfileName>
                            <div class="my-3 empty:hidden">
                                <ProfileOverview></ProfileOverview>
                            </div>
                            <CreatorMembershipPlans :username="profileData.username" :is-owner="profileData.meta?.is_owner" :guest="authStore.isGuest" />
                            <div class="block">
                                <ProfileMetrics></ProfileMetrics>
                            </div>
                            <section v-if="profileData.commission_reviews?.reviews_count" class="mt-4 border-t border-bord-pr pt-4">
                                <div class="mb-2 flex items-center gap-2 text-par-s">
                                    <strong>{{ profileData.commission_reviews.average_rating }}</strong>
                                    <span class="text-amber-500">{{ '★'.repeat(Math.round(profileData.commission_reviews.average_rating)) }}</span>
                                    <span class="text-lab-sc">Commission reviews · {{ profileData.commission_reviews.reviews_count }}</span>
                                </div>
                                <article v-for="review in profileData.commission_reviews.reviews.slice(0, 3)" :key="review.created_at" class="border-t border-bord-pr py-2 text-par-s">
                                    <div class="flex items-center justify-between gap-2"><strong>{{ review.client.name }}</strong><span class="text-amber-500">{{ '★'.repeat(review.rating) }}</span></div>
                                    <p class="mt-1 whitespace-pre-line text-lab-sc">{{ review.comment }}</p>
                                </article>
                            </section>
                        </div>
                    </div>
                </div>
                <div v-if="!state.isLoading && !state.error" class="block">
                    <ProfileTabs :guest="authStore.isGuest" />
                </div>
                <div class="block border-t border-t-bord-pr">
                    <template v-if="!state.isLoading && !state.error">
                        <RouterView :key="$route.fullPath + profileData.id"></RouterView>
                    </template>
                    <template v-else-if="state.isLoading">
                        <TimelinePublicationSkeleton v-for="i in 3" v-bind:key="i"></TimelinePublicationSkeleton>
                    </template>
                </div>

                <div v-if="!state.isLoading && !state.error">
                    <div class="px-4 py-4 border-t border-t-bord-pr leading-zero">
                        <span class="text-cap-s text-lab-sc font-medium">{{ profileData.name }} @{{ profileData.username }}</span>
                    </div>
                </div>
            </TimelineContainer>
        </template>

        <template v-if="! authStore.isGuest" v-slot:sidebar>
            <FollowRecommendationList></FollowRecommendationList>
            <AdGridItem></AdGridItem>
        </template>
    </SidedContentLayout>

    <ScrollTopButton></ScrollTopButton>
</template>

<script>
    import DsButton from '@/kernel/vue/components/design/DsButton.vue';
    import ProfileTabs from '@/kernel/vue/components/pages/ProfileTabs.vue';
    import { defineComponent, ref, reactive, provide, onMounted, onUnmounted, watch} from 'vue';
    import { useRoute, useRouter } from 'vue-router';
    import { colibriAPI } from '@/kernel/services/api-client/native/index.js';
    import { colibriEventBus } from '@/kernel/events/bus/index.js';
    import { useAuthStore } from '@D/store/auth/auth.store.js';

    import TimelineContainer from '@D/components/layout/TimelineContainer.vue';

    import TimelinePublicationSkeleton from '@D/components/timeline/feed/TimelinePublicationSkeleton.vue';
    import HeaderSkeleton from '@D/views/profile/parts/skeletons/HeaderSkeleton.vue';
    import ProfileAvatar from '@D/views/profile/parts/ProfileAvatar.vue';
    import ProfileControls from '@D/views/profile/parts/controls/ProfileControls.vue';
    import ProfileName from '@D/views/profile/parts/ProfileName.vue';
    import ProfileCover from '@D/views/profile/parts/ProfileCover.vue';
    import ProfileMetrics from '@D/views/profile/parts/ProfileMetrics.vue';
    import ProfileOverview from '@D/views/profile/parts/ProfileOverview.vue';
    import CreatorMembershipPlans from '@/kernel/vue/components/creator/CreatorMembershipPlans.vue';
    import ScrollTopButton from '@D/components/inter-ui/buttons/ScrollTopButton.vue';
    import SidedContentLayout from '@D/components/layout/SidedContentLayout.vue';
    import FollowRecommendationList from '@D/components/recommend/follow/list/FollowRecommendationList.vue';
    import AdGridItem from '@D/components/ads/AdGridItem.vue';

    export default defineComponent({
        props: ['id'],
        setup: function(props) {
			const profileId = ref(props.id);
            const route = useRoute();
            const router = useRouter();
            const authStore = useAuthStore();

            const state = reactive({
                isLoading: true,
                error: false
            });

			watch(() => { return route.params.id; }, () => {
				if(route.params.id && route.params.id !== profileId.value) {
					profileId.value = route.params.id;
					fetchProfile();
				}
			});

            const profileData = ref({});
            let profileGeneration = 0;

            provide('profileData', profileData);

            onMounted(() => {
				profileId.value = props.id;

                fetchProfile();
            });

			const fetchProfile = async () => {
                const token = ++profileGeneration;
				state.isLoading = true;
                state.error = false;

				// 访客走访客 profile 端点
				const request = authStore.isGuest
					? colibriAPI().guest().getFrom(`profile/${props.id}`)
					: colibriAPI().userProfile().params({ id: props.id }).getFrom('profile');

				await request.then(function(response) {
                    if (token !== profileGeneration) return;
                    profileData.value = response.data.data;
                    state.isLoading = false;
                }).catch(function(error) {
                    if (token !== profileGeneration) return;
                    state.isLoading = false;
                    state.error = true;
                    if (error.response?.status !== 404) return;
                    router.push({
                        name: 'error_404',
                        params: {
                            pathMatch: route.path.substring(1).split('/')
                        },
                        query: route.query,
                        hash: route.hash
                    });
                });
			};

            // 访客登录成功后无刷新加载主页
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
            TimelineContainer: TimelineContainer,
            HeaderSkeleton: HeaderSkeleton,
            ProfileAvatar: ProfileAvatar,
            ProfileControls: ProfileControls,
            ProfileName: ProfileName,
            ProfileCover: ProfileCover,
            ProfileMetrics: ProfileMetrics,
            ProfileOverview: ProfileOverview,
            CreatorMembershipPlans,
            TimelinePublicationSkeleton: TimelinePublicationSkeleton,
            ScrollTopButton: ScrollTopButton,
            SidedContentLayout: SidedContentLayout,
            FollowRecommendationList: FollowRecommendationList,
            AdGridItem: AdGridItem
        }
    });
</script>
