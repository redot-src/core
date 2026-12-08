/**
 * Get the page's theme, which themer.js keeps as light or dark.
 *
 * @returns {string}
 */
const currentTheme = () => $('html').attr('data-bs-theme');

// Coloris shares one picker between inputs, so follow theme changes once for all of them.
document.addEventListener('theme:changed', () => {
    if (typeof Coloris !== 'undefined') Coloris({ themeMode: currentTheme() });
});

return (selector, options = {}) => {
    const $input = $(selector);

    // Ensure the input has an ID for Coloris selector
    if (!$input.hasAttr('coloris-id')) {
        $input.attr('coloris-id', _.uniqueId('coloris-'));
    }

    const defaultOptions = {
        rtl: $('html').attr('dir') === 'rtl',
        themeMode: currentTheme(),
        theme: 'polaroid',
        formatToggle: true,
    };

    // Get the options from the selector
    const selectorOptions = getOptionsFromSelector(selector, 'coloris-');
    options = _.merge(defaultOptions, selectorOptions, options);

    // Initialize the color picker
    const picker = new Coloris({
        el: `[coloris-id="${$input.attr('coloris-id')}"`,
        ...options,
    });

    // Set the instance on the input element.
    $input.data('coloris', picker);
};
