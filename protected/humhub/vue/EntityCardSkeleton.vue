<template>
    <div class="card entity-card entity-card-skeleton placeholder-glow" aria-hidden="true">
        <div v-if="cover === 'media'" class="entity-card-cover entity-card-cover-media placeholder"></div>
        <div v-else-if="cover !== 'none'" class="entity-card-cover" :class="{ 'entity-card-cover-plain': cover === 'plain' }">
            <span class="placeholder" :class="cover === 'plain' ? 'entity-card-skeleton-image' : 'entity-card-skeleton-avatar'"></span>
        </div>
        <div class="entity-card-header">
            <span class="placeholder entity-card-skeleton-title"></span>
            <span v-if="subtitle" class="placeholder entity-card-skeleton-subtitle"></span>
        </div>
        <div class="entity-card-body">
            <span
                v-for="line in lines"
                :key="line"
                class="placeholder entity-card-skeleton-line"
                :class="{ 'entity-card-skeleton-line-short': line === lines }"
            ></span>
        </div>
        <div v-if="showTags" class="entity-card-tags">
            <span v-for="tag in 3" :key="tag" class="placeholder entity-card-skeleton-tag"></span>
        </div>
        <div class="entity-card-footer">
            <span class="placeholder entity-card-skeleton-action"></span>
            <span v-if="icon" class="placeholder entity-card-skeleton-icon"></span>
        </div>
    </div>
</template>

<script>
/**
 * A placeholder card, shown by `EntityGrid` while its first page loads: an entity card
 * (`.entity-card-skeleton`) of Bootstrap placeholders, so the layout does not jump when the
 * results arrive. Its glow stops under `prefers-reduced-motion` (`resources/scss/_entity-card.scss`).
 * A server rendered placeholder of an island may render the same markup.
 *
 * Without props: an 80px avatar on a cover (`EntityCard`'s default cover, `banner`), a title and
 * a subtitle bar, two text lines, and the footer's full-width action beside a small square icon
 * button. The props give it another card's geometry: `cover` — the covers of `EntityCard`:
 * `banner`; `plain` for an 80px image without background (the module card); `media` for a 16:9
 * picture, the whole cover a placeholder; `none` for no cover —, `subtitle`, `lines` (the last
 * one short), `showTags` (a row of three badges) and `icon`. See `UserCardSkeleton` and
 * `SpaceCardSkeleton`.
 *
 * @since 1.20
 */
export default {
    name: 'EntityCardSkeleton',
    props: {
        cover: { type: String, default: 'banner', validator: (value) => ['banner', 'plain', 'media', 'none'].includes(value) },
        subtitle: { type: Boolean, default: true },
        lines: { type: Number, default: 2 },
        showTags: { type: Boolean, default: false },
        icon: { type: Boolean, default: true },
    },
};
</script>
