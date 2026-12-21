<template>
    <div v-if="column.type === 'main'" class="data-table-main">
        <img v-if="cell.image" :src="cell.image" class="data-table-main-image" alt="" aria-hidden="true">
        <span
            v-else-if="cell.icon"
            class="data-table-main-image data-table-main-icon"
            :class="{ 'has-color': !!cell.color }"
            :style="tileStyle"
            aria-hidden="true"
        ><i :class="'ti ti-' + cell.icon"></i></span>
        <span
            v-else-if="cell.initials"
            class="data-table-main-image data-table-main-initials"
            :style="tileStyle"
            aria-hidden="true"
        >{{ cell.initials }}</span>
        <span class="data-table-main-text">
            <a v-if="cell.url" :href="cell.url" class="data-table-main-name" data-tooltip="overflow">{{ cell.text }}</a>
            <span v-else class="data-table-main-name" data-tooltip="overflow">{{ cell.text }}</span>
            <span v-if="cell.subtitle" class="data-table-main-subtitle" data-tooltip="overflow">{{ cell.subtitle }}</span>
        </span>
    </div>
    <span v-else-if="column.type === 'badge'" class="data-table-badges">
        <template v-for="badge in badges" :key="badge.value || badge.text">
            <button
                v-if="column.filter && badge.value !== undefined"
                type="button"
                class="badge"
                :class="toneClass(badge)"
                data-bs-toggle="tooltip"
                :data-bs-title="filterLabel(badge)"
                :aria-label="filterLabel(badge)"
                @click.stop="$emit('filter', column.filter, badge.value)"
            >{{ badge.text }}</button>
            <span v-else class="badge" :class="toneClass(badge)">{{ badge.text }}</span>
        </template>
    </span>
    <time v-else-if="column.type === 'date' && cell.value" :datetime="cell.value" :title="cell.title">{{ cell.text }}</time>
    <span
        v-else-if="cell.tooltip"
        class="data-table-has-tooltip"
        tabindex="0"
        data-bs-toggle="tooltip"
        :data-bs-title="cell.tooltip"
    >{{ cell.text }}<span class="visually-hidden">: {{ cell.tooltip }}</span></span>
    <span v-else-if="ownTitle" :title="cell.title">{{ cell.text }}</span>
    <span v-else class="data-table-text" data-tooltip="overflow">{{ cell.text }}</span>
</template>

<script>
import { colorContrast, i18n } from '@humhub/vue';

/**
 * One cell of a `DataTable` (internal, see `DataTable.vue`), rendered by its column's type: the
 * main column's image (or a Tabler icon or the initials on a coloured tile), linked name and subtitle, the badges of a badge column (buttons setting the
 * column's filter when it has one), a date with its full date and time as tooltip, or a text.
 *
 * The name, the subtitle and a text cut off with an ellipsis show their full text in core's overflow
 * tooltip (`data-tooltip="overflow"`, `ui.tooltip`), only while cut off. A text cell with a `title`
 * of its own (other than its text, e.g. a username) keeps that as its tooltip instead. A number or
 * text cell with a `tooltip` (e.g. the first names behind a count) shows it in core's tooltip, as
 * a tab stop of its own, the text also visually hidden in the cell for assistive technology.
 *
 * @since 1.20
 */
export default {
    name: 'TableCell',
    props: {
        column: { type: Object, required: true },
        cell: { type: [Object, Array], required: true },
    },
    emits: ['filter'],
    computed: {
        // A text cell whose `title` says something else than its text
        ownTitle() {
            return !!this.cell.title && this.cell.title !== this.cell.text;
        },
        badges() {
            return Array.isArray(this.cell) ? this.cell : [this.cell];
        },
        // The icon or the initials on the record's colour: in white or black, whichever is readable (WCAG 1.4.3)
        tileStyle() {
            return this.cell.color
                ? { backgroundColor: this.cell.color, color: colorContrast(this.cell.color) || undefined }
                : null;
        },
    },
    methods: {
        // A tone is the pale `.badge-<tone>`; `neutral` (or none) the plain `.badge`
        toneClass(badge) {
            return badge.tone && badge.tone !== 'neutral' ? `badge-${badge.tone}` : null;
        },
        filterLabel(badge) {
            return i18n.t('base', 'Filter by {value}', { value: badge.text });
        },
    },
};
</script>
