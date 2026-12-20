<template>
    <div :class="{ 'night-post-content min-h-40': detail, 'feed-post-compact': !detail }" class="night-publication base-publication border-b border-b-bord-tr">
        <div class="feed-post-content pt-4 max-w-full">
            <div class="ios-post-author flex overflow-hidden mb-2 px-4">
                <div class="flex-1 pr-2">
                    <PublicationHeader v-bind:postData="postData" v-bind:isPinned="isPinned"></PublicationHeader>
                </div>
                <PostComplianceBadges v-if="compact" :rating="postData.content_rating"
                    :ai="postData.ai_generated && postData.meta.ai_badge_visible" />
                <div class="shrink-0">
                    <div class="relative leading-none">
                        <div class="feed-more">
                            <PostMenu :post="postData" :detail="detail" :translated="state.isTranslated" :translating="state.isTranslating"
                                :pin-pending="!!pinPending[postData.id]" :bookmark-pending="bookmarking" @select="selectAction" />
                        </div>
                    </div>
                </div>
            </div>
            <div class="night-publication-body max-w-full">
                <AgeLockedPost v-if="postData.meta.age_locked" :gate-url="postData.meta.age_gate_url" :preview="postData.meta.blurred_preview" class="mb-3 px-4" />
                <div class="night-publication-media mb-2" v-else-if="PostTypeUtils.isMedia(postData.type)">
                    <template v-if="PostTypeUtils.isImage(postData.type)">
                        <div role="button" tabindex="0" :aria-label="$t('pages.view_media')" @keydown.enter.prevent="lightboxImages" @keydown.space.prevent="lightboxImages" v-on:click="lightboxImages" class="cursor-pointer"
                            :class="{ 'feed-post-single-image': !detail && postMedia?.length === 1 }"
                            :style="singleImageRatio ? { '--mobile-preview-ratio': singleImageRatio } : undefined">
                            <PublicationImage v-bind:isSensitive="isSensitive" v-bind:key="postData.hash_id" v-bind:postMedia="postMedia"></PublicationImage>
                        </div>
                    </template>
                    <template v-if="PostTypeUtils.isGif(postData.type)">
                        <PublicationGif @preview="lightboxImages" :post-media="postMedia" />
                    </template>
                    <template v-else-if="PostTypeUtils.isVideo(postData.type)">
                        <PublicationVideo v-bind:postMedia="postMedia"></PublicationVideo>
                    </template>
                    <template v-else-if="PostTypeUtils.isAudio(postData.type)">
                        <PublicationAudio v-bind:postMedia="postMedia" v-bind:key="postData.id"></PublicationAudio>
                    </template>
                    <template v-else-if="PostTypeUtils.isDocument(postData.type)">
                        <PublicationDocument v-bind:postMedia="postMedia"></PublicationDocument>
                    </template>
                </div>
                <div class="overflow-hidden mb-4" v-else-if="PostTypeUtils.isPoll(postData.type)">
                    <PublicationPoll v-bind:postPoll="postPoll"></PublicationPoll>
                </div>
                <div v-else-if="postLinkSnapshot" class="overflow-hidden mb-2 px-4">
                    <a v-bind:href="postLinkSnapshot.url" target="_blank">
                        <LinkSnapshot v-bind:linkSnapshot="postLinkSnapshot"></LinkSnapshot>
                    </a>
                </div>
                <div v-else-if="postData.meta.is_quoting" class="overflow-hidden mb-2 px-4">
                    <PublicationQuote v-if="quotedPost" v-bind:quotedPost="quotedPost" v-bind:key="postData.id"></PublicationQuote>
                    <PublicationQuotePlaceholder v-else></PublicationQuotePlaceholder>
                </div>
                <PostComplianceBadges v-if="!compact" class="ios-post-badges mb-3 px-4" :rating="postData.content_rating"
                    :ai="postData.ai_generated && postData.meta.ai_badge_visible" />
                <PostMetadataPanel class="feed-metadata" :post-data="postData" />
                <template v-if="postHasContent">
                    <div class="ios-post-caption overflow-hidden mb-4 px-4">
                        <PublicationText v-bind:key="postContent" v-bind:postContent="postContent" :tags="postData.relations.tags || []"></PublicationText>
                        <button v-if="postData.meta.is_translatable" type="button"
                            class="feed-translation min-h-8 text-par-s text-brand-900 disabled:opacity-50"
                            v-bind:disabled="state.isTranslating"
                            v-bind:aria-busy="state.isTranslating"
                            v-on:click.stop="translate">
                            {{ state.isTranslating ? $t('labels.translating') : state.isTranslated ? (state.sourceLanguage ? $t('labels.translated_from', { language_name: state.sourceLanguage }) : $t('labels.show_untranslated')) : $t('dd.translate') }}
                        </button>
                    </div>
                </template>
                <div v-if="adCta" class="overflow-hidden mb-3 px-4">
                    <a v-bind:href="adCta.target_url" target="_blank" rel="nofollow sponsored noopener" class="inline-flex items-center gap-1.5 border border-bord-pr rounded-full px-4 py-2 text-par-s text-lab-pr">
                        <span>{{ adCta.cta_text }}</span>
                        <span class="size-4"><SvgIcon name="arrow-up-right"></SvgIcon></span>
                    </a>
                </div>
                <PostCollectionChips v-bind:collections="postData.collections"></PostCollectionChips>
                <div class="px-4" v-if="postReactions.length">
                    <ReactionsViewer v-on:add="addReaction" v-bind:reactions="postReactions"></ReactionsViewer>
                </div>
                <div class="ios-post-action-wrap pr-4 pl-3 mb-3">
                    <div class="ios-post-actions flex items-center" role="group" :aria-label="$t('pages.post_actions')">
                        <div class="shrink-0 relative leading-zero">
                            <PrimaryIconButton
                                :disabled="reacting" :aria-pressed="postLiked" :aria-label="$t('pages.like')" :title="$t('pages.like')" @click.stop="toggleLike"
                                v-bind:buttonColor="postLiked ? 'text-brand-900' : 'text-lab-pr2'"
                                iconName="heart-rounded"
                                v-bind:iconType="postLiked ? 'solid' : 'line'"
                                iconSize="6"
                            >
                                <FeedCount v-if="likeTotal" :value="likeTotal" />
                            </PrimaryIconButton>
                        </div>
                        <div class="feed-reaction-trigger shrink-0 relative leading-zero">
                            <PrimaryIconButton :aria-label="$t('dd.add_reaction')" v-on:click.stop="openReactionMenu" buttonColor="text-lab-pr2" iconSize="6" iconName="face-smile" iconType="line"></PrimaryIconButton>
                        </div>
                        <PrimaryIconButton :aria-label="$t('labels.comments')" :title="$t('labels.comments')" @click.stop="detail ? scrollToComments() : openCommentsMenu()"
                            class="feed-comments" iconSize="6" iconName="message-circle-02" iconType="line">
                            <FeedCount v-if="compact && postData.comments_count.raw" :value="postData.comments_count.raw" :formatted="postData.comments_count.formatted" />
                            <span v-else-if="postData.comments_count.raw" class="text-sm">{{ postData.comments_count.formatted }}</span>
                        </PrimaryIconButton>
                        <PrimaryIconButton :aria-label="$t('dd.post.share')" :title="$t('dd.post.share')" v-on:click.stop="openShareMenu" buttonColor="text-lab-pr2" iconSize="6" iconName="share-06" iconType="line"></PrimaryIconButton>
                        <PrimaryIconButton :disabled="bookmarking" class="ios-bookmark" iconName="bookmark" :iconType="postData.meta?.activity?.bookmarked ? 'solid' : 'line'"
                            :aria-pressed="!!postData.meta?.activity?.bookmarked" :aria-label="$t(postData.meta?.activity?.bookmarked ? 'dd.post.unbookmark' : 'dd.post.bookmark')"
                            :title="$t(postData.meta?.activity?.bookmarked ? 'dd.post.unbookmark' : 'dd.post.bookmark')" @click.stop="bookmarkPost" />
                        <button type="button" class="ios-post-views shrink-0 ml-auto" @click="showViews" :title="$t('story.views_number', { n: postData.views_count.raw }, postData.views_count.raw)">
                            <ViewsCounter v-bind:counterValue="postData.views_count.formatted"></ViewsCounter>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
    

    <PublicationReactions v-if="state.reactionMenu.status"
        v-on:add="addReaction"
    v-on:close="state.reactionMenu.close"></PublicationReactions>

    <PublicationShare v-if="state.shareMenu.status"
        v-bind:postLink="postLink"
        v-on:close="state.shareMenu.close"></PublicationShare>

    <PublicationComments v-bind:postData="postData" v-if="state.commentsMenu.status" v-on:close="state.commentsMenu.close"></PublicationComments>

    <AddToCollectionDialog
        v-if="showAddToCollection"
        v-bind:open="showAddToCollection"
        v-bind:postId="postData.id"
        v-on:close="showAddToCollection = false"
    ></AddToCollectionDialog>
</template>

<script>
    import { copyPostText } from '@/kernel/vue/components/timeline/copyPostText.js';
    import { toast } from '@/kernel/services/liquid-glass/toast.js';
    import PostComplianceBadges from '@/kernel/vue/components/posts/PostComplianceBadges.vue';
    import PostMetadataPanel from '@/kernel/vue/components/posts/PostMetadataPanel.vue';
    import AgeLockedPost from '@/kernel/vue/components/posts/AgeLockedPost.vue';
    import { defineComponent, defineAsyncComponent, reactive, computed, ref, watch } from 'vue';
    import { PostTypeUtils } from '@/kernel/enums/post/post.type.js';
    import { colibriEventBus } from '@/kernel/events/bus/index.js';
    import { colibriAPI } from '@/kernel/services/api-client/native/index.js';
    import { colibriTranslator } from '@/kernel/services/translator/index.js';
    import { useLightboxStore } from '@M/store/lightbox/lightbox.store.js';
    import { useMenu } from '@/kernel/vue/composables/menu/index.js';
    import { useAuthGate } from '@M/core/composables/useAuthGate.js';
    import { useProfilePin } from '@/kernel/vue/composables/profile-pin/index.js';
    import AddToCollectionDialog from '@/kernel/vue/components/collections/AddToCollectionDialog.vue';
    import PostCollectionChips from '@/kernel/vue/components/collections/PostCollectionChips.vue';

	// Mobile components
	import PublicationHeader from '@M/components/timeline/feed/parts/PublicationHeader.vue';
    import PublicationText from '@M/components/timeline/feed/parts/text/PublicationText.vue';
    import PublicationImage from '@M/components/timeline/feed/parts/media/PublicationImage.vue';
    import PublicationVideo from '@M/components/timeline/feed/parts/media/PublicationVideo.vue';
    import PublicationGif from '@M/components/timeline/feed/parts/media/PublicationGif.vue';
    import PublicationDocument from '@M/components/timeline/feed/parts/media/PublicationDocument.vue';
    import PublicationPoll from '@M/components/timeline/feed/parts/poll/PublicationPoll.vue';
    import PostMenu from '@/kernel/vue/components/timeline/PostMenu.vue';
    import { usePostActions } from '@/kernel/vue/components/timeline/usePostActions.js';
    import LinkSnapshot from '@M/components/media/links/LinkSnapshot.vue';
    import PrimaryIconButton from '@M/components/inter-ui/buttons/PrimaryIconButton.vue';
    import ViewsCounter from '@/kernel/vue/components/general/counters/ViewsCounter.vue';
    import FeedCount from '@/kernel/vue/components/timeline/FeedCount.vue';
    import PublicationComments from '@M/components/timeline/feed/parts/comments/PublicationComments.vue';

    // This component is used to display a publication in the timeline feed.
    // It is used in the BookmarksPostsPage component.
    // Changes to this component will affect the timeline feed and the bookmarks page.

    export default defineComponent({
        props: {
            detail: Boolean,
            compact: Boolean,
            isPinned: {
                type: Boolean,
                default: false
            },
            postData: {
                type: Object,
                default: {}
            }
        },
        emits: ['delete'],
        methods: {
            selectAction(value) {
                const actions = {
                    reaction: this.openReactionMenu, translate: this.translate,
                    open: () => this.$router.push({ name: 'publication_index', params: { hash_id: this.postData.hash_id } }),
                    collection: this.openAddToCollection, bookmark: this.bookmarkPost, pin: this.toggleProfilePin,
                    share: this.openShareMenu, link: this.copyLink, content: this.copyContent,
                    report: this.reportPost, delete: () => this.$emit('delete', this.postData)
                };
                actions[value]?.();
            }
        },
        setup: function(props) {
            const lightboxStore = useLightboxStore();

            const { guard } = useAuthGate();

            // 访客态打开反应/评论菜单前先拦截（登录引导）；登录用户正常打开。
            const openReactionMenu = function() {
                if (guard()) state.reactionMenu.open();
            };

            const openCommentsMenu = function() {
                if (guard()) state.commentsMenu.open();
            };

            const state = reactive({
                isTranslating: false,
                isTranslated: false,
                sourceLanguage: '',
                shareMenu: useMenu(),
                commentsMenu: useMenu(),
                reactionMenu: useMenu()
            });
            
            const postData = computed(() => {
                return props.postData;
            });

            const openShareMenu = function() {
                if (! guard()) return;
                colibriAPI().userTimeline().with({ post_id: postData.value.id }).sendTo('post/share').catch(() => {});
                state.shareMenu.open();
            };
            const { pending: pinPending, toggleProfilePin } = useProfilePin(postData);

            const postLink = computed(() => {
                return base_url(`publication/${postData.value.hash_id}`);
            });

            const postTranslatedContent = ref('');
            const translationTarget = computed(() => window.BackendEmbeds?.locale || 'en');
            let translationVersion = 0;

            watch(() => [postData.value.id, postData.value.content, translationTarget.value], () => {
                translationVersion++;
                postTranslatedContent.value = '';
                state.sourceLanguage = '';
                state.isTranslated = false;
                state.isTranslating = false;
            });

            const postContent = computed(() => {
                return state.isTranslated ? postTranslatedContent.value : postData.value.content;
            });

            const translate = async () => {
                if (state.isTranslating || ! guard()) return;
                if (postTranslatedContent.value) {
                    state.isTranslated = !state.isTranslated;
                    return;
                }

                const version = translationVersion;
                state.isTranslating = true;
                try {
                    const translatedText = await colibriTranslator().translate(
                        postData.value.content, 'auto', translationTarget.value, postData.value.id
                    );
                    if (version === translationVersion && translatedText) {
                        postTranslatedContent.value = translatedText.text || translatedText;
                        state.sourceLanguage = translatedText.sourceLanguage || '';
                        state.isTranslated = true;
                    }
                } finally {
                    if (version === translationVersion) state.isTranslating = false;
                }
            };

            const isPinned = computed(() => {
                return props.isPinned || postData.value.meta.profile_pinned;
            });

            const showAddToCollection = ref(false);

            return {
                ...usePostActions(props, guard, state.reactionMenu.close),
                pinPending,
                toggleProfilePin,
                translate: translate,
                postContent: postContent,
                PostTypeUtils: PostTypeUtils,
                postData: postData,
                isPinned: isPinned,
                showAddToCollection: showAddToCollection,
                state: state,
                openReactionMenu: openReactionMenu,
                openCommentsMenu: openCommentsMenu,
                openShareMenu: openShareMenu,
                showViews: () => {
                    const n = postData.value.views_count.raw;
                    toast({ title: __t('story.views_number', { n }, n) });
                },
                scrollToComments: () => document.getElementById('post-comments')?.scrollIntoView({ block: 'start', behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth' }),
                postHasContent: computed(() => {
                    return postData.value.content.length;
                }),
				postLink: postLink,
                quotedPost: computed(() => {
                    return postData.value.relations.quoted_post;
                }),
                postMedia: computed(() => {
                    return postData.value.relations.media;
                }),
                singleImageRatio: computed(() => {
                    const media = postData.value.relations.media;
                    if (props.detail || media?.length !== 1) return undefined;
                    const { width, height } = media[0]?.metadata || {};
                    const ratio = Number(width) / Number(height);
                    return Number.isFinite(ratio) && ratio > 0 ? Math.max(.5, Math.min(2.5, ratio)) : undefined;
                }),
                postPoll: computed(() => {
                    return postData.value.relations.poll;
                }),
                isSensitive: computed(() => {
                    return postData.value.content_rating === 'sensitive';
                }),
                postLinkSnapshot: computed(() => {
                    return postData.value.relations.link_snapshot;
                }),
                adCta: computed(() => {
                    return postData.value.is_ad ? postData.value.ad : null;
                }),
                lightboxImages: () => {
                    lightboxStore.add({
                        albumName: `${postData.value.relations.user.name} ${postData.value.relations.user.caption}`,
                        date: postData.value.date.iso,
                        images: postData.value.relations.media.map((item) => {
                            return item.source_url;
                        })
                    });
                },
                reportPost: () => {
                    colibriEventBus.emit('report:open', {
                        type: 'post',
                        reportableId: postData.value.id
                    });
                },
                openAddToCollection: () => {
                    if (! guard()) return;

                    showAddToCollection.value = true;
                },
                copyContent: () => copyPostText(postContent.value, 'toast.post.content_copied'),
                copyLink: () => copyPostText(postLink.value, 'toast.post.link_copied')
            }
        },
        components: {
			PublicationHeader: PublicationHeader,
            PublicationText: PublicationText,
            PublicationImage: PublicationImage,
            PublicationVideo: PublicationVideo,
            PublicationGif: PublicationGif,
            PublicationDocument: PublicationDocument,
            PublicationPoll: PublicationPoll,
            PostMenu,
            LinkSnapshot: LinkSnapshot,
            PrimaryIconButton: PrimaryIconButton,
            ViewsCounter: ViewsCounter,
            FeedCount,
            PostComplianceBadges,
            PostMetadataPanel,
            AgeLockedPost,
            PublicationComments: PublicationComments,
            AddToCollectionDialog: AddToCollectionDialog,
            PostCollectionChips: PostCollectionChips,
            ReactionsViewer: defineAsyncComponent(() => {
                return import('@/kernel/vue/components/reactions/ReactionsViewer.vue');
            }),
            PublicationShare: defineAsyncComponent(() => {
				return import('@M/components/timeline/feed/parts/share/PublicationShare.vue');
			}),
            PublicationReactions: defineAsyncComponent(() => {
				return import('@M/components/timeline/feed/parts/reactions/PublicationReactions.vue');
			}),
            PublicationAudio: defineAsyncComponent(() => {
				return import('@M/components/timeline/feed/parts/media/PublicationAudio.vue');
			}),
            PublicationQuote: defineAsyncComponent(() => {
                return import('@M/components/timeline/feed/parts/quote/PublicationQuote.vue');
            }),
            PublicationQuotePlaceholder: defineAsyncComponent(() => {
                return import('@M/components/timeline/feed/parts/quote/PublicationQuotePlaceholder.vue');
            }),
		}
    });
</script>

<style scoped>
.feed-post-compact .feed-post-content { padding-top: 8px; }
.feed-post-compact .ios-post-action-wrap { margin-bottom: 4px; }
.feed-post-single-image {
    --mobile-preview-height: min(46dvh, 348px);
    display: block;
    width: min(100%, calc(var(--mobile-preview-height) * var(--mobile-preview-ratio, 1.7778)));
    overflow: hidden;
}
.feed-post-single-image :deep([aria-busy]) {
    max-height: var(--mobile-preview-height);
}
.feed-post-single-image :deep([aria-busy] > img) {
    object-fit: contain;
}
.feed-more {
    display: grid;
    width: 48px;
    height: 48px;
    place-items: center;
}
.feed-more :deep(.action-menu-trigger),
.feed-more :deep(.timeline-more-trigger) {
    width: 48px;
    height: 48px;
    min-width: 48px;
    min-height: 48px;
}
.feed-more :deep(.timeline-more-group) {
    width: 48px;
    height: 48px;
    padding: 0;
}
:deep(.timeline-action-menu-host) { display: contents; }
:deep(.timeline-menu-anchor) {
    position: relative;
    display: grid;
    width: 48px;
    height: 48px;
    place-items: center;
}
.feed-more :deep(.timeline-more-mark) {
    position: absolute;
    z-index: 4;
    inset: 50% auto auto 50%;
    transform: translate(-50%, -50%);
    display: grid;
    place-items: center;
    color: var(--ds-text-primary);
    pointer-events: none;
}
:deep(.timeline-more-mark svg) { width: 20px; height: 20px; }
:deep(.timeline-more-trigger svg) { opacity: 0; }
</style>
