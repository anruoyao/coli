<template>
    <div class="notification-item">
        <div class="flex relative">
            <div v-if="! notificationData.is_read" class="absolute top-1 -left-2" role="img" :aria-label="$t('notifs.unread')">
                <span class="size-1.5 rounded-full bg-brand-900 inline-block"></span>
            </div>
            <div v-if="isMarketing && notificationData.actor?.avatar_url" class="shrink-0">
                <div class="size-8 rounded-md bg-filled overflow-hidden flex-center">
                    <img class="size-full object-cover" v-bind:src="notificationData.actor?.avatar_url" alt="">
                </div>
            </div>
            <div v-else class="shrink-0">
                <AvatarSmall v-if="notificationData.actor?.avatar_url" :avatar-src="notificationData.actor.avatar_url" />
                <span v-else class="notification-avatar-fallback" aria-hidden="true"></span>
            </div>
            <div class="flex-1 ml-2 leading-none">
                <template v-if="isMarketing">
                    <div v-if="marketingBannerUrl" class="block mb-2 overflow-hidden rounded-lg">
                        <img v-bind:src="marketingBannerUrl" alt="" class="w-full max-h-44 object-cover smoothing">
                    </div>
                    <div class="block">
                        <span v-bind:class="[marketingTitleSize, marketingTitleWeight]" class="text-lab-pr mr-1 leading-tight inline-block">
                            {{ notificationData.entity.title }}
                        </span>
                    </div>
                    <div class="block mt-1">
                        <p class="text-par-s text-lab-pr2 whitespace-pre-line leading-4">{{ notificationData.message }}</p>
                    </div>
                    <p v-if="notificationData.entity.content" class="text-par-s text-lab-sc whitespace-pre-line block mt-1 leading-4">
                        {{ notificationData.entity.content }}
                    </p>
                    <div v-if="marketingPosts.length" class="mt-2 space-y-1.5">
                        <button type="button" v-for="post in marketingPosts" v-bind:key="post.hash_id" v-on:click="handlePostRouting(post)"
                             class="flex w-full text-start items-center gap-2 bg-filled rounded-lg p-1.5 cursor-pointer hover:bg-fill-fv smoothing">
                            <div v-if="post.cover_url" class="shrink-0 size-10 rounded-md overflow-hidden">
                                <img v-bind:src="post.cover_url" alt="" class="size-full object-cover">
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="text-par-s font-medium text-lab-pr leading-4 truncate">{{ post.excerpt }}</p>
                                <p class="text-par-s text-lab-sc mt-0.5 truncate">
                                    {{ post.author_name }} · {{ post.reactions_count }} {{ $t('notifs.marketing_reactions') }} · {{ post.comments_count }} {{ $t('notifs.marketing_comments') }}
                                </p>
                            </div>
                        </button>
                    </div>
                    <div v-if="metadata.destination_url" class="block mt-2">
                        <a v-bind:href="metadata.destination_url" target="_blank" rel="noopener"
                           class="notification-item-link text-par-s font-medium text-brand-900 hover:text-lab-pr">
                            {{ $t('notifs.view_details') }}
                        </a>
                    </div>
                </template>
                <template v-else>
                    <div class="block">
                        <span class="font-medium text-par-n text-lab-pr mr-1">
                            {{ notificationData.actor?.name }}<template v-if="notificationData.actor?.verified">&nbsp;<VerificationBadge size="xs"></VerificationBadge></template>
                        </span>
                        <component :is="notificationRoute ? 'button' : 'span'" :type="notificationRoute ? 'button' : undefined"
                            @click="handleRouting" class="notification-item-link text-par-s text-lab-pr2 leading-4">
                            {{ notificationData.message }}<template v-if="notificationData.entity.content">
                                :<span class="font-normal">&quot;{{ notificationData.entity.content }}&quot;</span>
                            </template>
                        </component>
                    </div>
                    <div v-if="hasPreviewImage" class="block my-1">
                        <button v-if="notificationRoute" type="button" @click="handleRouting" :aria-label="$t('labels.view')" class="size-11 overflow-hidden rounded-md cursor-pointer">
                            <img class="size-full object-cover smoothing hover:scale-110" v-bind:src="notificationData.entity.preview_lqip_base64" alt="">
                        </button>
                    </div>
                </template>
                <div class="block">
                    <time class="text-par-s text-lab-sc">{{ notificationData.date.time_ago }}</time>
                </div>
            </div>
            <div v-if="!isMarketing && isReaction && metadata.reaction_image_url" class="shrink-0 ml-2 overflow-hidden" aria-hidden="true">
                <img class="size-6 smoothing hover:scale-110" v-bind:src="metadata.reaction_image_url" alt="">
            </div>
            <div v-else-if="! isMarketing && isViewable" class="shrink-0 ml-4">
                <PrimaryPillButton v-on:click="handleRouting" v-bind:buttonText="$t('labels.view')" buttonSize="md"></PrimaryPillButton>
            </div>
            <div v-else-if="! isMarketing && isFollowRequest" class="shrink-0 ml-4 flex items-center gap-2">
                <FollowDeclinePillButton
                    v-if="! metadata.is_approved"
                    v-bind:followableId="notificationData.entity.id"
                    v-on:click="handleFollowDecline"
                buttonSize="md"></FollowDeclinePillButton>
                <FollowAcceptPillButton
                    v-bind:followableId="notificationData.entity.id"
                    v-bind:isApproved="metadata.is_approved"
                    v-on:click="handleFollowAccept"
                buttonSize="md"></FollowAcceptPillButton>
            </div>
        </div>
    </div>
</template>

<script>
    import { defineComponent, computed } from 'vue';
    import { useNotificationsStore } from '@D/store/notifications/notifications.store.js';

    import AvatarSmall from '@D/components/general/avatars/AvatarSmall.vue';
    import PrimaryPillButton from '@D/components/inter-ui/buttons/PrimaryPillButton.vue';
    import FollowAcceptPillButton from '@D/components/inter-ui/buttons/follows/FollowAcceptPillButton.vue';
    import FollowDeclinePillButton from '@D/components/inter-ui/buttons/follows/FollowDeclinePillButton.vue';

    export default defineComponent({
        props: {
            notificationData: {
                type: Object,
                default: {}
            }
        },
        setup: function(props, context) {
            const notificationsStore = useNotificationsStore();
            const notificationRoute = computed(() => {
                if (props.notificationData.type === 'contest_entry') {
                    return { name: 'contest_show', params: { slug: props.notificationData.entity.slug } };
                }

                if(['post.reacted', 'post.commented', 'post.mentioned', 'tag.post-published'].includes(props.notificationData.type)) {
                    return {
                        name: 'publication_index',
                        params: {
                            hash_id: props.notificationData.entity.hash_id
                        }
                    }
                }
                else if(['comment.mentioned', 'comment.reacted'].includes(props.notificationData.type)) {
                    return {
                        name: 'publication_index',
                        params: {
                            hash_id: props.notificationData.entity.post_hash_id
                        }
                    }
                }
                else if(['story.mentioned'].includes(props.notificationData.type)) {
                    return {
                        name: 'stories_index',
                        params: {
                            story_uuid: props.notificationData.entity.story_uuid
                        }
                    }
                }
                else if(['user.followed-requested', 'account-linked', 'important.account-linked', 'user.followed', 'user.follow-accepted'].includes(props.notificationData.type)) {
                    return {
                        name: 'profile_index',
                        params: {
                            id: props.notificationData.entity.username
                        }
                    }
                }
                else if(['important.wallet-deposit'].includes(props.notificationData.type)) {
                    return {
                        name: 'wallet_index'
                    };
                }

                return null;
            });

            const metadata = computed(() => {
                if(props.notificationData.metadata) {
                    return props.notificationData.metadata;
                }

                return {};
            });
            
            return {
                notificationRoute,
                handleRouting: () => {
                    if (notificationRoute.value) context.emit('route', notificationRoute.value);
                },
                metadata: metadata,
                isMarketing: computed(() => {
                    if(props.notificationData.type === 'marketing.platform') {
                        return true;
                    }

                    return false;
                }),
                marketingBannerUrl: computed(() => {
                    return metadata.value.image_url || '';
                }),
                marketingTitleSize: computed(() => {
                    const sizeMap = { sm: 'text-par-s', md: 'text-par-n', lg: 'text-par-m' };
                    const style = metadata.value.style || {};

                    return sizeMap[style.title_size] || 'text-par-n';
                }),
                marketingTitleWeight: computed(() => {
                    const weightMap = { normal: 'font-normal', medium: 'font-medium', semibold: 'font-semibold', bold: 'font-bold' };
                    const style = metadata.value.style || {};

                    return weightMap[style.title_weight] || 'font-semibold';
                }),
                marketingPosts: computed(() => {
                    const posts = metadata.value.posts;

                    return Array.isArray(posts) ? posts : [];
                }),
                handlePostRouting: (post) => {
                    if(post && post.hash_id) {
                        context.emit('route', {
                            name: 'publication_index',
                            params: {
                                hash_id: post.hash_id
                            }
                        });
                    }
                },
                isReaction: computed(() => {
                    if(['post.reacted', 'comment.reacted'].includes(props.notificationData.type)) {
                        return true;
                    }

                    return false;
                }),
                isViewable: computed(() => {
                    if(metadata.value.is_viewable) {
                        return true;
                    }

                    return false;
                }),
                isFollowRequest: computed(() => {
                    if(props.notificationData.type === 'user.followed-requested') {
                        return true;
                    }

                    return false;
                }),
                hasPreviewImage: computed(() => {
                    if(props.notificationData.entity) {
                        if(props.notificationData.entity.preview_lqip_base64) {
                            return true;
                        }
                    }

                    return false;
                }),
                handleFollowAccept: function() {
                    debounce(() => {
                        notificationsStore.deleteNotification(props.notificationData.id);
                    }, 2500);
                },
                handleFollowDecline: function() {
                    debounce(() => {
                        notificationsStore.deleteNotification(props.notificationData.id);
                    }, 2500);
                }
            }
        },
        components: {
            AvatarSmall: AvatarSmall,
            PrimaryPillButton: PrimaryPillButton,
            FollowAcceptPillButton: FollowAcceptPillButton,
            FollowDeclinePillButton: FollowDeclinePillButton
        }
    });
</script>