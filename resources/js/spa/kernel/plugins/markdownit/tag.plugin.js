import { normalizeTagName } from '@/kernel/helpers/tags/index.js';

export default function tagPlugin(md) {
    md.inline.ruler.before('emphasis', 'hashtag_text', (state, silent) => {
        if (!state.env.tags?.length || state.src[state.pos] !== '#' || /[\p{L}\p{N}_]/u.test(state.src[state.pos - 1] || '')) return false;
        const match = state.src.slice(state.pos).match(/^#[A-Za-z0-9_\p{Script=Han}]{1,30}(?![A-Za-z0-9_\p{Script=Han}])/u);
        if (!match) return false;
        if (!silent) state.pending += match[0];
        state.pos += match[0].length;
        return true;
    });
    md.core.ruler.after('linkify', 'tags', state => {
        const names = new Map();
        for (const tag of state.env.tags || []) {
            for (const name of [tag.name, ...(tag.aliases || [])]) names.set(normalizeTagName(name), tag.slug);
        }
        if (!names.size) return;
        for (const block of state.tokens) {
            if (!block.children) continue;
            let linkDepth = 0;
            const children = [];
            for (const token of block.children) {
                if (token.type === 'link_open') linkDepth++;
                if (token.type !== 'text' || linkDepth) {
                    children.push(token);
                } else {
                    const pattern = /(?<![\p{L}\p{N}_])[#＃]([A-Za-z0-9_\p{Script=Han}\uFF10-\uFF19\uFF21-\uFF3A\uFF41-\uFF5A\uFF3F]{1,30})(?![A-Za-z0-9_\p{Script=Han}\uFF10-\uFF19\uFF21-\uFF3A\uFF41-\uFF5A\uFF3F])/gu;
                    let offset = 0;
                    for (const match of token.content.matchAll(pattern)) {
                        const slug = names.get(normalizeTagName(match[1]));
                        if (!slug) continue;
                        const before = new state.Token('text', '', 0);
                        before.content = token.content.slice(offset, match.index);
                        children.push(before);
                        const open = new state.Token('link_open', 'a', 1);
                        open.attrs = [['href', `/tags/${encodeURIComponent(slug)}`], ['class', 'night-tag-chip'], ['data-tag-link', 'true']];
                        const text = new state.Token('text', '', 0);
                        text.content = match[0];
                        children.push(open, text, new state.Token('link_close', 'a', -1));
                        offset = match.index + match[0].length;
                    }
                    const tail = new state.Token('text', '', 0);
                    tail.content = token.content.slice(offset);
                    children.push(tail);
                }
                if (token.type === 'link_close') linkDepth--;
            }
            block.children = children;
        }
    });
}
