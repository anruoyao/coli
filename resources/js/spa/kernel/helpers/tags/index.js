export function normalizeTagName(value) {
    const normalized = value.replace(/[！-～]/g, letter => String.fromCharCode(letter.charCodeAt(0) - 0xFEE0))
        .replace(/　/g, ' ').toLowerCase().replace(/[^A-Za-z0-9_\p{Script=Han}]/gu, '');
    return Array.from(normalized).slice(0, 30).join('');
}

export function contentTags(content) {
    const matches = content.matchAll(/(?<![\p{L}\p{N}_])[#＃]([A-Za-z0-9_\p{Script=Han}\uFF10-\uFF19\uFF21-\uFF3A\uFF41-\uFF5A\uFF3F]{1,30})(?![A-Za-z0-9_\p{Script=Han}\uFF10-\uFF19\uFF21-\uFF3A\uFF41-\uFF5A\uFF3F])/gu);
    return [...new Set([...matches].map(match => normalizeTagName(match[1])))];
}
