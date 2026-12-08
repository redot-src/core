/**
 * Compatibility shims for QueryBuilder.
 * @see https://querybuilder.js.org/
 */

// jQuery 4: QueryBuilder still calls helpers that were removed in jQuery 4.
if (!$.isArray) $.isArray = Array.isArray;
if (!$.isFunction) $.isFunction = (value) => typeof value === 'function';
if (!$.trim) $.trim = (value) => (value == null ? '' : String(value).trim());

// Tabler 1.5+: Bootstrap ships inside Tabler and is exposed as `window.tabler`,
// not `window.bootstrap`. The `bt-tooltip-errors` and `filter-description`
// plugins still reach for the global `bootstrap.Tooltip` / `bootstrap.Popover`.
window.bootstrap ??= window.tabler;
