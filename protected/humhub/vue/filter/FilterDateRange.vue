<template>
    <div class="filter-date-range" role="group" :aria-label="filter.label || null">
        <span v-if="filter.label" class="filter-date-range-label" aria-hidden="true">{{ filter.label }}</span>
        <span class="filter-date-range-fields">
            <label class="visually-hidden" :for="inputId">{{ labels.from }}</label>
            <input
                :id="inputId"
                type="date"
                class="form-control filter-date-range-input"
                :value="range.from"
                min="1000-01-01"
                max="9999-12-31"
                :title="title(labels.from)"
                @change="change($event, 'from')"
            >
            <span class="filter-date-range-separator" aria-hidden="true">–</span>
            <label class="visually-hidden" :for="`${inputId}-to`">{{ labels.to }}</label>
            <input
                :id="`${inputId}-to`"
                type="date"
                class="form-control filter-date-range-input"
                :value="range.to"
                min="1000-01-01"
                max="9999-12-31"
                :title="title(labels.to)"
                @change="change($event, 'to')"
            >
        </span>
    </div>
</template>

<script>
import { i18n } from '@humhub/vue';
import { parseDateRange, serializeDateRange } from './filterQuery.js';

/**
 * The control of a `daterange` filter inside a `FilterBar` cell (internal to `FilterControl`):
 * the filter's `label`, then two native date fields, From and To, in a group named by it (beside
 * the label while they fit, below it in a narrower cell, one under the other in a narrow one). The
 * value is one string, `from..to` (ISO dates, either side empty for an open end, `''` for none —
 * see `filterQuery.js`); a change of either field applies at once, a From after the To swaps
 * them. The fields take a year of four digits (`min`/`max`), as the value's ISO dates have it:
 * while a year is typed, the browser reports every digit as a change (`0002-…`, `0020-…`,
 * `0202-…`), and a change of an invalid field is not applied.
 *
 * @since 1.20
 */
export default {
    name: 'FilterDateRange',
    props: {
        filter: { type: Object, required: true },
        modelValue: { type: String, default: '' },
        inputId: { type: String, required: true },
    },
    emits: ['update:modelValue'],
    computed: {
        range() {
            return parseDateRange(this.modelValue);
        },
        labels() {
            return {
                from: i18n.t('base', 'From'),
                to: i18n.t('base', 'To'),
            };
        },
    },
    methods: {
        title(part) {
            return this.filter.label ? `${this.filter.label}: ${part}` : part;
        },
        change(event, end) {
            if (!event.target.validity.valid) {
                return;
            }
            const { from, to } = { ...this.range, [end]: event.target.value };
            const swap = from && to && from > to;
            this.$emit('update:modelValue', serializeDateRange(swap ? { from: to, to: from } : { from, to }));
        },
    },
};
</script>
