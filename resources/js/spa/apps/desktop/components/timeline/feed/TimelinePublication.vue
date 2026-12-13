<template>
    <div :class="{ 'night-post-content': detail }" class="night-publication relative border-b border-b-bord-tr last:border-none">
        <div class="absolute top-4 left-4 feed-profile" @pointerenter="previewAuthor" @pointerleave="hideAuthor">
            <GlassPopover v-model="state.authorOpen" :label="postData.relations.user.name" align="start" over="edge" :side-offset="6">
                <template #trigger>
                    <AvatarSmall :avatar-src="postData.relations.user.avatar_url" />
                    <span class="sr-only">{{ postData.relations.user.name }}</span>
                </template>
                <RouterLink class="feed-profile-link" :to="{ name: 'profile_index', params: { id: postData.relations.user.username } }"
                    @pointerenter="cancelHide" @pointerleave="hideAuthor" @focus="cancelHide">
                    <strong>{{ postData.relations.user.name }}</strong>
                    <span>@{{ postData.relations.user.username }}</span>
                    <span v-if="postUserCaption">{{ postUserCaption }}</span>
                </RouterLink>
            </GlassPopover>
        </div>
        <div class="px-4 pt-4 max-w-full">
            <div class="ml-small-avatar pl-2">
                <div class="ios-post-author overflow-hidden mb-1">
                    <div class="flex items-center overflow-hidden">
                        <div class="leading-4 flex-1 overflow-hidden">
                            <RouterLink v-bind:to="{ name: 'profile_index', params: { id: postData.relations.user.username } }" class="flex cursor-pointer gap-1">
                                <h3 class="text-par-m text-lab-pr2 truncate" :title="postData.relations.user.name">
                                    <span class="flex items-center gap-1">
                                        <span class="truncate font-semibold">
                                            {{ postData.relations.user.name }}
                                        </span>
                                        <VerificationBadge v-if="postData.relations.user.verified"></VerificationBadge>
                                        <span v-if="postData.is_ad" class="shrink-0 leading-none bg-fill-tr text-lab-sc text-cap-s px-1.5 py-1 rounded">{{ $t('labels.ad') }}</span>
                                    </span>
                                </h3>
                                <span class="text-par-n text-lab-sc truncate" :title="`@${postData.relations.user.username}`">@{{ postData.relations.user.username }}</span>
                                <span class="text-par-n text-lab-sc shrink-0">· {{ postData.date.time_ago }}</span>
                                <span v-if="isPinned || postData.meta.profile_pinned" class="size-icon-x-small inline-block text-brand-900 ml-1">
                                    <SvgIcon name="pin-02"></SvgIcon>
                                </span>
                            </RouterLink>
                        </div>
                    </div>
                    <PostComplianceBadges v-if="compact" :rating="postData.content_rating"
                        :ai="postData.ai_generated && postData.meta.ai_badge_visible" />
                </div>
                <div class="night-publication-body max-w-full">
                    <AgeLockedPost v-if="postData.meta.age_locked" :gate-url="postData.meta.age_gate_url" :preview="postData.meta.blurred_preview" class="mb-3" />
                    <div class="night-publication-media overflow-hidden mb-2" v-else-if="postHasMedia">
                        <template v-if="PostTypeUtils.isImage(postData.type)">
                            <div role="button" tabindex="0" :aria-label="$t('pages.view_media')" @keydown.enter.prevent="lightboxImages" @keydown.space.prevent="lightboxImages" v-on:click="lightboxImages" class="block cursor-pointer rounded-2xl overflow-hidden border border-bord-card">
                                <PublicationImage v-bind:key="postData.hash_id" v-bind:isSensitive="isSensitive" v-bind:postMedia="postMedia"></PublicationImage>
                            </div>
                        </template>
                        <template v-if="PostTypeUtils.isGif(postData.type)">
                            <PublicationGif v-on:click="lightboxImages" v-bind:postMedia="postMedia"></PublicationGif>
                        </template>
                        <template v-else-if="PostTypeUtils.isVideo(postData.type)">
                            <PublicationVideo v-bind:postMedia="postMedia" v-bind:key="postData.id"></PublicationVideo>
                        </template>
                        <template v-else-if="PostTypeUtils.isDocument(postData.type)">
                            <PublicationDocument v-bind:postMedia="postMedia"></PublicationDocument>
                        </template>
                        <template v-else-if="PostTypeUtils.isAudio(postData.type)">
                            <PublicationAudio v-bind:postMedia="postMedia" v-bind:label="postData.relations.user.name" v-bind:key="postData.id"></PublicationAudio>
                        </template>
                    </div>
                    <div class="overflow-hidden mb-4" v-else-if="postHasPoll">
                        <PublicationPoll v-bind:postPoll="postPoll"></PublicationPoll>
                    </div>
                    <div v-else-if="postData.meta.is_quoting" class="overflow-hidden mb-2">
                        <PublicationQuote v-if="quotedPost" v-bind:quotedPost="quotedPost" v-bind:key="postData.id"></PublicationQuote>
                        <PublicationQuotePlaceholder v-else></PublicationQuotePlaceholder>
                    </div>
                    <div v-else-if="postLinkSnapshot" class="overflow-hidden mb-2">
                        <a v-bind:href="postLinkSnapshot.url" target="_blank">
                            <LinkSnapshot v-bind:linkSnapshot="postLinkSnapshot"></LinkSnapshot>
                        </a>
                    </div>
                    <PostComplianceBadges v-if="!compact" class="ios-post-badges mb-3" :rating="postData.content_rating"
                        :ai="postData.ai_generated && postData.meta.ai_badge_visible" />
                    <PostMetadataPanel class="feed-metadata" :post-data="postData" />
                    <template v-if="postHasContent">
                        <div class="ios-post-caption overflow-hidden mb-4">
                            <PublicationText v-bind:postContent="postContent" :tags="postData.relations.tags || []"></PublicationText>
                            <div v-if="postData.meta.is_translatable" class="feed-translation leading-none">
                                <TextTranslateButton
                                    v-if="state.isTranslated"
                                    v-on:click="cancelTranslation"
                                v-bind:buttonText="sourceLanguage ? $t('labels.translated_from', { language_name: sourceLanguage }) : $t('labels.show_untranslated')"></TextTranslateButton>

                                <TextTranslateButton
                                    v-else
                                    v-on:click="translate"
                                v-bind:buttonText="state.isTranslating ? $t('labels.translating') : $t('labels.translate_to', { language_name: userLocaleName })"></TextTranslateButton>
                            </div>

                            <div v-if="state.isTranslated" class="mt-2">
								<TranslationService></TranslationService>
							</div>
                        </div>
                    </template>
                    <div v-if="adCta" class="overflow-hidden mb-3">
                        <a v-bind:href="adCta.target_url" target="_blank" rel="nofollow sponsored noopener" class="inline-flex items-center gap-1.5 border border-bord-pr rounded-full px-4 py-2 text-par-s text-lab-pr hover:text-brand-900 hover:border-brand-900 smoothing">
                            <span>{{ adCta.cta_text }}</span>
                            <span class="size-icon-x-small"><SvgIcon name="arrow-up-right"></SvgIcon></span>
                        </a>
                    </div>
                    <PostCollectionChips v-bind:collections="postData.collections"></PostCollectionChips>
                    <div class="block" v-if="postReactions.length">
                        <ReactionsViewer v-on:add="addReaction" v-bind:reactions="postReactions"></ReactionsViewer>
                    </div>
                    <div class="ios-post-action-wrap block mb-3 -ml-1">
                        <div class="ios-post-actions flex items-center" role="group" :aria-label="$t('pages.post_actions')" @keydown.esc="cancelSharePost(); closeReactionsPicker()">
                            <div class="shrink-0 relative leading-zero">
                                <PrimaryIconButton
                                    iconSize="icon-normal"
                                    :aria-pressed="postLiked" :aria-label="$t('pages.like')" :title="$t('pages.like')" v-on:click.stop="toggleLike"
                                    v-bind:buttonColor="postLiked ? 'text-brand-900' : 'text-lab-pr'"
                                    iconName="heart-rounded"
                                    v-bind:iconType="postLiked ? 'solid' : 'line'">
                                    <FeedCount v-if="likeTotal" :value="likeTotal" />
                                </PrimaryIconButton>
                            </div>
                            <div class="feed-reaction-picker shrink-0 relative leading-zero">
                                <PrimaryIconButton class="feed-reaction-trigger" iconSize="icon-normal" :aria-label="$t('dd.add_reaction')" v-on:click.stop="openReactionsPicker" iconName="face-smile" iconType="line"></PrimaryIconButton>
                                <PrimaryTransition v-if="state.isReactionPickerOpen">
                                    <div v-feed-popover="compact" class="post-popover absolute left-0 bottom-8 origin-top-left z-20">
                                        <ReactionsPicker
                                            v-on:add="addReaction"
                                        v-outside-click="closeReactionsPicker"></ReactionsPicker>
                                    </div>
                                </PrimaryTransition>
                            </div>

                            <RouterLink v-if="!isOnPostPage" class="ios-icon-button shrink-0" :aria-label="$t('labels.comments')" :title="$t('labels.comments')"
                                :to="{ name: 'publication_index', params: { hash_id: postData.hash_id } }">
                                <SvgIcon name="message-circle-02" type="line" classes="size-5" />
                                <FeedCount v-if="postData.comments_count.raw" v-bind:value="postData.comments_count.raw" :formatted="postData.comments_count.formatted" />
                            </RouterLink>
                            <PrimaryIconButton v-else @click="focusComments" :aria-label="$t('labels.comments')" iconSize="icon-normal" iconName="message-circle-02" iconType="line" />
                            <div class="feed-share shrink-0 leading-zero relative">
                                <PrimaryIconButton :aria-label="$t('dd.post.share')" :title="$t('dd.post.share')" :aria-expanded="state.isSharePostOpen" v-on:click.stop="sharePost" iconSize="icon-normal" iconName="share-06" iconType="line"></PrimaryIconButton>
								<PrimaryTransition v-if="state.isSharePostOpen">
									<div v-feed-popover="compact" class="post-popover absolute left-0 bottom-8 origin-top-left z-20">
										<PublicationShare v-outside-click="cancelSharePost" v-on:click.stop="cancelSharePost" v-bind:postLink="postLink"></PublicationShare>
									</div>
								</PrimaryTransition>
							</div>
                            <div class="flex-1 overflow-hidden">
                                <div v-if="! isOnPostPage" class="flex items-center h-x-small-avatar">
                                    <div v-if="postData.relations.comments.length" class="flex ml-1">
                                        <div v-for="comment in postData.relations.comments" v-bind:key="comment.id" class="-ml-2 first:ml-0 border rounded-full border-fill-pr">
                                            <AvatarExtraSmall v-bind:avatarSrc="comment.user.avatar_url"></AvatarExtraSmall>
                                        </div>
                                    </div>

                                    <div class="flex-1 overflow-hidden ml-2">
                                        <RouterLink v-bind:to="{ name: 'publication_index', params: { hash_id: postData.hash_id }}" class="text-par-s text-lab-sc truncate block hover:text-brand-900">
                                            <template v-if="postData.relations.comments.length">
                                                {{ $t('labels.show_all_comments') }} ({{ postData.comments_count.formatted }})
                                            </template>
                                            <template v-else>
                                                {{ $t('labels.leave_comment') }}
                                            </template>
                                        </RouterLink>
                                    </div>
                                </div>
                            </div>
                            <PrimaryIconButton class="ios-bookmark" iconName="bookmark" :iconType="postData.meta?.activity?.bookmarked ? 'solid' : 'line'"
                                :aria-pressed="postData.meta?.activity?.bookmarked" :aria-label="$t(postData.meta?.activity?.bookmarked ? 'dd.post.unbookmark' : 'dd.post.bookmark')"
                                :title="$t(postData.meta?.activity?.bookmarked ? 'dd.post.unbookmark' : 'dd.post.bookmark')" @click.stop="bookmarkPost" />
                            <button type="button" class="ios-post-views shrink-0" @click="showViews" :title="$t('story.views_number', { n: postData.views_count.raw }, postData.views_count.raw)">
                                <ViewsCounter v-bind:counterValue="postData.views_count.formatted"></ViewsCounter>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="feed-more absolute top-2 right-2.5" :title="$t('pages.post_actions')">
            <GlassMenu mode="dropdown" align="end" :items="menuItems" @select="selectAction">
                <template #trigger>
                    <SvgIcon name="dots-horizontal" classes="size-5" />
                    <span class="sr-only">{{ $t('pages.post_actions') }}</span>
                </template>
            </GlassMenu>
        </div>
    </div>

    <AddToCollectionDialog
        v-if="state.isAddToCollectionOpen"
        v-bind:open="state.isAddToCollectionOpen"
        v-bind:postId="postData.id"
        v-on:close="state.isAddToCollectionOpen = false"
    ></AddToCollectionDialog>
</template>

<script>
    import { copyPostText } from '@/kernel/vue/components/timeline/copyPostText.js';
    import { defineComponent, defineAsyncComponent, reactive, computed, ref, onUnmounted } from 'vue';
    import { GlassMenu, GlassPopover, toast } from '@thegw/liquidglass-vue';
    import { useRoute } from 'vue-router';
    import { PostTypeUtils } from '@/kernel/enums/post/post.type.js';
    import { colibriEventBus } from '@/kernel/events/bus/index.js';
    import { colibriAPI } from '@/kernel/services/api-client/native/index.js';
    import { useLightboxStore } from '@D/store/lightbox/lightbox.store.js';
    import { colibriTranslator } from '@/kernel/services/translator/index.js';
    import { useAuthGate } from '@D/core/composables/useAuthGate.js';
    import { useProfilePin } from '@/kernel/vue/composables/profile-pin/index.js';
    import AddToCollectionDialog from '@/kernel/vue/components/collections/AddToCollectionDialog.vue';
    import PostCollectionChips from '@/kernel/vue/components/collections/PostCollectionChips.vue';

    import AvatarSmall from '@D/components/general/avatars/AvatarSmall.vue';
    import ViewsCounter from '@/kernel/vue/components/general/counters/ViewsCounter.vue';
    import FeedCount from '@/kernel/vue/components/timeline/FeedCount.vue';
    import PostComplianceBadges from '@/kernel/vue/components/posts/PostComplianceBadges.vue';
    import PostMetadataPanel from '@/kernel/vue/components/posts/PostMetadataPanel.vue';
    import AgeLockedPost from '@/kernel/vue/components/posts/AgeLockedPost.vue';
    import PrimaryIconButton from '@D/components/inter-ui/buttons/PrimaryIconButton.vue';
    import TextTranslateButton from '@D/components/inter-ui/buttons/TextTranslateButton.vue';
    import TranslationService from '@D/components/general/TranslationService.vue';
    import PublicationQuote from '@D/components/timeline/feed/parts/quote/PublicationQuote.vue';
    import PublicationImage from '@D/components/timeline/feed/parts/media/PublicationImage.vue';

    // This component is used to display a publication in the timeline feed.
    // It is used in the BookmarksPostsPage component.
    // Changes to this component will affect the timeline feed and the bookmarks page.

    const feedPopover = {
        mounted(menu, { value: compact }) {
            if (!compact) return;
            const anchor = menu.parentElement;
            const header = document.querySelector('.ios-desktop-global-bar');
            const place = () => {
                if (window.innerWidth < 640) return;
                const rect = anchor.getBoundingClientRect();
                const above = rect.top - (header?.offsetHeight || 53) - 12;
                const below = window.innerHeight - rect.bottom - 12;
                const openUp = below < menu.scrollHeight + 2 && above > below;
                menu.classList.toggle('opens-up', openUp);
                menu.style.setProperty('--available-height', `${Math.max(above, below)}px`);
            };
            const observer = new ResizeObserver(place);
            observer.observe(menu);
            window.addEventListener('resize', place);
            window.addEventListener('scroll', place, { passive: true });
            place();
            menu.cleanupPlacement = () => {
                observer.disconnect();
                window.removeEventListener('resize', place);
                window.removeEventListener('scroll', place);
            };
        },
        unmounted(menu) { menu.cleanupPlacement?.(); }
    };

    export default defineComponent({
        directives: { feedPopover },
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
        computed: {
            menuItems() {
                const { meta, id, relations } = this.postData;
                const item = (value, key, extra) => ({ value, label: this.$t(key), ...extra });
                return [
                    item('reaction', 'dd.add_reaction'),
                    this.postHasContent && this.isTranslatable && item('translate', this.state.isTranslated ? 'labels.show_untranslated' : 'dd.translate'),
                    !this.isOnPostPage && item('open', 'dd.post.open_post'),
                    item('quote', 'dd.post.quote_post'),
                    { value: 'mention', label: this.$t('dd.post.mention_author', { name: `@${relations.user.name}` }) },
                    item('collection', 'collection.add_to_collection'),
                    item('bookmark', meta.activity?.bookmarked ? 'dd.post.unbookmark' : 'dd.post.bookmark'),
                    meta.permissions?.can_pin && item('pin', meta.profile_pinned ? 'dd.post.profile_unpin' : 'dd.post.profile_pin', { disabled: this.pinPending[id] }),
                    item('share', 'dd.post.share'), item('link', 'dd.post.copy_link'),
                    this.postHasContent && item('content', 'dd.copy_text'),
                    this.canReportPost && item('report', 'dd.post.report_post', { destructive: true }),
                    this.canDeletePost && item('delete', 'dd.post.delete_post', { destructive: true })
                ].filter(Boolean);
            }
        },
        methods: {
            selectAction(value) {
                const actions = {
                    reaction: this.openReactionsPicker, translate: this.state.isTranslated ? this.cancelTranslation : this.translate,
                    open: () => this.$router.push({ name: 'publication_index', params: { hash_id: this.postData.hash_id } }),
                    quote: this.quotePost, mention: this.mentionAuthor, collection: this.openAddToCollection,
                    bookmark: this.bookmarkPost, pin: this.toggleProfilePin, share: this.sharePost,
                    link: this.copyLink, content: this.copyContent, report: this.reportPost,
                    delete: () => this.$emit('delete', this.postData)
                };
                actions[value]?.();
            },
            showViews() {
                const n = this.postData.views_count.raw;
                toast({ title: this.$t('story.views_number', { n }, n) });
            }
        },
        setup: function(props) {
            const route = useRoute();
            const state = reactive({
                authorOpen: false,
                isReactionPickerOpen: false,
                isTranslating: false,
                isTranslated: false,
                sourceLanguage: '',
                isSharePostOpen: false,
                isAddToCollectionOpen: false
            });

            const postTranslatedContent = ref('');
            const postData = computed(() => {
                return props.postData;
            });

            const { pending: pinPending, toggleProfilePin } = useProfilePin(postData);
            const lightboxStore = useLightboxStore();

            const { guard } = useAuthGate();
            let hoverTimer;
            const cancelHide = () => clearTimeout(hoverTimer);
            onUnmounted(cancelHide);

            const likeUnifiedId = '2764-fe0f';

            const openReactionsPicker = function() {
                if (! guard()) return;

                state.isReactionPickerOpen = true;
            }

            const closeReactionsPicker = function() {
                state.isReactionPickerOpen = false;
            }

            const postContent = computed(() => {
                return state.isTranslated ? postTranslatedContent.value : postData.value.content;
            });

            const postLink = computed(() => {
                return base_url(`publication/${postData.value.hash_id}`);
            });

            return {
                pinPending,
                toggleProfilePin,
                cancelHide,
                previewAuthor: event => {
                    if (event.pointerType !== 'mouse') return;
                    cancelHide();
                    hoverTimer = setTimeout(() => { state.authorOpen = true; }, 250);
                },
                hideAuthor: () => {
                    cancelHide();
                    hoverTimer = setTimeout(() => { state.authorOpen = false; }, 350);
                },
                focusComments: () => {
                    if (guard()) document.getElementById('post-comment-input')?.focus();
                },
                postContent: postContent,
                openReactionsPicker: openReactionsPicker,
                PostTypeUtils: PostTypeUtils,
                closeReactionsPicker: closeReactionsPicker,
                postData: postData,
                state: state,
                isSensitive: computed(() => {
                    return postData.value.content_rating === 'sensitive';
                }),
                userLocaleName: computed(() => {
                    const locale = window.BackendEmbeds?.locale || 'en';

                    if (typeof Intl.DisplayNames === 'function') {
                        try {
                            return new Intl.DisplayNames([locale], { type: 'language' }).of(locale) || embedder('locale_name');
                        } catch (error) {
                            return embedder('locale_name');
                        }
                    }

                    return embedder('locale_name');
                }),
                addReaction: (reactionId) => {
                    if (! guard()) return;

                    closeReactionsPicker();

                    colibriAPI().userTimeline().with({
                        unified_id: reactionId,
                        post_id: postData.value.id
                    }).sendTo('post/reaction/add').then((response) => {
                        postData.value.relations.reactions = response.data.data;
                    }).catch((error) => {
                        toastError(error.response?.data?.message || __t('pages.error'));
                    });
                },
                postHasMedia: computed(() => {
                    return postData.value.relations.media?.length;
                }),
                postHasPoll: computed(() => {
                    return postData.value.relations.poll;
                }),
                postHasContent: computed(() => {
                    return postData.value.content.length;
                }),
                postLinkSnapshot: computed(() => {
                    return postData.value.relations.link_snapshot;
                }),
                quotedPost: computed(() => {
                    return postData.value.relations.quoted_post;
                }),
                isTranslatable: computed(() => {
                    return postData.value.meta.is_translatable;
                }),
                sourceLanguage: computed(() => state.sourceLanguage),
                postMedia: computed(() => {
                    return postData.value.relations.media;
                }),
                postPoll: computed(() => {
                    return postData.value.relations.poll;
                }),
				postLink: postLink,
                postReactions: computed(() => {
                    const reactions = postData.value.relations.reactions;
                    return props.compact ? reactions.filter(item => item.unified_id !== likeUnifiedId) : reactions;
                }),
                likeTotal: computed(() => postData.value.relations.reactions.find(item => item.unified_id === likeUnifiedId)?.total),
                postLiked: computed(() => {
                    return postData.value.relations.reactions.some((reaction) => {
                        return reaction.unified_id === likeUnifiedId && reaction.has_reacted;
                    });
                }),
                toggleLike: () => {
                    if (! guard()) return;

                    colibriAPI().userTimeline().with({
                        unified_id: likeUnifiedId,
                        post_id: postData.value.id
                    }).sendTo('post/reaction/add').then((response) => {
                        postData.value.relations.reactions = response.data.data;
                    }).catch((error) => {
                        toastError(error.response?.data?.message || __t('pages.error'));
                    });
                },
                lightboxImages: () => {
                    lightboxStore.add({
                        albumName: `${postData.value.relations.user.name} ${postData.value.relations.user.caption}`,
                        date: postData.value.date.iso,
                        images: postData.value.relations.media.map((item) => {
                            return item.source_url;
                        })
                    });
                },
                postUserCaption: computed(() => {
                    return postData.value.relations.user.caption;
                }),
                adCta: computed(() => {
                    return postData.value.is_ad ? postData.value.ad : null;
                }),
                canDeletePost: computed(() => {
                    return postData.value.meta.permissions.can_delete;
                }),
                canReportPost: computed(() => {
                    return postData.value.meta.permissions.can_report;
                }),
                mentionAuthor: () => {
                    if (! guard()) return;

                    colibriEventBus.emit('post-editor:open', {
                        mentionName: postData.value.relations.user.username
                    });
                },
                openAddToCollection: () => {
                    if (! guard()) return;

                    state.isAddToCollectionOpen = true;
                },
                bookmarkPost: () => {
                    if (! guard()) return;

                    colibriAPI().userTimeline().with({
                        id: postData.value.id
                    }).sendTo('post/bookmarks/add').then((response) => {
                        postData.value.meta.activity ??= {};
                        postData.value.meta.activity.bookmarked = response.data.data.bookmarked;

                        if(response.data.data.bookmarked) {
                            toastSuccess(__t('toast.post.bookmarked'));
                        }
                        else {
                            toastSuccess(__t('toast.post.unbookmarked'));
                        }
                    }).catch((error) => {
                        toastError(error.response?.data?.message || __t('pages.error'));
                    });
                },
                translate: async () => {
                    if (! guard()) return;

                    if (state.isTranslating || state.isTranslated) {
                        return false;
                    }

                    state.isTranslating = true;
                    const translatedText = await colibriTranslator().translate(postData.value.content, 'auto', window.BackendEmbeds?.locale || 'en', postData.value.id);

                    if (translatedText) {
                        postTranslatedContent.value = translatedText.text || translatedText;
                        state.sourceLanguage = translatedText.sourceLanguage || '';
                        state.isTranslated = true;
                    }

                    state.isTranslating = false;
                },
                cancelTranslation: () => {
                    state.isTranslated = false;
                    state.sourceLanguage = '';
                    postTranslatedContent.value = '';
                },
                copyContent: () => copyPostText(postContent.value, 'toast.post.content_copied'),
                copyLink: () => copyPostText(postLink.value, 'toast.post.link_copied'),
                reportPost: () => {
                    colibriEventBus.emit('report:open', {
                        type: 'post',
                        reportableId: postData.value.id
                    });
                },
				quotePost: () => {
					if (! guard()) return;

					colibriEventBus.emit('post-editor:open', {
						quotePostId: postData.value.id
					});
				},
                sharePost: () => {
                    if (! guard()) return;
                    state.isSharePostOpen = !state.isSharePostOpen;
                    if (!state.isSharePostOpen) return;
                    colibriAPI().userTimeline().with({ post_id: postData.value.id }).sendTo('post/share').catch(() => {});
                },
				cancelSharePost: () => {
					state.isSharePostOpen = false;
				},
                isOnPostPage: computed(() => {
                    return route.name === 'publication_index';
                })
            }
        },
        components: {
            AvatarSmall: AvatarSmall,
            GlassMenu, GlassPopover,
            PostComplianceBadges,
            PostMetadataPanel,
            AgeLockedPost,
            PrimaryIconButton: PrimaryIconButton,
            TextTranslateButton: TextTranslateButton,
            PublicationQuote: PublicationQuote,
            ReactionsViewer: defineAsyncComponent(() => {
                return import('@/kernel/vue/components/reactions/ReactionsViewer.vue');
            }),
            ViewsCounter: ViewsCounter,
            FeedCount,
            TranslationService: TranslationService,
            ReactionsPicker: defineAsyncComponent(() => {
                return import('@D/components/reactions/ReactionsPicker.vue');
            }),
            PublicationImage,
            PublicationGif: defineAsyncComponent(() => {
                return import('@D/components/timeline/feed/parts/media/PublicationGif.vue');
            }),
            PublicationVideo: defineAsyncComponent(() => {
                return import('@D/components/timeline/feed/parts/media/PublicationVideo.vue');
            }),
            PublicationDocument: defineAsyncComponent(() => {
                return import('@D/components/timeline/feed/parts/media/PublicationDocument.vue');
            }),
            PublicationAudio: defineAsyncComponent(() => {
                return import('@D/components/timeline/feed/parts/media/PublicationAudio.vue');
            }),
            PublicationPoll: defineAsyncComponent(() => {
                return import('@D/components/timeline/feed/parts/poll/PublicationPoll.vue');
            }),
            PublicationText: defineAsyncComponent(() => {
                return import('@D/components/timeline/feed/parts/text/PublicationText.vue');
            }),
            AddToCollectionDialog: AddToCollectionDialog,
            PostCollectionChips: PostCollectionChips,
            AvatarExtraSmall: defineAsyncComponent(() => {
                return import('@D/components/general/avatars/AvatarExtraSmall.vue');
            }),
			PublicationShare: defineAsyncComponent(() => {
				return import('@D/components/timeline/feed/parts/share/PublicationShare.vue');
			}),
            PublicationQuotePlaceholder: defineAsyncComponent(() => {
                return import('@D/components/timeline/feed/parts/quote/PublicationQuotePlaceholder.vue');
            }),
            LinkSnapshot: defineAsyncComponent(() => {
                return import('@D/components/media/links/LinkSnapshot.vue');
            })
        }
    });
</script>
