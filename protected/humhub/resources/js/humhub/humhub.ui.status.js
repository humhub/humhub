humhub.module('ui.status', function (module, require, $) {

    /** @module ui/status **/

    var event = require('event');
    var log = require('log');
    var util = require('util');
    var object = util.object;
    var client = require('client');

    /**
     * The status bar is a Vue island (StatusBar.vue, mounted by humhub\widgets\StatusBar). This module stays the entry
     * point of its callers - success/info/warn/error, and the inline `humhub.modules.ui.status.<type>(...)` snippet
     * View::endBody() registers for a flash message - and keeps the messages until the island takes them: the snippet
     * runs while the page is parsed, before the Vue runtime (an ES module) runs.
     *
     * It also flattens the `details` argument: its legacy shapes (a `client.Response`, an `{error: Error}` envelope)
     * reach the island as a plain string.
     */

    /**
     * `stack` already starts with the error's own `toString()` in every engine
     * HumHub supports, so the legacy concatenation of both repeated the message
     * line - only prepend it where an engine leaves it out.
     */
    var formatError = function (error) {
        var text = error.toString();

        if (!error.stack) {
            return text;
        }

        return error.stack.indexOf(text) === 0 ? error.stack : text + '\n' + error.stack;
    };

    /**
     * Turns the `details` argument of warn()/error() into the string the island
     * renders in its trace block. Same cases as the former private
     * getErrorMessage(), minus the HTML escaping: the island renders the result
     * as text, not as markup.
     */
    var normalizeDetails = function (details) {
        if (!details) {
            return undefined;
        }

        try {
            if (object.isString(details)) {
                return details;
            }

            if (details instanceof Error) {
                return formatError(details);
            }

            // `client.Response` is guarded rather than assumed: this module must never
            // turn a status message into an exception just because the client module
            // was not (fully) registered yet.
            if (client.Response && details instanceof client.Response) {
                details = details.getLog();
            } else if (details.error instanceof Error) {
                details = $.extend({}, details, {
                    error: details.error.message,
                    stack: details.error.stack,
                });
            }

            return JSON.stringify(details, null, 4);
        } catch (e) {
            log.error(e);
            return undefined;
        }
    };

    /**
     * Legacy message argument handling: callers historically passed a string the
     * jQuery bar injected with `.html()`, so some of them (module inline scripts,
     * and this core's own View::endBody() before it switched to a JSON payload)
     * hand over HTML-encoded text. The island renders text, so the entities
     * `Html::encode()`/`htmlspecialchars(ENT_QUOTES)` produces are decoded here
     * (`util.string.decodeEntities()`): in a single pass (so `&amp;lt;` decodes to
     * `&lt;`, not `<`), and without interpreting markup. Tags a caller passes
     * literally therefore show up as text now - see docs/develop/module-migrate.md.
     */
    var decodeEntities = function (message) {
        return util.string.decodeEntities(message);
    };

    // The messages the status bar did not take yet, and its handler
    var queue = [];
    var handler = null;

    /**
     * Shows a message: hands it to the status bar, or keeps it until there is one.
     *
     * @param {string} level success, info, warn or error
     * @param {string} message text, not HTML
     * @param {string|undefined} details
     * @param {number|undefined} closeAfter
     */
    var show = function (level, message, details, closeAfter) {
        var entry = {level: level, message: message, details: details, closeAfter: closeAfter};

        if (handler) {
            handler(entry);
        } else {
            queue.push(entry);
        }
    };

    /**
     * Sets the handler that shows the messages (the status bar), or `null`. The messages kept so far go to it.
     *
     * @param {function|null} newHandler
     */
    var setHandler = function (newHandler) {
        handler = newHandler || null;

        if (handler && queue.length) {
            // Swapped out first: a handler that itself reports a message must not change the array being iterated
            var queued = queue;
            queue = [];
            queued.forEach(function (entry) {
                handler(entry);
            });
        }
    };

    var send = function (level, message, details, closeAfter) {
        show(level, decodeEntities(message), normalizeDetails(details), closeAfter);
    };

    // An announcement: said after this delay, so that the same text twice is a change, and cleared later,
    // so that it is not found at the end of the page
    var ANNOUNCE_DELAY = 100;
    var ANNOUNCE_CLEAR_AFTER = 10000;
    var announcer = null;
    var announceTimer = null;

    /**
     * The live region of announce(): there before the first announcement, so that only its text changes
     */
    var getAnnouncer = function () {
        if (!announcer || !document.body.contains(announcer)) {
            announcer = document.createElement('div');
            announcer.id = 'status-announcer';
            announcer.className = 'visually-hidden';
            announcer.setAttribute('role', 'status');
            announcer.setAttribute('aria-atomic', 'true');
            document.body.appendChild(announcer);
        }

        return announcer;
    };

    /**
     * Says a message to screen readers without showing it (WCAG 4.1.3). For the result of an action that
     * the page already shows where the focus is not: a new comment in the list, the count of a like, the
     * visibility of a content. Use success() etc. instead for a message everybody should see.
     *
     * @param {string} message
     */
    var announce = function (message) {
        var region = getAnnouncer();

        clearTimeout(announceTimer);
        region.textContent = '';
        announceTimer = setTimeout(function () {
            region.textContent = decodeEntities(message);
            announceTimer = setTimeout(function () {
                region.textContent = '';
            }, ANNOUNCE_CLEAR_AFTER);
        }, ANNOUNCE_DELAY);
    };

    var init = function ($pjax) {
        if ($pjax) {
            return;
        }

        getAnnouncer();

        event.on('humhub:modules:log:setStatus', function (evt, msg, details, level) {
            switch (level) {
                case log.TRACE_ERROR:
                case log.TRACE_FATAL:
                    send('error', msg, details);
                    break;
                case log.TRACE_WARN:
                    send('warn', msg, details);
                    break;
                case log.TRACE_SUCCESS:
                    send('success', msg);
                    break;
                default:
                    send('info', msg);
                    break;
            }
        });
    };

    module.export({
        init: init,
        sortOrder: 100,
        success: function (msg, closeAfter) {
            send('success', msg, undefined, closeAfter);
        },
        info: function (msg, closeAfter) {
            send('info', msg, undefined, closeAfter);
        },
        warn: function (msg, error, closeAfter) {
            send('warn', msg, error, closeAfter);
        },
        error: function (msg, error, closeAfter) {
            send('error', msg, error, closeAfter);
        },
        announce: announce,
        show: show,
        setHandler: setHandler,
    });
});
