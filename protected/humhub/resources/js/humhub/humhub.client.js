/**
 * Manages the client/server communication. Handles humhub json api responses and
 * pjax requests.
 */
humhub.module('client', function (module, require, $) {
    var object = require('util').object;
    var event = require('event');
    var action = require('action');
    var additions = require('ui.additions');
    var view = require('ui.view');
    var i18n = require('i18n');

    var HEADER_VIEW_CONTEXT = 'HUMHUB-VIEW-CONTEXT';

    module.requiredI18nCategories = ['base'];

    /**
     * Response Wrapper Object for easily accessing common data
     */
    var Response = function (xhr, url, textStatus, dataType) {
        this.url = url;
        this.status = xhr.status;
        this.response = xhr.responseJSON || xhr.responseText;
        //Textstatus = "timeout", "error", "abort", "parsererror", "application"
        this.textStatus = textStatus;
        this.xhr = xhr;

        if (!dataType) {
            var responseType = this.header('content-type');
            if (responseType && responseType.indexOf('json') > -1) {
                dataType = 'json';
            } else if (responseType && responseType.indexOf('html') > -1) {
                dataType = 'html';
            } else if (!this.isAbort() && !this.isError()) {
                console.error('Unable to determine dataType from response, this may cause problems.');
            }
        }

        this.dataType = dataType;

        // If we expect json and received json we merge the json result with our response object.
        if (this.dataType === 'json') {
            $.extend(this, this.response);
        } else if (this.dataType === 'html') {
            this[dataType] = this.response;
        }
    };

    Response.prototype.isAbort = function () {
        return this.textStatus === "abort";
    };

    Response.prototype.isError = function () {
        return this.textStatus === "error";
    };

    Response.prototype.header = function (key) {
        return this.xhr.getResponseHeader(key);
    };

    Response.prototype.setSuccess = function (data) {
        this.data = data;
        return this;
    };

    Response.prototype.setError = function (errorThrown) {
        try {
            this.error = JSON.parse(this.response);
        } catch (e) {/* Nothing todo... */
        }

        this.error = this.error || {};
        this.errorThrown = errorThrown;
        this.validationError = (this.status === 400);
        return this;
    };

    Response.prototype.isError = function () {
        return this.status >= 400;
    };

    Response.prototype.getLog = function () {
        var result = $.extend({}, this);

        if (this.response && object.isString(this.response)) {
            result.response = this.response.substr(0, 500)
            result.response += (this.response.length > 500) ? '...' : '';
        }

        if (this.html && object.isString(this.html)) {
            result.html = this.html.substr(0, 500)
            result.html += (this.html.length > 500) ? '...' : '';
        }

        return result;
    };

    var reload = function (preventPjax) {
        if (!preventPjax && module.pjax.config.active) {
            module.pjax.reload();
        } else {
            location.reload(true);
        }
    };

    var submit = function ($form, cfg, originalEvent) {
        if ($form instanceof $.Event && $form.$form && $form.length) {
            originalEvent = $form;
            $form = $form.$form;
        } else if ($form instanceof $.Event && $form.$trigger) {
            originalEvent = $form;
            $form = $form.$trigger.closest('form');
        } else if (cfg instanceof $.Event) {
            originalEvent = cfg;
            cfg = {};
        } else if ($form.url) {
            // Create a post form
            $form = $('<form>', {
                action: $form.url,
                method: 'post'
            });
            $form.appendTo('body');
        }

        cfg = cfg || {};
        $form = object.isString($form) ? $($form) : $form;

        if (!$form || !$form.length) {
            return Promise.reject('Could not determine form for submit action.');
        }

        cfg.type = $form.attr('method') || 'post';
        cfg.data = new FormData($form[0]);
        cfg.processData = false;
        cfg.contentType = false;

        var url = cfg.url;
        if (!url && (originalEvent && originalEvent.url)) {
            url = originalEvent.url;
        } else if (!url && $form) {
            url = $form.attr('action');
        }

        return ajax(url, cfg, originalEvent);
    };

    var actionPost = function (evt) {
        post(evt).catch(function (e) {
            module.log.error(e, true);
        });
    };

    var post = function (url, cfg, originalEvent) {
        if (url instanceof $.Event) {
            originalEvent = url;
            url = originalEvent.url || cfg.url;
        } else if (cfg instanceof $.Event) {
            originalEvent = cfg;
            cfg = {};
        } else if (!object.isString(url)) {
            cfg = url;
            url = cfg.url;
        }

        cfg = cfg || {};
        cfg.type = cfg.method = 'POST';
        return ajax(url, cfg, originalEvent);
    };

    var html = function (url, cfg, originalEvent) {
        if (url instanceof $.Event) {
            originalEvent = url;
            url = originalEvent.url || cfg.url;
        } else if (cfg instanceof $.Event) {
            originalEvent = cfg;
            cfg = {};
        } else if (!object.isString(url)) {
            cfg = url;
            url = cfg.url;
        }

        cfg = cfg || {};
        cfg.type = cfg.method = 'GET';
        cfg.dataType = 'html';
        return get(url, cfg, originalEvent);
    };

    var get = function (url, cfg, originalEvent) {
        if (url instanceof $.Event) {
            originalEvent = url;
            url = originalEvent.url || cfg.url;
        } else if (cfg instanceof $.Event) {
            originalEvent = cfg;
            cfg = {};
        } else if (url && !object.isString(url)) {
            cfg = url;
            url = cfg.url;
        }

        cfg = cfg || {};
        cfg.type = cfg.method = 'GET';
        return ajax(url, cfg, originalEvent);
    };

    var json = function (url, cfg, originalEvent) {
        return new Promise(function (resolve, reject) {
            get(url, cfg, originalEvent).then(function (response) {
                resolve(response.data);
            }).catch(reject)
        });
    };

    var ajax = function (url, cfg, originalEvent) {
        // support for ajax(url, event) and ajax(path, successhandler);
        if (cfg instanceof $.Event) {
            originalEvent = cfg;
            cfg = {};
        } else if (object.isFunction(cfg)) {
            cfg = {'success': cfg};
        }

        // The caller's request, before this function adds its handlers: repeated after a sudo confirmation
        var callerCfg = $.extend({}, cfg);

        var viewContext = cfg.viewContext || view.getViewContext();

        if (viewContext) {
            if (!cfg['headers']) {
                cfg['headers'] = {};
            }
            cfg['headers'][HEADER_VIEW_CONTEXT] = viewContext
        }

        var requestXhr = null;

        var promise = new Promise(function (resolve, reject) {
            cfg = cfg || {};

            // allows data-action-data-type="json" on $trigger
            if (originalEvent && object.isFunction(originalEvent.data)) {
                cfg.dataType = originalEvent.data('data-type', cfg.dataType);
            }

            var errorHandler = cfg.error;
            var error = function (xhr, textStatus, errorThrown) {
                var response = new Response(xhr, url, textStatus, cfg.dataType).setError(errorThrown);
                if (response.status == 302) {
                    _redirect(xhr);
                    resolve(response);
                    return;
                }

                // The action asks for the sudo mode (docs/develop/concept-sudo-mode.md): the dialog, then the same request again
                var sudoUrl = (response.status == 401 && sudoHandler) ? xhr.getResponseHeader('X-Sudo-Required') : null;
                if (sudoUrl) {
                    sudoHandler(sudoUrl).then(function () {
                        return ajax(url, callerCfg, originalEvent);
                    }, function () {
                        if (errorHandler && object.isFunction(errorHandler)) {
                            errorHandler(response);
                        }
                        throw response;
                    }).then(resolve, function (rejected) {
                        finish(originalEvent);
                        reject(rejected);
                    });
                    return;
                }

                if (response.status == 429) {
                    notifyRateLimited(response);
                }

                if (errorHandler && object.isFunction(errorHandler)) {
                    errorHandler(response);
                }

                finish(originalEvent);
                reject(response);
            };

            var successHandler = cfg.success;
            var success = function (data, textStatus, xhr) {
                var response = new Response(xhr, url, textStatus, cfg.dataType).setSuccess(data);
                if (successHandler) {
                    successHandler(response);
                }

                finish(originalEvent);
                resolve(response);

                // Other modules can register global handler by the response type given by the backend.
                // For example {type:'modal', 'content': '...')
                if (response.type) {
                    event.trigger('humhub:modules:client:response:' + response.type);
                }

                promise.done(function () {
                    // If content with <link> tags are inserted in resolve, the ajaxComplete handler in yii.js
                    // makes sure redundant stylesheets are removed. Here we make sure it is called after inserting the response.
                    $(document).trigger('ajaxComplete');
                });
            };

            var beforeSendHandler = cfg.beforeSend;
            var beforeSend = function (xhr, settings) {
                if (beforeSendHandler) {
                    beforeSendHandler(xhr, settings);
                }

                requestXhr = xhr;
            };

            //Overwriting the handler with our wrapper handler
            cfg.success = success;
            cfg.error = error;
            cfg.beforeSend = beforeSend;
            cfg.url = url;

            $.ajax(cfg);
        });

        promise.status = function (setting) {
            return new Promise(function (resolve, reject) {
                promise.then(function (response) {
                    try {
                        if (setting[response.status]) {
                            setting[response.status](response);
                        }
                        resolve(response);
                    } catch (e) {
                        reject(e);
                    }
                }).catch(function (response) {
                    try {
                        if (setting[response.status]) {
                            setting[response.status](response);
                            resolve(response);
                        } else {
                            reject(response);
                        }
                    } catch (e) {
                        reject(e);
                    }
                });
            });
        };

        promise.abort = function () {
            if (requestXhr) {
                requestXhr.abort();
            }
        };

        return promise;
    };

    /**
     * The message about an exceeded rate limit stays visible for the `Retry-After` seconds,
     * kept within these bounds. While it is visible, further refusals (e.g. the parallel
     * requests of several islands) do not show it again.
     */
    var RATE_LIMIT_NOTICE_MIN = 5;
    var RATE_LIMIT_NOTICE_MAX = 30;
    var rateLimitNoticeUntil = 0;

    var retryAfterSeconds = function (response) {
        var seconds = parseInt(response.retryAfter, 10);
        if (isNaN(seconds)) {
            seconds = parseInt(response.header('Retry-After'), 10);
        }
        return (isNaN(seconds) || seconds < 0) ? null : seconds;
    };

    /**
     * Tells the user that the rate limit is reached (`429`, see
     * docs/develop/concept-rate-limiting.md), once per burst, with the server's message if
     * the response carries one. Sets `response.statusShown` to the message, so
     * `humhub.log` does not show a generic error for the same response again. The request
     * is not retried.
     */
    var notifyRateLimited = function (response) {
        var seconds = retryAfterSeconds(response);
        var message = (response.dataType === 'json' && object.isString(response.message) && response.message)
            ? response.message
            : (seconds !== null
                ? i18n.t('base', 'Too many requests. Please wait {seconds} seconds and try again.', {seconds: seconds})
                : i18n.t('base', 'Too many requests. Please wait a moment and try again.'));

        response.statusShown = message;

        var now = Date.now();
        if (now < rateLimitNoticeUntil) {
            return;
        }

        var visible = Math.min(Math.max(seconds || 0, RATE_LIMIT_NOTICE_MIN), RATE_LIMIT_NOTICE_MAX) * 1000;
        rateLimitNoticeUntil = now + visible;
        require('ui.status').warn(message, undefined, visible);
    };

    var sudoHandler = null;

    /**
     * Sets who answers a request that asks for the sudo mode: a function taking the confirmation URL and returning a
     * promise, resolved once the user confirmed (`humhub.ui.sudo`).
     *
     * @since 1.20
     */
    var setSudoHandler = function (handler) {
        sudoHandler = handler;
    };

    var _redirect = function (xhr) {
        var url = null;
        if (xhr.getResponseHeader('X-Pjax-Url')) {
            url = xhr.getResponseHeader('X-Pjax-Url');
        } else {
            url = xhr.getResponseHeader('X-Redirect');
        }

        redirect(url);
    };

    var redirect = function (url) {
        if (!url) {
            return;
        }

        url = object.isString(url) ? url : url.url;

        if (object.isString(url)) {
            if (module.pjax && module.pjax.config.active) {
                module.pjax.redirect(url);
            } else {
                document.location = url;
            }
            return;
        }
    };

    var finish = function (originalEvent) {
        if (originalEvent && object.isFunction(originalEvent.finish) && originalEvent.block !== 'manual') {
            originalEvent.finish();
        }
    };

    var back = function () {
        history.back();
    };

    var onBeforeLoad = function (form, msg, msgModal) {
        var $form = $(form);

        if (!$form.is('form')) {
            $form = $form.find('form');
        }

        if (!$form.length || !$form.is('form')) {
            return;
        }

        $form.data('state', serializeFormState($form));

        const onBeforeLoadMsg = i18n.t('base', 'Unsaved changes will be lost. Do you want to proceed?');

        msg = msg || onBeforeLoadMsg;
        msgModal = msgModal || onBeforeLoadMsg;

        $form.resetChanges = function() {
            $form.data('state', null);
        }
        $form.on('submit', $form.resetChanges);
        $form.find('[type=submit]').on('click', $form.resetChanges);

        // Note some browser do not support custom messages for this event.
        $(window).on('beforeunload.humhub_client', function () {
            if (formStateChanged($form)) {
                return msg;
            }
        });

        var confirmFormChanges = function (evt, message) {
            var changed = formStateChanged($form);
            if (!changed || confirmUnload(message)) {
                if (changed) {
                    // The user chose to lose the changes, so no draft backup brings them back
                    $form.find('.humhub-ui-richtext').trigger('discardBackup');
                }
                $form.resetChanges();
            } else {
                evt.preventDefault();
            }
        }

        $(document).on('pjax:beforeSend.humhub_client', function (evt) {
            confirmFormChanges(evt, msg);
        });

        $(document).on('hide.bs.modal', '.modal', function (evt) {
            if ($form.closest('.modal').length) {
                confirmFormChanges(evt, msgModal);
            }
        });
    };

    var serializeFormState = function ($form) {
        const allElements = $form.find('input, select, textarea').not('[data-prevent-statechange]');

        // Enable all disabled elements only for serialization time
        const disabledElements = allElements.filter(':disabled');
        disabledElements.prop('disabled', false);

        const serialized = allElements.serialize();
        disabledElements.prop('disabled', true);

        return serialized;
    };

    var unloadForm = function ($form, msg) {
        return !formStateChanged($form) || confirmUnload(msg)
    };

    var formStateChanged = function ($form) {
        $form.find(':focus').blur(); // Unfocus in order to update textarea value from RichText editor
        return $form.data('state') && $form.data('state') !== serializeFormState($form);
    };

    var confirmUnload = function (msg) {
        if (!module.confirmedMessages) {
            module.confirmedMessages = {};
        }

        msg = msg || i18n.t('base', 'Unsaved changes will be lost. Do you want to proceed?');

        if (module.confirmedMessages[msg] && (Date.now() - module.confirmedMessages[msg].time < 100)) {
            // Don't ask the same confirmation message twice if it was answered recently
            // because several forms exist on the current page with confirm option
            return module.confirmedMessages[msg].result;
        }

        var confirmedResult = window.confirm(msg);

        module.confirmedMessages[msg] = {time: Date.now(), result: confirmedResult};

        return confirmedResult;
    };

    var offBeforeLoad = function () {
        $(window).off('beforeunload.humhub_client');
        $(document).off('pjax:beforeSend.humhub_client');
    };

    /**
     * Published assets may be served from a different origin than the site
     * (e.g. an S3 bucket or CDN configured for the `assets` mount). jQuery
     * cannot load cross-domain `<script src>` tags synchronously — its script
     * transport silently ignores `async: false` — so the scripts of an
     * ajax/pjax response execute in download-completion order instead of
     * document order, and only after the inserted content was already
     * processed: widgets initialize before their module registered
     * ("Required a non initialized module") or a module executes before a
     * library it depends on (e.g. FullCalendar).
     *
     * For the asset origins announced by the backend (`syncScriptOrigins`,
     * see CoreJsConfig — these hosts are expected to answer with CORS
     * headers) this transport restores the exact same-origin semantics:
     * the script is fetched through a synchronous XHR and evaluated in
     * place by jQuery. It only engages for the synchronous cross-domain
     * script requests jQuery issues for injected script tags
     * (jQuery._evalUrl); JSONP and explicitly asynchronous script loads
     * are not affected.
     *
     * If the asset host does not answer with CORS headers, the transport
     * falls back to an in-order-executing script element: execution then
     * stays asynchronous (as without this transport), but at least in
     * document order.
     */
    $.ajaxTransport('+script', function (s) {
        if (!s.crossDomain || s.async !== false || !isSyncScriptOrigin(s.url)) {
            return; // fall through to jQuery's default script transport
        }

        return {
            send: function (headers, complete) {
                var xhr = new XMLHttpRequest();

                try {
                    // Synchronous on purpose: this mirrors the blocking XHR jQuery
                    // itself uses for same-origin script tags inserted into the DOM.
                    xhr.open('GET', s.url, false);
                    xhr.send(null);
                } catch (e) { // Sync XHR throws on network/CORS failure
                    xhr = null;
                }

                if (xhr && xhr.status >= 200 && xhr.status < 300) {
                    complete(200, 'success', {text: xhr.responseText});
                    return;
                }

                module.log.warn('Could not load asset synchronously, falling back to asynchronous ' +
                    'execution. Are CORS headers configured on the asset host? ' + s.url);

                var script = document.createElement('script');
                script.src = s.url;
                script.async = false; // keep document order among fallback-loaded scripts
                script.onload = script.onerror = function (evt) {
                    script.remove();
                    complete(evt.type === 'error' ? 404 : 200, evt.type);
                };
                document.head.appendChild(script);
            },
            abort: function () {
                // A synchronous request cannot be aborted; nothing to do.
            }
        };
    });

    var isSyncScriptOrigin = function (url) {
        var origins = module.config.syncScriptOrigins;

        if (!origins || !origins.length) {
            return false;
        }

        try {
            return origins.indexOf(new URL(url, document.baseURI).origin) >= 0;
        } catch (e) {
            return false;
        }
    };

    /**
     * A stylesheet in a cascade layer is a `<style data-href="…">@import url(…) layer(…)</style>`
     * (View::registerCssFile()), which the ajaxComplete handler of yii.js does not deduplicate as it does
     * `<link>` tags. An AJAX or PJAX response that registers it again would add a second import: keep the
     * first one, so the order of the stylesheets stays the same, and move it into the head if it is not there.
     */
    var removeDuplicateLayeredStylesheets = function () {
        var seen = {};
        $('style[data-href]').each(function () {
            var url;
            try {
                url = new URL(this.getAttribute('data-href'), document.baseURI).href;
            } catch (e) {
                return;
            }

            if (seen[url]) {
                $(this).remove();
                // The first import may be in a fragment that goes away (e.g. a modal): keep it in the head
                if (!$.contains(document.head, seen[url])) {
                    document.head.appendChild(seen[url]);
                }
            } else {
                seen[url] = this;
            }
        });
    };

    module.initOnPjaxLoad = true;

    var init = function (isPjax) {
        if (!isPjax) {
            $(document).on('ajaxComplete', removeDuplicateLayeredStylesheets);

            if (module.config.reloadableScripts) {
                $.extend(yii.reloadableScripts, module.config.reloadableScripts)
            }

            action.registerHandler('post', function (evt) {
                evt.block = 'manual';
                module.post(evt).then(function (resp) {
                    module.log.debug('post success', resp, true);
                }).catch(function (err) {
                    evt.finish();
                    module.log.error(err, true);
                });
            });

            additions.register('acknowledgeForm', function ($match) {
                onBeforeLoad($match, ($match.data('acknowledgeMessage') || null));
            });
        } else {
            offBeforeLoad();
        }

    };

    module.export({
        ajax: ajax,
        back: back,
        actionPost: actionPost,
        post: post,
        get: get,
        html: html,
        reload: reload,
        submit: submit,
        init: init,
        sortOrder: 100,
        json: json,
        Response: Response,
        onBeforeLoad: onBeforeLoad,
        offBeforeLoad: offBeforeLoad,
        unloadForm: unloadForm,
        confirmUnload: confirmUnload,
        redirect: redirect,
        setSudoHandler: setSudoHandler
    });
});
