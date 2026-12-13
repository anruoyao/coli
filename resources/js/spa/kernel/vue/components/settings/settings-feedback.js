import { toast } from '@/kernel/services/liquid-glass/toast.js';

const reloadKey = 'colibri-settings-saved';

export const settingsFeedback = {
    success: (message = __t('toast.forms.changes_saved')) => toast.success({ title: message }),
    error: (message = __t('pages.error')) => toast.error({ title: message }),
};

export function reloadAfterSave() {
    try {
        sessionStorage.setItem(reloadKey, '1');
    } catch {
        // Session storage may be unavailable in restricted browsing contexts.
    }
    window.location.reload();
}

export function showSavedAfterReload() {
    try {
        if (sessionStorage.getItem(reloadKey)) {
            sessionStorage.removeItem(reloadKey);
            settingsFeedback.success();
        }
    } catch {
        // The new setting is already active.
    }
}
