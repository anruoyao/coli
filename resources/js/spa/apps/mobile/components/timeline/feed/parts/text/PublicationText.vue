<template>
    <div class="markdown-text">
        <div ref="publicationTextHolder" v-bind:class="[!state.textExpanded ? 'line-clamp-[12]' : '']" class="leading-5 text-lab-pr2 text-par-m font-normal publication-text break-words" v-html="markdownRenderer()" @click="routeTag"></div>
        <div v-if="state.textOverflow" class="block opacity-90">
            <button v-on:click="state.textExpanded = !state.textExpanded" class="text-par-s text-brand-900 underline outline-hidden font-light">
                {{ state.textExpanded ? $t('labels.show_less') : $t('labels.show_more') }}
            </button>
        </div>
    </div>
</template>

<script>
    import { defineComponent, computed, reactive, ref, onMounted } from 'vue';
    import { checkTextOverflow } from '@/kernel/helpers/html/index.js';
    
    import MarkdownHashtagPlugin from '@/kernel/plugins/markdownit/hashtag.plugin.js';
    import MarkdownMentionPlugin from '@/kernel/plugins/markdownit/mention.plugin.js';
    import MarkdownUnderlinePlugin from '@/kernel/plugins/markdownit/underline.plugin.js';
    import MarkdownHighlightPlugin from '@/kernel/plugins/markdownit/highlight.plugin.js';
    import MarkdownParser from 'markdown-it';
    import MarkdownTagPlugin from '@/kernel/plugins/markdownit/tag.plugin.js';
    import { useRouter } from 'vue-router';

    export default defineComponent({
        props: {
            tags: { type: Array, default: () => [] },
            postContent: {
                type: String,
                default: ''
            },
        },
        setup: function(props) {
            const router = useRouter();
            const MarkdownIT = computed(() => {
                const parser = new MarkdownParser({
                    html: false,
                    breaks: true,
                    linkify: true,
                });

                parser.use(MarkdownHashtagPlugin);
                parser.use(MarkdownMentionPlugin);
                parser.use(MarkdownTagPlugin);
                parser.use(MarkdownUnderlinePlugin);
                parser.use(MarkdownHighlightPlugin);

                return parser;
            });

            const state = reactive({
                textExpanded: false,
                textOverflow: false
            });

            const publicationTextHolder = ref(null);
            const postContent = computed(() => {
                return props.postContent;
            });

            onMounted(() => {
                state.textOverflow = checkTextOverflow(publicationTextHolder.value, 12);
            });

            return {
                routeTag: event => {
                    const link = event.target.closest?.('[data-tag-link]');
                    if (link && !event.ctrlKey && !event.metaKey && !event.shiftKey && !event.altKey) {
                        event.preventDefault();
                        event.stopPropagation();
                        router.push(link.getAttribute('href'));
                    }
                },
                state: state,
                markdownRenderer: () => {
                    return MarkdownIT.value.renderInline(postContent.value, { tags: props.tags });
                },
                publicationTextHolder: publicationTextHolder
            };
        }
    });
</script>
