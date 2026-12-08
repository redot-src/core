/**
 * Bootstrap 5 / Tabler fixes for QueryBuilder plugins.
 * Loaded after query-builder.min.js.
 * @see https://querybuilder.js.org/plugins.html
 */

(() => {
    const QueryBuilder = $.fn.queryBuilder.constructor;
    const Selectors = QueryBuilder.selectors;

    // `bt-tooltip-errors` put its options object in `data-bs-title`, so every error
    // tooltip read "[object Object]". QueryBuilder writes the message to the error
    // container's `title`; move it where Tabler's Tooltip reads it and refresh.
    if (QueryBuilder.plugins['bt-tooltip-errors']) {
        QueryBuilder.define(
            'bt-tooltip-errors',
            function (options) {
                const Tooltip = window.tabler?.Tooltip;

                if (!Tooltip) {
                    throw new Error('Tabler Tooltip is required to use the "bt-tooltip-errors" plugin.');
                }

                this.model.on('update', (event, node, field) => {
                    if (field !== 'error' || !this.settings.display_errors) return;

                    const element = node.$el.find(Selectors.error_container).get(0);
                    if (!element) return;

                    if (element.hasAttribute('title')) {
                        element.setAttribute('data-bs-original-title', element.getAttribute('title'));
                        element.removeAttribute('title');
                    }

                    const message = element.getAttribute('data-bs-original-title') ?? '';
                    const tooltip = Tooltip.getOrCreateInstance(element, {
                        ...options,
                        title: () => element.getAttribute('data-bs-original-title'),
                    });

                    tooltip.setContent({ '.tooltip-inner': message });
                });
            },
            QueryBuilder.plugins['bt-tooltip-errors'].def,
        );
    }

    const original = QueryBuilder.plugins['filter-description'];

    if (!original) return;

    // `filter-description` (popover mode) was written for Bootstrap 3/4: it checks
    // for `Popover.prototype.fixTitle` (now `_fixTitle`), calls the instance as a
    // function, and reads the instance from jQuery data. Rebuilt on Tabler's
    // Popover; the `inline` and `bootbox` modes keep the original code.
    QueryBuilder.define(
        'filter-description',
        function (options) {
            if (options.mode !== 'popover') {
                return original.fct.call(this, options);
            }

            const Popover = window.tabler?.Popover;

            if (!Popover) {
                throw new Error('Tabler Popover is required to use the "filter-description" plugin in popover mode.');
            }

            this.on('afterUpdateRuleFilter afterUpdateRuleOperator', (event, rule) => {
                let $button = rule.$el.find('button.filter-description');
                const description = event.builder.getFilterDescription(rule.filter, rule);

                if (!description) {
                    $button.hide();
                    if ($button.length) Popover.getInstance($button.get(0))?.hide();
                    return;
                }

                if ($button.length === 0) {
                    $button = $(
                        `<button type="button" class="btn btn-sm btn-info filter-description"><i class="${options.icon}"></i></button>`,
                    );
                    $button.prependTo(rule.$el.find(Selectors.rule_actions));

                    const element = $button.get(0);
                    const popover = new Popover(element, {
                        placement: 'left',
                        container: 'body',
                        html: true,
                        content: () => $(element).data('description'),
                    });

                    $button.on('mouseout', () => popover.hide());
                } else {
                    $button.css('display', '');
                }

                $button.data('description', description);

                // Refresh a popover that is already open.
                Popover.getInstance($button.get(0))?.setContent({ '.popover-body': description });
            });
        },
        original.def,
    );
})();
