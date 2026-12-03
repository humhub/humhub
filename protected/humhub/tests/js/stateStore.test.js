import { beforeEach, describe, expect, it, vi } from 'vitest';
import { flushPromises } from '@vue/test-utils';

await import('../../resources/js/humhub/humhub.vue.js');

const { createStateStore } = globalThis.humhub.modules.vue;

const deferred = () => {
    let resolve;
    let reject;
    const promise = new Promise((done, fail) => {
        resolve = done;
        reject = fail;
    });
    return { promise, resolve, reject };
};

describe('createStateStore', () => {
    let calls;
    let store;

    // A request answers when the test calls `answer()` (each id with `{id}` by default) or rejects.
    const setUp = (options = {}) => {
        calls = [];
        store = createStateStore({
            fetch: vi.fn((ids) => {
                const call = deferred();
                calls.push({ ids, ...call });
                return call.promise;
            }),
            ...options,
        });
    };
    const answer = (index, results) => calls[index].resolve(results ?? Object.fromEntries(calls[index].ids.map((id) => [id, { id: Number(id) }])));

    beforeEach(() => {
        globalThis.humhubStubs.logCalls.error.length = 0;
        setUp();
    });

    it('asks for the ids of a tick in one request', async () => {
        store.load(1);
        store.load(2);
        store.load(1);
        expect(store.get(1)).toBeUndefined();

        await flushPromises();
        expect(calls.map((call) => call.ids)).toEqual([['1', '2']]);

        answer(0);
        await flushPromises();
        expect(store.get(1)).toEqual({ id: 1 });
        expect(store.get(2)).toEqual({ id: 2 });
    });

    it('asks no second time for an id in flight or loaded, a number or its string', async () => {
        store.load(1);
        await flushPromises();
        // In flight
        store.load('1');
        await flushPromises();
        expect(calls).toHaveLength(1);

        answer(0);
        await flushPromises();
        // Loaded
        store.load(1);
        await flushPromises();
        expect(calls).toHaveLength(1);
        expect(store.get('1')).toEqual({ id: 1 });

        // Held twice (1 and '1'): one release keeps it
        store.release('1');
        expect(store.get(1)).toEqual({ id: 1 });
    });

    it('splits a tick into requests of at most maxIds ids', async () => {
        setUp({ maxIds: 2 });
        [1, 2, 3, 4, 5].forEach((id) => store.load(id));
        await flushPromises();

        expect(calls.map((call) => call.ids)).toEqual([['1', '2'], ['3', '4'], ['5']]);
    });

    it('has null for an id missing from the answer, and for all ids of a failed request', async () => {
        store.load(1);
        store.load(2);
        await flushPromises();
        answer(0, { 1: { id: 1 } });
        await flushPromises();
        expect(store.get(2)).toBeNull();

        store.load(3);
        await flushPromises();
        calls[1].reject(new Error('offline'));
        await flushPromises();
        expect(store.get(3)).toBeNull();
        expect(globalThis.humhubStubs.logCalls.error).toHaveLength(1);
    });

    it('keeps a state while a holder is left, and none of an answer for released ids', async () => {
        store.load(1);
        store.load(1);
        store.load(2);
        await flushPromises();
        store.release(2);
        answer(0);
        await flushPromises();
        expect(store.get(2)).toBeUndefined();

        store.release(1);
        expect(store.get(1)).toEqual({ id: 1 });
        store.release(1);
        expect(store.get(1)).toBeUndefined();
    });

    it('drops an id released before its request went out', async () => {
        store.load(1);
        store.release(1);
        await flushPromises();

        expect(calls).toHaveLength(0);
    });

    it('merges into a loaded state only, and refreshes a held id', async () => {
        store.merge(1, { a: 1 });
        expect(store.get(1)).toBeUndefined();

        store.load(1);
        await flushPromises();
        answer(0, { 1: { id: 1, a: 0 } });
        await flushPromises();
        store.merge(1, { a: 2 });
        expect(store.get(1)).toEqual({ id: 1, a: 2 });

        store.refresh(1);
        store.refresh(9);
        await flushPromises();
        expect(calls.map((call) => call.ids)).toEqual([['1'], ['1']]);
        answer(1, { 1: { id: 1, a: 3 } });
        await flushPromises();
        expect(store.get(1)).toEqual({ id: 1, a: 3 });
    });

    it('keeps the state when a refresh fails or its answer lacks the id', async () => {
        store.load(1);
        await flushPromises();
        answer(0);
        await flushPromises();

        store.refresh(1);
        await flushPromises();
        calls[1].reject(new Error('offline'));
        await flushPromises();
        expect(store.get(1)).toEqual({ id: 1 });

        store.refresh(1);
        await flushPromises();
        answer(2, {});
        await flushPromises();
        expect(store.get(1)).toEqual({ id: 1 });
    });

    it('takes only the latest of overlapping requests for an id', async () => {
        store.load(1);
        await flushPromises();
        answer(0, { 1: { v: 0 } });
        await flushPromises();

        store.refresh(1);
        store.refresh(1);
        await flushPromises();
        expect(calls).toHaveLength(3);

        // The later answer first, then the overtaken one: it changes nothing
        answer(2, { 1: { v: 2 } });
        await flushPromises();
        answer(1, { 1: { v: 1 } });
        await flushPromises();
        expect(store.get(1)).toEqual({ v: 2 });

    });

    it('keeps an id in flight until its latest request answers', async () => {
        store.load(1);
        await flushPromises();
        store.refresh(1);
        await flushPromises();
        expect(calls).toHaveLength(2);

        // The first load's answer is overtaken: it neither sets the state nor ends the refresh
        answer(0, { 1: { v: 0 } });
        await flushPromises();
        expect(store.get(1)).toBeUndefined();
        store.load(1);
        await flushPromises();
        expect(calls).toHaveLength(2);

        answer(1, { 1: { v: 1 } });
        await flushPromises();
        expect(store.get(1)).toEqual({ v: 1 });
    });

    it('drops an answer in flight for an id released and loaded again', async () => {
        store.load(1);
        await flushPromises();
        store.release(1);
        store.load(1);
        await flushPromises();
        expect(calls).toHaveLength(2);

        answer(0, { 1: { v: 'old' } });
        await flushPromises();
        expect(store.get(1)).toBeUndefined();
        answer(1, { 1: { v: 'new' } });
        await flushPromises();
        expect(store.get(1)).toEqual({ v: 'new' });
    });
});
