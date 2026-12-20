export function normalizeTagName(value) {
    const normalized = value.replace(/[！-～]/g, letter => String.fromCharCode(letter.charCodeAt(0) - 0xFEE0))
        .replace(/　/g, ' ').toLowerCase().replace(/[^\p{L}\p{N}\p{M}_]/gu, '');
    return Array.from(normalized).slice(0, 30).join('');
}

export function contentTags(content) {
    const matches = content.matchAll(/(?<![\p{L}\p{N}\p{M}_])[#＃]([\p{L}\p{N}\p{M}_]{1,30})(?![\p{L}\p{N}\p{M}_])/gu);
    return [...new Set([...matches].map(match => normalizeTagName(match[1])))];
}
