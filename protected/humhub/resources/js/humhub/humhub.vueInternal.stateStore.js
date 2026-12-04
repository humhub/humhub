/**
 * State store of the `vue` module (`@humhub/vue`): `createStateStore()`.
 *
 * Internal: the public API is the export list of humhub.vue.js.
 *
 * See docs/develop/ui-js-vuejs-components.md
 */
humhub.module('vueInternal.stateStore', function (module, require, $) {
    var log = require('vueInternal.platform').createLog(module);

    /**
     * A store of per-item states that the components showing the items load in batches — the
     * viewer's state of each user or space on a card (the user module's `userStates.js`, the
     * space module's `spaceStates.js`), say. Reactive: a component reading `get(id)` follows it.
     *
     * - `load(id)`: a component shows the item. The ids asked for in the same tick go out in one
     *   `fetch(ids)` call (at most `maxIds` per call); an id that is loaded, queued or in flight
     *   is not asked for again.
     * - `release(id)`: the component stops showing it. Once no component holds the id, its state
     *   is forgotten (a later `load()` asks again) and an answer still in flight for it is dropped.
     * - `get(id)`: the state — `undefined` while it loads, `null` where there is none (missing
     *   from the answer, or the request failed).
     * - `merge(id, patch)`: a change made on the page, merged into a loaded state (shallow).
     * - `refresh(id)`: asks again for a held id (a change that touches more than a patch can). A
     *   failed refresh, or one whose answer lacks the id, keeps the state there is; of overlapping
     *   requests for an id only the latest answer counts.
     * - Ids are compared as strings (`String(id)`); `fetch` gets them as strings.
     * - `reset()`: forgets everything (tests).
     *
     * @param {{fetch: function(Array): Promise<Object>, maxIds?: number}} options `fetch` answers
     *        `{ [id]: state }` for the ids it is given
     * @since 1.20
     */
    var createStateStore = function (options) {
        var maxIds = options.maxIds || 100;
        // Keyed by `String(id)`: the ids of the page (numbers) and of an answer (object keys)
        var states = Vue.reactive({});
        var queue = new Set();
        // id => the number of the latest request asking for it
        var pending = new Map();
        // id => number of components holding it
        var holders = new Map();
        var scheduled = false;
        var requestCount = 0;

        var request = function (ids) {
            var number = ++requestCount;
            ids.forEach(function (id) {
                pending.set(id, number);
            });
            var settle = function (results) {
                ids.forEach(function (id) {
                    // An answer overtaken by a later request for the id is not the latest state
                    if (pending.get(id) !== number) {
                        return;
                    }
                    pending.delete(id);
                    if (!holders.has(id)) {
                        return;
                    }
                    if (results && results[id] !== undefined) {
                        states[id] = results[id];
                    } else if (!(id in states)) {
                        // Only a first load ends without a state; a failed refresh keeps the one there is
                        states[id] = null;
                    }
                });
            };
            return Promise.resolve()
                .then(function () {
                    return options.fetch(ids);
                })
                .then(settle, function (error) {
                    log.error(error);
                    settle(null);
                });
        };

        var flush = function () {
            scheduled = false;
            var ids = Array.from(queue);
            queue.clear();
            for (var offset = 0; offset < ids.length; offset += maxIds) {
                request(ids.slice(offset, offset + maxIds));
            }
        };

        return {
            load: function (id) {
                var key = String(id);
                holders.set(key, (holders.get(key) || 0) + 1);
                if (key in states || queue.has(key) || pending.has(key)) {
                    return;
                }
                queue.add(key);
                if (!scheduled) {
                    scheduled = true;
                    Promise.resolve().then(flush);
                }
            },
            release: function (id) {
                var key = String(id);
                var count = (holders.get(key) || 0) - 1;
                if (count > 0) {
                    holders.set(key, count);
                    return;
                }
                holders.delete(key);
                queue.delete(key);
                // An answer still in flight is dropped; a later load() asks again
                pending.delete(key);
                delete states[key];
            },
            get: function (id) {
                return states[String(id)];
            },
            merge: function (id, patch) {
                var key = String(id);
                if (states[key]) {
                    states[key] = Object.assign({}, states[key], patch);
                }
            },
            refresh: function (id) {
                var key = String(id);
                return holders.has(key) ? request([key]) : Promise.resolve();
            },
            reset: function () {
                Object.keys(states).forEach(function (id) {
                    delete states[id];
                });
                queue.clear();
                pending.clear();
                holders.clear();
            },
        };
    };

    module.export({
        createStateStore: createStateStore,
    });
});
