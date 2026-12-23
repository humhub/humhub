<template>
    <section :id="tableId" ref="root" class="content-card data-table" :class="embedded ? 'data-table-embedded' : 'card'" :aria-labelledby="title ? titleId : null" @focusin="onFocusIn">
        <div v-if="title || backUrl || headerActions.length || headerMenu.length || hasChooser || hasBulk" class="card-header">
            <a
                v-if="backUrl"
                :href="backUrl"
                class="card-back btn btn-ghost btn-icon-only"
                :aria-label="backLabel || texts.back"
                data-bs-toggle="tooltip"
                :data-bs-title="backLabel || texts.back"
            ><i class="ti ti-arrow-left" aria-hidden="true"></i></a>
            <component :is="embedded ? 'h3' : 'h2'" v-if="title" :id="titleId" ref="title" class="card-title">{{ title }}</component>
            <HeaderActions
                :actions="headerActions"
                :menu="selectedCount ? [] : headerMenu"
                root-class="card-header-actions"
                tool-variant="ghost"
            >
                <button
                    v-if="hasChooser"
                    type="button"
                    class="btn btn-ghost btn-icon-only data-table-columns-toggle"
                    :aria-label="texts.columns"
                    data-bs-toggle="tooltip"
                    :data-bs-title="texts.columns"
                    @click="openChooser"
                ><i class="ti ti-layout-columns" aria-hidden="true"></i></button>
                <template #end>
                    <!-- While rows are selected, the ⋮ is the selection menu with the count -->
                    <DropdownMenu
                        v-if="selectedCount"
                        :menu-id="`${tableId}.bulk`"
                        :entries="bulkEntries"
                        :toggle-aria-label="selectionLabel"
                        :toggle-title="selectionLabel"
                        toggle-class="btn btn-secondary data-table-bulk-toggle"
                        root-class="data-table-bulk list-unstyled m-0"
                    >
                        <template #toggle>{{ selectedCount }}<i class="ti ti-dots-vertical" aria-hidden="true"></i></template>
                    </DropdownMenu>
                </template>
            </HeaderActions>
            <span class="visually-hidden" role="status">{{ selectedCount ? selectionLabel : '' }}</span>
        </div>
        <div class="card-body">
            <FilterBar
                v-if="shownFilters.length"
                ref="filterBar"
                :model-value="values"
                :filters="shownFilters"
                :sync-url="syncUrl"
                :id-prefix="`${tableId}-filter`"
                @update:model-value="onFilterChange"
            />
            <div ref="wrap" class="data-table-wrap">
                <table
                    ref="table"
                    class="table table-hover"
                    :class="{ 'is-loading': loading && rows.length > 0 }"
                    :aria-label="label"
                    :aria-busy="loading ? 'true' : 'false'"
                >
                    <colgroup>
                        <col v-if="showSelect" class="data-table-col-select">
                        <col v-if="hasDetails" class="data-table-col-details">
                        <col
                            v-for="column in shownColumns"
                            :key="column.key"
                            :class="[`data-table-col-${column.type}`, { 'data-table-col-narrow': column.narrow }]"
                            :style="column.type === 'main' ? mainColumnStyle : null"
                        >
                        <col v-if="hasActionsColumn" class="data-table-col-actions">
                    </colgroup>
                    <thead>
                        <tr>
                            <th v-if="showSelect" class="data-table-col-select">
                                <input
                                    class="form-check-input"
                                    type="checkbox"
                                    :checked="pageSelected === 'all'"
                                    :indeterminate.prop="pageSelected === 'some'"
                                    ref="pageCheckbox"
                                    :disabled="!rows.length"
                                    :aria-label="texts.selectPage"
                                    @change="selectPage($event.target.checked)"
                                >
                            </th>
                            <th v-if="hasDetails" class="data-table-col-details"><span class="visually-hidden">{{ texts.details }}</span></th>
                            <th
                                v-for="column in shownColumns"
                                :key="column.key"
                                scope="col"
                                :class="[`data-table-col-${column.type}`, { 'data-table-col-narrow': column.narrow }]"
                                :aria-sort="ariaSort(column)"
                            >
                                <button
                                    v-if="column.sort"
                                    type="button"
                                    class="data-table-sort"
                                    :class="{ active: sortKey === column.sort }"
                                    :aria-label="sortLabel(column)"
                                    @click="toggleSort(column)"
                                >{{ column.label }}<i class="ti" :class="sortIcon(column)" aria-hidden="true"></i></button>
                                <template v-else>{{ column.label }}</template>
                            </th>
                            <th v-if="hasActionsColumn" class="data-table-col-actions"><span class="visually-hidden">{{ texts.actions }}</span></th>
                        </tr>
                    </thead>
                    <tbody v-if="loading && !rows.length && !error">
                        <tr v-for="index in skeletonCount" :key="index" class="data-table-skeleton placeholder-glow" aria-hidden="true">
                            <td v-if="showSelect" class="data-table-col-select"></td>
                            <td v-if="hasDetails" class="data-table-col-details"></td>
                            <td v-for="column in shownColumns" :key="column.key" :class="`data-table-col-${column.type}`">
                                <div v-if="column.type === 'main'" class="data-table-main">
                                    <span class="placeholder data-table-main-image"></span>
                                    <span class="data-table-main-text">
                                        <span class="placeholder col-8"></span>
                                        <span class="placeholder placeholder-sm col-6"></span>
                                    </span>
                                </div>
                                <span v-else class="placeholder col-6"></span>
                            </td>
                            <td v-if="hasActionsColumn" class="data-table-col-actions"></td>
                        </tr>
                    </tbody>
                    <tbody v-else-if="!rows.length">
                        <tr class="data-table-message">
                            <td :colspan="colspan">
                                <template v-if="error">
                                    <span role="alert">{{ error }}</span>
                                    <button type="button" class="btn btn-link btn-sm" @click="retry">{{ texts.retry }}</button>
                                </template>
                                <template v-else>
                                    <span role="status">{{ texts.empty }}</span>
                                    <button v-if="filtered" type="button" class="btn btn-link btn-sm" @click="clearFilters">{{ texts.clearFilters }}</button>
                                </template>
                            </td>
                        </tr>
                    </tbody>
                    <tbody v-else>
                        <template v-for="(row, index) in rows" :key="row.id">
                            <tr
                                :class="{ 'is-expanded': (isExpanded(row) || collapsing[row.id]) && rowHasDetails(row), 'is-busy': busy[row.id], 'table-active': isSelected(row) }"
                                :data-id="row.id"
                            >
                                <td v-if="showSelect" class="data-table-col-select" @click="onSelectCellClick($event)">
                                    <input
                                        class="form-check-input"
                                        type="checkbox"
                                        :checked="isSelected(row)"
                                        :aria-label="rowLabel('Select {name}', row)"
                                        @click="onSelect(row, index, $event)"
                                    >
                                </td>
                                <td v-if="hasDetails" class="data-table-col-details">
                                    <button
                                        v-if="rowHasDetails(row)"
                                        type="button"
                                        class="btn btn-ghost btn-icon-only data-table-details-toggle"
                                        :aria-expanded="isExpanded(row) ? 'true' : 'false'"
                                        :aria-controls="detailsId(row)"
                                        :aria-label="rowLabel('Details for {name}', row)"
                                        @click="toggleDetails(row)"
                                        @keydown.esc="onDetailsEscape(row, $event)"
                                    ><i class="ti ti-chevron-down" aria-hidden="true"></i></button>
                                </td>
                                <component
                                    :is="column.type === 'main' ? 'th' : 'td'"
                                    v-for="column in shownColumns"
                                    :id="column.type === 'main' ? rowHeaderId(row) : null"
                                    :key="column.key"
                                    :scope="column.type === 'main' ? 'row' : null"
                                    :class="[`data-table-col-${column.type}`, { 'data-table-col-narrow': column.narrow }]"
                                >
                                    <TableCell
                                        v-if="row.cells[column.key] !== undefined"
                                        :column="column"
                                        :cell="row.cells[column.key]"
                                        @filter="setFilter"
                                    />
                                </component>
                                <td v-if="hasActionsColumn" class="data-table-col-actions">
                                    <DropdownMenu
                                        v-if="hasRowMenu(row)"
                                        :menu-id="rowMenuId"
                                        :entries="menuEntries(row)"
                                        :context="{ row }"
                                        :toggle-aria-label="rowLabel('More actions for {name}', row)"
                                        :toggle-title="texts.actions"
                                        toggle-class="btn btn-ghost btn-icon-only data-table-actions-toggle"
                                        root-class="data-table-actions-menu list-unstyled m-0"
                                    >
                                        <template #toggle><i class="ti ti-dots-vertical" aria-hidden="true"></i></template>
                                    </DropdownMenu>
                                </td>
                            </tr>
                            <!-- Opens and closes as an accordion (Bootstrap's `.collapsing`, onDetailsEnter() / onDetailsLeave()) -->
                            <Transition :css="false" @enter="(el, done) => onDetailsEnter(el, done)" @leave="(el, done) => onDetailsLeave(row, el, done)">
                            <tr v-if="rowHasDetails(row) && isExpanded(row)" :id="detailsId(row)" class="data-table-row-details">
                                <td :colspan="colspan">
                                    <div class="data-table-row-details-body">
                                    <div class="data-table-row-details-content">
                                    <dl v-if="foldedColumns.length">
                                        <template v-for="column in foldedColumns" :key="column.key">
                                            <template v-if="row.cells[column.key] !== undefined">
                                                <dt>{{ column.label }}</dt>
                                                <dd><TableCell :column="column" :cell="row.cells[column.key]" @filter="setFilter" /></dd>
                                            </template>
                                        </template>
                                    </dl>
                                    <!-- The row's own detail: the server's HTML, with HumHub's behaviours (`v-additions`) -->
                                    <div
                                        v-if="hasRowDetail(row)"
                                        class="data-table-row-detail"
                                        role="group"
                                        :aria-labelledby="hasMainColumn ? rowHeaderId(row) : null"
                                        :aria-label="hasMainColumn ? null : rowLabel('Details for {name}', row)"
                                        :aria-busy="detailOf(row).loading ? 'true' : 'false'"
                                    >
                                        <div v-if="detailOf(row).loading" class="data-table-row-detail-loading placeholder-glow">
                                            <span class="visually-hidden">{{ texts.loading }}</span>
                                            <span class="placeholder col-7" aria-hidden="true"></span>
                                            <span class="placeholder col-4" aria-hidden="true"></span>
                                        </div>
                                        <div v-else-if="detailOf(row).error" class="data-table-row-detail-error">
                                            <span role="alert">{{ detailOf(row).error }}</span>
                                            <button type="button" class="btn btn-link btn-sm" @click="retryDetail(row)">{{ texts.retry }}</button>
                                        </div>
                                        <div v-else v-additions="detailOf(row).html" class="data-table-row-detail-content" @click="onDetailsClick" v-html="detailOf(row).html"></div>
                                    </div>
                                    </div>
                                    </div>
                                </td>
                            </tr>
                            </Transition>
                        </template>
                    </tbody>
                </table>
            </div>
            <div v-if="error && rows.length" class="alert alert-danger data-table-error" role="alert">
                {{ error }}
                <button type="button" class="btn btn-link btn-sm" @click="retry">{{ texts.retry }}</button>
            </div>
        </div>
        <div v-if="total > 0" class="card-footer data-table-footer">
            <span class="data-table-count" role="status">{{ countText }}</span>
            <nav v-if="pages > 1" class="data-table-pager" :aria-label="texts.pages">
                <ul class="pagination">
                    <li class="page-item" :class="{ invisible: page <= 1 }">
                        <button ref="previous" type="button" class="page-link" :aria-label="texts.previous" :disabled="page <= 1" @click="goTo(page - 1)"><i class="ti ti-chevron-left" aria-hidden="true"></i></button>
                    </li>
                    <li v-for="(slot, index) in pagerSlots" :key="index" class="page-item" :class="{ active: slot === page, disabled: slot === null }">
                        <span v-if="slot === null" class="page-link" aria-hidden="true">…</span>
                        <button
                            v-else
                            type="button"
                            class="page-link"
                            :aria-current="slot === page ? 'page' : null"
                            :aria-label="pageLabel(slot)"
                            @click="goTo(slot)"
                        >{{ slot }}</button>
                    </li>
                    <li class="page-item" :class="{ invisible: page >= pages }">
                        <button ref="next" type="button" class="page-link" :aria-label="texts.next" :disabled="page >= pages" @click="goTo(page + 1)"><i class="ti ti-chevron-right" aria-hidden="true"></i></button>
                    </li>
                </ul>
            </nav>
            <FilterSelect
                v-if="total > pageSizes[0]"
                class="data-table-page-size"
                :model-value="String(pageSize)"
                :options="pageSizeOptions"
                :label="texts.rowsPerPage"
                :title="texts.rowsPerPage"
                :clearable="false"
                drop-up
                @update:model-value="setPageSize(Number($event))"
            />
        </div>
        <UiModal v-if="hasChooser" :show="chooserOpen" :title="texts.columns" dialog-class="data-table-columns" @update:show="chooserOpen = $event">
            <p v-if="maxColumns" class="data-table-columns-limit">{{ limitText }}</p>
            <div class="list-group data-table-columns-list">
                <label
                    v-for="column in choosableColumns"
                    :key="column.key"
                    class="list-group-item data-table-columns-option"
                    :class="{ disabled: isLocked(column.key) }"
                >
                    <span class="data-table-columns-label">
                        {{ column.label }}
                        <span v-if="draftKeys.includes(column.key) && foldedKeys.includes(column.key)" class="form-text data-table-columns-folded">{{ texts.hiddenAtWidth }}</span>
                    </span>
                    <span class="form-check form-switch">
                        <input
                            :id="`${tableId}-column-${column.key}`"
                            class="form-check-input"
                            type="checkbox"
                            role="switch"
                            :checked="draftKeys.includes(column.key)"
                            :disabled="isLocked(column.key)"
                            @change="toggleDraft(column.key, $event.target.checked)"
                        >
                    </span>
                </label>
            </div>
            <template #footer>
                <button type="button" class="btn btn-light data-table-columns-reset" :disabled="!draftDiffersFromDefault" @click="resetDraft">{{ texts.reset }}</button>
                <button type="button" class="btn btn-primary data-table-columns-save" @click="saveColumns">{{ texts.save }}</button>
            </template>
        </UiModal>
    </section>
</template>

<script>
import { client, events, i18n, log, modal, status } from '@humhub/vue';
import { getMenuEntries } from './runtime/registry/menus.js';
import DropdownMenu from './DropdownMenu.vue';
import FilterBar from './FilterBar.vue';
import FilterSelect from './FilterSelect.vue';
import HeaderActions from './header/HeaderActions.vue';
import TableCell from './table/TableCell.vue';
import UiModal from './UiModal.vue';
import { defaultValues, isDefault, requestParams } from './filter/filterQuery.js';
import { focusFirst, isFocusLost } from './focus/handOver.js';
import { resolveMenuEntries } from './menu/resolveMenuEntries.js';

// The space a column needs before it folds into the row details (docs/ui/data-table.md,
// "Mobile"), by column type; plus the details and actions columns.
const COLUMN_WIDTHS = { main: 240, badge: 160, date: 120, number: 90, text: 150 };
const SIDE_COLUMN_WIDTH = 48;
// The chevron column: `$data-table-details-column-width`
const DETAILS_COLUMN_WIDTH = 56;
// Asks a table to load its rows again, e.g. from the dialog of a bulk action: `{tableId}`
const REFRESH_EVENT = 'humhub:data-table:refresh';
// Tells the page a row action changed a row, from the table's root element: `{tableId, actionId, rowId, response}`
const ROW_ACTION_EVENT = 'humhub:data-table:row-action';
// A folded column comes back only with this much room to spare, so columns don't flicker.
const FOLD_HYSTERESIS = 32;
const PAGE_SIZES = [25, 50, 100];
// The key of the checkbox column in a column choice
const SELECT_KEY = '_select';

let uid = 0;

/**
 * A table of records (`.card.content-card.data-table`, see docs/ui/data-table.md): a content
 * card with optional header actions, the `FilterBar` of the list's filters, a Bootstrap `.table`
 * of typed columns and the footer with the count, the rows per page and the pager. Rows load
 * page by page from an endpoint answering the offset-page envelope (`{results, total, page,
 * pageSize, pages}`) with rows `{id, cells: {<column>: cell}, actions: [{id, url}], detailUrl?}` — the server
 * side is a `humhub\components\table\DataTable` (`definitions()` gives the `columns`, `actions`
 * and `filters` props, `row()` the rows).
 *
 * - Columns (`{key, type, label, priority, sort?, filter?}`): `main` (image, linked name,
 *   subtitle — the row header), `badge` (badges; with a `filter`, each one a button setting it),
 *   `date`, `number`, `text`. A column with `sort` sorts by its header: ascending → descending →
 *   the list's default order (`sort=<key>` / `sort=-<key>`), back on page 1.
 * - Folding: when the table gets too narrow (its own width, not the viewport's), columns fold
 *   into the row details, the highest `priority` number first; every row then gets a chevron
 *   toggling them. The main column never folds. The chevron column comes after the checkboxes
 *   (checkbox · chevron · main column · … · ⋮), so the checkboxes stay below the header's.
 * - Row detail: in a table with row details (`rowDetail`, from the definitions of a table class
 *   overriding `DataTable::rowDetailUrl()`), the chevron column is there at every width, on every
 *   page; a row with a `detailUrl` has the chevron. Expanded, it shows the folded columns (if any), then the HTML fragment the URL
 *   answers: loaded when the row is first expanded and kept until the rows load again or a row
 *   action replaces the row. Loading the same list again (`humhub:data-table:refresh`,
 *   `reload()`, after a bulk action or a row action answering no row) keeps the expanded rows
 *   open and loads their details again, the focus inside one moving to its chevron; a filter,
 *   sort or page change collapses them; a placeholder (`aria-busy`) meanwhile, a message with "Retry" when
 *   it failed. The fragment is inserted as the server sent it and gets HumHub's behaviours
 *   (`data-action-*`, widgets, tooltips) through the UI additions; its scripts do not run. It is
 *   a group named by the row's main cell. Escape on the chevron collapses the row. One row is
 *   expanded at a time: expanding a row collapses the one that was open, and the row keeps its
 *   place on the screen.
 * - Only the chevron expands and collapses a row. A click on the row's background does nothing
 *   (no record opens, no details toggle): the record opens by its name, the link in the main
 *   cell, or by the row actions. A click beside a checkbox, in its cell, still selects the row.
 * - An expanded row (`tr.is-expanded`) keeps the hover look and forms one block with its details.
 * - Row actions (`{id, label, kind, icon?, confirm?, destructive?}`, once per table; each row
 *   names those it offers): a ⋮ menu (`<tableId>.row`, also with the entries modules register
 *   for it) with the destructive ones last in red (`.dropdown-item-danger`). `link` opens the URL, `modal` loads it into the global modal, `post` submits a
 *   POST form to it (a web route answering with a redirect), `request` POSTs to it and replaces
 *   the row with the answer's `row` (or removes it with `removed: true`; any other answer reloads
 *   the page), then dispatches the DOM event `humhub:data-table:row-action` (bubbling, not on
 *   the event bus; `detail: {tableId, actionId, rowId, response}`) from the table's root
 *   element. `confirm` asks first.
 * - Paging: 25 / 50 / 100 rows per page, the choice remembered per table (`tableId`) in this
 *   browser, offered only when there are more rows than the smallest size;
 *   the pager shows at most five slots.
 * - States: skeleton rows while the first page loads, the rows dimmed while a later one does,
 *   "No results found." (with "Clear filters" while filters are set), an error with "Retry".
 *
 * - Selection (for tables with a bulk action, one with a `bulkUrl`, while "Bulk select" is on in
 *   the columns chooser; off by default): a checkbox per row (with
 *   Shift a range) and one for the page; while rows are selected, the header's ⋮ is the
 *   selection menu ("2 ⋮"): each bulk action with the selected rows it applies to, "Select all
 *   35" (every row of the filters, across pages), "Clear selection". A bulk action POSTs `ids`
 *   (or `all` with the filters in the query) to its `bulkUrl` and reloads the page. A filter or
 *   sort change clears the selection.
 * - Focus: when an action (a row's, a bulk action, a dialog reloading the table) took the element
 *   holding the keyboard focus, `handOverFocus()` hands it on (docs/ui/data-table.md, "Accessibility").
 * - Columns chooser (▦ in the header, for tables with optional columns — all but the main one —
 *   or a bulk action): a dialog with a switch per optional column and "Bulk select" (the
 *   checkbox column, key `_select`; at most `maxColumns` of them, the others then locked; a
 *   chosen column folded away at the current width is marked), Reset (to the columns' defaults,
 *   `visible`) and Save. The choice applies at once and is saved for the
 *   user (`PUT columnsUrl` with `{columns}`, `null` for the defaults); the page hands it back as
 *   `columnChoice`.
 *
 * Props: `tableId` (the table's id, also the key of the remembered page size), `label` (the table's
 * accessible name), `title` (an optional card title), `url`, `columns`, `actions`, `filters`,
 * `headerActions` / `headerMenu` (the card's header actions and ⋮ menu, see `HeaderActions`),
 * `labels` (`{one, other, range}`: the count texts with `{count}`, `{from}`, `{to}`, `{total}`),
 * `syncUrl` (the filter values in the page URL, default on; never in a dialog), `columnChoice`, `columnsUrl`,
 * `maxColumns` (the columns chooser), `rowDetail` (the table has row details), `emptyText` (instead of
 * "No results found!" while no filter is set).
 *
 * @since 1.20
 */
export default {
    name: 'DataTable',
    components: { DropdownMenu, FilterBar, FilterSelect, HeaderActions, TableCell, UiModal },
    props: {
        tableId: { type: String, required: true },
        label: { type: String, required: true },
        title: { type: String, default: '' },
        url: { type: String, required: true },
        columns: { type: Array, required: true },
        actions: { type: Array, default: () => [] },
        filters: { type: Array, default: () => [] },
        headerActions: { type: Array, default: () => [] },
        headerMenu: { type: Array, default: () => [] },
        labels: { type: Object, default: () => ({}) },
        syncUrl: { type: Boolean, default: true },
        skeletonCount: { type: Number, default: 5 },
        /**
         * The keys of the optional columns the user chose (`null`: the columns' defaults), the
         * endpoint saving a new choice (`PUT`, `{columns}`) and the most optional columns shown
         * at once (0: no limit).
         */
        columnChoice: { type: Array, default: null },
        columnsUrl: { type: String, default: '' },
        maxColumns: { type: Number, default: 0 },
        /**
         * Inside another card (e.g. below its tabs): no card of its own, an `h3` title.
         */
        embedded: { type: Boolean, default: false },
        /**
         * The checkboxes of the bulk actions shown until the user chooses otherwise (e.g. lists
         * mostly worked through in bulk, like pending invitations).
         */
        selectByDefault: { type: Boolean, default: false },
        /**
         * The back arrow before the title of a sub-page, and its label ("Back to overview").
         */
        backUrl: { type: String, default: '' },
        backLabel: { type: String, default: '' },
        /**
         * The table's rows can have a detail (`detailUrl`): the chevron column is there at every
         * width and on every page, also for a page whose rows have none.
         */
        rowDetail: { type: Boolean, default: false },
        /**
         * The text shown when there are no rows and no filter is set, instead of "No results
         * found!" (which stays, with "Clear filters", while filters are set).
         */
        emptyText: { type: String, default: '' },
    },
    data() {
        return {
            values: defaultValues(this.filters),
            sortKey: '',
            sortDescending: false,
            page: 1,
            pageSize: this.storedPageSize(),
            rows: [],
            total: 0,
            pages: 0,
            loading: true,
            error: null,
            expanded: {},
            // The row details by row id: `{loading}`, `{html}` or `{error}`
            details: {},
            // The rows whose details are closing (their row keeps the expanded look meanwhile)
            collapsing: {},
            // The filters of hidden columns a badge of a row detail has set: shown in the bar (onDetailsClick())
            detailFilterKeys: [],
            busy: {},
            foldedKeys: [],
            // The table's width, measured with the folding, for the main column's width
            tableWidth: 0,
            pageSizes: PAGE_SIZES,
            chosenKeys: this.initialChoice(),
            chooserOpen: false,
            draftKeys: [],
            // The selected rows by id (their rows, for the actions they offer), or every row of
            // the list's filters (`allSelected`).
            selected: {},
            allSelected: false,
            lastSelectedIndex: null,
        };
    },
    computed: {
        titleId() {
            return `${this.tableId}-title`;
        },
        texts() {
            return {
                actions: i18n.t('base', 'Actions'),
                details: i18n.t('base', 'Details'),
                loading: i18n.t('base', 'Loading...'),
                retry: i18n.t('base', 'Retry'),
                // The table's own text only for the whole list: while filters are set, nothing matched them
                empty: (!this.filtered && this.emptyText) || i18n.t('base', 'No results found!'),
                clearFilters: i18n.t('base', 'Clear filters'),
                rowsPerPage: i18n.t('base', 'Rows per page'),
                back: i18n.t('base', 'Back'),
                pages: i18n.t('base', 'Pages'),
                previous: i18n.t('base', 'Previous page'),
                next: i18n.t('base', 'Next page'),
                columns: i18n.t('base', 'Columns'),
                hiddenAtWidth: i18n.t('base', 'Hidden at this width'),
                reset: i18n.t('base', 'Reset'),
                save: i18n.t('base', 'Save'),
                bulkSelect: i18n.t('base', 'Bulk select'),
                selectPage: i18n.t('base', 'Select all on this page'),
                clearSelection: i18n.t('base', 'Clear selection'),
            };
        },
        bulkActions() {
            return this.actions.filter((action) => action.bulkUrl);
        },
        hasBulk() {
            return this.bulkActions.length > 0;
        },
        // The checkbox column: for tables with a bulk action, while chosen in the columns chooser.
        showSelect() {
            return this.hasBulk && this.chosenKeys.includes(SELECT_KEY);
        },
        selectedCount() {
            return this.allSelected ? this.total : Object.keys(this.selected).length;
        },
        selectionLabel() {
            return i18n.t('base', '{count} selected', { count: this.selectedCount });
        },
        // `all`, `some` or `none` of the rows on this page selected (the header checkbox).
        pageSelected() {
            const count = this.rows.filter((row) => this.isSelected(row)).length;
            if (count === 0) {
                return 'none';
            }
            return count === this.rows.length ? 'all' : 'some';
        },
        // The selection menu: each bulk action with the selected rows it applies to, then
        // "Select all" (across pages) and "Clear selection".
        bulkEntries() {
            const entries = [];
            this.bulkActions.forEach((action, index) => {
                const count = this.allSelected
                    ? null
                    : Object.values(this.selected).filter((row) => (row.actions || []).some((rowAction) => rowAction.id === action.id)).length;
                if (count === 0) {
                    return;
                }
                entries.push({
                    id: `bulk-${action.id}`,
                    label: count === null ? action.label : `${action.label} (${count})`,
                    sortOrder: index * 10,
                    htmlOptions: action.destructive ? { class: 'dropdown-item-danger' } : {},
                    onClick: () => this.runBulk(action, count),
                });
            });
            entries.push({ id: 'bulk-divider', divider: true, sortOrder: 900 });
            if (!this.allSelected && this.total > this.selectedCount) {
                entries.push({
                    id: 'bulk-select-all',
                    label: i18n.t('base', 'Select all {count}', { count: this.total }),
                    sortOrder: 910,
                    onClick: () => { this.allSelected = true; },
                });
            }
            entries.push({
                id: 'bulk-clear',
                label: this.texts.clearSelection,
                sortOrder: 920,
                // The selection menu goes with the focus in it
                onClick: () => {
                    this.clearSelection();
                    this.$nextTick(() => this.handOverFocus());
                },
            });
            return entries;
        },
        optionalColumns() {
            return this.columns.filter((column) => column.type !== 'main');
        },
        defaultKeys() {
            const keys = this.optionalColumns.filter((column) => column.visible !== false).map((column) => column.key);
            return this.withinLimit(this.selectByDefault && this.hasBulk ? [SELECT_KEY, ...keys] : keys);
        },
        // What the columns chooser offers: "Bulk select" (the checkbox column), then the optional
        // columns.
        choosableColumns() {
            return [
                ...(this.hasBulk ? [{ key: SELECT_KEY, label: this.texts.bulkSelect }] : []),
                ...this.optionalColumns,
            ];
        },
        // A chooser only with something to choose: "Bulk select", a column hidden by default, or
        // more columns than may be shown at once.
        hasChooser() {
            return this.hasBulk
                || this.optionalColumns.some((column) => column.visible === false)
                || (this.maxColumns > 0 && this.optionalColumns.length > this.maxColumns);
        },
        // The main column and the chosen optional ones (without a chooser: the defaults), in the
        // columns' order.
        activeColumns() {
            const keys = this.hasChooser ? this.chosenKeys : this.defaultKeys;
            return this.columns.filter((column) => column.type === 'main' || keys.includes(column.key));
        },
        // The keys of the columns the row shows (folded ones included), sent with a detail request
        detailColumns() {
            return this.activeColumns.map((column) => column.key).join(',');
        },
        atLimit() {
            return this.maxColumns > 0 && this.draftKeys.length >= this.maxColumns;
        },
        draftDiffersFromDefault() {
            return [...this.draftKeys].sort().join() !== [...this.defaultKeys].sort().join();
        },
        limitText() {
            return i18n.t('base', 'Choose up to {count} columns.', { count: this.maxColumns });
        },
        // The main column twice as wide as each of the others (`table-layout: fixed`); alone, it
        // takes the table's width.
        // Narrow columns (`narrow`) have a fixed width; with only those, the main column takes the
        // rest.
        mainColumnStyle() {
            const others = this.shownColumns.filter((column) => column.type !== 'main' && !column.narrow).length;
            if (others === 0) {
                return null;
            }
            // Of what the fixed columns leave (their widths as `_data-table.scss` sets them), in
            // pixels: a table column ignores a `calc()` mixing percentages and lengths
            const fixed = this.shownColumns.filter((column) => column.narrow).length * this.cssWidth('--hh-data-table-narrow-column-width')
                + (this.showSelect ? this.cssWidth('--hh-data-table-side-column-width') : 0)
                + (this.hasDetails ? this.cssWidth('--hh-data-table-details-column-width') : 0)
                + (this.hasActionsColumn ? this.cssWidth('--hh-data-table-actions-column-width') : 0);
            if (!this.tableWidth || this.tableWidth <= fixed) {
                return { width: `${(200 / (others + 2)).toFixed(4)}%` };
            }
            return { width: `${Math.floor((this.tableWidth - fixed) * 2 / (others + 2))}px` };
        },
        // The row menu's id: modules add entries to it client-side (`registerMenuEntry()`)
        rowMenuId() {
            return `${this.tableId}.row`;
        },
        // A column for the row menus: the table has row actions, or a module registered entries
        hasActionsColumn() {
            return this.actions.length > 0 || getMenuEntries(this.rowMenuId).entries.length > 0;
        },
        pageSizeOptions() {
            return this.pageSizes.map((size) => ({ value: String(size), label: String(size) }));
        },
        // The filters of the chosen columns (a column's `filter`), and those of no column (e.g. the
        // search): a hidden column's filter goes with it, unless a row detail's badge has set it.
        shownFilters() {
            const columnFilters = this.columns.map((column) => column.filter).filter(Boolean);
            const chosenFilters = this.activeColumns.map((column) => column.filter).filter(Boolean);
            return this.filters.filter((filter) => !columnFilters.includes(filter.key)
                || chosenFilters.includes(filter.key)
                || this.detailFilterKeys.includes(filter.key));
        },
        actionsById() {
            return Object.fromEntries(this.actions.map((action) => [action.id, action]));
        },
        shownColumns() {
            return this.activeColumns.filter((column) => !this.foldedKeys.includes(column.key));
        },
        foldedColumns() {
            return this.activeColumns.filter((column) => this.foldedKeys.includes(column.key));
        },
        // The chevron column: with folded columns, or in a table with row details (at every
        // width, whatever the rows of the page)
        hasDetails() {
            return this.foldedKeys.length > 0 || this.rowDetail;
        },
        hasMainColumn() {
            return this.columns.some((column) => column.type === 'main');
        },
        colspan() {
            return this.shownColumns.length + (this.showSelect ? 1 : 0) + (this.hasDetails ? 1 : 0) + (this.hasActionsColumn ? 1 : 0);
        },
        filtered() {
            return this.filters.some((filter) => !isDefault(filter, this.values[filter.key]));
        },
        sortParam() {
            if (!this.sortKey) {
                return null;
            }
            return this.sortDescending ? `-${this.sortKey}` : this.sortKey;
        },
        countText() {
            if (this.pages <= 1) {
                const template = this.total === 1 ? this.labels.one : this.labels.other;
                return this.format(template || '{count}', { count: this.total });
            }
            const from = (this.page - 1) * this.pageSize + 1;
            const to = Math.min(this.total, this.page * this.pageSize);
            return this.format(this.labels.range || '{from}–{to} / {total}', { from, to, total: this.total });
        },
        // At most five slots: 1 2 3 4 5, 1 2 3 … 12, 1 … 6 … 12, 1 … 10 11 12 (null = gap).
        pagerSlots() {
            const { page, pages } = this;
            if (pages <= 5) {
                return Array.from({ length: pages }, (_, index) => index + 1);
            }
            if (page <= 3) {
                return [1, 2, 3, null, pages];
            }
            if (page >= pages - 2) {
                return [1, null, pages - 2, pages - 1, pages];
            }
            return [1, null, page, null, pages];
        },
    },
    watch: {
        // A detail leaves out what the row shows (its columns): another choice of columns loads
        // the open details again
        detailColumns() {
            this.details = {};
            this.detailRequests = {};
            this.rows.filter((row) => this.isExpanded(row) && this.hasRowDetail(row)).forEach((row) => this.loadDetail(row));
        },
    },
    created() {
        this.requestSeq = 0;
        // The latest detail request per row id: an answer to an older one is dropped
        this.detailRequests = {};
        this.detailSeq = 0;
        // The details row the focus was last in, while it has not moved on inside the table
        this.focusedDetailsId = null;
        // The open row closes at once (no animation) when another one opens: the one opening keeps its place
        this.closeAtOnce = false;
        this.started = false;
        this.uid = ++uid;
        // Where the focus goes when a dialog of this table (a row's `modal` action, a bulk dialog) reloads it (rememberDialogFocus())
        this.dialogFocus = null;
    },
    mounted() {
        this.started = true;
        this.fetch();
        if (typeof ResizeObserver !== 'undefined' && this.$refs.wrap) {
            this.resizeObserver = new ResizeObserver(() => this.fold());
            this.resizeObserver.observe(this.$refs.wrap);
        }
        this.onRefresh = (evt, data) => {
            if (!data || !data.tableId || data.tableId === this.tableId) {
                // A reload another dialog asked for leaves that dialog's focus to it; e.g. after a
                // dialog opened from a row detail, the expanded rows stay open
                const target = this.dialogFocus || { ownDialog: false };
                this.dialogFocus = null;
                this.reloadAfterAction(target);
            }
        };
        events.on(REFRESH_EVENT, this.onRefresh);
    },
    beforeUnmount() {
        this.requestSeq++;
        this.detailRequests = {};
        this.resizeObserver?.disconnect();
        events.off(REFRESH_EVENT, this.onRefresh);
    },
    methods: {
        // The same list again: the expanded rows stay open
        reload() {
            return this.fetch(true);
        },
        retry() {
            return this.fetch();
        },
        setFilter(key, value) {
            return this.$refs.filterBar ? this.$refs.filterBar.setFilter(key, value) : false;
        },
        // A badge of a row detail naming a filter of the table (`data-table-filter`, `data-table-filter-value`, see
        // DataTableRecordDetail) sets it as the table's badges do; the filter of a hidden column first joins the bar.
        // The reload closes the detail with the badge: its tooltip goes, the focus moves to the filter's field (or to
        // the bar's toggle while the field is folded away behind it)
        async onDetailsClick(event) {
            const badge = event.target.closest('[data-table-filter]');
            const key = badge?.getAttribute('data-table-filter');
            const filter = this.filters.find((candidate) => candidate.key === key);
            if (!filter) {
                return;
            }
            event.preventDefault();
            globalThis.bootstrap?.Tooltip?.getInstance(badge)?.hide();
            if (!this.shownFilters.some((shown) => shown.key === key)) {
                this.detailFilterKeys = [...this.detailFilterKeys, key];
                await this.$nextTick();
            }
            if (this.setFilter(key, badge.getAttribute('data-table-filter-value'))) {
                await this.$nextTick();
                // The field, or the bar's toggle while the field is folded away behind it
                const field = document.getElementById(this.$refs.filterBar.inputId(filter));
                field?.focus();
                if (!field || document.activeElement !== field) {
                    this.$refs.filterBar.toggleElement()?.focus();
                }
            }
        },
        clearFilters() {
            this.$refs.filterBar?.reset();
        },
        onFilterChange(values) {
            this.values = values;
            // A hidden column's filter set by a row detail's badge leaves the bar again once cleared
            this.detailFilterKeys = this.detailFilterKeys.filter((key) => ![undefined, null, ''].includes(values[key])
                && !(Array.isArray(values[key]) && values[key].length === 0));
            // The FilterBar's initial emit (while it is created) only seeds the first fetch.
            if (this.started) {
                this.page = 1;
                this.clearSelection();
                this.fetch();
            }
        },
        toggleSort(column) {
            if (this.sortKey !== column.sort) {
                this.sortKey = column.sort;
                this.sortDescending = false;
            } else if (!this.sortDescending) {
                this.sortDescending = true;
            } else {
                this.sortKey = '';
                this.sortDescending = false;
            }
            this.page = 1;
            this.clearSelection();
            this.fetch();
        },
        ariaSort(column) {
            if (!column.sort) {
                return null;
            }
            if (this.sortKey !== column.sort) {
                return 'none';
            }
            return this.sortDescending ? 'descending' : 'ascending';
        },
        sortIcon(column) {
            if (this.sortKey !== column.sort) {
                return 'ti-arrows-sort';
            }
            return this.sortDescending ? 'ti-arrow-down' : 'ti-arrow-up';
        },
        // The label names what a click does next.
        sortLabel(column) {
            if (this.sortKey === column.sort && !this.sortDescending) {
                return i18n.t('base', '{column}, sort descending', { column: column.label });
            }
            if (this.sortKey === column.sort) {
                return i18n.t('base', '{column}, default order', { column: column.label });
            }
            return i18n.t('base', '{column}, sort ascending', { column: column.label });
        },
        goTo(page) {
            if (page < 1 || page > this.pages || page === this.page) {
                return;
            }
            // "Previous" and "Next" hide on the first and last page: the focus on one goes to the current page
            const hiding = (page <= 1 && document.activeElement === this.$refs.previous)
                || (page >= this.pages && document.activeElement === this.$refs.next);
            this.page = page;
            if (hiding) {
                this.$nextTick(() => focusFirst(this.$el.querySelector('.data-table-pager [aria-current="page"]')));
            }
            this.fetch().then(() => this.$refs.root?.scrollIntoView?.({ block: 'start', behavior: 'smooth' }));
        },
        setPageSize(size) {
            this.pageSize = PAGE_SIZES.includes(size) ? size : PAGE_SIZES[0];
            try {
                window.localStorage.setItem(this.storageKey(), String(this.pageSize));
            } catch (e) {
                // Storage unavailable (private mode): the choice lasts for this page only.
            }
            this.page = 1;
            this.fetch();
        },
        storageKey() {
            return `humhub.dataTable.${this.tableId}.pageSize`;
        },
        storedPageSize() {
            try {
                const stored = Number(window.localStorage.getItem(this.storageKey()));
                return PAGE_SIZES.includes(stored) ? stored : PAGE_SIZES[0];
            } catch (e) {
                return PAGE_SIZES[0];
            }
        },
        pageLabel(page) {
            return i18n.t('base', 'Page {page}', { page });
        },
        rowName(row) {
            const main = this.columns.find((column) => column.type === 'main');
            return (main && row.cells[main.key] && row.cells[main.key].text) || String(row.id);
        },
        // A label naming the row's record: "Details for Emma Williams".
        rowLabel(message, row) {
            return i18n.t('base', message, { name: this.rowName(row) });
        },
        format(template, params) {
            return String(template).replace(/\{(\w+)\}/g, (match, key) => (params[key] !== undefined ? params[key] : match));
        },
        // `keepExpanded`: the same list again (a refresh, `reload()`, after an action), so the
        // expanded rows stay open and their details load again; a new list (filter, sort, page)
        // collapses them.
        fetch(keepExpanded = false) {
            const seq = ++this.requestSeq;
            this.loading = true;
            this.error = null;

            const params = {
                ...requestParams(this.shownFilters, this.values),
                page: String(this.page),
                pageSize: String(this.pageSize),
            };
            if (this.sortParam) {
                params.sort = this.sortParam;
            }
            const url = this.url + (this.url.includes('?') ? '&' : '?') + new URLSearchParams(params).toString();

            return client.get(url).then((response) => {
                if (seq !== this.requestSeq) {
                    return;
                }
                const rows = response.results || [];
                const total = response.total || 0;
                // A page past the end (its rows deleted, here or elsewhere): load the last page instead
                if (!rows.length && total > 0 && this.page > 1) {
                    this.page = Math.max(1, Math.min(this.page - 1, response.pages || Math.ceil(total / this.pageSize)));
                    return this.fetch();
                }
                const expanded = keepExpanded ? rows.filter((row) => this.expanded[row.id]) : [];
                // The details are rendered again: the focus inside one goes to its row's chevron
                expanded.forEach((row) => this.handOverDetailFocus(row));
                this.rows = rows;
                this.total = total;
                this.pages = response.pages || 0;
                this.page = response.page || this.page;
                this.expanded = Object.fromEntries(expanded.map((row) => [row.id, true]));
                this.details = {};
                this.detailRequests = {};
                this.focusedDetailsId = null;
                expanded.filter((row) => this.hasRowDetail(row)).forEach((row) => this.loadDetail(row));
                this.loading = false;
                this.$nextTick(() => this.fold());
            }).catch((response) => {
                if (seq !== this.requestSeq) {
                    return;
                }
                this.loading = false;
                this.error = (response && typeof response.message === 'string' && response.message !== '')
                    ? response.message
                    : i18n.t('base', 'The list could not be loaded.');
                log.error(response);
            });
        },
        // Folds the columns that no longer fit, the highest priority number first.
        fold() {
            const wrap = this.$refs.wrap;
            if (!wrap || !wrap.clientWidth) {
                return;
            }
            this.tableWidth = wrap.clientWidth;
            const foldable = this.activeColumns
                .filter((column) => column.type !== 'main')
                .sort((a, b) => (b.priority || 1) - (a.priority || 1));
            // The columns, the actions column, and the chevron column once one has folded (always
            // in a table with row details).
            const width = (columns) => columns.reduce(
                (sum, column) => sum + (COLUMN_WIDTHS[column.type] || 150),
                SIDE_COLUMN_WIDTH * ((this.hasActionsColumn ? 1 : 0) + (this.showSelect ? 1 : 0))
                    + (this.rowDetail || columns.length < this.activeColumns.length ? DETAILS_COLUMN_WIDTH : 0),
            );

            const folded = [];
            let shown = [...this.activeColumns];
            for (const column of foldable) {
                if (width(shown) <= wrap.clientWidth) {
                    break;
                }
                folded.push(column.key);
                shown = shown.filter((candidate) => candidate !== column);
            }

            // A column already folded comes back only with room to spare.
            const unfolding = this.foldedKeys.filter((key) => !folded.includes(key));
            if (unfolding.length && width(shown) > wrap.clientWidth - FOLD_HYSTERESIS) {
                return;
            }
            if (folded.join() !== this.foldedKeys.join()) {
                this.foldedKeys = folded;
            }
        },
        initialChoice() {
            const keys = this.columns.filter((column) => column.type !== 'main').map((column) => column.key);
            if (this.actions.some((action) => action.bulkUrl)) {
                keys.push(SELECT_KEY);
            }
            if (Array.isArray(this.columnChoice)) {
                return this.columnChoice.filter((key) => keys.includes(key));
            }
            const defaults = this.columns.filter((column) => column.type !== 'main' && column.visible !== false).map((column) => column.key);
            return this.withinLimit(this.selectByDefault && keys.includes(SELECT_KEY) ? [SELECT_KEY, ...defaults] : defaults);
        },
        // The first `maxColumns` of the keys: more columns shown by default than may be chosen
        // would lock the switches turned off.
        withinLimit(keys) {
            return this.maxColumns > 0 ? keys.slice(0, this.maxColumns) : keys;
        },
        openChooser() {
            this.draftKeys = [...this.chosenKeys];
            this.chooserOpen = true;
        },
        // A switch that can't be turned on: the most columns are chosen.
        isLocked(key) {
            return !this.draftKeys.includes(key) && this.atLimit;
        },
        toggleDraft(key, on) {
            const keys = this.draftKeys.filter((candidate) => candidate !== key);
            this.draftKeys = on ? [...keys, key] : keys;
        },
        resetDraft() {
            this.draftKeys = [...this.defaultKeys];
        },
        // Applies the choice at once and saves it for the user (back to the defaults: `null`).
        saveColumns() {
            const keys = this.choosableColumns.map((column) => column.key).filter((key) => this.draftKeys.includes(key));
            // A column that goes takes its filter along (only shown filters are sent): reload when
            // it was set.
            const narrowed = this.columns
                .filter((column) => column.filter && this.chosenKeys.includes(column.key) && !keys.includes(column.key))
                .map((column) => this.filters.find((filter) => filter.key === column.filter))
                .some((filter) => filter && !isDefault(filter, this.values[filter.key]));
            this.chosenKeys = keys;
            if (narrowed) {
                this.page = 1;
                this.fetch();
            }
            this.chooserOpen = false;
            if (!this.showSelect) {
                this.clearSelection();
            }
            this.$nextTick(() => this.fold());
            if (!this.columnsUrl) {
                return Promise.resolve();
            }
            const columns = this.draftDiffersFromDefault ? keys : null;
            return client.put(this.columnsUrl, { data: JSON.stringify({ columns }), contentType: 'application/json' })
                .catch((response) => {
                    status('error', this.errorText(response));
                    log.error(response);
                });
        },
        isSelected(row) {
            return this.allSelected || this.selected[row.id] !== undefined;
        },
        // A row's checkbox; with Shift every row between the last one clicked and this one.
        onSelect(row, index, event) {
            const on = event.target.checked;
            const rows = event.shiftKey && this.lastSelectedIndex !== null
                ? this.rows.slice(Math.min(this.lastSelectedIndex, index), Math.max(this.lastSelectedIndex, index) + 1)
                : [row];
            this.setSelected(rows, on);
            this.lastSelectedIndex = index;
        },
        selectPage(on) {
            this.setSelected(this.rows, on);
        },
        setSelected(rows, on) {
            // "All" turns into the rows of this page once one is deselected.
            const selected = this.allSelected ? Object.fromEntries(this.rows.map((row) => [row.id, row])) : { ...this.selected };
            this.allSelected = false;
            rows.forEach((row) => {
                if (on) {
                    selected[row.id] = row;
                } else {
                    delete selected[row.id];
                }
            });
            this.selected = selected;
        },
        clearSelection() {
            this.selected = {};
            this.allSelected = false;
            this.lastSelectedIndex = null;
        },
        // Applies a bulk action to the selection (its ids, or `all` with the list's filters),
        // then reloads the page.
        runBulk(action, count) {
            this.closeMenus();

            // A dialog of its own (e.g. a message to write) instead of a confirmation
            if (action.bulkModal) {
                const params = this.allSelected
                    ? new URLSearchParams({ ...requestParams(this.shownFilters, this.values), all: 1 })
                    : new URLSearchParams(this.bulkIds(action).map((id) => ['ids[]', id]));
                this.rememberDialogFocus({});
                return modal.load(action.bulkUrl + (action.bulkUrl.includes('?') ? '&' : '?') + params.toString());
            }
            const body = count === null
                ? i18n.t('base', 'Apply "{action}" to all {count} entries?', { action: action.label, count: this.total })
                : i18n.t('base', 'Apply "{action}" to {count} selected entries?', { action: action.label, count });

            return modal.confirm({ body, confirmText: action.label }).then((ok) => {
                if (!ok) {
                    return null;
                }
                let url = action.bulkUrl;
                let data;
                if (this.allSelected) {
                    const params = new URLSearchParams(requestParams(this.shownFilters, this.values)).toString();
                    url += params ? (url.includes('?') ? '&' : '?') + params : '';
                    data = { all: 1 };
                } else {
                    data = { ids: this.bulkIds(action) };
                }
                return client.post(url, { data }).then((response) => {
                    if (response && response.message) {
                        status('success', response.message);
                    }
                    return this.reloadAfterAction();
                }).catch((response) => {
                    status('error', this.errorText(response));
                    log.error(response);
                });
            });
        },
        // A width of `_data-table.scss` (a CSS variable in px or rem) in pixels
        cssWidth(name) {
            if (!this.$el || typeof getComputedStyle === 'undefined') {
                return 0;
            }
            const value = getComputedStyle(this.$el).getPropertyValue(name).trim();
            const number = parseFloat(value) || 0;
            return value.endsWith('rem')
                ? number * (parseFloat(getComputedStyle(document.documentElement).fontSize) || 16)
                : number;
        },
        // The selected rows offering the bulk action
        bulkIds(action) {
            return Object.values(this.selected).filter((row) => (row.actions || []).some((rowAction) => rowAction.id === action.id)).map((row) => row.id);
        },
        // The first message of a failed answer (`422 {errors: {field: [messages]}}`, also inside
        // the client's error envelope), its `message`, or a general one.
        errorText(response) {
            const errors = response?.errors || response?.error?.errors || response?.response?.errors;
            const first = errors && typeof errors === 'object' ? Object.values(errors).flat()[0] : null;
            return first || response?.message || i18n.t('base', 'An unexpected error occurred.');
        },
        isExpanded(row) {
            return !!this.expanded[row.id];
        },
        // Whether the row has something to expand: folded columns, or a detail of its own
        rowHasDetails(row) {
            return this.foldedKeys.length > 0 || this.hasRowDetail(row);
        },
        hasRowDetail(row) {
            return this.rowDetail && !!row.detailUrl;
        },
        // One row expanded at a time: expanding a row collapses the one that was open. The row
        // keeps its place on the screen when an expanded row above it closes.
        toggleDetails(row) {
            const opening = !this.expanded[row.id];
            const toggle = () => [...(this.$el.querySelectorAll?.('tbody tr[data-id]') || [])]
                .find((tr) => tr.dataset.id === String(row.id))?.querySelector('.data-table-details-toggle');
            const before = opening && Object.keys(this.expanded).length ? toggle()?.getBoundingClientRect().top : undefined;
            this.closeAtOnce = before !== undefined;
            this.expanded = opening ? { [row.id]: true } : {};
            if (opening && this.hasRowDetail(row) && !this.details[row.id]) {
                this.loadDetail(row);
            }
            this.$nextTick(() => {
                this.closeAtOnce = false;
            });
            if (before !== undefined) {
                this.$nextTick(() => {
                    const after = toggle()?.getBoundingClientRect().top;
                    if (after !== undefined && after !== before) {
                        window.scrollBy(0, after - before);
                    }
                });
            }
        },
        // Escape on the chevron of an expanded row collapses it (the focus stays on the chevron);
        // on a collapsed one the key is left to what is around the table (e.g. a dialog).
        onDetailsEscape(row, event) {
            if (!this.isExpanded(row)) {
                return;
            }
            event.preventDefault();
            event.stopPropagation();
            this.toggleDetails(row);
        },
        detailsId(row) {
            return `${this.tableId}-details-${this.uid}-${row.id}`;
        },
        // The id of the row's main cell, naming its detail group
        rowHeaderId(row) {
            return `${this.tableId}-row-${this.uid}-${row.id}`;
        },
        detailOf(row) {
            return this.details[row.id] || { loading: true };
        },
        // Loads the row's detail (an HTML fragment); kept until the rows load again.
        loadDetail(row) {
            const seq = ++this.detailSeq;
            this.detailRequests[row.id] = seq;
            // The first answer opens the row on to its content; a detail loaded again replaces it
            const first = !this.details[row.id]?.html;
            this.details = { ...this.details, [row.id]: { loading: true } };

            return client.get(this.detailRequestUrl(row), { dataType: 'html' }).then((response) => {
                if (this.detailRequests[row.id] !== seq) {
                    return;
                }
                const from = first ? this.detailsBody(row)?.getBoundingClientRect().height : undefined;
                this.details = { ...this.details, [row.id]: { html: (response && response.html) || '' } };
                if (first) {
                    this.$nextTick(() => this.growDetails(row, from));
                }
            }).catch((response) => {
                if (this.detailRequests[row.id] !== seq) {
                    return;
                }
                this.details = { ...this.details, [row.id]: { error: i18n.t('base', 'The details could not be loaded.') } };
                log.error(response);
            });
        },
        // The row's detail URL with the columns the row shows: the detail leaves them out
        detailRequestUrl(row) {
            const url = String(row.detailUrl);
            return `${url}${url.includes('?') ? '&' : '?'}columns=${encodeURIComponent(this.detailColumns)}`;
        },
        // The details open and close as an accordion does: their body's height runs from 0 to its
        // content's with Bootstrap's `.collapsing` (`$transition-collapse`); reduced motion makes
        // it instant (_accessibility.scss), and an open row closing because another one opens
        // closes at once, so the one opening keeps its place.
        onDetailsEnter(el, done) {
            const body = el.querySelector?.('.data-table-row-details-body');
            if (!body) {
                done();
                return;
            }
            body.classList.add('collapsing');
            body.style.height = `${body.scrollHeight}px`;
            this.afterCollapseTransition(body, done);
        },
        onDetailsLeave(row, el, done) {
            const body = el.querySelector?.('.data-table-row-details-body');
            if (!body || this.closeAtOnce) {
                done();
                return;
            }
            this.collapsing = { ...this.collapsing, [row.id]: true };
            body.style.height = `${body.getBoundingClientRect().height}px`;
            // eslint-disable-next-line no-unused-expressions
            body.offsetHeight; // the height above is the start of the transition
            body.classList.add('collapsing');
            body.style.height = '';
            this.afterCollapseTransition(body, () => {
                const { [row.id]: closed, ...others } = this.collapsing;
                this.collapsing = others;
                done();
            });
        },
        detailsBody(row) {
            return document.getElementById(this.detailsId(row))?.querySelector('.data-table-row-details-body') || null;
        },
        // The detail has arrived in a row opening, or just opened, on its placeholder: the body
        // goes on to the content's height (a running transition takes the new height as its end)
        growDetails(row, from) {
            const body = this.detailsBody(row);
            if (!body || !this.isExpanded(row)) {
                return;
            }
            const to = body.scrollHeight;
            if (body.classList.contains('collapsing')) {
                if (body.style.height) {
                    body.style.height = `${to}px`;
                    body.hhCollapse?.restart();
                }
                return;
            }
            if (from === undefined || Math.abs(to - from) < 1) {
                return;
            }
            body.style.height = `${from}px`;
            // eslint-disable-next-line no-unused-expressions
            body.offsetHeight; // the height above is the start of the transition
            body.classList.add('collapsing');
            body.style.height = `${to}px`;
            this.afterCollapseTransition(body, () => {});
        },
        // As Bootstrap's `executeAfterTransition()`: on `transitionend`, or after the transition's
        // duration when the event does not come (`restart()`: a new end height, a new duration)
        afterCollapseTransition(body, done) {
            const style = window.getComputedStyle(body);
            const duration = (parseFloat(style.transitionDuration) || 0) + (parseFloat(style.transitionDelay) || 0);
            let finished = false;
            let timer = null;
            const finish = (event) => {
                if (finished || (event && event.target !== body)) {
                    return;
                }
                finished = true;
                clearTimeout(timer);
                body.removeEventListener('transitionend', finish);
                body.classList.remove('collapsing');
                body.style.height = '';
                delete body.hhCollapse;
                done();
            };
            if (duration <= 0) {
                finish();
                return;
            }
            const restart = () => {
                clearTimeout(timer);
                // The computed style is in seconds
                timer = setTimeout(finish, duration * 1000 + 5);
            };
            body.hhCollapse = { restart };
            body.addEventListener('transitionend', finish);
            restart();
        },
        detailsToggle(row) {
            const id = this.detailsId(row);
            return [...this.$el.querySelectorAll('.data-table-details-toggle')]
                .find((toggle) => toggle.getAttribute('aria-controls') === id) || null;
        },
        // "Retry" goes with the error it stood in: the focus moves to the row's chevron.
        retryDetail(row) {
            this.detailsToggle(row)?.focus();
            return this.loadDetail(row);
        },
        onFocusIn(event) {
            this.focusedDetailsId = event.target.closest?.('tr.data-table-row-details')?.id || null;
        },
        // Before an expanded row's details are rendered again (a refresh): the focus inside them
        // moves to the row's chevron. A focus lost to <body>, or in a dialog, concerns only the
        // details it was last in: it returns to their chevron, and the dialog gives the focus back
        // to it when it closes (`humhub.ui.focus.handOver()`). The focus elsewhere is left alone.
        handOverDetailFocus(row) {
            const details = document.getElementById(this.detailsId(row));
            const toggle = this.detailsToggle(row);
            if (!details || !toggle) {
                return;
            }
            const active = document.activeElement;
            const lost = !active || active === document.body;
            const inside = !lost && details.contains(active);
            const last = this.focusedDetailsId === details.id && (lost || !!active.closest('.modal'));
            if (!inside && !last) {
                return;
            }
            const ui = window.humhub && window.humhub.modules && window.humhub.modules.ui;
            const focus = ui && ui.focus;
            if (focus && typeof focus.handOver === 'function') {
                // No sibling takes the focus (`:not(*)`): the chevron does
                focus.handOver(details, ':not(*)', toggle);
            } else if (lost || inside) {
                toggle.focus();
            }
        },
        // A row an action replaced or removed: its detail may show what changed, so it is
        // dropped, and loaded again when the row is still expanded.
        resetDetail(id) {
            const details = { ...this.details };
            delete details[id];
            this.details = details;
            delete this.detailRequests[id];
            const row = this.rows.find((candidate) => candidate.id === id);
            if (row && this.hasRowDetail(row) && this.expanded[id]) {
                this.loadDetail(row);
            }
        },
        // A click beside the checkbox, in its cell, selects the row as the checkbox would. A click
        // elsewhere on the row does nothing: the chevron expands it, the main cell's link opens the record.
        onSelectCellClick(event) {
            if (event.target.closest('input')) {
                return;
            }
            event.currentTarget.querySelector('input')?.dispatchEvent(new MouseEvent('click', { bubbles: true, shiftKey: event.shiftKey }));
        },
        rowActions(row) {
            return (row.actions || [])
                .map((rowAction) => this.actionsById[rowAction.id] ? { ...this.actionsById[rowAction.id], url: rowAction.url } : null)
                .filter(Boolean);
        },
        // Whether the row's menu has an entry: its actions or a module's entries for it
        hasRowMenu(row) {
            return resolveMenuEntries(this.rowMenuId, this.menuEntries(row), { row }).length > 0;
        },
        menuEntries(row) {
            const entries = [];
            const actions = this.rowActions(row);
            actions.forEach((action, index) => {
                if (action.destructive && index > 0 && !actions[index - 1].destructive) {
                    entries.push({ id: `divider-${action.id}`, divider: true, sortOrder: index * 10 - 5 });
                }
                const entry = {
                    id: action.id,
                    label: action.label,
                    icon: action.icon,
                    url: action.url,
                    sortOrder: index * 10,
                    htmlOptions: action.destructive ? { class: 'dropdown-item-danger' } : {},
                };
                // A plain link stays a link (DropdownMenu lets its click through).
                if (action.kind !== 'link' || action.confirm) {
                    entry.onClick = () => this.runAction(row, action);
                }
                entries.push(entry);
            });
            return entries;
        },
        runAction(row, action, event) {
            // A plain link without confirmation stays a link (new tab, copy address).
            if (action.kind === 'link' && !action.confirm) {
                return Promise.resolve();
            }
            event?.preventDefault();
            this.closeMenus();

            const confirmed = action.confirm
                ? modal.confirm({ body: action.confirm, confirmText: action.label })
                : Promise.resolve(true);

            return confirmed.then((ok) => {
                if (!ok) {
                    return null;
                }
                switch (action.kind) {
                    case 'modal':
                        this.rememberDialogFocus({ rowId: row.id, index: this.rows.findIndex((candidate) => candidate.id === row.id) });
                        return modal.load(action.url);
                    case 'post':
                        return this.submitPost(action.url);
                    case 'request':
                        return this.request(row, action);
                    default:
                        window.location.assign(action.url);
                        return null;
                }
            });
        },
        // The ⋮ menu an action was chosen from stays open on its own (its entry handles the click).
        closeMenus() {
            const Dropdown = typeof bootstrap === 'undefined' ? null : bootstrap.Dropdown;
            this.$el.querySelectorAll?.('[data-bs-toggle="dropdown"][aria-expanded="true"]').forEach((toggle) => {
                Dropdown?.getInstance(toggle)?.hide();
            });
        },
        submitPost(url) {
            const form = document.createElement('form');
            form.method = 'post';
            form.action = url;
            const param = document.querySelector('meta[name="csrf-param"]')?.getAttribute('content');
            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            if (param && token) {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = param;
                input.value = token;
                form.appendChild(input);
            }
            document.body.appendChild(form);
            form.submit();
        },
        // Hands the keyboard focus on once an action took the element that held it (docs/ui/keyboard.md,
        // "Moving the focus"). After a row's action: to the ⋮ menu of the row (else its first link or
        // button), else of the row now in its place, else of the last one. After a bulk action (no
        // `rowId`): to the checkbox of the page. Else to the table's title or the table. Only a focus
        // that is lost or still in the closing dialog, not one the user moved on meanwhile. Not
        // `ownDialog`: while a dialog the table did not open is there, it gives the focus back itself.
        handOverFocus({ rowId = null, index = 0, ownDialog = true } = {}) {
            if (!this.$refs.table || !isFocusLost() || (!ownDialog && document.body.classList.contains('modal-open'))) {
                return;
            }
            const rows = rowId === null ? [] : [...this.$refs.table.querySelectorAll('tbody > tr[data-id]')];
            const row = rows.find((candidate) => candidate.dataset.id === String(rowId)) || rows[Math.min(index, rows.length - 1)];
            const targets = row
                ? [row.querySelector('.data-table-actions-toggle'), ...row.querySelectorAll('a[href], button'), row]
                : [];
            focusFirst(...targets, this.$refs.pageCheckbox, this.$refs.title, this.$refs.table);
        },
        // Where the focus goes should the form of a dialog this table opened reload it
        // (`humhub:data-table:refresh`), forgotten once the dialog closed without.
        rememberDialogFocus(target) {
            this.dialogFocus = target;
            document.getElementById('globalModal')?.addEventListener('hidden.bs.modal', () => {
                if (this.dialogFocus === target) {
                    this.dialogFocus = null;
                }
            }, { once: true });
        },
        // Loads the page again after an action, and clears the selection only then: the selection
        // menu, which may hold the focus or be the trigger of the closing dialog, stays until the
        // focus can be handed on (`target`: see handOverFocus()).
        reloadAfterAction(target = {}) {
            return this.fetch(true)
                .then(() => {
                    this.clearSelection();
                    return this.$nextTick();
                })
                .then(() => this.handOverFocus(target));
        },
        request(row, action) {
            this.busy = { ...this.busy, [row.id]: true };

            return client.post(action.url).then((response) => {
                const index = this.rows.findIndex((candidate) => candidate.id === row.id);
                let changed = Promise.resolve();
                if (response && response.removed) {
                    this.rows = this.rows.filter((candidate) => candidate.id !== row.id);
                    this.total = Math.max(0, this.total - 1);
                    const expanded = { ...this.expanded };
                    delete expanded[row.id];
                    this.expanded = expanded;
                    this.resetDetail(row.id);
                    if (!this.rows.length && this.total > 0) {
                        // The page's last row went while other pages have rows: show the page before
                        this.page = Math.max(1, this.page - 1);
                        changed = this.fetch();
                    }
                } else if (response && response.row) {
                    if (index !== -1) {
                        this.rows.splice(index, 1, response.row);
                    }
                    this.resetDetail(row.id);
                } else {
                    // An answer without the new row (e.g. another API's own shape): reload the page
                    changed = this.fetch(true);
                }
                // The row, or its menu, may have gone with the focus on it
                changed.then(() => this.$nextTick(() => this.handOverFocus({ rowId: row.id, index })));
                if (response && response.message) {
                    status('success', response.message);
                }
                // Other blocks of the page may show what the row changed (e.g. a total)
                this.$el.dispatchEvent(new CustomEvent(ROW_ACTION_EVENT, {
                    bubbles: true,
                    detail: { tableId: this.tableId, actionId: action.id, rowId: row.id, response },
                }));
            }).catch((response) => {
                status('error', this.errorText(response));
                log.error(response);
            }).finally(() => {
                const busy = { ...this.busy };
                delete busy[row.id];
                this.busy = busy;
            });
        },
    },
};
</script>
