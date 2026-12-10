/**
 * This module manages UI-Additions registered by other modules. Additions can be applied to DOM elements
 * and are used to add a specific behaviour or manipulate the element itself. e.g: Richtext, Autosize input...
 *
 * An addition can be registered for a specific selector e.g: <input data-addition-richtext ... />
 * It is possible to register multiple additions for the same selector.
 */
humhub.module('ui.additions', function (module, require, $) {

    var event = require('event');
    var object = require('util.object');
    var i18n = require('i18n');

    var _additions = {};
    var _order = [];

    module.requiredI18nCategories = ['base'];

    /**
     * Selector of a selector-less addition: the elements opting into it by name.
     */
    var additionSelector = function (id) {
        return '[data-ui-addition="' + id + '"]';
    };

    /**
     * Registers an addition for a given jQuery selector. There can be registered
     * multiple additions for the same selector.
     *
     * @returns {undefined}
     * @param id
     * @param selector
     * @param handler
     * @param options
     */
    var register = function (id, selector, handler, options) {
        // Register an addition without selector data-ui-addition="additionId"
        if(object.isFunction(selector)) {
            options = handler;
            handler = selector;
            selector = null;
        }

        var hasSelector = selector != null && object.isDefined(selector);

        options = options || {};

        if (!_additions[id] || options.overwrite) {
            _additions[id] = {
                // An addition registered without a selector is dispatched per element through
                // the generic [data-ui-addition] addition and is deliberately kept out of
                // _order, but it still needs its own selector so it can be applied by id -
                // as apply()/applyTo() and the documentation promise.
                'selector': hasSelector ? selector : additionSelector(id),
                'handler': handler
            };

            if(hasSelector && options.after && _additions[options.after]) {
                _order.splice(_order.indexOf(options.after) + 1, 0, id);
            } else if(hasSelector && options.before &&  _additions[options.before]) {
                _order.splice(_order.indexOf(options.before), 0, id);
            } else if(hasSelector) {
                _order.push(id);
            }

            // Make sure additions registrated after humhub:ready also affect element
            if (humhub.initialized) {
                if(hasSelector) {
                    apply($('body'), id);
                } else {
                    apply($('body'), 'addition', additionSelector(id));
                }

            }
        } else if (options.extend) {
            options.selector = selector;
            module.extend(id, handler, options);
        }
    };

    /**
     * Applies all matched additions to the given element and its children
     * @param {type} element
     * @param options
     * @returns {undefined}
     */
    var applyTo = function (element, options) {
        options = options || {};

        var $element = (element instanceof $) ? element : $(element);

        $.each(_order, function (index, id) {
            // Only apply certain filter if filter option is set
            if ((options.filter && options.filter.indexOf(id) < 0) || (options.include && options.include.indexOf(id) < 0)) {
                return;
            }

            if (options.exclude && options.exclude.indexOf(id) >= 0) {
                return;
            }

            try {
                module.apply($element, id);
            } catch (e) {
                module.log.error('Error while applying addition ' + id, e);
            }
        });
    };

    /**
     * Applies a given addition to all matches of the given $element.
     * @param {type} $element
     * @param {type} selector
     * @param {type} addition
     * @returns {undefined}
     */
    var apply = function ($element, id, selector) {
        var addition = _additions[id];

        if (!addition) {
            return;
        }

        selector = object.isDefined(selector) ? selector : addition.selector;

        var $match = $element.find(selector).addBack(selector);

        // only apply addition if we actually find a match
        if (!$match.length) {
            return;
        }

        addition.handler.apply($match, [$match, $element]);
    };

    var applyAddition = function($element, id) {
        var addition = _additions[id];

        if (!addition) {
            return;
        }

        addition.handler.apply($element, [$element, $element]);
    };

    var init = function () {
        event.on('humhub:ready', function (evt) {
            module.applyTo($('body'));
        });

        // Unlike other browsers (and unlike a real tap, which it scrolls
        // itself), iOS opens the keyboard on a programmatic focus without
        // scrolling the field into view until the first keystroke. Once the
        // keyboard has settled, scroll a just-focused field into view if it
        // ended up hidden behind it. Network-wide, browser and in-app webview.
        if (window.visualViewport && $('body').is('[class*=device-ios]')) {
            document.addEventListener('focusin', function (e) {
                var el = e.target;
                if (!el.matches || !el.matches('input, textarea, [contenteditable="true"], [contenteditable=""]')) {
                    return;
                }
                setTimeout(function () {
                    var vv = window.visualViewport;
                    var rect = el.getBoundingClientRect();
                    if (document.activeElement === el && (rect.top < vv.offsetTop || rect.bottom > vv.offsetTop + vv.height)) {
                        el.scrollIntoView({block: 'center', behavior: 'smooth'});
                    }
                }, 400); // Wait for the keyboard opening animation to finish
            });
        }

        require('action').registerHandler('copyToClipboard', function (evt) {
            clipboard.writeText(evt.$target.text()).then(function () {
                require('ui.status').success(i18n.t('base', 'Text has been copied to clipboard'));
            }).catch(function (err) {
                require('ui.status').error(i18n.t('base', 'Text could not be copied to clipboard'), true);
            });
        });

        // Workaround: Bootstrap bug with dropdowns in responsive tables
        // See: https://github.com/twbs/bootstrap/issues/11037
        $(document).on('shown.bs.dropdown', '.table-responsive', function (e) {
            var t = $(this);
            t.css('overflow', 'visible');
            if (t[0].scrollWidth <= t.innerWidth()) {
                t.css('overflow', 'visible');
            }
        });


        // workaround for jp-player since it sets display to inline which results in a broken view...
        $(document).on('click.humhub-jp-play', '.jp-play', function () {
            $(this).closest('.jp-controls').find('.jp-pause').css('display', 'block');
        });

        module.register('addition', '[data-ui-addition]', function($match) {
            $match.each(function(i, e) {
                var $this = $(this);
                applyAddition($(this), $this.data('uiAddition'));
            });
        });

        // Autosize textareas
        module.register('autosize', '.autosize', function ($match) {
            $match.autosize();
        });

        module.register('timeago', function($match) {
            $match.timeago();
        });

        // Select2 freezes the scrollable parents of the field while its dropdown is open, which made
        // options below the fold unreachable. Let them scroll and move the dropdown along instead, on
        // phones also move the field up until the dropdown fits below it.
        // Must run before the first Select2 is initialised, which copies these prototype methods.
        var allowScrollingWithOpenDropdown = function () {
            var AttachBody = $.fn.select2.amd.require('select2/dropdown/attachBody');
            var mousePressed = false;
            var pendingUpdates = new Map();

            var afterMousePress = function () {
                mousePressed = false;
                var updates = Array.from(pendingUpdates.values());
                pendingUpdates.clear();
                if (updates.length) {
                    // Let the release finish before moving options under the pointer.
                    setTimeout(function () {
                        updates.forEach(function (update) {
                            update();
                        });
                    }, 0);
                }
            };

            window.addEventListener('pointerdown', function (evt) {
                if (evt.pointerType === 'mouse' && evt.button === 0) {
                    mousePressed = true;
                }
            }, true);
            var finishMousePress = function (evt) {
                if (evt.pointerType === 'mouse') {
                    afterMousePress();
                }
            };
            window.addEventListener('pointerup', finishMousePress, true);
            window.addEventListener('pointercancel', finishMousePress, true);
            window.addEventListener('blur', afterMousePress);

            // Scrolling does not move a field in a fixed container, only the page behind it
            var isInFixedContainer = function (adapter) {
                return adapter.$container.parentsUntil(adapter.$container.closest('.modal')[0] || document.documentElement)
                    .filter(function () {
                        return $(this).css('position') === 'fixed';
                    }).length > 0;
            };

            // In a modal render the dropdown inside of it, so it scrolls natively along with the field.
            // Moving it by script on each scroll event lags behind, especially on iOS.
            var showDropdown = AttachBody.prototype._showDropdown;
            AttachBody.prototype._showDropdown = function () {
                var $modalContent = this.$element.closest('.modal-content');
                if ($modalContent.length && $modalContent.css('overflow') !== 'hidden' && !this.options.get('dropdownParent')) {
                    this.$dropdownParent = $modalContent;
                }
                var $modal = this.$dropdownParent.closest('.modal');
                this.$dropdownContainer.off('keydown.humhub-select2');
                if ($modal.length) {
                    // Reattaching the dropdown must not restore a previous scroll position during a tap.
                    $modal.css('overflow-anchor', 'none');
                    this.$dropdownContainer.on('keydown.humhub-select2', function (evt) {
                        if (evt.key === 'Escape') {
                            evt.stopPropagation();
                        }
                    });
                }
                showDropdown.apply(this, arguments);
            };

            var makeRoomBelow = function (adapter) {
                var viewport = window.visualViewport; // excludes the on-screen keyboard
                var fieldTop = adapter.$container[0].getBoundingClientRect().top;
                var viewportBottom = viewport ? viewport.offsetTop + viewport.height : window.innerHeight;
                var overflow = adapter.$dropdown[0].getBoundingClientRect().bottom - viewportBottom;
                var distance = Math.ceil(Math.min(overflow, fieldTop));

                if (distance <= 0 || !adapter.$dropdown.hasClass('select2-dropdown--below')
                    || !window.matchMedia('(max-width: 767.98px)').matches) {
                    return;
                }

                var $modal = adapter.$container.closest('.modal');
                if (isInFixedContainer(adapter)) {
                    return;
                }

                var scroller = $modal[0] || document.scrollingElement;
                // Temporary space, otherwise e.g. the last field of a form cannot be scrolled up. It has
                // to fill the empty area below content which is shorter than the screen too.
                adapter.$spacer = adapter.$spacer || $('<div>').appendTo($modal[0] || document.body);
                var height = distance + scroller.clientHeight - adapter.$spacer[0].getBoundingClientRect().top;
                adapter.$spacer.height(Math.max(adapter.$spacer.height(), height));
                // Focusing the search field can interrupt the theme's smooth page scroll.
                scroller.scrollTo({top: scroller.scrollTop + distance, behavior: 'instant'});
            };

            AttachBody.prototype._attachPositioningHandler = function (decorated, container) {
                var adapter = this;
                var namespace = '.select2.' + container.id;
                var search = this.$search && this.$search[0];
                var restoreSearchFocus;
                if (mousePressed && search) {
                    // Select2 focuses its search input when opening and again in a timeout.
                    var focus = search.focus;
                    search.focus = function () {
                        focus.call(search, {preventScroll: true});
                    };
                    restoreSearchFocus = function () {
                        search.focus = focus;
                        restoreSearchFocus = null;
                    };
                    this.restoreSearchFocus = restoreSearchFocus;
                }
                var reposition = function () {
                    adapter._positionDropdown();
                    adapter._resizeDropdown();
                };
                var update = function () {
                    if (adapter.updateDropdown !== update) {
                        return;
                    }
                    if (mousePressed) {
                        pendingUpdates.set(adapter, update);
                        return;
                    }
                    makeRoomBelow(adapter);
                    if (restoreSearchFocus) {
                        restoreSearchFocus();
                        adapter.restoreSearchFocus = null;
                        if (document.activeElement === search) {
                            search.scrollIntoView({block: 'nearest', inline: 'nearest'});
                        }
                    }
                    reposition();
                };
                this.updateDropdown = update;
                if (restoreSearchFocus) {
                    pendingUpdates.set(adapter, update);
                }

                // Opening or scrolling the dropdown under a resting pointer must not highlight an option.
                var dropdown = this.$dropdown[0];
                var ignoreHover = function (evt) {
                    evt.stopPropagation();
                };
                var allowHoverOnMouseMove = function (evt) {
                    if (!evt.movementX && !evt.movementY) {
                        return;
                    }
                    adapter.endIgnoreHover();

                    // The first real movement may stay within the option already under the pointer.
                    if (dropdown.contains(evt.target)) {
                        $(evt.target).closest('.select2-results__option[aria-selected]').trigger('mouseenter');
                    }
                };
                this.endIgnoreHover = function () {
                    dropdown.removeEventListener('mouseover', ignoreHover, true);
                    document.removeEventListener('mousemove', allowHoverOnMouseMove, true);
                    adapter.endIgnoreHover = null;
                };
                dropdown.addEventListener('mouseover', ignoreHover, true);
                document.addEventListener('mousemove', allowHoverOnMouseMove, true);

                // Only needed if the field scrolls independently of the element containing the dropdown
                this.$container.parentsUntil(this.$dropdownParent).on('scroll' + namespace, reposition);
                $(window).on('resize' + namespace + ' orientationchange' + namespace, reposition);
                if (isInFixedContainer(this)) {
                    $(window).on('scroll' + namespace, reposition);
                }
                // On-screen keyboard, which opens after the search field got the focus. Smaller changes,
                // like a reappearing address bar, must not undo the scrolling of the user.
                var viewport = window.visualViewport;
                if (viewport) {
                    var viewportHeight = viewport.height;
                    $(viewport).on('resize' + namespace, function () {
                        var isKeyboard = viewportHeight - viewport.height > 100;
                        if (isKeyboard || viewport.height > viewportHeight) {
                            viewportHeight = viewport.height;
                        }
                        (isKeyboard ? update : reposition)();
                    });
                }
                // Opening and results loaded later on
                if (window.ResizeObserver) {
                    this.dropdownObserver = new ResizeObserver(update);
                    this.dropdownObserver.observe(this.$dropdown[0]);
                } else {
                    update();
                }
            };

            AttachBody.prototype._detachPositioningHandler = function (decorated, container) {
                this.$container.parents().add(window).add(window.visualViewport).off('.select2.' + container.id);
                pendingUpdates.delete(this);
                this.updateDropdown = null;
                if (this.endIgnoreHover) {
                    this.endIgnoreHover();
                }
                if (this.restoreSearchFocus) {
                    this.restoreSearchFocus();
                    this.restoreSearchFocus = null;
                }
                if (this.dropdownObserver) {
                    this.dropdownObserver.disconnect();
                    this.dropdownObserver = null;
                }

                if (this.$spacer) {
                    // Delayed, otherwise the layout may shift under the tap which closed the dropdown
                    setTimeout(this.$spacer.remove.bind(this.$spacer), 300);
                    this.$spacer = null;
                }
            };

            var destroyDropdown = AttachBody.prototype.destroy;
            AttachBody.prototype.destroy = function () {
                if (this.endIgnoreHover) {
                    this.endIgnoreHover();
                }
                destroyDropdown.apply(this, arguments);
            };
        };

        allowScrollingWithOpenDropdown();

        // Forces the Select2 dropdown to always open below the field, regardless of
        // available viewport space (Select2's default auto up/down detection is disabled).
        //
        // Mirrors the exact decorator chain Select2's own Defaults.prototype.apply builds
        // (select2/defaults, dropdownAdapter block) - Dropdown [+ Search when single-select]
        // -> CloseOnSelect (HumHub doesn't override closeOnSelect, default true) -> AttachBody -
        // just swapping in a variant of AttachBody whose _positionDropdown() hardcodes the
        // "below" direction instead of computing it from available viewport space. All other
        // positioning math (offsets, parent offset, left/top) is kept identical to Select2's
        // original implementation so width/scroll/attach-to-body behaviour is unaffected.
        var forceDropdownBelowAdapter = function ($element) {
            var Utils = $.fn.select2.amd.require('select2/utils');
            var Dropdown = $.fn.select2.amd.require('select2/dropdown');
            var DropdownSearch = $.fn.select2.amd.require('select2/dropdown/search');
            var CloseOnSelect = $.fn.select2.amd.require('select2/dropdown/closeOnSelect');
            var AttachBody = $.fn.select2.amd.require('select2/dropdown/attachBody');

            // AttachBody is a decorator mixin (expects a "decorated" super-constructor as its
            // first argument), not a standalone class - it must be wired in via Utils.Decorate
            // together with the base Dropdown/DropdownSearch/CloseOnSelect adapters, otherwise
            // Select2 throws synchronously on init and .select2() never completes for the batch.
            function CustomAttachBody(decorated, $el, options) {
                AttachBody.call(this, decorated, $el, options);
            }

            Utils.Extend(CustomAttachBody, AttachBody);

            CustomAttachBody.prototype._positionDropdown = function () {
                var offset = this.$container.offset();
                offset.bottom = offset.top + this.$container.outerHeight(false);

                var container = { height: this.$container.outerHeight(false) };
                container.top = offset.top;
                container.bottom = offset.top + container.height;

                var css = {
                    left: offset.left,
                    top: container.bottom
                };

                var $offsetParent = this.$dropdownParent;
                if ($offsetParent.css('position') === 'static') {
                    $offsetParent = $offsetParent.offsetParent();
                }

                var parentOffset = { top: 0, left: 0 };
                if ($.contains(document.body, $offsetParent[0]) || $offsetParent[0].isConnected) {
                    parentOffset = $offsetParent.offset();
                }

                css.top -= parentOffset.top;
                css.left -= parentOffset.left;

                this.$dropdown
                    .removeClass('select2-dropdown--above select2-dropdown--below')
                    .addClass('select2-dropdown--below');
                this.$container
                    .removeClass('select2-container--above select2-container--below')
                    .addClass('select2-container--below');

                this.$dropdownContainer.css(css);
            };

            var multiple = $element.prop('multiple');
            var Adapter = multiple ? Dropdown : Utils.Decorate(Dropdown, DropdownSearch);

            // minimumResultsForSearch isn't overridden by HumHub here (defaults to 0), so
            // Select2 itself would skip the MinimumResultsForSearch decorator too - omitted.
            Adapter = Utils.Decorate(Adapter, CloseOnSelect);
            Adapter = Utils.Decorate(Adapter, CustomAttachBody);

            return Adapter;
        };

        module.register('select2', '[data-ui-select2]', function ($match) {
            const templateItem = function (item) {
                const element = $(item.element);
                return element.data('color')
                    ? $('<span><span class="picker-color" style="background:' + element.data('color') + '"></span> ' + item.text + '</span>')
                    : item.text;
            };

            $match.each(function () {
                $(this).select2({
                    theme: 'humhub',
                    tags: typeof $(this).data('ui-select2-allow-new') !== 'undefined',
                    insertTag: function (data, tag) {
                        if (typeof $(this).data('ui-select2-new-sign') !== 'undefined') {
                            tag.text += ' ' + $(this).data('ui-select2-new-sign');
                        }
                        data.unshift(tag);
                    },
                    templateResult: templateItem,
                    templateSelection: templateItem,
                    dropdownAutoWidth: true,
                    scrollAfterSelect: true,
                    dropdownAdapter: forceDropdownBelowAdapter($(this)),
                });
            });
        });

        module.register('highlightCode', 'pre code', function($match) {
            $match.each(function (i, e) {
                if(window.hljs) {
                    hljs.highlightBlock(e);
                }
            });
        });

        // Show tooltips on elements
        // Init on mouseover to make it working for new dynamically adding elements
        document.addEventListener('mouseover', (e) => {
            const el = e.target.closest('[data-bs-toggle=tooltip], .tt');
            if (el && !bootstrap.Tooltip.getInstance(el)) {
                (new bootstrap.Tooltip(el)).show();
            }
        });

        $(document).on('click.humhub-ui-additions', function () {
            $('.tooltip').remove();
            $('.popover:not(.tour,.prevClose)').remove();
        });

        // Show popovers on elements
        module.register('popover', '.po', function ($match) {
            $match.popover({html: true});
        });

        // Deprecated!
        module.register('', 'a[data-loader="modal"], button[data-loader="modal"]', function ($match) {
            $match.loader();
        });
    };

    var extend = function (id, handler, options) {
        options = options || {};

        if (_additions[id]) {
            var addition = _additions[id];
            if (options.prepend) {
                addition.handler = object.chain(addition.handler, handler, addition.handler);
            } else {
                addition.handler = object.chain(addition.handler, addition.handler, handler);
            }

            if (options.selector && options.selector !== addition.selector) {
                addition.selector += ',' + options.selector;
            }

            if (options.applyOnInit) {
                module.apply($('body'), id);
            }

        } else if (options.selector) {
            options.extend = false; // Make sure we don't get caught in a loop somehow.
            module.register(id, options.selector, handler, options);
        }
    };

    /**
     * Cleanup some nodes required to prevent memoryleaks in pjax mode.
     * @returns {undefined}
     */
    var unload = function () {
        // Tooltip issue
        // http://stackoverflow.com/questions/24841028/jquery-tooltip-add-div-role-log-in-my-page
        // https://bugs.jqueryui.com/ticket/10689
        $(".ui-helper-hidden-accessible").remove();

        // Jquery date picker div is not removed...
        $('#ui-datepicker-div').remove();

        $('.popover').remove();
        $('.tooltip').remove();
    };

    var switchButtons = function (outButton, inButton, cfg) {
        cfg = cfg || {};
        var animation = cfg.animation || 'bounceIn';
        var $out = (outButton instanceof $) ? outButton : $(outButton);
        var $in = (inButton instanceof $) ? inButton : $(inButton);

        $out.addClass('d-none');
        if (cfg.remove) {
            $out.remove();
        }

        $in.addClass('animated ' + animation).removeClass('d-none');
    };

    var highlight = function (node) {
        var $node = (node instanceof $) ? node : $(node);
        $node.addClass('highlight');
        $node.delay(200).animate({backgroundColor: 'transparent'}, 1000, function () {
            $node.removeClass('highlight');
            $node.css('backgroundColor', '');
        });
    };

    var highlightWords = function (node, words, minWordLength) {
        var $node = node instanceof $ ? node : $(node);
        if (!$node.length || typeof($node.highlight) !== 'function') {
            return;
        }

        if (typeof words === 'string' && words !== '') {
            words = words.match(/[^\s]+\/[^\s]+|"[^"]+"|[\p{L}\d]+(?:['’`]\p{L}+)?/gu);
            if (Array.isArray(words)) {
                words = words.map(item => item.replace(/"/g, ''));
                words = [...new Set(words)].sort((a, b) => b.length - a.length);
            }
        }
        if (!Array.isArray(words)) {
            return;
        }

        if (typeof minWordLength !== 'number') {
            minWordLength = 3;
        }

        words.forEach(function (word) {
            if (word.length < minWordLength) {
                return;
            }
            $node.highlight(word);
            word.indexOf("'") > -1 && $node.highlight(word.replace("'", '’'));
            word.indexOf("’") > -1 && $node.highlight(word.replace('’', "'"));
        });
    };

    var observe = function (node, options) {
        if (object.isBoolean(options)) {
            options = {applyOnInit: options};
        } else if (!options) {
            options = {};
        }

        var $node = $(node);
        node = $node[0];
        var observer = new MutationObserver(function (mutations) {
            mutations.forEach(function (mutation) {
                var $nodes = $(mutation.addedNodes).filter(function () {
                    return this.nodeType === 1 && !$(this).closest('.humhub-ui-richtext').length; // filter out text nodes and ignore richtext changes
                });

                $nodes.each(function () {
                    var $this = $(this);
                    module.applyTo($this);
                })
            });
        });

        observer.observe(node, {childList: true, subtree: true});

        if (options.applyOnInit) {
            module.applyTo(node, options);
        }

        return node;
    };

    module.export({
        init: init,
        sortOrder: 100,
        observe: observe,
        unload: unload,
        applyTo: applyTo,
        apply: apply,
        extend: extend,
        register: register,
        switchButtons: switchButtons,
        highlight: highlight,
        highlightWords: highlightWords,
    });
});

/**
 * Context Menu
 */
(function ($, window) {
    $.fn.contextMenu = function (settings) {
        return this.each(function () {

            // Open context menu
            $(this).on("contextmenu",
                    function (e, togglerEvent) {
                        // return native menu if pressing control
                        if (e.ctrlKey) {
                            return;
                        }

                        // Make sure all menus are hidden
                        $('.contextMenu').hide();

                        var menuSelector = settings.getMenuSelector.call(this, $(e.target));

                        var oParent = $(menuSelector).parent().offsetParent().offset();
                        var posTop = (togglerEvent && togglerEvent.clientY ? togglerEvent.clientY : e.clientY) - oParent.top;
                        var posLeft = (togglerEvent && togglerEvent.clientX ? togglerEvent.clientX : e.clientX) - oParent.left;

                        // open menu
                        var $menu = $(menuSelector).data("invokedOn", $(e.target)).show().css({
                            position: "absolute",
                            left: getMenuPosition(posLeft, 'width', 'scrollLeft'),
                            top: getMenuPosition(posTop, 'height', 'scrollTop')
                        }).off('click').on('click', 'a', function (e) {
                            $menu.hide();

                            var $invokedOn = $menu.data("invokedOn");
                            var $selectedMenu = $(e.target);

                            settings.menuSelected.call(this, $invokedOn, $selectedMenu, e);
                        });

                        var menuShift = $menu.offset().left + $menu.outerWidth() - $(window).width();
                        if (menuShift > 0) {
                            $menu.css('left', $menu.position().left - menuShift - 5);
                        }

                        return false;
                    });

            $(document).on('click', '[data-contextmenu-toggler]', function (e) {
                $(this).closest($(this).data('contextmenu-toggler')).triggerHandler('contextmenu', e);
            });

            // make sure menu closes on any click
            $(document).click(function (e) {
                if (!$(e.target).closest('[data-contextmenu-toggler]').length) {
                    $('.contextMenu').hide();
                }
            });
        });

        function getMenuPosition(mouse, direction, scrollDir) {
            var win = $(window)[direction]();
            var scroll = $(window)[scrollDir]();
            var menu = $(settings.menuSelector)[direction]();
            var position = mouse + scroll;

            // opening menu would pass the side of the page
            if (mouse + menu > win && menu < mouse)
                position -= menu;

            return position;
        }

    };
})(jQuery, window);
