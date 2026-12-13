import { computed, ref } from 'vue';
import { colibriAPI } from '@/kernel/services/api-client/native/index.js';

const likeId = '2764-fe0f';

export function usePostActions(props, guard, closePicker) {
    const reacting = ref(false);
    const bookmarking = ref(false);
    const reactions = computed(() => props.postData.relations.reactions || []);
    const like = computed(() => reactions.value.find(item => item.unified_id === likeId));

    async function addReaction(reactionId) {
        if (reacting.value || !guard()) return;
        const post = props.postData;
        closePicker();
        reacting.value = true;
        try {
            const response = await colibriAPI().userTimeline().with({ unified_id: reactionId, post_id: post.id }).sendTo('post/reaction/add');
            post.relations.reactions = response.data.data;
        } catch (error) {
            toastError(error.response?.data?.message || __t('pages.error'));
        } finally {
            reacting.value = false;
        }
    }

    async function bookmarkPost() {
        if (bookmarking.value || !guard()) return;
        const post = props.postData;
        bookmarking.value = true;
        try {
            const response = await colibriAPI().userTimeline().with({ id: post.id }).sendTo('post/bookmarks/add');
            const { bookmarked } = response.data.data;
            post.meta.activity ??= {};
            post.meta.activity.bookmarked = bookmarked;
            toastSuccess(__t(bookmarked ? 'toast.post.bookmarked' : 'toast.post.unbookmarked'));
        } catch (error) {
            toastError(error.response?.data?.message || __t('pages.error'));
        } finally {
            bookmarking.value = false;
        }
    }

    return {
        reacting, bookmarking, addReaction, bookmarkPost, toggleLike: () => addReaction(likeId),
        postReactions: computed(() => props.compact ? reactions.value.filter(item => item.unified_id !== likeId) : reactions.value),
        postLiked: computed(() => Boolean(like.value?.has_reacted)),
        likeTotal: computed(() => like.value?.total)
    };
}
