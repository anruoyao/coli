<template>
	<TimelineContainer class="night-page night-page--mobile night-post">
		<Toolbar v-on:close="$router.back" v-bind:title="$t('labels.publication_page_title')"></Toolbar>
		<TimelinePublicationSkeleton v-if="state.isLoading"></TimelinePublicationSkeleton>
        <div v-else-if="state.error" class="night-feedback night-feedback--error" role="alert"><p>{{ $t('pages.error') }}</p><DsButton variant="secondary" @click="fetchPost">{{ $t('pages.retry') }}</DsButton></div>
		<template v-else>
			<TimelinePublication detail v-bind:postData="postData" v-on:delete="handlePostDelete"></TimelinePublication>
            <CreatorGiftBox v-if="postData.id" :post-id="postData.id" :guest="authStore.isGuest" />
            <PostCollectionActions :post="postData" :guest="authStore.isGuest" />
            <h2 id="post-comments" class="night-comment-heading">{{ $t('labels.comments') }}</h2>
            <PublicationComments :key="postData.id" :post-data="postData" inline />
		</template>
	</TimelineContainer>
</template>

<script>
    import PublicationComments from '@M/components/timeline/feed/parts/comments/PublicationComments.vue';
    import { useDeletePost } from '@/kernel/vue/composables/delete-post/index.js';
    import CreatorGiftBox from '@/kernel/vue/components/creator/CreatorGiftBox.vue';
    import PostCollectionActions from '@/kernel/vue/components/pages/PostCollectionActions.vue';
    import { DsButton } from '@/kernel/vue/components/design/index.js';
	import { defineComponent, onMounted, onUnmounted, reactive, ref, watch } from 'vue';
	import { useRouter } from 'vue-router';
	import { colibriAPI } from '@/kernel/services/api-client/native/index.js';
	import { colibriEventBus } from '@/kernel/events/bus/index.js';
	import { useAuthStore } from '@M/store/auth/auth.store.js';

	import TimelinePublication from '@M/components/timeline/feed/TimelinePublication.vue';
    import TimelinePublicationSkeleton from '@M/components/timeline/feed/TimelinePublicationSkeleton.vue';
    import TimelineContainer from '@M/components/timeline/feed/TimelineContainer.vue';
	import Toolbar from '@M/components/layout/Toolbar.vue';

	export default defineComponent({
		props: {
			hash_id: {
				type: String,
				required: true
			}
		},
		setup: function(props) {
			const router = useRouter();
            const { postDeleter } = useDeletePost();
			const authStore = useAuthStore();
			const state = reactive({
				isLoading: true,
                error: false
			});

			const postData = ref(null);
			const postAuthor = ref(null);
            let postGeneration = 0;

			const fetchPost = async function() {
                const token = ++postGeneration;
                state.error = false;
				state.isLoading = true;

				// 访客走访客端点，登录用户走原 timeline 端点
				const api = authStore.isGuest ? colibriAPI().guest() : colibriAPI().userTimeline();

				await api.getFrom(`post/${props.hash_id}`).then(function(response) {
                    if (token !== postGeneration) return;
					postData.value = response.data.data.post;
					postAuthor.value = response.data.data.author;
					state.isLoading = false;
                }).catch(function(error) {
                    if (token !== postGeneration) return;
                    state.isLoading = false;
                    state.error = true;
                    if (error.response?.data?.age_gate_url) {
                        window.location.assign(error.response.data.age_gate_url);
                        return;
                    }
                    if (error.response?.status !== 404) return;
                    router.push({
                        name: 'error_404'
                    });
				});
			};

            watch(() => props.hash_id, fetchPost);
			onMounted(fetchPost);

			// 访客登录成功后：无刷新以登录态重新加载本页
			const onLoginSucceeded = function() {
				fetchPost();
			};

			colibriEventBus.on('auth:login-succeeded', onLoginSucceeded);

			onUnmounted(function() {
                postGeneration++;
				colibriEventBus.off('auth:login-succeeded', onLoginSucceeded);
			});

			return {
                fetchPost,
                authStore,
				state: state,
				postData: postData,
				postAuthor: postAuthor,
				handlePostDelete: post => {
                    postDeleter(post, id => {
                        colibriEventBus.emit('timeline:post-deleted', id);
                        router.push({ name: 'home_index' });
                    });
                }
			};
		},
		components: {
            CreatorGiftBox, PostCollectionActions, DsButton, PublicationComments,
			TimelinePublication: TimelinePublication,
			TimelinePublicationSkeleton: TimelinePublicationSkeleton,
			TimelineContainer: TimelineContainer,
			Toolbar: Toolbar
		}
	});
</script>