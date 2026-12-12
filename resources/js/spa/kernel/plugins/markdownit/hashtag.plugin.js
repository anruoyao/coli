export default function (md) {
    const tagPattern = /#[\p{L}\p{M}\p{N}_]+/uy;
    const joinedToWord = /[\p{L}\p{M}\p{N}_#]$/u;

    md.inline.ruler.push('hashtag', (state, silent) => {
        const { src, pos } = state;
        if (silent || state.linkLevel > 0 || src[pos] !== '#' || joinedToWord.test(src.slice(Math.max(0, pos - 2), pos))) {
            return false;
        }

        tagPattern.lastIndex = pos;
        const tag = tagPattern.exec(src)?.[0];
        if (!tag || [...tag].length > 255) return false;

        state.push('link_open', 'a', 1).attrSet('href', `/explore/posts?q=${encodeURIComponent(tag)}`);
        state.push('text', '', 0).content = tag;
        state.push('link_close', 'a', -1);
        state.pos += tag.length;
        return true;
    });
}
