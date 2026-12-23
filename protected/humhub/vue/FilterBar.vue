<template>
    <div class="filter-bar">
        <form
            :id="barId"
            ref="bar"
            class="filter-bar-body"
            :class="{ 'is-open': open, 'is-collapsing': collapsing, 'is-animating': animating }"
            role="search"
            @submit.prevent
        >
            <template v-for="entry in rowEntries" :key="entry.key">
                <div
                    v-if="entry.filter && hasControl(entry.filter)"
                    :class="itemClass(entry.filter)"
                    :data-filter-bar-key="entry.filter.key"
                    :data-filter-bar-keep="entry.keep ? '' : null"
                    :data-filter-bar-extra="entry.extra ? '' : null"
                >
                    <slot :name="`filter-${entry.filter.key}`" :filter="entry.filter" :value="draft[entry.filter.key]" :update="(value) => update(entry.filter.key, value)">
                        <FilterControl
                            :filter="entry.filter"
                            :model-value="draft[entry.filter.key]"
                            :input-id="inputId(entry.filter)"
                            :options="optionsOf(entry.filter)"
                            :loading="isLoading(entry.filter)"
                            :component="customType(entry.filter)"
                            :reload-key="optionsVersion"
                            @update:model-value="update(entry.filter.key, $event)"
                        />
                    </slot>
                </div>
                <span v-else-if="entry.key === 'break'" class="filter-bar-break" aria-hidden="true"></span>
                <button
                    v-else-if="entry.key === 'toggle'"
                    ref="toggle"
                    type="button"
                    class="btn btn-ghost btn-icon-only filter-bar-toggle"
                    :class="{ 'is-active': open, 'is-unused': !extraKeys.length }"
                    data-filter-bar-toggle
                    :aria-expanded="open ? 'true' : 'false'"
                    :aria-controls="barId"
                    :aria-label="compact ? funnelLabel : null"
                    :data-bs-toggle="compact ? 'tooltip' : null"
                    :data-bs-title="compact ? toggleTooltip : null"
                    @click="setOpen(!open)"
                >
                    <i class="ti ti-filter" aria-hidden="true"></i>
                    <span ref="toggleLabel" class="filter-bar-toggle-label">{{ toggleLabel }}</span>
                    <span class="badge badge-accent filter-bar-count" :class="{ 'is-empty': !extraCount }" aria-hidden="true">{{ extraCount }}</span>
                    <span v-if="extraCount" class="visually-hidden">{{ extraCountLabel }}</span>
                </button>
            </template>
            <Transition name="filter-bar-clear">
                <button
                    v-if="resettable"
                    ref="clear"
                    type="button"
                    class="btn btn-ghost btn-icon-only filter-bar-clear"
                    data-filter-bar-clear
                    :aria-label="resetLabel"
                    data-bs-toggle="tooltip"
                    :data-bs-title="resetLabel"
                    @click="reset"
                ><i class="ti ti-x" aria-hidden="true"></i></button>
            </Transition>
        </form>
    </div>
</template>

<script>

import { client, i18n, isRegistered, log } from '@humhub/vue';
import { getFilterType } from './runtime/registry/filterTypes.js';
import FilterControl from './filter/FilterControl.vue';
import {
    defaultValue, defaultValues, fixedSignature, isDefault, readValues, sanitizeValue, sanitizeValues, writeQuery,
} from './filter/filterQuery.js';

export const TEXT_DEBOUNCE_MS = 300;

const ANIMATION_MS = 300;

const CORE_TYPES = ['text', 'select', 'picker', 'tags', 'checkbox', 'daterange'];

let uid = 0;

// The user's accessibility option (`<html data-hh-motion>`), else the system setting
const reducedMotion = () => {
    const motion = document.documentElement.getAttribute('data-hh-motion');
    return motion ? motion === 'reduce' : typeof window.matchMedia === 'function'
        && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
};

const same = (keys, a, b) => keys.every((key) => JSON.stringify(a?.[key]) === JSON.stringify(b?.[key]));

const keysOf = (filters, fixed) => [...new Set([...filters.map((filter) => filter.key), ...Object.keys(fixed || {})])];

// A key as it may appear in an id or class: `fields[city]` (a bracket key, as the People
// directory's profile field filters have) becomes `fields-city`.
const keySlug = (filter) => String(filter.key).replace(/[^A-Za-z0-9_-]+/g, '-').replace(/^-+|-+$/g, '');

/**
 * A filter bar (after the design system's `filter-bar-body`): renders a list's filter definitions
 * (`humhub\components\listing\FilterDefinition`) as a form of its own — nothing is submitted.
 * It keeps the values the controls show (`draft`) apart from the **applied** ones, which are its
 * `v-model`: `update:modelValue` is emitted with a new values object only once a change is
 * applied, so the owner reloads on every emit and never has to debounce itself. Used inside a
 * `PageHeader`, by `EntityBrowser` or on its own (e.g. a file list's filters).
 *
 * - Initial values: `modelValue` (missing keys at their defaults), overridden by what the page
 *   URL carries (`syncUrl`). When they differ from `modelValue`, they are emitted at once, while
 *   the bar is created — an owner can therefore start from `{}` and load in `mounted()`.
 * - A value a filter cannot offer (a `select`/`picker`/`tags` value that is none of the static `options`
 *   of a filter without `optionsUrl`, e.g. from a stale link) is dropped wherever values enter
 *   the bar: the page URL, `modelValue`, `setFilter()` (see `sanitizeValue()` of
 *   `filter/filterQuery.js`).
 * - URL sync (`syncUrl`, default `true`): applied values are written back with
 *   `history.replaceState` (defaults omitted, other parameters kept, no history entries, so
 *   nothing competes with PJAX's `popstate`; PJAX's own `history.state.url` is kept current).
 *   Never in a dialog (an island inside a `.modal`): the bar neither reads nor writes the page's
 *   address there.
 * - Text filters apply after `TEXT_DEBOUNCE_MS`, all others at once. A hidden filter is dropped
 *   as soon as a visible one changes.
 * - A `modelValue` changed from outside (to something other than the applied values) replaces
 *   the shown and applied values, without an emit.
 * - `fixed` (`{ key: value }`): values set by the embedding page or component (a picker's
 *   `spaceId`) — part of every emitted value object, never rendered, never read from or
 *   written to the URL, never counted as set, kept by "clear all"; a definition whose key is
 *   fixed is not rendered either. A changed `fixed` (by content, not identity) applies at once; a
 *   key removed from it is reset to its filter's default, or dropped when it is no filter.
 * - Filter types: `text` a search field with a search icon (`placeholder`, else `label`, as
 *   placeholder; `label` as accessible name); `select` a `FilterSelect` — its placeholder is the
 *   "all" state: `placeholder`, else the label of a static option with the empty value (which
 *   is not listed), else `label`. With `optionsUrl` it loads further options
 *   (`{results: [{id, name, count?}]}`) after the static `options` and stays disabled (spinner)
 *   until they are there; a failed load leaves it usable with the static options only. `picker`
 *   a `FilterPicker`, a searchable combobox (`multiple`: chips, the value an array) whose
 *   suggestions are the static `options` matched in the browser and those `optionsUrl` answers
 *   — its first page when opened, `optionsUrl` + `q=<typed text>` while typing —, loaded by the
 *   picker itself; with `custom` (single-choice) the typed text can be applied as the value too
 *   (`allowCustom`). `tags`
 *   toggle buttons; with `multiple` the option with the empty value is "All" and clears them.
 *   `checkbox` a check box. `daterange` two date fields, From and To (`FilterDateRange`), the
 *   value one string `from..to` (ISO dates, an open end left empty); applied at once. Any other type is rendered by the component registered for it
 *   (`registerFilterType()`, see `FilterControl`); an unregistered type renders nothing (logged
 *   at debug level), its value is still URL-synced and emitted. `wide` makes an item take a
 *   full row.
 * - Slot `filter-<key>` (`{ filter, value, update }`) replaces one filter's control (inside its
 *   `.filter-bar-item` cell), whatever its type; `update(value)` goes through the same apply
 *   logic.
 * - A ghost "clear all filters" X slides in at the end of the row while a visible filter differs
 *   from its default, and resets every filter to its default.
 * - One row: when the filters need more than one, those that don't fit (`data-filter-bar-extra`)
 *   fold behind a toggle that ends the row ("More filters", or "Filters" beside the search field
 *   alone; `aria-expanded`) and expands the bar with a height animation. The filters keep their
 *   order, so a list puts its most relevant ones first; the first text filter always stays. The
 *   toggle shows how many of the filters behind it are set. What fits is measured
 *   (`measure()`), again with every change of the bar's size or filters.
 * - Narrow widths (a container query on `.filter-bar`, so it follows the space the bar really has,
 *   not the viewport): only the first text filter stays, and the toggle is a funnel icon ("Show
 *   filters" / "Hide filters"). The SCSS owns the breakpoint and tells it with
 *   `--hh-filter-bar-compact`.
 * - `idPrefix`: prefix of the controls' ids (`<idPrefix>-<key>`). A key may be a bracket key
 *   (`fields[city]`): it travels as is (page URL, request), while the ids and the item's
 *   `form-search-filter-<key>` class carry it as a slug (`fields-city`).
 * - Instance API (template ref): `setFilter(key, value, { add })` sets one filter from outside
 *   the bar (applied like a change in the bar but at once — also a text filter, whose pending
 *   debounce it cancels, applying whatever else was typed with it; returns `false` for an
 *   unknown or fixed key); with `add: true` the value (one or an array) is added to what a
 *   multiple filter holds instead of replacing it (a card's tag narrowing a tag picker).
 *   `reloadOptions()` re-runs every `optionsUrl` filter's load (a picker drops what it loaded
 *   and loads again when used), for when something outside the bar changed what the options
 *   (or their counts) should be.
 *
 * @since 1.20
 */
export default {
    name: 'FilterBar',
    components: { FilterControl },
    props: {
        filters: { type: Array, required: true },
        modelValue: { type: Object, default: () => ({}) },
        syncUrl: { type: Boolean, default: true },
        idPrefix: { type: String, default: 'filter' },
        /**
         * Values set by the embedding page or component: sent, not rendered, not URL-synced.
         * @since 1.20
         */
        fixed: { type: Object, default: () => ({}) },
    },
    emits: ['update:modelValue'],
    inject: {
        // The island this bar is part of (runtime/mount.js)
        islandElement: { default: null },
    },
    data() {
        const own = this.filters.filter((filter) => !Object.hasOwn(this.fixed, filter.key));
        const base = sanitizeValues(own, { ...defaultValues(this.filters), ...this.modelValue });
        const initial = { ...(this.syncsUrl() ? readValues(own, window.location.search, base) : base), ...this.fixed };
        return {
            draft: initial,
            remoteOptions: {},
            loading: {},
            // Counted up by `reloadOptions()`: the pickers drop the suggestions they loaded.
            optionsVersion: 0,
            open: false,
            // Set by `measure()`: the filters behind the toggle, and whether the bar is narrow.
            extraKeys: [],
            compact: false,
            collapsing: false,
            animating: false,
            barId: `filter-bar-${++uid}`,
        };
    },
    computed: {
        // The filters the bar owns: every definition whose key is not fixed.
        ownFilters() {
            return this.filters.filter((filter) => !Object.hasOwn(this.fixed, filter.key));
        },
        visibleFilters() {
            return this.ownFilters.filter((filter) => !filter.hidden);
        },
        // The filter that always stays: the first search field.
        keepFilter() {
            return this.visibleFilters.find((filter) => filter.type === 'text') || null;
        },
        rowFilters() {
            return this.visibleFilters.filter((filter) => !this.extraKeys.includes(filter.key));
        },
        extraFilters() {
            return this.visibleFilters.filter((filter) => this.extraKeys.includes(filter.key));
        },
        // The row, the toggle, then what it reveals: it stays in place when the bar opens.
        rowEntries() {
            const entry = (filter, extra) => ({ key: `filter-${filter.key}`, filter, extra, keep: filter === this.keepFilter });
            return [
                ...this.rowFilters.map((filter) => entry(filter, false)),
                // Unused while everything fits, but there to be measured
                ...(this.visibleFilters.some((filter) => filter !== this.keepFilter) ? [{ key: 'toggle', filter: null }] : []),
                // What the toggle reveals starts a line of its own, whatever room the row has left
                { key: 'break', filter: null },
                ...this.extraFilters.map((filter) => entry(filter, true)),
            ];
        },
        resettable() {
            return this.visibleFilters.some((filter) => !isDefault(filter, this.draft[filter.key]));
        },
        // The set filters behind the toggle
        extraCount() {
            return this.extraFilters.filter((filter) => !isDefault(filter, this.draft[filter.key])).length;
        },
        resetLabel() {
            return i18n.t('base', 'Clear all filters');
        },
        toggleTooltip() {
            return this.open ? i18n.t('base', 'Hide filters') : i18n.t('base', 'Show filters');
        },
        // The name of the funnel icon, with the count its badge shows
        funnelLabel() {
            return this.extraCount ? `${this.toggleTooltip}, ${this.extraCountLabel}` : this.toggleTooltip;
        },
        toggleLabel() {
            return this.rowFilters.some((filter) => filter !== this.keepFilter) ? i18n.t('base', 'More filters') : i18n.t('base', 'Filters');
        },
        extraCountLabel() {
            return i18n.t('base', '{count} active', { count: this.extraCount });
        },
    },
    watch: {
        draft: 'onDraftChange',
        visibleFilters: { flush: 'post', handler: 'measure' },
        modelValue(value) {
            if (!same(keysOf(this.filters, this.fixed), { ...value, ...this.fixed }, this.applied)) {
                clearTimeout(this.debounceTimer);
                this.applied = { ...sanitizeValues(this.ownFilters, { ...defaultValues(this.filters), ...value }), ...this.fixed };
                this.draft = { ...this.applied };
                this.writeUrl();
                if (!same(keysOf(this.filters, this.fixed), { ...value, ...this.fixed }, this.applied)) {
                    // A value the bar cannot offer was dropped - the owner has to load without it.
                    this.$emit('update:modelValue', { ...this.applied });
                }
            }
        },
        fixed: {
            deep: true,
            handler(value) {
                // Only a real change: an inline `:fixed="{…}"` is a new object with every render.
                const signature = fixedSignature(value);
                if (signature === this.fixedSignature) {
                    return;
                }
                const removed = Object.keys(this.appliedFixed).filter((key) => !Object.hasOwn(value, key));
                this.fixedSignature = signature;
                this.appliedFixed = { ...value };
                const draft = { ...this.draft, ...value };
                // A key no longer fixed: back to its filter's default (the bar owns it now), or gone.
                removed.forEach((key) => {
                    const filter = this.filters.find((candidate) => candidate.key === key);
                    if (filter) {
                        draft[key] = defaultValue(filter);
                    } else {
                        delete draft[key];
                    }
                });
                this.draft = draft;
                // Applied (and emitted) even when no filter value changed - e.g. a removed key
                // that is no filter -, so the embedding list always reloads.
                this.apply();
            },
        },
    },
    created() {
        this.debounceTimer = null;
        // Set by `setFilter()` until its change is applied: applied at once, never debounced.
        this.applyNow = false;
        // The filter types already reported as unregistered, so a render loop logs each once.
        this.reportedTypes = new Set();
        this.fixedSignature = fixedSignature(this.fixed);
        this.appliedFixed = { ...this.fixed };
        this.applied = { ...this.draft };
        if (!same(keysOf(this.filters, this.fixed), this.applied, this.modelValue)) {
            this.$emit('update:modelValue', { ...this.applied });
        }
        this.reloadOptions();
    },
    mounted() {
        this.measure();
        if (typeof ResizeObserver === 'function') {
            this.resizeObserver = new ResizeObserver(() => this.measure());
            this.resizeObserver.observe(this.$refs.bar);
        }
    },
    beforeUnmount() {
        clearTimeout(this.debounceTimer);
        clearTimeout(this.settleTimer);
        clearTimeout(this.flipTimer);
        this.resizeObserver?.disconnect();
    },
    methods: {
        setFilter(key, value, { add = false } = {}) {
            const filter = this.ownFilters.find((candidate) => candidate.key === key);
            if (!filter) {
                return false;
            }
            if (add && Array.isArray(this.draft[key])) {
                // Added to what a multiple filter holds, each value once.
                const current = this.draft[key];
                const added = (Array.isArray(value) ? value : [value]).map(String).filter((entry) => entry !== '' && !current.includes(entry));
                value = [...current, ...added];
            }
            // Set from outside the bar (e.g. a card's tag): nobody is typing, so the text
            // debounce does not apply — see `onDraftChange()`.
            this.applyNow = true;
            this.update(key, sanitizeValue(filter, value));
            return true;
        },
        reset() {
            // A click, not typing: applied at once, also when only a text filter was set.
            this.applyNow = true;
            this.draft = { ...defaultValues(this.filters), ...this.fixed };
        },
        reloadOptions() {
            // A picker loads its suggestions itself, when opened and as typed.
            this.ownFilters.filter((filter) => filter.optionsUrl && filter.type !== 'picker').forEach((filter) => this.loadOptions(filter));
            this.optionsVersion++;
        },
        inputId(filter) {
            return `${this.idPrefix}-${keySlug(filter)}`;
        },
        itemClass(filter) {
            return ['filter-bar-item', `filter-bar-item-${filter.type}`, `form-search-filter-${keySlug(filter)}`, { 'filter-bar-item-wide': filter.wide }];
        },
        // The component registered for a filter's type, once both halves of the registration
        // are there (read from the reactive registry, so a late registration re-renders the bar).
        customType(filter) {
            if (CORE_TYPES.includes(filter.type)) {
                return null;
            }
            const name = getFilterType(filter.type);
            return name && isRegistered(name) ? name : null;
        },
        // `$slots` is not reactive, so this is called from the template, not a computed.
        hasControl(filter) {
            if (CORE_TYPES.includes(filter.type) || this.$slots[`filter-${filter.key}`] || this.customType(filter)) {
                return true;
            }
            if (!this.reportedTypes.has(filter.type)) {
                this.reportedTypes.add(filter.type);
                log.debug(`FilterBar: no component is registered for the filter type "${filter.type}" (filter "${filter.key}") — not rendered`);
            }
            return false;
        },
        loadOptions(filter) {
            this.loading[filter.key] = true;
            client.get(filter.optionsUrl).then((response) => {
                this.remoteOptions[filter.key] = (response.results || []).map((option) => ({
                    value: String(option.id),
                    label: option.count !== undefined && option.count !== null ? `${option.name} (${option.count})` : option.name,
                }));
            }).catch((response) => {
                log.error(response);
            }).finally(() => {
                this.loading[filter.key] = false;
            });
        },
        isLoading(filter) {
            return this.loading[filter.key] === true;
        },
        optionsOf(filter) {
            return [...(filter.options || []), ...(this.remoteOptions[filter.key] || [])];
        },
        update(key, value) {
            this.draft = { ...this.draft, [key]: value };
        },
        onDraftChange(values) {
            // Cleared unconditionally, before the "nothing changed" early return: a value typed
            // back to what is already applied (e.g. typed then deleted within the debounce
            // window) must cancel a pending debounce, not just skip scheduling a new one -
            // otherwise the stale timer still fires `apply()` later.
            clearTimeout(this.debounceTimer);

            const changed = keysOf(this.filters, this.fixed).filter((key) => JSON.stringify(values[key]) !== JSON.stringify(this.applied[key]));
            if (!changed.length) {
                this.applyNow = false;
                return;
            }

            const changedFilters = this.ownFilters.filter((filter) => changed.includes(filter.key));
            if (changedFilters.some((filter) => !filter.hidden)) {
                const stale = this.ownFilters.filter((filter) => filter.hidden && !isDefault(filter, values[filter.key]));
                if (stale.length) {
                    // Assigning re-runs this watcher with the hidden filters cleared.
                    this.draft = { ...values, ...Object.fromEntries(stale.map((filter) => [filter.key, defaultValue(filter)])) };
                    return;
                }
            }

            // Only a change of the bar's own text filters is debounced (a changed fixed value is not).
            if (!this.applyNow && changedFilters.length === changed.length && changedFilters.every((filter) => filter.type === 'text')) {
                this.debounceTimer = setTimeout(() => this.apply(), TEXT_DEBOUNCE_MS);
            } else {
                this.applyNow = false;
                this.apply();
            }
        },
        apply() {
            clearTimeout(this.debounceTimer);
            this.applied = { ...this.draft };
            this.writeUrl();
            this.$emit('update:modelValue', { ...this.applied });
        },
        // In a dialog the page's address is not this bar's: no URL sync there
        syncsUrl() {
            return this.syncUrl && !this.islandElement?.closest?.('.modal');
        },
        writeUrl() {
            if (!this.syncsUrl()) {
                return;
            }
            const { pathname, search, hash } = window.location;
            const path = pathname + writeQuery(this.ownFilters, this.applied, search) + hash;
            window.history.replaceState(this.nextHistoryState(path), '', path);
        },
        // PJAX (jquery.pjax.modified.js) keeps its own state object in `history.state`
        // (`{id, url, title, container, fragment, timeout}`) and compares `state.url` against
        // the current location on `popstate` to detect a same-page navigation - replacing the
        // URL without refreshing that `url` field would leave it pointing at the filter values
        // from before this change. Any other kind of state (none, or a plain object without a
        // `url` string) is passed through unchanged - it is none of this component's business.
        nextHistoryState(path) {
            const state = window.history.state;
            if (!state || typeof state !== 'object' || typeof state.url !== 'string') {
                return state;
            }
            return { ...state, url: window.location.origin + path };
        },
        toggleElement() {
            const toggle = this.$refs.toggle;
            return Array.isArray(toggle) ? toggle[0] : toggle;
        },
        // Which filters fit the row beside the toggle and the clear X; the others are the extra ones.
        // Runs before the browser paints (mounted, a watcher, the ResizeObserver).
        measure() {
            const bar = this.$refs.bar;
            const toggle = this.toggleElement();
            if (!bar || !bar.clientWidth || this.animating) {
                return;
            }

            // On one line, unstretched, with everything shown (`.is-measuring`)
            bar.classList.add('is-measuring');
            const style = window.getComputedStyle(bar);
            const compact = style.getPropertyValue('--hh-filter-bar-compact').trim() === '1';
            const gap = parseFloat(style.columnGap) || 0;
            const width = bar.clientWidth - (parseFloat(style.paddingLeft) || 0) - (parseFloat(style.paddingRight) || 0);
            const widths = {};
            bar.querySelectorAll(':scope > .filter-bar-item').forEach((item) => {
                widths[item.dataset.filterBarKey] = item.getBoundingClientRect().width + gap;
            });
            let toggleWidth = 0;
            if (toggle) {
                // With its longer label, so the room does not depend on the outcome. The margin is
                // the room of the clear X.
                const text = this.$refs.toggleLabel[0].firstChild;
                const label = text.nodeValue;
                text.nodeValue = i18n.t('base', 'More filters');
                toggleWidth = toggle.getBoundingClientRect().width + (parseFloat(window.getComputedStyle(toggle).marginInlineEnd) || 0);
                text.nodeValue = label;
            }
            bar.classList.remove('is-measuring');

            this.compact = compact;
            this.setExtraKeys(this.overflowing(widths, width, gap, toggleWidth, compact));
        },
        // The keys of the filters that don't fit; `widths` (by key) include one gap each.
        overflowing(widths, width, gap, toggleWidth, compact) {
            const filters = this.visibleFilters.filter((filter) => Object.hasOwn(widths, filter.key));
            const others = filters.filter((filter) => filter !== this.keepFilter);
            const sum = (list) => list.reduce((total, filter) => total + widths[filter.key], 0);
            if (compact) {
                return others.map((filter) => filter.key);
            }
            if (sum(filters) - gap <= width) {
                return [];
            }
            let left = width - toggleWidth - sum(filters.filter((filter) => filter === this.keepFilter));
            const first = others.findIndex((filter) => {
                left -= widths[filter.key];
                return left < 0;
            });
            return first === -1 ? [] : others.slice(first).map((filter) => filter.key);
        },
        setExtraKeys(keys) {
            if (keys.join() === this.extraKeys.join()) {
                return;
            }
            const bar = this.$refs.bar;
            const focused = bar.contains(document.activeElement) ? document.activeElement : null;
            this.extraKeys = keys;
            if (!keys.length) {
                this.open = false;
            }
            // A control moved past the toggle loses the focus, one folded away cannot keep it.
            this.$nextTick(() => {
                if (focused && bar.contains(focused)) {
                    const target = focused.getClientRects().length ? focused : this.toggleElement();
                    if (target && target !== document.activeElement) {
                        target.focus();
                    }
                }
            });
        },
        setOpen(open, animate = !reducedMotion()) {
            const bar = this.$refs.bar;
            const from = bar.getBoundingClientRect().height;
            const clear = this.$refs.clear || null;
            const flipping = animate && clear && clear.getClientRects().length > 0;
            const clearFrom = flipping ? clear.getBoundingClientRect() : null;
            const focused = document.activeElement;

            // Apply the final layout synchronously, so the height and the clear X can be measured
            // where they land.
            this.collapsing = false;
            this.animating = false;
            this.open = open;
            bar.classList.remove('is-collapsing', 'is-animating');
            bar.classList.toggle('is-open', open);
            bar.style.maxHeight = 'none';
            const to = bar.getBoundingClientRect().height;
            const clearTo = flipping ? clear.getBoundingClientRect() : null;

            // Focus inside a filter being hidden goes to the toggle.
            if (!open && focused && bar.contains(focused) && focused.closest('[data-filter-bar-extra]')) {
                this.toggleElement()?.focus();
            }

            clearTimeout(this.settleTimer);
            if (!animate) {
                bar.style.maxHeight = '';
                return;
            }

            // While closing, the extra filters stay in flow for the length of the animation, so the bar shrinks past real content instead of snapping first.
            this.collapsing = !open;
            this.animating = true;
            bar.classList.toggle('is-collapsing', !open);
            bar.classList.add('is-animating');
            if (flipping) {
                this.flipClear(clear, clearFrom, clearTo);
            }

            bar.style.maxHeight = `${from}px`;
            void bar.offsetHeight; // reflow, so the browser animates from `from`
            bar.style.maxHeight = `${to}px`;

            this.settleTimer = setTimeout(() => {
                bar.style.maxHeight = '';
                this.collapsing = false;
                this.animating = false;
                // A change of width meanwhile was not measured
                this.$nextTick(() => this.measure());
            }, ANIMATION_MS);
        },
        // FLIP the clear X between the row it has when expanded (after the last filter) and the
        // one beside the toggle when collapsed, instead of letting it jump there. Measured from
        // where it sits while animating: still after the last filter while the bar closes,
        // already in its new place while it opens.
        flipClear(clear, from, to) {
            if (from.left === to.left && from.top === to.top) {
                return;
            }
            clear.style.transform = '';
            const at = clear.getBoundingClientRect();
            // Placed at the start without a transition, then moved with one
            clear.style.transform = `translate(${from.left - at.left}px, ${from.top - at.top}px)`;
            void clear.offsetHeight;
            clear.classList.add('is-flipping');
            clear.style.transform = `translate(${to.left - at.left}px, ${to.top - at.top}px)`;
            clearTimeout(this.flipTimer);
            this.flipTimer = setTimeout(() => {
                clear.classList.remove('is-flipping');
                clear.style.transform = '';
            }, ANIMATION_MS);
        },
    },
};
</script>
