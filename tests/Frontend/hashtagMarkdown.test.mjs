import assert from 'node:assert/strict';
import test from 'node:test';
import MarkdownParser from 'markdown-it';
import hashtags from '../../resources/js/spa/kernel/plugins/markdownit/hashtag.plugin.js';

const markdown = new MarkdownParser({ linkify: true }).use(hashtags);

test('hashtags link to discovery with the complete Unicode tag', () => {
    assert.equal(
        markdown.renderInline('制作笔记（#手工_2） #studio'),
        '制作笔记（<a href="/explore/posts?q=%23%E6%89%8B%E5%B7%A5_2">#手工_2</a>） <a href="/explore/posts?q=%23studio">#studio</a>'
    );
});

test('hashtags preserve code, escaped text, and existing links', () => {
    assert.equal(markdown.renderInline('word#tag ##heading `#code` \\#escaped'), 'word#tag ##heading <code>#code</code> #escaped');
    assert.equal(
        markdown.renderInline('[#label](https://example.test/#target) https://example.test/path/#fragment'),
        '<a href="https://example.test/#target">#label</a> <a href="https://example.test/path/#fragment">https://example.test/path/#fragment</a>'
    );
});
