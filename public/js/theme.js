(() => {
    const root = document.documentElement;
    const preferenceKey = 'fleur-de-lys-theme';
    const systemPrefersLight = window.matchMedia?.('(prefers-color-scheme: light)').matches ?? false;
    let theme = systemPrefersLight ? 'light' : 'dark';

    try {
        const savedTheme = window.localStorage.getItem(preferenceKey);
        if (savedTheme === 'light' || savedTheme === 'dark') {
            theme = savedTheme;
        }
    } catch (error) {
        console.warn('Theme preference could not be read; using the system preference.', error);
    }

    root.dataset.theme = theme;
})();
