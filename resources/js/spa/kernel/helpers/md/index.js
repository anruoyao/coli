import MarkdownParser from 'markdown-it';
import MarkdownTagPlugin from '@/kernel/plugins/markdownit/tag.plugin.js';
import MarkdownMentionPlugin from '@/kernel/plugins/markdownit/mention.plugin.js';
import MarkdownUnderlinePlugin from '@/kernel/plugins/markdownit/underline.plugin.js';
import MarkdownHighlightPlugin from '@/kernel/plugins/markdownit/highlight.plugin.js';

const parserInstances = {};

const getParserInstance = (options = {}) => {
	const cacheKey = JSON.stringify(options);

	if (! parserInstances[cacheKey]) {
		const { allowImages = true, ...parserOptions } = options;
		const parser = new MarkdownParser({
			breaks: true,
			linkify: true,
			...parserOptions,
			// User-authored Markdown (including profile biographies) must never
			// become executable HTML in v-html consumers.
			html: false,
		});

		// In private conversations, never load a sender-controlled remote
		// Markdown image just by displaying text. Attachments render separately.
		if (! allowImages) parser.disable('image');

		// Keep inline rendering consistent with publication text
		// (mentions, underline `++ x ++` and highlight `:: x ::` syntax)
		parser.use(MarkdownMentionPlugin);
        parser.use(MarkdownTagPlugin);
		parser.use(MarkdownUnderlinePlugin);
		parser.use(MarkdownHighlightPlugin);

		parserInstances[cacheKey] = parser;
	}

	return parserInstances[cacheKey];
}

const mdInlineRenderer = (text = '', { tags = [], ...options } = {}) => {
	return getParserInstance(options).renderInline(text, { tags });
}

export { mdInlineRenderer };
