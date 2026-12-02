<template>
    <div
        ref="root"
        class="select-menu picker picker-filter"
        :class="[block, { 'is-open': open, 'has-selection': hasValue, 'is-disabled': resolving, 'is-loading': resolving, 'is-multiple': multiple, 'keeps-placeholder': keepsPlaceholder, 'is-drop-up': dropUp }]"
        :style="keepsPlaceholder ? { '--hh-picker-placeholder-chars': placeholder.length } : null"
    >
        <div ref="field" class="form-control picker-field" @click="onFieldClick">
            <template v-if="multiple">
                <i v-if="icon" class="ti picker-filter-icon" :class="[icon, `${block}-icon`]" aria-hidden="true"></i>
                <span
                    v-for="chip in chips"
                    :key="chip.id"
                    class="picker-chip picker-filter-chip"
                    :class="`${block}-chip`"
                    :data-bs-toggle="chipTitle(chip) ? 'tooltip' : null"
                    :data-bs-title="chipTitle(chip)"
                >
                    <span class="picker-filter-avatar" :class="`${block}-avatar`" aria-hidden="true">
                        <slot v-if="chip.item" name="chip" :item="chip.item"></slot>
                    </span>
                    <span class="picker-chip-label">{{ chip.label }}</span>
                    <button
                        type="button"
                        class="picker-chip-remove"
                        :aria-label="removeLabel(chip.label)"
                        data-bs-toggle="tooltip"
                        :data-bs-title="removeLabel(chip.label)"
                        @click.stop="remove(chip.id)"
                    ><i class="ti ti-circle-x" aria-hidden="true"></i></button>
                </span>
            </template>
            <span
                v-else-if="hasValue && !resolving"
                class="picker-chip picker-filter-chip"
                :class="`${block}-chip`"
                :data-bs-toggle="chipTitle(chips[0]) ? 'tooltip' : null"
                :data-bs-title="chipTitle(chips[0])"
                role="group"
                :aria-label="accessibleName"
            >
                <span class="picker-filter-avatar" :class="`${block}-avatar`" aria-hidden="true">
                    <slot v-if="chips[0].item" name="chip" :item="chips[0].item"></slot>
                </span>
                <span class="picker-chip-label">{{ chips[0].label }}</span>
                <button
                    :id="inputId"
                    ref="remove"
                    type="button"
                    class="picker-chip-remove"
                    :aria-label="removeLabel(chips[0].label)"
                    data-bs-toggle="tooltip"
                    :data-bs-title="removeLabel(chips[0].label)"
                    @click.stop="remove(chips[0].id)"
                ><i class="ti ti-circle-x" aria-hidden="true"></i></button>
            </span>
            <i v-if="!multiple && !(hasValue && !resolving) && icon" class="ti picker-filter-icon" :class="[icon, `${block}-icon`]" aria-hidden="true"></i>
            <input
                v-if="multiple || !(hasValue && !resolving)"
                :id="inputId"
                ref="input"
                type="text"
                class="picker-input"
                role="combobox"
                autocomplete="off"
                spellcheck="false"
                autocapitalize="off"
                aria-autocomplete="list"
                :aria-expanded="open ? 'true' : 'false'"
                :aria-controls="listboxId"
                :aria-activedescendant="activeDescendant"
                :aria-label="accessibleName"
                :aria-busy="resolving || searching || loadingSuggestions ? 'true' : null"
                :placeholder="multiple && hasValue && !keepPlaceholder ? '' : placeholder"
                :value="query"
                :disabled="resolving"
                @input="onInput"
                @keydown="onKeydown"
                @focus="onFocus"
            >
        </div>
        <span v-if="resolving" class="spinner-border spinner-border-sm select-menu-spinner" aria-hidden="true"></span>
        <ul
            :id="listboxId"
            ref="listbox"
            class="dropdown-menu select-menu-drawer"
            :class="{ show: open }"
            data-bs-popper="static"
            role="listbox"
            :aria-label="accessibleName"
            :aria-busy="searching || loadingSuggestions ? 'true' : null"
        >
            <li
                v-for="(result, index) in results"
                :id="optionId(index)"
                :key="idOf(result.id)"
                class="dropdown-item select-menu-option picker-filter-option"
                :class="[`${block}-option`, { 'is-focused': index === activeIndex }]"
                role="option"
                :aria-selected="index === activeIndex ? 'true' : 'false'"
                @pointerdown.prevent
                @click="choose(result)"
                @mousemove="activeIndex = index"
            >
                <span class="picker-filter-avatar" :class="`${block}-avatar`" aria-hidden="true">
                    <slot name="option" :item="result"></slot>
                </span>
                <span class="picker-filter-name" :class="`${block}-name`">{{ itemLabel(result) }}</span>
                <span v-if="$slots['option-detail']" class="picker-filter-detail" :class="`${block}-detail`">
                    <span class="visually-hidden">, </span>
                    <slot name="option-detail" :item="result"></slot>
                </span>
            </li>
            <li v-if="feedback" class="dropdown-item-text select-menu-feedback" role="presentation">{{ feedback }}</li>
        </ul>
        <span class="visually-hidden" role="status">{{ open ? (feedback || '') : '' }}</span>
    </div>
</template>

<script>
import { client, i18n, log } from '@humhub/vue';
import comboboxMixin from './picker/comboboxMixin.js';
import { TEXT_DEBOUNCE_MS } from './FilterBar.vue';

/**
 * The typing pause before a search: the one of `FilterBar`'s text filters, so typing into any
 * filter of a bar feels the same.
 */
export const SEARCH_DEBOUNCE_MS = TEXT_DEBOUNCE_MS;

/**
 * The most suggestions one search shows (passed to `search()` as its page size).
 */
export const MAX_SUGGESTIONS = 8;

let uid = 0;

const idOf = (value) => (value === null || value === undefined ? '' : String(value));

// A record id as the server takes it: a positive integer, without a sign or leading zeros.
const ID_PATTERN = /^[1-9]\d*$/;

/**
 * The shared combobox of the filter types whose value is one or several record ids, searched by
 * name — `<picker-filter-control>`, a core component, registered globally like every top-level
 * one of `protected/humhub/vue/`. The user module's `UserFilterControl` (the `user` type), the
 * space module's `SpaceFilterControl` (the `space` type) and the topic module's
 * `TopicFilterControl` (the `topic` type) are built on it, each supplying the requests, the label
 * of an item and its image.
 *
 * A module builds a filter type of its own the same way: a top-level component of its `vue/`
 * (say `TopicFilterControl.vue`) that takes the filter-type contract (`filter`, `modelValue`,
 * `inputId`, emitting `update:modelValue`), renders `<PickerFilterControl>` by name — resolved
 * from the global registry, never imported, so the core stays in the core bundle — passing
 * those through with its `search(text, pageSize)`, `resolve(ids)`, `itemLabel`, `icon` and
 * `block` (and `multiple` from the definition), fills the `option`/`chip` slots with the image
 * of an item, and is registered as the type in the module's `vue/index.js`
 * (`registerFilterType('topic', 'TopicFilterControl')`); the PHP side is a filter whose
 * definition has that `type`.
 *
 * After the WAI-ARIA combobox pattern, styled as a `FilterPicker` (`.select-menu`, `.picker`,
 * `.picker-filter` in `_filter-bar.scss`, plus the control's own `block` class and its
 * `<block>-icon|chip|avatar|option|name|detail` element classes):
 *
 * - Props: `filter` (the definition: `placeholder`, else `label`, as placeholder; `label` as
 *   accessible name), `modelValue` (an id as a string, `''` for none; with `multiple` an array
 *   of them, `[]` for none — the values `FilterBar` reads from the URL), `inputId` (the id of
 *   the focusable control), `multiple`, `search(text, pageSize)` and `resolve(ids)` (each a
 *   `Promise` of the items, `{ id, … }`; `resolve()` must answer every id it knows — page size
 *   `ids.length`), `itemLabel(item)`, `itemTitle(item)` (optional: a chip's tooltip, none when
 *   it answers nothing), `icon` (a Tabler class leading the field),
 *   `block`, `keepPlaceholder` (with `multiple`: the placeholder stays next to the chips — an
 *   invitation to add one more, "Add a space…" —, the field at least as wide as it; off by
 *   default, as in a filter bar the placeholder is the "all" state — "Any space" — that a
 *   chosen item ends). Emits `update:modelValue` with the new value (ids as strings).
 * - Search: a typed text (trimmed, not empty) is searched after `SEARCH_DEBOUNCE_MS`; only the
 *   answer to the latest text is shown, its first suggestion active; with `multiple` the chosen
 *   items are not suggested again.
 * - Suggestions without a text: with the definition's `props.suggestionsUrl` (put there by a
 *   list whose PHP filter has `suggest` — see `HasSuggestions`) the empty field lists what that
 *   URL answers (`{results: [...]}`, items in the shape `search()` answers) as soon as it gets
 *   the focus (a click, Tab, ArrowDown) and again once a typed text is deleted; the chosen ones
 *   are left out. Requested once, when first needed ("Loading..." meanwhile), and kept. None of
 *   them is active until ArrowDown (or the pointer) moves to one: nothing typed asks for the
 *   first. Without the URL the field lists nothing until a text is typed. A suggestion is the `option` slot (an image), the label and
 *   the `option-detail` slot (after the label in a `.picker-filter-detail`, behind a
 *   visually hidden comma, so part of the option's accessible name — the container of a
 *   topic, say).
 * - Without `multiple`: a search field without a value, a chip (the `chip` slot, the label, a
 *   remove X — the focusable control then — which empties the value and returns the focus to the
 *   search field) with one, a `group` named after the filter's `label`. With `multiple`: a chip
 *   per chosen item followed by the search field; choosing appends, an X removes that one and
 *   returns the focus to the search field.
 * - Ids the control has not seen among its suggestions (from the page URL) are resolved with one
 *   `resolve()` of all of them — the field is disabled with a spinner meanwhile —; ids the
 *   answer does not name are dropped (the remaining ones are emitted), what is no id at all (a
 *   positive integer) at once, without a request.
 * - Keyboard: ArrowDown/ArrowUp open the listbox and, like Home/End, move the active suggestion
 *   (`aria-activedescendant`, `aria-selected`; the focus stays in the input), Enter chooses it,
 *   Escape closes the listbox and, pressed again, drops the typed text, Tab closes it and moves
 *   on. A click outside closes it.
 * - A failed request is logged; the control stays usable (an id it could not resolve shows as
 *   the id, and can be removed).
 *
 * Its messages are of the `base` category (those of `FilterPicker`), which every page with a
 * filter bar loads already.
 *
 * @since 1.20
 */
export default {
    name: 'PickerFilterControl',
    mixins: [comboboxMixin],
    props: {
        filter: { type: Object, required: true },
        modelValue: { type: [String, Number, Array], default: '' },
        inputId: { type: String, default: null },
        multiple: { type: Boolean, default: false },
        search: { type: Function, required: true },
        resolve: { type: Function, required: true },
        itemLabel: { type: Function, required: true },
        itemTitle: { type: Function, default: null },
        icon: { type: String, default: null },
        block: { type: String, required: true },
        keepPlaceholder: { type: Boolean, default: false },
    },
    emits: ['update:modelValue'],
    data() {
        return {
            query: '',
            results: [],
            searching: false,
            // The suggestions for an empty field are being loaded
            loadingSuggestions: false,
            resolving: false,
            // Items seen among the suggestions or resolved, by id: a value of them needs no request.
            known: {},
            listboxId: `picker-filter-${++uid}-listbox`,
        };
    },
    computed: {
        ids() {
            const value = this.modelValue;
            if (Array.isArray(value)) {
                return value.map(idOf).filter((id) => id !== '');
            }
            const id = idOf(value);
            if (id === '') {
                return [];
            }
            return this.multiple ? id.split(',').filter((part) => part !== '') : [id];
        },
        // The comparable form of the value, watched instead of the (new with every change) array.
        valueKey() {
            return this.ids.join(',');
        },
        hasValue() {
            return this.ids.length > 0;
        },
        chips() {
            return this.ids
                .map((id) => ({ id, item: this.known[id] || null }))
                // While resolving, an id not known yet is not shown as a bare number.
                .filter((chip) => chip.item || !this.resolving)
                .map((chip) => ({ ...chip, label: chip.item ? this.itemLabel(chip.item) : chip.id }));
        },
        term() {
            return this.query.trim();
        },
        // Where the list's suggestions for an empty field load from (see "Suggestions without a text").
        suggestionsUrl() {
            return this.filter.props?.suggestionsUrl || null;
        },
        placeholder() {
            return this.filter.placeholder || this.filter.label || '';
        },
        // With chips the placeholder stays: the field keeps room for it (`.keeps-placeholder`).
        keepsPlaceholder() {
            return this.keepPlaceholder && this.multiple && this.hasValue && this.placeholder !== '';
        },
        accessibleName() {
            return this.filter.label || this.filter.placeholder || null;
        },
        comboboxOptions() {
            return this.results;
        },
        activeDescendant() {
            return this.open && this.activeIndex >= 0 && this.activeIndex < this.results.length ? this.optionId(this.activeIndex) : null;
        },
        feedback() {
            if (this.results.length) {
                return null;
            }
            return this.searching || this.loadingSuggestions ? i18n.t('base', 'Loading...') : i18n.t('base', 'No results found!');
        },
    },
    watch: {
        comboboxOptions() {
            this.$nextTick(() => this.placeDrawer());
        },
        valueKey() {
            this.show();
            if (this.pendingFocus) {
                // After a choice (single: the chip's X) or a removal (the input): whichever the
                // applied value renders keeps the focus in the control.
                this.pendingFocus = false;
                this.$nextTick(() => {
                    this.quietFocus = true;
                    (this.$refs.input || this.$refs.remove)?.focus();
                    this.quietFocus = false;
                });
            }
        },
    },
    created() {
        // The suggestions, once loaded (`null` before).
        this.suggested = null;
        this.suggestSeq = 0;
        this.searchSeq = 0;
        this.resolveSeq = 0;
        this.searchTimer = null;
        this.pendingFocus = false;
        // The focus the control moves itself (after a choice or a removal) lists no suggestions.
        this.quietFocus = false;
        // Not an immediate watcher: that would run before the fields above exist.
        this.show();
    },
    beforeUnmount() {
        clearTimeout(this.searchTimer);
        // A late answer of a search or a resolve is stale: it must neither open the list (and
        // bind document listeners of an instance that is gone) nor emit.
        this.searchSeq++;
        this.resolveSeq++;
        this.suggestSeq++;
    },
    methods: {
        idOf,
        chipTitle(chip) {
            return (chip.item && this.itemTitle && this.itemTitle(chip.item)) || null;
        },
        removeLabel(label) {
            return i18n.t('base', 'Remove {label}', { label });
        },
        emitIds(ids) {
            this.$emit('update:modelValue', this.multiple ? ids : (ids[0] ?? ''));
        },
        // The items a (new) value names: known, resolved, or dropped.
        show() {
            // A resolve of an older value is of no use any more.
            this.resolveSeq++;
            this.resolving = false;
            const ids = this.ids;
            const valid = ids.filter((id) => ID_PATTERN.test(id));
            if (valid.length !== ids.length) {
                // No record id at all (a mangled link): the server would refuse it, no need to ask.
                this.emitIds(valid);
                return;
            }
            const unknown = ids.filter((id) => !this.known[id]);
            if (unknown.length) {
                this.resolveIds(ids, unknown);
            }
        },
        resolveIds(ids, unknown) {
            const seq = this.resolveSeq;
            this.resolving = true;
            this.resolve(unknown).then((items) => {
                if (seq !== this.resolveSeq) {
                    return;
                }
                (items || []).forEach((item) => (this.known[idOf(item.id)] = item));
                const missing = unknown.filter((id) => !this.known[id]);
                if (missing.length) {
                    // Nothing the caller may see: the server would refuse these ids.
                    this.emitIds(ids.filter((id) => !missing.includes(id)));
                }
            }).catch((response) => {
                if (seq === this.resolveSeq) {
                    log.error(response);
                }
            }).finally(() => {
                if (seq === this.resolveSeq) {
                    this.resolving = false;
                }
            });
        },
        onFieldClick() {
            if (!this.resolving) {
                this.$refs.input?.focus();
            }
        },
        onInput(event) {
            this.query = event.target.value;
            this.runSearch();
            if (this.term === '') {
                this.suggest();
            }
        },
        onFocus() {
            if (!this.quietFocus && this.term === '') {
                this.suggest();
            }
        },
        // Lists the suggestions for an empty field, the chosen ones left out (loaded first, when
        // that is still to do); none: closed.
        suggest() {
            if (!this.suggestionsUrl) {
                this.close();
                return;
            }
            if (this.suggested === null) {
                this.loadSuggestions();
                return;
            }
            const chosen = this.ids;
            this.results = this.suggested.filter((item) => !chosen.includes(idOf(item.id)));
            if (!this.results.length) {
                this.close();
                return;
            }
            // None active: nothing was typed that one of them would answer - ArrowDown starts.
            this.activeIndex = -1;
            this.openListbox();
        },
        loadSuggestions() {
            if (this.loadingSuggestions) {
                return;
            }
            const seq = ++this.suggestSeq;
            this.loadingSuggestions = true;
            this.results = [];
            this.openListbox();
            client.get(this.suggestionsUrl).then((response) => {
                if (seq === this.suggestSeq) {
                    this.suggested = response.results || [];
                    this.suggested.forEach((item) => (this.known[idOf(item.id)] = item));
                }
            }).catch((response) => {
                if (seq === this.suggestSeq) {
                    log.error(response);
                    this.suggested = [];
                }
            }).finally(() => {
                if (seq !== this.suggestSeq) {
                    return;
                }
                this.loadingSuggestions = false;
                // Still waiting for them: nothing typed meanwhile, the list not closed.
                if (this.open && this.term === '') {
                    this.suggest();
                }
            });
        },
        openListbox() {
            if (!this.open) {
                this.open = true;
                this.bindOutside();
            }
        },
        runSearch() {
            clearTimeout(this.searchTimer);
            // From now on an answer to what was typed before is stale.
            const seq = ++this.searchSeq;
            const term = this.term;
            if (term === '') {
                this.searching = false;
                this.results = [];
                this.close();
                return;
            }
            this.searching = true;
            this.searchTimer = setTimeout(() => this.load(term, seq), SEARCH_DEBOUNCE_MS);
        },
        load(term, seq) {
            this.search(term, MAX_SUGGESTIONS).then((items) => {
                if (seq !== this.searchSeq) {
                    return;
                }
                const chosen = this.multiple ? this.ids : [];
                this.results = (items || []).filter((item) => !chosen.includes(idOf(item.id)));
                this.results.forEach((item) => (this.known[idOf(item.id)] = item));
                // Newer suggestions while open: the active one of the older is gone.
                this.activeIndex = this.results.length ? 0 : -1;
            }).catch((response) => {
                if (seq !== this.searchSeq) {
                    return;
                }
                log.error(response);
                this.results = [];
                this.activeIndex = -1;
            }).finally(() => {
                if (seq === this.searchSeq) {
                    this.searching = false;
                    this.openList();
                }
            });
        },
        openList() {
            if (this.open) {
                return;
            }
            if (this.term === '') {
                this.suggest();
                return;
            }
            this.open = true;
            this.activeIndex = this.results.length ? 0 : -1;
            this.bindOutside();
        },
        close() {
            if (!this.open) {
                return;
            }
            this.open = false;
            this.activeIndex = -1;
            this.unbindOutside();
        },
        choose(item) {
            clearTimeout(this.searchTimer);
            this.searchSeq++;
            this.searching = false;
            const id = idOf(item.id);
            this.known[id] = item;
            this.query = '';
            this.results = [];
            this.close();
            const ids = this.multiple ? (this.ids.includes(id) ? this.ids : [...this.ids, id]) : [id];
            this.pendingFocus = ids.join(',') !== this.valueKey;
            this.emitIds(ids);
        },
        remove(id) {
            // The input is back (single) or stays focused (multiple) once the owner applied the value.
            this.pendingFocus = true;
            this.emitIds(this.ids.filter((entry) => entry !== id));
        },
        // Overrides the mixin's: an index below the first clamps to it instead of being ignored.
        moveTo(index) {
            if (!this.results.length) {
                return;
            }
            this.activeIndex = Math.max(0, Math.min(index, this.results.length - 1));
            this.$nextTick(() => this.scrollActiveIntoView());
        },
        onKeydown(event) {
            const last = this.results.length - 1;
            switch (event.key) {
                case 'ArrowDown':
                case 'ArrowUp':
                    event.preventDefault();
                    if (!this.open) {
                        this.openList();
                        if (event.key === 'ArrowUp') {
                            this.moveTo(last);
                        }
                    } else {
                        this.moveTo(this.activeIndex + (event.key === 'ArrowDown' ? 1 : -1));
                    }
                    break;
                case 'PageDown':
                case 'PageUp':
                    if (this.open && this.results.length) {
                        event.preventDefault();
                        this.movePage(event.key === 'PageDown' ? 1 : -1);
                    }
                    break;
                case 'Home':
                case 'End':
                    if (this.open && this.results.length) {
                        event.preventDefault();
                        this.moveTo(event.key === 'Home' ? 0 : last);
                    }
                    break;
                case 'Enter':
                    if (this.open) {
                        event.preventDefault();
                        const active = this.results[this.activeIndex];
                        if (active) {
                            this.choose(active);
                        }
                    }
                    break;
                case 'Escape':
                    if (this.open || this.query !== '') {
                        // Handled here: a surrounding panel must not close as well.
                        event.preventDefault();
                        event.stopPropagation();
                        if (this.open) {
                            this.close();
                        } else {
                            this.query = '';
                            this.runSearch();
                        }
                    }
                    break;
                case 'Tab':
                    this.close();
                    break;
                default:
            }
        },
    },
};
</script>
