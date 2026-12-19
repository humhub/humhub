humhub.module('i18n', function(module, require, $) {
    var IntlMessageFormatter = (typeof IntlMessageFormat === 'function')
        ? IntlMessageFormat
        : (window.IntlMessageFormat && (window.IntlMessageFormat.IntlMessageFormat || window.IntlMessageFormat));

    var coreConfig = require('config').module('core');
    var locale = module.config.language;
    var globalMessages = {};
    var loadedCategories = new Set();
    var pendingLoads = new Map();
    var compiledCache = new Map();
    var batchCategories = new Set();
    var batchPromise = null;
    var batchResolvers = [];

    var checkRevision = function() {
        if (coreConfig.debug) {
            return;
        }

        var revisionKey = 'humhub.i18n.revision';

        var revision = coreConfig.systemRevision || '';

        try {
            var storedRevision = localStorage.getItem(revisionKey);
            if (storedRevision === revision) {
                return;
            }

            for (var i = localStorage.length - 1; i >= 0; i--) {
                var key = localStorage.key(i);
                if (key && key.indexOf('humhub.i18n.') === 0) {
                    localStorage.removeItem(key);
                }
            }

            localStorage.setItem(revisionKey, revision);

            module.log.debug('i18n cache cleared due to revision change', {
                oldRevision: storedRevision,
                newRevision: revision
            });
        } catch (e) {}
    };

    var init = function () {
        checkRevision();
    }

    var getStorageKey = function(category) {
        var revision = coreConfig.systemRevision || '';
        var language = module.config.language || 'en';
        return 'humhub.i18n.' + revision + '.' + language + '.' + category;
    };

    function compileMessage(template) {
        var perLocale = compiledCache.get(locale);
        if (!perLocale) {
            perLocale = new Map();
            compiledCache.set(locale, perLocale);
        }
        var formatter = perLocale.get(template);
        if (!formatter) {
            formatter = new IntlMessageFormatter(template, locale, undefined, {ignoreTag: true});
            perLocale.set(template, formatter);
        }
        return formatter;
    }

    function updateIntlMessages(category, messages) {
        if (!globalMessages[category]) {
            globalMessages[category] = {};
        }
        $.extend(globalMessages[category], messages);
    }

    var loadTranslations = function(categories) {
        if (typeof categories === 'string') {
            categories = [categories];
        }

        var categoriesToLoad = categories.filter(function(category) {
            if (loadedCategories.has(category)) {
                module.log.debug('i18n category already loaded', {category: category});
                return false;
            }

            if (!coreConfig.debug) {
                try {
                    var cached = localStorage.getItem(getStorageKey(category));
                    if (cached) {
                        var messages = JSON.parse(cached);
                        updateIntlMessages(category, messages);
                        loadedCategories.add(category);
                        module.log.debug('i18n category loaded from cache', {category: category});
                        return false;
                    }
                } catch (e) {}
            }

            module.log.debug('i18n category cache missing', {category: category});
            return true;
        });

        if (categoriesToLoad.length === 0) {
            return Promise.resolve();
        }

        var categoriesLoadingKey = categoriesToLoad.sort().join(',');
        if (pendingLoads.has(categoriesLoadingKey)) {
            return pendingLoads.get(categoriesLoadingKey);
        }

        module.log.debug('i18n loading categories', {categories: categoriesToLoad});
        var promise = $.ajax({
            url: module.config.translationUrl,
            data: {category: categoriesLoadingKey},
            method: 'GET'
        }).then(function(data) {
            var messagesByCategory = (data && data.messages) || {};

            // A category the server has no translations for is loaded too (empty), so it is neither
            // reported as not preloaded nor requested again
            categoriesToLoad.forEach(function(category) {
                var messages = messagesByCategory[category] || {};
                updateIntlMessages(category, messages);
                loadedCategories.add(category);

                if (!coreConfig.debug) {
                    try {
                        localStorage.setItem(getStorageKey(category), JSON.stringify(messages));
                    } catch (e) {}
                }
            });
            module.log.debug('i18n categories loaded', {categories: categoriesToLoad});
        }).always(function() {
            pendingLoads.delete(categoriesLoadingKey);
        });

        pendingLoads.set(categoriesLoadingKey, promise);
        return promise;
    };

    var translate = function(category, message, params) {
        params = params || {};
        var key = String(message);

        if (!loadedCategories.has(category)) {
            module.log.warn(`Category '${category}' was not correctly preloaded for translation '${key}'`);
        }

        var translations = globalMessages[category] || {};
        // A message without translation ('' in the message file) is shown in the source language
        var template = (key in translations && translations[key] !== '') ? translations[key] : key;
        return compileMessage(template).format(params);
    };

    /**
     * Preloads translations for given categories and returns a promise.
     * This should be called in module init() to ensure translations are loaded.
     *
     * @param {string|string[]} categories - Single category or array of categories to preload
     * @returns {Promise} Promise that resolves when all categories are loaded
     */
    var preload = function(categories) {
        if (typeof categories === 'string') {
            categories = [categories];
        }

        categories.forEach(function(category) {
            batchCategories.add(category);
        });

        if (!batchPromise) {
            batchPromise = new Promise(function(resolve, reject) {
                batchResolvers.push({resolve: resolve, reject: reject});
            });

            setTimeout(function() {
                var queued = Array.from(batchCategories);
                var resolvers = batchResolvers;
                batchCategories.clear();
                batchResolvers = [];
                // A call while this batch loads starts the next one, rather than waiting for categories it did not ask for
                batchPromise = null;

                module.log.debug('i18n preload batch', {categories: queued});
                loadTranslations(queued).then(function() {
                    resolvers.forEach(function(handler) {
                        handler.resolve();
                    });
                }).catch(function(error) {
                    resolvers.forEach(function(handler) {
                        handler.reject(error);
                    });
                });
            }, 0);
        }

        return batchPromise;
    };

    /**
     * @param {string} category
     * @returns {boolean} whether the category's translations are loaded
     */
    var isLoaded = function(category) {
        return loadedCategories.has(category);
    };

    module.export({
        init: init,
        t: translate,
        isLoaded: isLoaded,
        loadTranslations: loadTranslations,
        preload: preload
    });
});
