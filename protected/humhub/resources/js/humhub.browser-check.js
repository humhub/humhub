/**
 * The notice in a browser without import maps (Safari before 16.4, Chrome before 89, Firefox before 108): the Vue
 * runtime cannot start there, so its islands stay empty and status messages never show. Without
 * `HTMLScriptElement.supports()` (Chrome before 96) too, which is below the browser floor anyway.
 *
 * A classic script in old syntax, inlined into <head> by humhub\components\VueRuntime::renderBrowserCheck(), which
 * calls it with the message. Styled through the CSSOM, which the content security policy allows, and not by the
 * theme, whose CSS needs a current browser as well.
 *
 * See docs/admin/upgrade-v1.20.md#browsers-and-asset-hosts
 */
(function (message) {
    if (window.HTMLScriptElement && HTMLScriptElement.supports && HTMLScriptElement.supports('importmap')) {
        return;
    }

    var show = function () {
        var notice = document.createElement('div');
        notice.id = 'browser-outdated-notice';
        notice.setAttribute('role', 'alert');
        notice.appendChild(document.createTextNode(message));

        var style = notice.style;
        style.padding = '0.75rem 1rem';
        style.background = '#fff3cd';
        style.color = '#332701';
        style.borderBottom = '1px solid #997404';
        style.textAlign = 'center';
        style.marginBottom = '1rem';

        document.body.insertBefore(notice, document.body.firstChild);
    };

    if (document.body) {
        show();
    } else {
        document.addEventListener('DOMContentLoaded', show);
    }
})
