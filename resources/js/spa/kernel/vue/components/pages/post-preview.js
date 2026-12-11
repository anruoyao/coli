export function postText(post) {
    const decoder = document.createElement('textarea');
    decoder.innerHTML = post?.content || '';
    return decoder.value;
}

export function postImage(post) {
    if (post?.meta?.is_sensitive || post?.is_sensitive) return '';
    const media = post?.relations?.media?.find(item => item.type === 'image' || item.thumbnail_url);
    return media?.thumbnail_url || (media?.type === 'image' ? media.source_url : '') || '';
}
