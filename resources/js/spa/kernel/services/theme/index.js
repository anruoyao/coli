import './preload.js';
import { readonly, ref } from 'vue';

const preference = ref(window.ColibriTheme.preference);
const theme = ref(window.ColibriTheme.theme);

window.addEventListener('colibri:theme-change', event => {
    preference.value = event.detail.preference;
    theme.value = event.detail.theme;
});

export function initializeTheme() {
    return window.ColibriTheme.initialize();
}

export function setTheme(value) {
    return window.ColibriTheme.setPreference(value);
}

export function useTheme() {
    return {
        preference: readonly(preference),
        theme: readonly(theme),
        setTheme
    };
}
