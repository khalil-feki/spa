(() => {
    const root = document.documentElement;
    const actions = document.querySelector('.header-actions');
    if (!actions) return;

    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'theme-toggle';
    button.setAttribute('aria-pressed', 'false');
    button.setAttribute('aria-label', root.dataset.themeLabelLight || 'Switch theme');
    button.title = button.getAttribute('aria-label');
    actions.prepend(button);

    const updateButton = () => {
        const isLight = root.dataset.theme === 'light';
        const label = isLight
            ? root.dataset.themeLabelDark
            : root.dataset.themeLabelLight;
        button.textContent = isLight ? '☾' : '☼';
        button.setAttribute('aria-label', label || 'Switch theme');
        button.setAttribute('aria-pressed', isLight ? 'true' : 'false');
        button.title = label || 'Switch theme';
    };

    updateButton();
    button.addEventListener('click', () => {
        const nextTheme = root.dataset.theme === 'dark' ? 'light' : 'dark';
        root.dataset.theme = nextTheme;
        updateButton();

        try {
            window.localStorage.setItem('fleur-de-lys-theme', nextTheme);
        } catch (error) {
            console.error('Theme changed, but the preference could not be saved.', error);
        }
    });
})();
