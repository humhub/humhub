humhub.module('live.mercure', function (module, require) {
    const event = require('event');
    const legitimationChanged = 'humhub:modules:live:live:LegitimationChanged';
    const initialRetryDelay = 1000;
    const establishedStreamDuration = 30000;

    const MercureClient = function (options) {
        if (!options?.url || !options?.tokenUrl) {
            module.log.error('Could not initialize Mercure Push Client. Some options are not configured!');
            return;
        }
        if (!options.jwt) {
            return;
        }

        this.options = options;
        this.url = new URL(options.url);
        this.url.searchParams.delete('authorization');
        this.url.searchParams.set(options.protocolVersion === '0.x' ? 'topic' : 'match', '*');
        this.lastEventId = '';
        this.retryDelay = initialRetryDelay;
        this.connect(options.jwt);
    };

    MercureClient.prototype.connect = async function (jwt) {
        while (true) {
            let openedAt = null;
            let endedNormally = false;
            let permissionsChanged = false;
            try {
                jwt ??= await this.refreshToken();
                if (!jwt) {
                    return;
                }

                const url = new URL(this.url);
                if (this.lastEventId) {
                    url.searchParams.set(this.options.protocolVersion === '0.x' ? 'lastEventID' : 'last_event_id', this.lastEventId);
                }

                const response = await fetch(url, {
                    credentials: 'omit',
                    redirect: 'error',
                    headers: {Accept: 'text/event-stream', Authorization: 'Bearer ' + jwt},
                });
                if (!response.ok || !response.headers.get('Content-Type')?.startsWith('text/event-stream')) {
                    await response.body?.cancel();
                    throw new Error('Mercure subscription failed with HTTP ' + response.status);
                }

                openedAt = performance.now();
                permissionsChanged = await this.readEvents(response.body.getReader());
                endedNormally = true;
            } catch (error) {
                module.log.warn('Mercure subscription interrupted', error);
            }

            const established = openedAt !== null && performance.now() - openedAt >= establishedStreamDuration;
            if (established || permissionsChanged) {
                this.retryDelay = initialRetryDelay;
            }

            // Refresh grants on every reconnection, including after a change in permissions.
            jwt = null;
            if (!permissionsChanged && !(established && endedNormally)) {
                await new Promise(resolve => setTimeout(resolve, this.retryDelay));
                this.retryDelay = Math.min(this.retryDelay * 2, 30000);
            }
        }
    };

    MercureClient.prototype.refreshToken = async function () {
        // Request a JSON gate response without triggering the AJAX redirect flow.
        const response = await fetch(this.options.tokenUrl, {
            cache: 'no-store',
            redirect: 'manual',
            headers: {Accept: 'application/json', 'X-HumHub-Background': '1'},
        });
        if (response.type === 'opaqueredirect' || [401, 403, 404].includes(response.status)) {
            return null;
        }
        if (!response.ok) {
            throw new Error('Mercure token refresh failed with HTTP ' + response.status);
        }
        return (await response.json()).jwt;
    };

    MercureClient.prototype.readEvents = async function (reader) {
        const decoder = new TextDecoder();
        let buffer = '';
        let data = [];
        let eventId = this.lastEventId;
        try {
            while (true) {
                const {done, value} = await reader.read();
                buffer += decoder.decode(value, {stream: !done});
                // A CR at the end of a chunk may be the first half of a CRLF.
                while (true) {
                    const newline = /\r\n|[\r\n]/.exec(buffer);
                    if (!newline || (!done && newline[0] === '\r' && newline.index === buffer.length - 1)) {
                        break;
                    }
                    const line = buffer.slice(0, newline.index);
                    buffer = buffer.slice(newline.index + newline[0].length);
                    const separator = line.indexOf(':');
                    const field = separator < 0 ? line : line.slice(0, separator);
                    const value = separator < 0 ? '' : line.slice(separator + 1).replace(/^ /, '');

                    if (line === '') {
                        this.lastEventId = eventId;
                        if (data.length && this.dispatch(data.join('\n'))) {
                            return true;
                        }
                        data = [];
                    } else if (field === 'data') {
                        data.push(value);
                    } else if (field === 'id' && !value.includes('\0')) {
                        eventId = value;
                    }
                }
                if (done) {
                    return false;
                }
            }
        } finally {
            await reader.cancel();
        }
    };

    MercureClient.prototype.dispatch = function (data) {
        try {
            const message = JSON.parse(data);
            const eventType = message.type ? message.type.replace(/\./g, ':') : 'mercure:update';
            event.trigger(eventType, [[message]]);
            return eventType === legitimationChanged;
        } catch (error) {
            module.log.error('Mercure: Failed to dispatch message', error);
            return false;
        }
    };

    module.export({MercureClient});
});
