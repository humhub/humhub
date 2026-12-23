<template>
    <!-- Opens and closes as an accordion, in CSS (_data-table.scss); Vue reads the duration on the row -->
    <Transition name="data-table-row-details" :css="!instant || open">
        <tr v-if="open" :id="id" ref="details" class="data-table-row-details">
            <td :colspan="colspan">
                <div class="data-table-row-details-body">
                    <div class="data-table-row-details-content">
                        <dl v-if="foldedColumns.length">
                            <template v-for="column in foldedColumns" :key="column.key">
                                <template v-if="row.cells[column.key] !== undefined">
                                    <dt>{{ column.label }}</dt>
                                    <dd><TableCell :column="column" :cell="row.cells[column.key]" @filter="(key, value) => $emit('filter', key, value)" /></dd>
                                </template>
                            </template>
                        </dl>
                        <!-- The row's own detail: the server's HTML, with HumHub's behaviours (`v-additions`) -->
                        <div
                            v-if="url"
                            class="data-table-row-detail"
                            role="group"
                            :aria-labelledby="labelledby || null"
                            :aria-label="labelledby ? null : label"
                            :aria-busy="state.loading ? 'true' : 'false'"
                        >
                            <div v-if="state.loading" class="data-table-row-detail-loading placeholder-glow">
                                <span class="visually-hidden">{{ texts.loading }}</span>
                                <span class="placeholder col-7" aria-hidden="true"></span>
                                <span class="placeholder col-4" aria-hidden="true"></span>
                            </div>
                            <div v-else-if="state.error" class="data-table-row-detail-error">
                                <span role="alert">{{ state.error }}</span>
                                <button type="button" class="btn btn-link btn-sm" @click="retry">{{ texts.retry }}</button>
                            </div>
                            <div v-else v-additions="state.html" class="data-table-row-detail-content" @click="onClick" v-html="state.html"></div>
                        </div>
                    </div>
                </div>
            </td>
        </tr>
    </Transition>
</template>

<script>
import { client, i18n, log } from '@humhub/vue';
import TableCell from './TableCell.vue';

/**
 * The details row of a `DataTable` row (internal, see `DataTable.vue` and docs/ui/data-table.md,
 * "Row detail"): the folded columns, then the row's own detail, the HTML fragment `url` answers,
 * loaded when the row is first expanded and kept while the row and the URL stay the same. A new
 * row object (the rows loaded again, a row action) or URL (another choice of columns) drops it,
 * and an open detail loads again. A placeholder while it loads, a message with "Retry" when it
 * failed.
 *
 * Events: `filter` (`key, value`: a badge of a folded column, as the table's badges) and
 * `detail-filter` (`key, value`: a badge of the detail naming one of the table's `filterKeys`).
 *
 * @since 1.20
 */
export default {
    name: 'TableRowDetail',
    components: { TableCell },
    props: {
        id: { type: String, required: true },
        row: { type: Object, required: true },
        // The request of the row's detail; none: the folded columns only
        url: { type: String, default: '' },
        open: { type: Boolean, default: false },
        // Closes at once, without the animation: another row opens and keeps its place
        instant: { type: Boolean, default: false },
        colspan: { type: Number, required: true },
        foldedColumns: { type: Array, default: () => [] },
        // The detail group's name: the id of the row's main cell, else `label`
        labelledby: { type: String, default: '' },
        label: { type: String, default: '' },
        // The keys of the table's filters, which a badge of the detail can set
        filterKeys: { type: Array, default: () => [] },
    },
    emits: ['filter', 'detail-filter'],
    data() {
        return {
            // `{loading}`, `{html}` or `{error}`
            detail: null,
        };
    },
    computed: {
        state() {
            return this.detail || { loading: true };
        },
        texts() {
            return {
                loading: i18n.t('base', 'Loading...'),
                retry: i18n.t('base', 'Retry'),
            };
        },
    },
    watch: {
        open() {
            this.loadIfMissing();
        },
    },
    created() {
        // The latest request: an answer to an older one is dropped
        this.seq = 0;
        this.$watch(() => [this.row, this.url], () => this.reset());
        this.loadIfMissing();
    },
    beforeUnmount() {
        // An answer arriving after the row is gone is dropped
        this.seq++;
    },
    methods: {
        loadIfMissing() {
            if (this.open && this.url && !this.detail) {
                this.load();
            }
        },
        load() {
            const seq = ++this.seq;
            this.detail = { loading: true };

            return client.get(this.url, { dataType: 'html' }).then((response) => {
                if (seq === this.seq) {
                    this.detail = { html: (response && response.html) || '' };
                }
            }).catch((response) => {
                if (seq !== this.seq) {
                    return;
                }
                this.detail = { error: i18n.t('base', 'The details could not be loaded.') };
                log.error(response);
            });
        },
        reset() {
            this.seq++;
            this.detail = null;
            this.loadIfMissing();
        },
        // The row's chevron, controlling the details
        toggle() {
            return [...(this.$refs.details?.closest('table')?.querySelectorAll('.data-table-details-toggle') || [])]
                .find((toggle) => toggle.getAttribute('aria-controls') === this.id) || null;
        },
        // "Retry" goes with the error it stood in: the focus moves to the row's chevron.
        retry() {
            this.toggle()?.focus();
            return this.load();
        },
        // Before the table loads its rows again (the detail is rendered again): the focus inside it
        // moves to the row's chevron. A focus lost to <body>, or in a dialog, only when it was `last`
        // in this detail: it returns to the chevron, and the dialog gives the focus back to it when it
        // closes (`humhub.ui.focus.handOver()`). The focus elsewhere is left alone.
        handOverFocus(last) {
            const details = this.$refs.details;
            const toggle = this.toggle();
            if (!details || !toggle) {
                return;
            }
            const active = document.activeElement;
            const lost = !active || active === document.body;
            const inside = !lost && details.contains(active);
            if (!inside && !(last && (lost || !!active.closest('.modal')))) {
                return;
            }
            const focus = window.humhub?.modules?.ui?.focus;
            if (typeof focus?.handOver === 'function') {
                focus.handOver(details, '', toggle);
            } else if (lost || inside) {
                toggle.focus();
            }
        },
        // A badge naming a filter of the table (`data-table-filter`, `data-table-filter-value`, see
        // DataTableRecordDetail): the table sets it; its tooltip goes with the detail the reload closes
        onClick(event) {
            const badge = event.target.closest('[data-table-filter]');
            if (!badge || !this.filterKeys.includes(badge.getAttribute('data-table-filter'))) {
                return;
            }
            event.preventDefault();
            globalThis.bootstrap?.Tooltip?.getInstance(badge)?.hide();
            this.$emit('detail-filter', badge.getAttribute('data-table-filter'), badge.getAttribute('data-table-filter-value'));
        },
    },
};
</script>
