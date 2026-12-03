<template>
    <div class="list-group file-list" :hidden="!rows.length && !leaving">
        <TransitionGroup
            name="file-row"
            tag="div"
            class="file-list-rows"
            role="list"
            @enter="onEnter"
            @before-leave="onBeforeLeave"
            @after-leave="onLeft"
            @leave-cancelled="onLeft"
        >
            <UploadRow
                v-for="item in rows"
                ref="row"
                :key="item.key"
                :item="item"
                :action="action"
                :popover-placement="popoverPlacement"
                :describable="describable"
                :alt-error-id="altMissing.includes(item) ? altErrorId : null"
                @remove="remove(item)"
                @describe="describing = item"
            />
        </TransitionGroup>
        <div v-if="altMissing.length" :id="altErrorId" class="invalid-feedback d-block file-list-alt-error">{{ altErrorMessage }}</div>
        <ImageAltTextModal
            v-if="describing"
            :key="describing.key"
            :src="describing.file.previewUrl || null"
            :value="describing.file.altText || ''"
            :required="altTextMode === 'required'"
            editing
            @save="saveAltText"
            @cancel="describing = null"
        />
    </div>
</template>

<script>
/**
 * The rows of the files of a form (docs/ui/file-upload.md): files being uploaded, refused files with their reason and
 * uploaded files, each a core `FileRow` with remove (or download) as its trailing action. A row renders through
 * `upload/UploadRow.vue`, so the progress of a file renders its row only.
 *
 * - `items`: `[{key, file, progress, error, busy}]`; `file` is the API's file shape
 *   (`file\serializers\FileSerializer::file()`) or `{fileName, size}` while it uploads, `progress` 0–100 while it
 *   uploads (else `null`), `error` the reason a file was refused, `busy` while its removal is under way. Change an
 *   item in place (a reactive item) for its progress: only its row renders then.
 * - `action`: `remove` (default) or `download`.
 * - `popoverPlacement`: where a row's image preview opens on hover (`right` by default); empty for none.
 * - Emits `remove(item)`; the owner of the items drops it.
 *
 * Rows grow in and collapse out (`file-row-*` in `_file.scss`, to the height measured here), so the rows below follow.
 * The list stays rendered and is `hidden` without rows, once the last one has collapsed. Uploaded and refused files
 * are announced once each; the files the list starts with, and files that arrive uploaded, are not. An owner adds a
 * message of its own to the same announcement with `queueAnnouncement()` (`UploadField`: the maximum). When the focus
 * is in a row that goes, it moves on to the next row, else to the previous one. When no row is left, the owner hands
 * it on, to its upload button (docs/ui/keyboard.md, "Moving the focus").
 *
 * In a form (`action` remove), an uploaded image offers "ALT": its description for people who cannot see it (WCAG
 * 1.1.1), asked for in `ImageAltTextModal` and stored through the file API (`PATCH file/<id>`, `file.altText`). The
 * option of the administration (the core JS config's `file.upload.altText`, or the `altText` prop) turns it off, or
 * makes it required: then `checkAltTexts()`, called before the form is sent, stops it at an image without one, says
 * which and focuses its "ALT". Emits `described(item, altText)`; the owner of the items takes the text over.
 *
 * Nested in a component (`UploadField`), the list shows its `items`. Mounted as an island on a tag with
 * `data-upload-bridge` (`file\widgets\FilePreview`), the host's DOM events fill it instead, with `items` as the start;
 * see `upload/uploadBridge.js` for the events.
 *
 * @since 1.20
 */
import { announce, apiUrl, client, getConfig, i18n, log, status } from '@humhub/vue';
import { connectUploadBridge } from './upload/uploadBridge.js';
import UploadRow from './upload/UploadRow.vue';
import ImageAltTextModal from './ImageAltTextModal.vue';

// `announce()` keeps only the last message it gets within its delay: files that settle close together are said in
// one message
const ANNOUNCE_BATCH_MS = 150;

const stateOf = (item) => {
    if (item.error) {
        return 'failed';
    }

    return item.progress === null || item.progress === undefined ? 'done' : 'uploading';
};

// An uploaded image the user can describe
// The description is saved as whoever may delete the file: not one the user may not delete (`file.canDelete`)
const isDescribable = (item) => stateOf(item) === 'done' && Boolean(item.file && item.file.id)
    && item.file.canDelete !== false && String(item.file.mimeType || '').startsWith('image/');

let listCount = 0;

// The height the row's max-height transition runs to or from (`_file.scss`). None in a hidden container: the row
// then shows at once instead of staying clipped
const setRowHeight = (el) => {
    if (el.offsetHeight) {
        el.style.setProperty('--hh-file-row-height', `${el.offsetHeight}px`);
    }
};

export default {
    name: 'UploadList',
    components: { UploadRow, ImageAltTextModal },
    i18nCategories: ['FileModule.base', 'ContentModule.richtexteditor', 'base'],
    props: {
        items: { type: Array, default: () => [] },
        action: { type: String, default: 'remove', validator: (value) => ['remove', 'download'].includes(value) },
        popoverPlacement: { type: String, default: 'right' },
        // off, optional or required; the core JS config's `file.upload.altText` without it
        altText: { type: String, default: null },
    },
    emits: ['remove', 'described'],
    data() {
        return {
            // The bridge's rows, in place of `items` (island on a `data-upload-bridge` tag)
            bridgeItems: null,
            // Rows still collapsing
            leaving: 0,
            // The row whose image is being described
            describing: null,
            // The keys of the images the last check found without a description
            altMissingKeys: [],
            listNumber: ++listCount,
        };
    },
    computed: {
        rows() {
            return this.bridgeItems || this.items;
        },
        altTextMode() {
            return this.altText || (getConfig('file').upload || {}).altText || 'off';
        },
        describable() {
            return this.action === 'remove' && this.altTextMode !== 'off';
        },
        // Of the images the last check found, those still without a description
        altMissing() {
            return this.rows.filter((item) => this.altMissingKeys.includes(item.key) && isDescribable(item) && !item.file.altText);
        },
        altErrorId() {
            return `upload-list-${this.listNumber}-alt-error`;
        },
        altErrorMessage() {
            return i18n.t('FileModule.base', 'Please add an image description: {fileNames}', {
                fileNames: this.altMissing.map((item) => item.file.fileName).join(', '),
            });
        },
        // The keys and states of the rows, not their progress: what the watcher below follows
        rowStates() {
            return this.rows.map((item) => `${item.key}:${stateOf(item)}`).join('\n');
        },
    },
    watch: {
        // Before the rows are rendered: the row that goes still holds the focus
        rowStates() {
            this.handOverFocus(this.rows);
            this.announceChanges(this.rows);
            this.keys = this.rows.map((item) => item.key);
        },
    },
    created() {
        this.keys = this.items.map((item) => item.key);
        this.states = new Map(this.items.map((item) => [item.key, stateOf(item)]));
        this.announcements = [];
        this.announceTimer = null;
        this.bridge = null;
    },
    mounted() {
        const host = this.$el.parentElement;
        if (!this.$parent && host && host.hasAttribute('data-upload-bridge')) {
            this.bridge = connectUploadBridge(host, this.items, { check: () => this.checkAltTexts() });
            this.bridgeItems = this.bridge.items;
        }
    },
    beforeUnmount() {
        if (this.bridge) {
            this.bridge.disconnect();
        }
        this.flushAnnouncements();
    },
    methods: {
        // The element of a rendered row
        rowElement(key) {
            const row = (this.$refs.row || []).find((component) => component.item.key === key);

            return row ? row.$el : null;
        },
        remove(item) {
            if (this.bridge) {
                this.bridge.remove(item);
            }
            this.$emit('remove', item);
        },
        /**
         * Whether the form may be sent: with the descriptions required, every uploaded image needs one. Else the
         * list says which images lack one, and focuses the "ALT" of the first.
         *
         * @returns {boolean}
         */
        checkAltTexts() {
            if (!this.describable || this.altTextMode !== 'required') {
                return true;
            }

            const missing = this.rows.filter((item) => isDescribable(item) && !item.file.altText);
            this.altMissingKeys = missing.map((item) => item.key);
            if (!missing.length) {
                return true;
            }

            this.$nextTick(() => {
                const button = this.rowElement(missing[0].key)?.querySelector('.file-row-alt');
                if (button) {
                    button.focus();
                }
            });

            return false;
        },
        saveAltText(altText) {
            const item = this.describing;
            this.describing = null;

            client.patch(apiUrl(`file/${item.file.id}`), { data: { altText } }).then((response) => {
                const saved = response && response.altText !== undefined ? response.altText : (altText || null);
                if (this.bridge) {
                    // The bridge's rows are the list's own
                    item.file = { ...item.file, altText: saved };
                    this.bridge.describe(item);
                }
                this.$emit('described', item, saved);
            }).catch((response) => {
                // `422 {"errors": {"altText": [...]}}`, flattened onto the rejected response; the row stays as it was
                const message = response && response.status === 422 && response.errors && response.errors.altText
                    ? response.errors.altText[0]
                    : null;
                if (message) {
                    status('error', message);
                } else {
                    log.error(response, true);
                }
            });
        },
        handOverFocus(rows) {
            const active = document.activeElement;
            const remaining = new Set(rows.map((item) => item.key));
            const index = this.keys.findIndex((key) => !remaining.has(key) && this.rowElement(key)?.contains(active));
            if (index === -1) {
                return;
            }

            const removed = this.rowElement(this.keys[index]);
            const neighbour = this.keys.slice(index + 1).find((key) => remaining.has(key))
                ?? this.keys.slice(0, index).reverse().find((key) => remaining.has(key));
            if (neighbour === undefined) {
                return;
            }

            this.$nextTick(() => {
                // Unless the user has moved on meanwhile
                const current = document.activeElement;
                if (current && current !== document.body && current.isConnected && !removed.contains(current)) {
                    return;
                }

                const row = this.rowElement(neighbour);
                const target = row && (row.querySelector('.file-row-action') || row);
                if (!target) {
                    return;
                }
                if (target === row) {
                    row.setAttribute('tabindex', '-1');
                }
                target.focus({ preventScroll: true });
            });
        },
        announceChanges(rows) {
            const states = new Map();
            rows.forEach((item) => {
                const state = stateOf(item);
                const previous = this.states.get(item.key);
                const fileName = item.file && item.file.fileName;

                if (state === 'done' && previous === 'uploading') {
                    this.queueAnnouncement(i18n.t('FileModule.base', 'Uploaded {fileName}', { fileName }));
                } else if (state === 'failed' && previous !== 'failed') {
                    this.queueAnnouncement(i18n.t('FileModule.base', 'Could not upload {fileName}: {error}', {
                        fileName,
                        error: item.error,
                    }));
                }
                states.set(item.key, state);
            });
            this.states = states;
        },
        queueAnnouncement(message) {
            this.announcements.push(message);
            if (!this.announceTimer) {
                this.announceTimer = setTimeout(() => this.flushAnnouncements(), ANNOUNCE_BATCH_MS);
            }
        },
        flushAnnouncements() {
            clearTimeout(this.announceTimer);
            this.announceTimer = null;
            if (this.announcements.length) {
                announce(this.announcements.join(' '));
                this.announcements = [];
            }
        },
        // Measured without the start state and without a transition, which would otherwise start right here
        onEnter(el) {
            el.style.transition = 'none';
            el.classList.remove('file-row-enter-from');
            setRowHeight(el);
            el.classList.add('file-row-enter-from');
            void el.offsetHeight;
            el.style.transition = '';
        },
        onBeforeLeave(el) {
            setRowHeight(el);
            this.leaving++;
        },
        onLeft() {
            this.leaving--;
        },
    },
};
</script>
