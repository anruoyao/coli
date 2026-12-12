<template>
    <div class="block">
        <div class="line-clamp-[7] markdown-text leading-5 text-lab-pr2 text-par-n font-normal markdown-text break-words" v-html="$mdInline(postContent, { tags })" @click="routeTag"></div>
    </div>
</template>

<script>
    import { defineComponent } from 'vue';
    import { useRouter } from 'vue-router';

    export default defineComponent({
        setup() {
            const router = useRouter();
            return {
                routeTag(event) {
                    const link = event.target.closest?.('[data-tag-link]');
                    if (link && !event.ctrlKey && !event.metaKey && !event.shiftKey && !event.altKey) {
                        event.preventDefault();
                        event.stopPropagation();
                        router.push(link.getAttribute('href'));
                    }
                }
            };
        },
        props: {
            tags: { type: Array, default: () => [] },
            postContent: {
                type: String,
                default: ''
            }
        }
    });
</script>