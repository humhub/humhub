import {readFileSync} from 'node:fs';
import {resolve} from 'node:path';
import {TextDecoder, TextEncoder} from 'node:util';
import {runInNewContext} from 'node:vm';
import {describe, expect, it, vi} from 'vitest';

const source = readFileSync(resolve('protected/humhub/modules/live/resources/js/humhub.live.mercure.js'), 'utf8');

function loadClient(fetch, now, setTimeout) {
    let Client;
    runInNewContext(source, {
        fetch, TextDecoder, URL, performance: {now}, setTimeout,
        humhub: {
            module(name, factory) {
                factory({
                    export(exports) {
                        Client = exports.MercureClient;
                    },
                    log: {warn: vi.fn()},
                }, () => ({trigger: vi.fn()}));
            },
        },
    });
    return Object.create(Client.prototype);
}

describe('MercureClient', () => {
    it('parses split CRLF and multiline data and preserves the last valid ID', async () => {
        const client = loadClient();
        client.lastEventId = '';
        client.dispatch = vi.fn();
        const read = vi.fn();
        for (const chunk of ['id: event-1\r', '\ndata: {"type":\r\n', 'data: "test"}\r\n\r', '\nid: bad\0id\r\n\r\n']) {
            read.mockResolvedValueOnce({done: false, value: new TextEncoder().encode(chunk)});
        }
        read.mockResolvedValueOnce({done: true});
        await client.readEvents({read, cancel: vi.fn()});
        expect(client.dispatch).toHaveBeenCalledExactlyOnceWith('{"type":\n"test"}');
        expect(client.lastEventId).toBe('event-1');
    });

    it.each([
        [30000, 'EOF', 8000, [], 1000],
        [4000, 'EOF', 8000, [8000], 16000],
        [0, 'EOF', 1000, [1000], 2000],
        [30000, 'network error', 30000, [1000], 2000],
        [4000, 'network error', 8000, [8000], 16000],
        [0, 'permissions changed', 8000, [], 1000],
    ])('reconnects after %i ms with %s and a prior delay of %i ms', async (elapsed, outcome, priorDelay, expectedDelays, nextDelay) => {
        const fetch = vi.fn().mockResolvedValue({
            ok: true,
            headers: new Headers({'Content-Type': 'text/event-stream'}),
            body: {getReader: vi.fn()},
        });
        const now = vi.fn().mockReturnValueOnce(0).mockReturnValueOnce(elapsed);
        const delays = [];
        const client = loadClient(fetch, now, (callback, delay) => {
            delays.push(delay);
            callback();
        });
        client.url = new URL('https://example.test/.well-known/mercure?match=*');
        client.options = {protocolVersion: '1.0'};
        client.lastEventId = 'event-1';
        client.retryDelay = priorDelay;
        client.readEvents = outcome === 'network error'
            ? vi.fn().mockRejectedValue(new Error('Stream interrupted'))
            : vi.fn().mockResolvedValue(outcome === 'permissions changed');
        client.refreshToken = vi.fn().mockResolvedValue(null);
        await client.connect('initial');
        expect(client.refreshToken).toHaveBeenCalledTimes(1);
        expect(fetch.mock.calls[0][0].searchParams.get('last_event_id')).toBe('event-1');
        expect(delays).toEqual(expectedDelays);
        expect(client.retryDelay).toBe(nextDelay);
    });
});
