export async function copyPostText(text, successKey) {
    try {
        await navigator.clipboard.writeText(text);
        toastSuccess(__t(successKey));
    } catch {
        toastError(__t('pages.error'));
    }
}
