/**
 * A store of per-item states that the components showing the items load in batches.
 */
import { reactive } from 'vue';
import { log } from './log.js';

/**
 * The viewer's state of each user or space on a card, say (the user module's `userStates.js`). Reactive: a component
 * reading `get(id)` follows it.
 *
 * - `load(id)`: a component shows the item. The ids asked for in the same tick go out in one `fetch(ids)` call (at
 *   most `maxIds` per call); an id that is loaded, queued or in flight is not asked for again.
 * - `release(id)`: the component stops showing it. Once no component holds the id, its state is forgotten and an
 *   answer still in flight for it is dropped.
 * - `get(id)`: the state — `undefined` while it loads, `null` where there is none.
 * - `merge(id, patch)`: a change made on the page, merged into a loaded state (shallow).
 * - `refresh(id)`: asks again for a held id. A failed refresh keeps the state there is; of overlapping requests for
 *   an id only the latest answer counts.
 * - Ids are compared as strings; `fetch` gets them as strings.
 * - `reset()`: forgets everything (tests).
 *
 * @param {{fetch: function(Array): Promise<Object>, maxIds?: number}} options `fetch` answers `{[id]: state}`
 * @since 1.20
 */
export const createStateStore = (options) => {
    const maxIds = options.maxIds || 100;
    const states = reactive({});
    const queue = new Set();
    // id -> the number of the latest request asking for it
    const pending = new Map();
    // id -> the number of components holding it
    const holders = new Map();
    let scheduled = false;
    let requestCount = 0;

    const request = (ids) => {
        const number = ++requestCount;
        ids.forEach((id) => pending.set(id, number));

        const settle = (results) => ids.forEach((id) => {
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

        return Promise.resolve()
            .then(() => options.fetch(ids))
            .then(settle, (error) => {
                log.error(error);
                settle(null);
            });
    };

    const flush = () => {
        scheduled = false;
        const ids = Array.from(queue);
        queue.clear();
        for (let offset = 0; offset < ids.length; offset += maxIds) {
            request(ids.slice(offset, offset + maxIds));
        }
    };

    return {
        load(id) {
            const key = String(id);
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
        release(id) {
            const key = String(id);
            const count = (holders.get(key) || 0) - 1;
            if (count > 0) {
                holders.set(key, count);
                return;
            }
            holders.delete(key);
            queue.delete(key);
            pending.delete(key);
            delete states[key];
        },
        get(id) {
            return states[String(id)];
        },
        merge(id, patch) {
            const key = String(id);
            if (states[key]) {
                states[key] = { ...states[key], ...patch };
            }
        },
        refresh(id) {
            const key = String(id);
            return holders.has(key) ? request([key]) : Promise.resolve();
        },
        reset() {
            Object.keys(states).forEach((id) => delete states[id]);
            queue.clear();
            pending.clear();
            holders.clear();
        },
    };
};
