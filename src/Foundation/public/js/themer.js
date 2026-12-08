(() => {
    'use strict';

    // The key to use when storing the theme in localStorage
    window.themerKey = window.themerKey || 'theme';
    window.themeConfig = window.themeConfig || {};

    const prefersDark = window.matchMedia('(prefers-color-scheme: dark)');

    const config = Object.assign(
        {
            theme: 'auto',
            base: 'default',
            font: 'sans-serif',
            primary: 'blue',
            radius: 1,
        },
        window.themeConfig,
    );

    let theme = localStorage.getItem(`${themerKey}-theme`) || config.theme;

    // Auto follows the system color scheme, so the attribute always holds light or dark.
    const applyTheme = () => {
        const resolved = theme === 'auto' ? (prefersDark.matches ? 'dark' : 'light') : theme;

        document.documentElement.setAttribute('data-bs-theme', resolved);
    };

    for (const key in config) {
        if (key === 'theme') continue;

        const storedTheme = localStorage.getItem(`${themerKey}-${key}`);
        const selectedValue = storedTheme ? storedTheme : config[key];

        // Set the attribute on the document element
        document.documentElement.setAttribute(`data-bs-theme-${key}`, selectedValue);
    }

    applyTheme();

    prefersDark.addEventListener('change', () => {
        if (theme !== 'auto') return;

        applyTheme();
        document.dispatchEvent(new CustomEvent('theme:changed'));
    });

    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('[set-theme]').forEach((element) => {
            element.addEventListener('click', (event) => {
                event.preventDefault();

                theme = element.getAttribute('set-theme');

                applyTheme();
                localStorage.setItem(`${themerKey}-theme`, theme);

                // Dispatch a custom event to let other scripts know the theme has changed
                document.dispatchEvent(new CustomEvent('theme:changed'));
            });
        });
    });
})();
