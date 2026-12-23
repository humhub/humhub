/**
 * Keeps the keyboard focus from falling to <body>: hands it on when the element that holds it is
 * removed, and gives it back to the trigger when a dialog closes (docs/ui/keyboard.md, "Moving the
 * focus").
 *
 * @since 1.20
 */
humhub.module('ui.focus', function (module, require, $) {
    var FOCUSABLE = 'a[href], button, input, select, textarea, [tabindex], [contenteditable="true"]';
    var CONTROLS = 'a[href], button, input, select, textarea, video[controls], audio[controls], [tabindex]:not([tabindex="-1"])';
    var CONTENT = ['.layout-content-container', '#main-content'];
    // A field the server marked invalid: `aria-invalid` (ActiveField), `.is-invalid` (also input widgets)
    var INVALID = '[aria-invalid="true"], .is-invalid';

    /**
     * The jQuery data key under which a dialog keeps the element to give the focus back to on close
     * (set by `ui.modal` on `show.bs.modal`, read by `restore()`, replaced by `handOver()` when the
     * trigger is removed along with the element it sits in).
     */
    var TRIGGER_KEY = 'hh-trigger';

    var element = function (el) {
        return el instanceof $ ? el[0] : (el || null);
    };

    var isShown = function (el) {
        if (typeof el.checkVisibility === 'function') {
            return el.checkVisibility({visibilityProperty: true});
        }
        return el.getClientRects().length > 0;
    };

    /**
     * @param {Element|jQuery} el
     * @returns {boolean} whether the element is in the document, shown and not disabled
     */
    var isFocusable = function (el) {
        el = element(el);
        return !!el && el.isConnected && el !== document.body && !el.disabled && isShown(el);
    };

    /**
     * Focuses an element. One that is no control becomes a programmatic focus target (`tabindex="-1"`).
     *
     * @param {Element|jQuery} el
     * @returns {boolean} whether the focus was moved
     */
    var focus = function (el) {
        el = element(el);
        if (!isFocusable(el)) {
            return false;
        }
        if (!el.matches(FOCUSABLE)) {
            el.setAttribute('tabindex', '-1');
        }
        el.focus({preventScroll: true});
        return document.activeElement === el;
    };

    /**
     * The first shown control inside an element, else the element itself when it can take the focus.
     *
     * @param {Element|jQuery} el
     * @returns {Element|null}
     */
    var firstControl = function (el) {
        el = element(el);
        if (!el) {
            return null;
        }
        var control = $(el).find(CONTROLS).filter(function () {
            return isFocusable(this);
        })[0];
        return control || (isFocusable(el) ? el : null);
    };

    // Radios of one group (same name and form) are one Tab stop
    var sameStop = function (a, b) {
        return a === b || (!!a && !!b && a.type === 'radio' && b.type === 'radio' && !!a.name
            && a.name === b.name && a.form === b.form);
    };

    /**
     * The shown controls inside an element that Tab reaches, in document order. A radio group counts once,
     * by its checked radio.
     *
     * @param {Element|jQuery} el
     * @returns {Element[]}
     */
    var controls = function (el) {
        el = element(el);
        if (!el) {
            return [];
        }
        var result = [];
        $(el).find(CONTROLS + ', [contenteditable="true"]').each(function () {
            if (this.getAttribute('tabindex') === '-1' || this.closest('[inert]') || !isFocusable(this)) {
                return;
            }
            var control = this;
            var index = result.findIndex(function (other) {
                return sameStop(other, control);
            });
            if (index < 0) {
                result.push(control);
            } else if (control.checked) {
                result[index] = control;
            }
        });
        return result;
    };

    /**
     * Moves the focus to the first control inside an element that belongs to a field marked invalid, and
     * scrolls it into view (docs/ui/form-fields.md, "Validation").
     *
     * @param {Element|jQuery} el
     * @returns {boolean} whether the focus was moved
     * @since 1.20
     */
    var focusFirstError = function (el) {
        var control = controls(el).find(function (candidate) {
            return candidate.closest(INVALID);
        });
        if (control) {
            var field = control.closest(INVALID);
            // The control marked invalid itself (a picker's input, not the "Remove" button of a chip in
            // front of it); in a rich text field its editor, not the toolbar in front of it
            control = controls(field).find(function (candidate) {
                return candidate.matches(INVALID);
            }) || (control.closest('[role="toolbar"]') && field.querySelector('[contenteditable="true"]')) || control;
        }
        if (!control || !focus(control)) {
            return false;
        }
        control.scrollIntoView({block: 'center'});
        return true;
    };

    /**
     * Keeps Tab and Shift+Tab inside a dialog: from its last control to its first and back, and into it
     * when the focus is outside of it, in a dialog below it included. A popup the dialog opened on top of
     * itself (a `role="dialog"` that is no `.modal`: the editor's dialog, the emoji picker) keeps its focus.
     *
     * @param {KeyboardEvent|jQuery.Event} evt a keydown
     * @param {Element|jQuery} dialog
     * @returns {boolean} whether the focus was moved
     */
    var trap = function (evt, dialog) {
        dialog = element(dialog);
        if (!dialog || evt.key !== 'Tab' || evt.altKey || evt.ctrlKey || evt.metaKey || evt.defaultPrevented
            || (typeof evt.isDefaultPrevented === 'function' && evt.isDefaultPrevented())) {
            return false;
        }

        var active = document.activeElement;
        var inside = !!active && dialog.contains(active);
        var $other = active && !inside ? $(active).closest('[role="dialog"], [role="alertdialog"], .modal') : $();
        if ($other.length && !$other.is('.modal')) {
            return false;
        }

        var all = controls(dialog);
        var target = null;
        if (!all.length) {
            evt.preventDefault();
            return false;
        }
        if (!inside) {
            target = evt.shiftKey ? all[all.length - 1] : all[0];
        } else if (evt.shiftKey && (sameStop(active, all[0]) || active === dialog)) {
            target = all[all.length - 1];
        } else if (!evt.shiftKey && sameStop(active, all[all.length - 1])) {
            target = all[0];
        }
        if (!target) {
            return false;
        }
        evt.preventDefault();
        target.focus();
        return true;
    };

    /**
     * The content container, the target the focus takes after a pjax swap as well.
     *
     * @returns {Element|null}
     */
    var contentElement = function () {
        var target = null;
        CONTENT.some(function (selector) {
            target = document.querySelector(selector);
            return !!target;
        });
        return target;
    };

    /**
     * Focuses the content container.
     *
     * @returns {boolean} whether the focus was moved
     */
    var focusContent = function () {
        return focus(contentElement());
    };

    /**
     * Gives the focus back to the element that opened something, once it closed. A trigger inside a
     * closed dropdown hands over to the dropdown's toggle, a vanished trigger to the content. Nothing
     * happens when something outside `within` holds the focus meanwhile.
     *
     * @param {Element|jQuery} trigger
     * @param {Element|jQuery} within the element that closed
     * @returns {boolean} whether the focus was moved
     */
    var restore = function (trigger, within) {
        trigger = element(trigger);
        within = element(within);
        var active = document.activeElement;
        if (active && active !== document.body && !(within && within.contains(active))) {
            return false;
        }
        if (trigger && !isFocusable(trigger)) {
            var $menu = $(trigger).closest('.dropdown-menu');
            if ($menu.length) {
                trigger = $menu.parent().find('[data-bs-toggle="dropdown"]').first()[0] || trigger;
            }
        }
        return focus(trigger) || focusContent();
    };

    /**
     * Hands the focus of an element that is about to be removed to its next sibling matching
     * `selector`, else the previous one, else `fallback`, else the content. Only when the focus is
     * inside the element, already lost to <body>, or in a dialog, which then hands the focus over on
     * close: the dialog's trigger is replaced by the neighbour when it is gone or sits in the element.
     * An empty or omitted `selector` takes no sibling: the focus goes straight to `fallback`.
     *
     * @param {Element|jQuery} el
     * @param {string} [selector]
     * @param {Element|jQuery} fallback
     * @returns {boolean} whether the focus was moved
     */
    var handOver = function (el, selector, fallback) {
        var $el = $(el);
        if (!$el.length || !$el[0].isConnected) {
            return false;
        }
        var active = document.activeElement;
        var $dialog = active ? $(active).closest('.modal') : $();
        if (active && active !== document.body && !$el[0].contains(active) && !$dialog.length) {
            return false;
        }

        var shown = function () {
            return isFocusable(this);
        };
        // `nextAll('')` would take every sibling
        var target = (selector && (firstControl($el.nextAll(selector).filter(shown).first()[0])
            || firstControl($el.prevAll(selector).filter(shown).first()[0])))
            || (isFocusable(fallback) ? element(fallback) : null)
            || contentElement();

        if ($dialog.length) {
            // The focus stays in the dialog, open or closing; the dialog hands it over on close
            // (ui.modal's hidden handler) - to the neighbour when its own trigger is gone or part of
            // the removed element, else to its own trigger as before
            var trigger = element($dialog.data(TRIGGER_KEY));
            if (!trigger || !trigger.isConnected || $el[0].contains(trigger)) {
                $dialog.data(TRIGGER_KEY, target);
            }
            return false;
        }
        return focus(target);
    };

    /**
     * The skip links (`View::renderBodyBeginHtml()`) are in every page frame, CSS hides those whose target
     * the page lacks or hides (`_base.scss`, `_sidebar.scss`). A hidden one also loses its `href` until it
     * shows again: checkers such as WAVE report a hidden in-page link named "skip" as broken, a link
     * without `href` is none.
     */
    var updateSkipLinks = function () {
        document.querySelectorAll('.skip-link').forEach(function (link) {
            if (!link.dataset.skipTarget && link.hasAttribute('href')) {
                link.dataset.skipTarget = link.getAttribute('href');
            }
            if (isShown(link)) {
                link.setAttribute('href', link.dataset.skipTarget);
            } else {
                link.removeAttribute('href');
            }
        });
    };

    var resizeFrame = null;

    // The links sit outside the pjax container, the page beneath them changes
    module.initOnPjaxLoad = true;

    var init = function (isPjax) {
        updateSkipLinks();
        if (!isPjax) {
            // The sidebar and its skip link are hidden below the lg breakpoint
            window.addEventListener('resize', function () {
                cancelAnimationFrame(resizeFrame);
                resizeFrame = requestAnimationFrame(updateSkipLinks);
            });
            // A page the server answered with errors (also after pjax, after the additions have run): the
            // focus goes to its first invalid field. A dialog does the same in `ui.modal`'s focus().
            require('event').on('humhub:ready', function () {
                if (!document.querySelector('.modal.show')) {
                    focusFirstError(document.body);
                }
            });
        }
    };

    module.export({
        init: init,
        updateSkipLinks: updateSkipLinks,
        TRIGGER_KEY: TRIGGER_KEY,
        isFocusable: isFocusable,
        focus: focus,
        focusFirstError: focusFirstError,
        controls: controls,
        trap: trap,
        focusContent: focusContent,
        restore: restore,
        handOver: handOver,
    });
});
