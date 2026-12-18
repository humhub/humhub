/*
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2018 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 *
 */
humhub.module('oembed', function(module, require, $) {
    var client = require('client');
    var util = require('util');
    var status = require('ui.status');
    var cache = {};
    var inFlight = {}; // requests that are not answered yet, by consent mode and url

    /**
     * Loads the previews of the given oembed urls, from the client cache or the server.
     *
     * Without options the media is always embedded - the editor's preview of a link the current
     * user just pasted. `options.consent` honors the user's oembed consent instead: for a domain
     * the user has not allowed, the result is the confirmation prompt a server-rendered richtext
     * shows as well (see `UrlOembed::isAllowedDomain()`) - the setting for rendering text somebody
     * else wrote (see `RichTextOutput.vue`). `options.silent` skips the status warning about urls
     * whose provider could not be reached; such urls are left out of the result.
     *
     * An url that is already being requested (by a previous call, e.g. of another plugin of the
     * same text) is not requested again: the call waits for that request. The status warning about
     * an unreachable url is shown by the call that made the request.
     *
     * @param {string[]} urls
     * @param {{consent?: boolean, silent?: boolean}} [options]
     * @returns {Promise<Object<string, string>>} preview html by url
     */
    var load = function(urls, options) {
        options = options || {};

        // The answer for an url depends on the consent setting
        var keyPrefix = options.consent ? 'consent:' : 'embed:';

        return new Promise(function(resolve, reject) {
            var result = {};
            var requestUrls = [];
            var pending = [];
            urls.forEach(function(url) {
                if (cache[url]) {
                    result[url] = cache[url];
                } else if (inFlight[keyPrefix + url]) {
                    pending.push(inFlight[keyPrefix + url]);
                } else if (requestUrls.indexOf(url) === -1) {
                    requestUrls.push(url);
                }
            });

            if (requestUrls.length) {
                var data = {urls: requestUrls};
                if (options.consent) {
                    data.consent = 1;
                }

                var request = client.post(module.config.loadUrl, {data: data}).then(function(response) {
                    const fetchedUrls = {};
                    const brokenUrls = [];
                    $.each(response.data, function(url, oembed) {
                        if (oembed) {
                            fetchedUrls[url] = oembed;
                        } else {
                            brokenUrls.push(url);
                        }
                    });

                    $.extend(cache, fetchedUrls);
                    if (brokenUrls.length > 0 && !options.silent) {
                        // The status message is inserted as HTML
                        const urls = brokenUrls.map(function(url) {
                            return util.string.escapeHtml(url, true);
                        });
                        status.warn(module.text('brokenUrl').replace('{urls}', urls.join(', ')));
                    }

                    return fetchedUrls;
                });

                var done = function() {
                    requestUrls.forEach(function(url) {
                        delete inFlight[keyPrefix + url];
                    });
                };
                request.then(done, done);
                requestUrls.forEach(function(url) {
                    inFlight[keyPrefix + url] = request;
                });
                pending.push(request);
            }

            if (!pending.length) {
                resolve(result);
                return;
            }

            Promise.all(pending).then(function(fetched) {
                fetched.forEach(function(fetchedUrls) {
                    urls.forEach(function(url) {
                        if (fetchedUrls[url]) {
                            result[url] = fetchedUrls[url];
                        }
                    });
                });

                resolve(result);
            }).catch(reject);
        });
    };

    const get = function(url) {
        const $result = cache[url] ? $(cache[url]) : findSnippetByUrl(url);

        if ($result && $result.is('.oembed_snippet,.oembed_confirmation')) {
           return $result;
        }

        return null;
    };

    const findSnippetByUrl = function(url) {
        const $dom = $('[data-oembed="' + $.escapeSelector(util.string.escapeHtml(url, true)) + '"]:first')
        if (!$dom.length || !$dom.is('[data-oembed]')) {
            return null;
        }

        const confirmation = $dom.find('.oembed_confirmation');
        if (confirmation.length) {
            return confirmation.clone().show();
        }

        return $dom.find('.oembed_snippet').clone().show();
    }

    const display = function(evt) {
        const confirmation = evt.$trigger.closest('.oembed_confirmation');
        if (!confirmation.length) {
            return;
        }

        const data = {
            url: confirmation.data('url'),
            alwaysShow: confirmation.find('input[type=checkbox]:checked').length ? 1 : 0,
        }

        client.post(module.config.displayUrl, {data}).then(function(response) {
            if (response.success) {
                if (response.content) {
                    // The next render of this url on the page shows the media, not the prompt again.
                    cache[data.url] = response.content;
                }
                confirmation.after(response.content).remove();
            } else {
                module.log.error(response, true);
                evt.finish();
            }
        }).catch(function(e) {
            module.log.error(e, true);
            evt.finish();
        });
    };

    module.export({
        load,
        get,
        display,
    });
});

