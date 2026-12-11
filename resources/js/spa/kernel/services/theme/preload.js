/* This file also runs synchronously in the SPA head, before stylesheets. */
(function () {
    if (typeof window === 'undefined' || window.ColibriTheme) return;

    const storageKey = 'theme';
    const modes = ['dark', 'light', 'system'];
    const media = typeof window.matchMedia === 'function' ? window.matchMedia('(prefers-color-scheme: dark)') : null;
    let preference = 'dark';
    let theme = 'dark';
    let initialized = false;

    function normalize(value) {
        return modes.includes(value) ? value : 'dark';
    }

    function readPreference() {
        try {
            return normalize(window.localStorage.getItem(storageKey));
        } catch {
            return preference;
        }
    }

    function apply() {
        theme = preference === 'system' ? (media ? (media.matches ? 'dark' : 'light') : 'dark') : preference;
        const root = document.documentElement;
        root.dataset.theme = theme;
        root.dataset.themePreference = preference;
        root.style.colorScheme = theme;
        const themeColor = document.querySelector('meta[name="theme-color"]');
        if (themeColor) themeColor.content = theme === 'dark' ? '#0b0d14' : '#f6f7fc';
        window.dispatchEvent(new CustomEvent('colibri:theme-change', { detail: { theme, preference } }));
        return theme;
    }

    function setPreference(value) {
        preference = normalize(value);
        try {
            window.localStorage.setItem(storageKey, preference);
        } catch {
            // The in-memory preference remains usable when storage is unavailable.
        }
        return apply();
    }

    function initialize() {
        preference = readPreference();
        apply();
        if (initialized) return theme;
        initialized = true;
        const onSystemChange = () => {
            if (preference === 'system') apply();
        };
        if (media?.addEventListener) media.addEventListener('change', onSystemChange);
        else if (media?.addListener) media.addListener(onSystemChange);
        window.addEventListener('storage', event => {
            if (event.key === storageKey || event.key === null) {
                preference = readPreference();
                apply();
            }
        });
        return theme;
    }

    window.ColibriTheme = {
        initialize,
        setPreference,
        get theme() { return theme; },
        get preference() { return preference; }
    };
    initialize();
})();
