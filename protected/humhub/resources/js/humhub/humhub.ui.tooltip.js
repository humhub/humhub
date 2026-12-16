/**
 * Bootstrap tooltips on `.tt` and `[data-bs-toggle="tooltip"]`, bound by delegation so elements
 * added later get one too. A text cut off with an ellipsis (`data-tooltip="overflow"`) shows its full
 * text as tooltip, only while it is cut off (WCAG 1.4.12); while cut off, it is a tab stop (`tabindex="0"`)
 * unless the keyboard reaches it already (WCAG 2.1.1, docs/ui/tooltip.md). A tooltip shows on hover, and on
 * focus when the focus moves by keyboard (`ui.appearance.keyboardModality()`), not after a click; a control
 * shows the tooltip of the one trigger inside it (the date in a permalink). One shows at a time. It stays while the
 * pointer is on it, and hides when the focus leaves and on Escape, which then closes nothing else (WCAG 1.4.13,
 * docs/ui/keyboard.md, docs/ui/tooltip.md). Scrolling closes it, except the tooltip of the keyboard focus.
 * A trigger's own `aria-describedby` (the error of a field) stays next to its tooltip's. A popover shown on hover (the
 * image preview of a file row) stays while the pointer is on it and hides on Escape as well.
 *
 * @since 1.20
 */
humhub.module('ui.tooltip', function (module, require, $) {
    var appearance = require('ui.appearance');

    var OVERFLOW = '[data-tooltip="overflow"]';
    var SELECTOR = '[data-bs-toggle="tooltip"], .tt, ' + OVERFLOW;

    // The time to move the pointer from the trigger onto its tooltip
    var HIDE_DELAY = 150;

    // Set while a tooltip is hidden whatever the pointer is on: Escape, a click
    var dismissing = false;

    // The id Bootstrap gives a tooltip element (`getUID('tooltip')`), new each time it shows
    var TIP_ID = /^tooltip\d+$/;

    // Trigger -> its own description while its tooltip hides, given back once hidden
    var ownDescriptions = new WeakMap();

    var target = function (node) {
        return node && typeof node.closest === 'function' ? node.closest(SELECTOR) : null;
    };

    /**
     * The trigger a focused element shows: itself or its ancestor, or inside a control the text cut off
     * in it, else its one trigger
     */
    var focusTarget = function (node) {
        var el = target(node);
        if (el || !node || typeof node.matches !== 'function' || !node.matches(STOP)) {
            return el;
        }

        var inner = node.querySelectorAll(SELECTOR);
        var cutOff = Array.prototype.filter.call(inner, function (trigger) {
            return trigger.matches(OVERFLOW) && isCutOff(trigger);
        });
        if (cutOff.length === 1) {
            return cutOff[0];
        }
        return inner.length === 1 ? inner[0] : null;
    };

    var get = function (el) {
        return el ? bootstrap.Tooltip.getInstance(el) || getHoverPopover(el) : null;
    };

    // A popover is extra content on hover only with Bootstrap's hover trigger; one opened by a click handles itself
    var getHoverPopover = function (el) {
        var popover = bootstrap.Popover ? bootstrap.Popover.getInstance(el) : null;
        return popover && /\bhover\b/.test(popover._config.trigger) ? popover : null;
    };

    var create = function (el) {
        var config = {trigger: 'hover', delay: {show: 0, hide: HIDE_DELAY}};
        if (el.matches(OVERFLOW)) {
            // The text itself, its lines joined
            config.title = function () {
                return (this.innerText || this.textContent).replace(/\s+/g, ' ').trim();
            };
        } else {
            // Read on every opening, so a text Vue changed later (a count) is not the one of the first hover;
            // without `data-bs-title`, Bootstrap falls back to the `title` it read
            config.title = function () {
                return this.getAttribute('data-bs-title') || '';
            };
        }
        return bootstrap.Tooltip.getOrCreateInstance(el, config);
    };

    var isCutOff = function (el) {
        return el.scrollWidth > el.clientWidth + 1 || el.scrollHeight > el.clientHeight + 1;
    };

    // Marks the tab stop given to a text cut off, so that one of its own stays
    var TAB_STOP = 'data-tooltip-tab-stop';
    var NO_TAB_STOP = 'data-tooltip-no-tab-stop';
    // What the keyboard stops on: a tab stop, or an item of a widget reached by the arrow keys
    var STOP = ['a[href]', 'button', 'input:not([type=hidden])', 'select', 'textarea', 'summary', 'audio[controls]',
        'video[controls]', '[contenteditable]:not([contenteditable=false])', '[tabindex]']
        .map(function (control) {
            return control + ':not(:disabled):not([tabindex^="-"])';
        })
        .concat('[role=button]', '[role=link]', '[role=menuitem]', '[role=option]', '[role=tab]')
        .join(', ');

    /**
     * Whether a text cut off needs a tab stop: `null` for one with a `tabindex` of its own, left alone
     */
    var needsTabStop = function (el) {
        var ours = el.hasAttribute(TAB_STOP);
        if (el.hasAttribute('tabindex') && !ours) {
            return null;
        }
        // In or around something the keyboard stops on, its focus shows the tooltip
        var reachable = el.closest('[' + NO_TAB_STOP + ']')
            || (!ours && el.matches(STOP))
            || (el.parentElement && el.parentElement.closest(STOP))
            || el.querySelector(STOP);
        return !reachable && isCutOff(el);
    };

    var setTabStop = function (el, on) {
        if (on === null || on === el.hasAttribute(TAB_STOP)) {
            return;
        }
        if (on) {
            el.setAttribute('tabindex', '0');
            el.setAttribute(TAB_STOP, '');
            return;
        }
        if (document.activeElement === el) {
            var tooltip = get(el);
            if (tooltip) {
                tooltip.hide();
            }
        }
        el.removeAttribute('tabindex');
        el.removeAttribute(TAB_STOP);
    };

    // All read first, then all written, so the layout is computed once
    var updateTabStops = function (elements) {
        var needs = elements.map(needsTabStop);
        elements.forEach(function (el, i) {
            setTabStop(el, needs[i]);
        });
    };

    /**
     * Watches the texts cut off, those added later too: a change of their size or of their content may cut one
     * off or show it whole
     */
    var watchCutOff = function () {
        if (typeof ResizeObserver === 'undefined' || typeof MutationObserver === 'undefined') {
            return;
        }
        var resizes = new ResizeObserver(function (entries) {
            updateTabStops(entries.map(function (entry) {
                return entry.target;
            }));
        });
        var each = function (node, callback) {
            if (node.nodeType !== Node.ELEMENT_NODE) {
                return;
            }
            if (node.matches(OVERFLOW)) {
                callback(node);
            }
            node.querySelectorAll(OVERFLOW).forEach(callback);
        };
        var observe = function (el) {
            resizes.observe(el);
        };
        var unobserve = function (el) {
            resizes.unobserve(el);
        };

        each(document.body, observe);
        new MutationObserver(function (mutations) {
            var changed = new Set();
            var add = function (el) {
                changed.add(el);
            };
            mutations.forEach(function (mutation) {
                mutation.removedNodes.forEach(function (node) {
                    each(node, unobserve);
                });
                mutation.addedNodes.forEach(function (node) {
                    each(node, observe);
                });
                var node = mutation.target.nodeType === Node.ELEMENT_NODE
                    ? mutation.target
                    : mutation.target.parentElement;
                if (!node) {
                    return;
                }
                if (mutation.type === 'attributes') {
                    each(node, observe);
                    each(node, add);
                } else if (node.closest(OVERFLOW)) {
                    // Its text or content changed in place
                    changed.add(node.closest(OVERFLOW));
                }
            });
            updateTabStops(Array.from(changed).filter(function (el) {
                return el.isConnected && el.matches(OVERFLOW);
            }));
        }).observe(document.body, {
            childList: true,
            subtree: true,
            characterData: true,
            attributeFilter: ['data-tooltip', NO_TAB_STOP],
        });
    };

    /**
     * A text that is not cut off (any more, the window may have grown) shows no tooltip
     */
    var showOnlyWhenCutOff = function (e) {
        if (e.target.matches && e.target.matches(OVERFLOW) && !isCutOff(e.target)) {
            e.preventDefault();
        }
    };

    /**
     * One tooltip at a time: a tooltip that shows closes the others at once, also those still waiting out
     * their hide delay after the pointer moved on
     */
    var hideOthers = function (e) {
        if (!e.defaultPrevented) {
            hideAll(e.target, true);
        }
    };

    var isShown = function (tooltip) {
        return tooltip._isShown();
    };

    /**
     * @param {Element} [except] the trigger whose tooltip stays
     * @param {boolean} [instantly] without fading out
     * @returns {boolean} whether any tooltip was shown
     */
    var hideAll = function (except, instantly) {
        var hidden = false;
        dismissing = true;
        // Bootstrap marks any element whose tooltip is shown with aria-describedby, so tooltips
        // created by other modules outside the selector are dismissed too
        document.querySelectorAll(SELECTOR + ', [aria-describedby]').forEach(function (el) {
            var tooltip = get(el);
            if (el !== except && tooltip && isShown(tooltip)) {
                if (instantly && tooltip.tip) {
                    tooltip.tip.classList.remove('fade');
                }
                tooltip.hide();
                hidden = true;
            }
        });
        dismissing = false;
        return hidden;
    };

    /**
     * The ids of a trigger's own description, without the tooltip's
     */
    var ownDescription = function (el) {
        return (el.getAttribute('aria-describedby') || '').split(/\s+/).filter(function (id) {
            return id && !TIP_ID.test(id);
        });
    };

    /**
     * Bootstrap replaces the trigger's `aria-describedby` with the tooltip's id once the show event is through:
     * the own description (the error of a field, a hint) stays next to it, so the focus still says it
     */
    var keepOwnDescription = function (e) {
        var el = e.target;
        ownDescriptions.delete(el);
        if (e.defaultPrevented) {
            return;
        }

        var own = ownDescription(el);
        if (!own.length) {
            return;
        }

        Promise.resolve().then(function () {
            var tip = el.getAttribute('aria-describedby');
            if (tip && TIP_ID.test(tip)) {
                el.setAttribute('aria-describedby', own.concat(tip).join(' '));
            }
        });
    };

    /**
     * Bootstrap removes `aria-describedby` once the tooltip is hidden: the own description, as it is when the tooltip
     * starts to hide (a message may have come or gone meanwhile), is given back then
     */
    var rememberOwnDescription = function (e) {
        var tooltip = get(e.target);
        if (!e.defaultPrevented && tooltip && isShown(tooltip)) {
            ownDescriptions.set(e.target, ownDescription(e.target).join(' '));
        }
    };

    var restoreOwnDescription = function (e) {
        var own = ownDescriptions.get(e.target);
        ownDescriptions.delete(e.target);
        if (own) {
            e.target.setAttribute('aria-describedby', own);
        }
    };

    /**
     * Keeps a tooltip while the pointer is on it (hoverable, WCAG 1.4.13): Bootstrap hides it once the
     * pointer left its trigger. It goes when the pointer leaves it for somewhere else than the trigger.
     */
    var keepWhileHovered = function (e) {
        var trigger = e.target;
        var tooltip = get(trigger);
        var tip = tooltip && tooltip.tip;
        if (dismissing || !tip || !tip.matches(':hover')) {
            return;
        }

        e.preventDefault();
        if (!tip.dataset.hhKeep) {
            tip.dataset.hhKeep = '1';
            tip.addEventListener('mouseleave', function () {
                delete tip.dataset.hhKeep;
                if (!trigger.matches(':hover')) {
                    tooltip.hide();
                }
            }, {once: true});
        }
    };

    /**
     * Closes the tooltips when the page or a list scrolls, so none travels with its trigger out of the list.
     * The tooltip of the keyboard focus stays: Tab scrolls the focused control into view, the tooltip hides only
     * while that control is out of view (`data-popper-reference-hidden`, _tooltip.scss).
     */
    var hideOnScroll = function () {
        if (!document.querySelector('.tooltip.show')) {
            return;
        }
        hideAll(appearance.keyboardModality() ? focusTarget(document.activeElement) : null, true);
    };

    /**
     * Removes tooltip elements whose trigger left the document (replaced by ajax, or removed while
     * it was focused, which fires no focusout), as the old click handler swept every tooltip away
     */
    var removeOrphans = function () {
        document.querySelectorAll('.tooltip').forEach(function (tip) {
            if (!tip.id || !document.querySelector('[aria-describedby~="' + tip.id + '"]')) {
                tip.remove();
            }
        });
    };

    var init = function () {
        watchCutOff();

        // The first hover happened before Bootstrap could listen, so show it by hand once
        document.addEventListener('mouseover', function (e) {
            var el = target(e.target);
            if (el && !get(el)) {
                create(el).show();
            }
        });

        // Shown at once, without Bootstrap's hover delay
        document.addEventListener('focusin', function (e) {
            var el = focusTarget(e.target);
            if (el && appearance.keyboardModality()) {
                create(el).show();
            }
        });

        document.addEventListener('focusout', function (e) {
            var tooltip = get(focusTarget(e.target));
            if (tooltip) {
                tooltip.hide();
            }
        });

        document.addEventListener('hide.bs.tooltip', keepWhileHovered);
        document.addEventListener('hide.bs.popover', keepWhileHovered);
        // After the one above, which may cancel the hiding
        document.addEventListener('hide.bs.tooltip', rememberOwnDescription);
        document.addEventListener('hidden.bs.tooltip', restoreOwnDescription);
        document.addEventListener('show.bs.tooltip', showOnlyWhenCutOff);
        // After the one above, which may cancel the showing
        document.addEventListener('show.bs.tooltip', hideOthers);
        document.addEventListener('show.bs.tooltip', keepOwnDescription);

        // Capturing, so Escape dismisses any visible tooltip first (WCAG 1.4.13) and then closes nothing else
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && hideAll()) {
                e.stopPropagation();
            }
        }, true);

        // A click dismisses every tooltip, as the old ui.additions handler did, but through Bootstrap so its state stays right.
        // Capturing, so a click a component stops (`@click.stop` of a chip's remove button) dismisses it too, before
        // the component removes the trigger with its tooltip still shown
        document.addEventListener('click', function () {
            hideAll();
            removeOrphans();
        }, true);

        // Capturing, as the scroll of a list does not bubble
        document.addEventListener('scroll', hideOnScroll, {capture: true, passive: true});
    };

    module.export({
        init: init,
        hideAll: hideAll,
    });
});
