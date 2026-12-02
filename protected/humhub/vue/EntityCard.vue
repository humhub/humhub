<template>
    <article class="card entity-card">
        <div v-if="cover !== 'none' || $slots.badges" class="entity-card-cover" :class="coverClass" :style="coverStyle">
            <slot name="image">
                <template v-if="imageUrl">
                    <a v-if="url" :href="url" v-bind="linkTarget" aria-hidden="true" tabindex="-1">
                        <img :src="imageUrl" class="entity-card-image" width="80" height="80" alt="">
                    </a>
                    <img v-else :src="imageUrl" class="entity-card-image" width="80" height="80" alt="">
                </template>
            </slot>
            <span v-if="stats.length" class="badge rounded-pill entity-card-pill">
                <template v-for="stat in stats" :key="stat.kind">
                    <button
                        v-if="stat.clickable"
                        type="button"
                        class="entity-card-stat"
                        :class="`entity-card-stat-${stat.kind}`"
                        data-bs-toggle="tooltip"
                        :data-bs-title="stat.label"
                        :aria-label="stat.label"
                        @click="$emit('stat-click', stat.kind)"
                    ><i class="ti" :class="stat.icon" aria-hidden="true"></i><span>{{ stat.count }}</span></button>
                    <span
                        v-else
                        class="entity-card-stat"
                        :class="`entity-card-stat-${stat.kind}`"
                        data-bs-toggle="tooltip"
                        :data-bs-title="stat.label"
                    ><i class="ti" :class="stat.icon" aria-hidden="true"></i><span aria-hidden="true">{{ stat.count }}</span><span class="visually-hidden">{{ stat.label }}</span></span>
                </template>
            </span>
            <div v-if="$slots.badges" class="entity-card-badges" :class="badgesClass">
                <slot name="badges" />
            </div>
        </div>

        <div class="entity-card-header">
            <a v-if="url" class="entity-card-title" :href="url" v-bind="linkTarget"><slot name="title">{{ title }}</slot></a>
            <span v-else class="entity-card-title"><slot name="title">{{ title }}</slot></span>
            <p v-if="subtitle !== null" class="entity-card-subtitle">{{ subtitle }}</p>
            <slot name="subtitle" />
        </div>

        <div class="entity-card-body">
            <slot>
                <p v-if="text" class="entity-card-text">{{ text }}</p>
            </slot>
        </div>

        <slot name="tags">
            <div v-if="visibleTags.length" class="entity-card-tags">
                <template v-for="tag in visibleTags" :key="tag">
                    <button
                        v-if="tagMode === 'filter'"
                        type="button"
                        class="badge entity-card-tag"
                        v-bind="tagTooltipAttrs(tag)"
                        :aria-label="tagLabel(tag)"
                        @click="onFilterTag(tag)"
                    >{{ tag }}</button>
                    <a v-else-if="tagMode === 'link'" class="badge entity-card-tag" :href="tagHref(tag)" v-bind="tagTooltipAttrs(tag)" :aria-label="tagLabel(tag)">{{ tag }}</a>
                    <span v-else class="badge entity-card-tag">{{ tag }}</span>
                </template>
            </div>
        </slot>

        <div v-if="actionsLoading || $slots.actions" class="entity-card-footer">
            <button v-if="actionsLoading" type="button" class="btn btn-light entity-card-action entity-card-placeholder" disabled aria-hidden="true" tabindex="-1">&nbsp;</button>
            <slot v-else name="actions" />
        </div>
    </article>
</template>

<script>
import { i18n } from '@humhub/vue';

/**
 * The card of one person, space, module or any other item of a module — after the HumHub design
 * system v2's entity card (`docs/ui/entity-card.md`, `resources/scss/_entity-card.scss`). Every
 * card of an entity browser, and any card that shows one item to discover and act on, is an
 * `EntityCard`; `UserCard`, `SpaceCard` and the marketplace's `ModuleCard` are wrappers of it.
 * There is no server-rendered variant: a card always comes from a Vue island.
 *
 * Its parts, each left out when it has nothing to show:
 *
 * - **Cover** (`cover`): `banner` (default — `coverUrl` as background image, else plain grey; the
 *   image sits on it), `plain` (no background; a module's icon), `media` (a 16:9 picture, for
 *   course or product pictures: `coverUrl`, else grey) or `none` (for cards without a cover —
 *   rendered as `plain` when there are badges). The image is the `image` slot (an avatar:
 *   `UserImage`, `SpaceImage` with the class `entity-card-avatar`), else `imageUrl` (80px, linked
 *   to `url` like the title, hidden from screen readers and the tab order).
 * - **Stat pill** (`stats`: `[{kind, icon, count, label, clickable?}]`): `icon` a Tabler class; a
 *   `clickable` count is a button emitting `stat-click` with the `kind`, else text with the
 *   `label` for screen readers.
 * - **Badges**: the `badges` slot, top right of the cover (`.entity-card-badges`, plus
 *   `badgesClass`).
 * - **Title and subtitle**: `title` (or the `title` slot for marked-up text), linked to `url`
 *   (`external` opens it in a new tab), `subtitle` (a `null` one is left out) and the `subtitle`
 *   slot for further lines (an `ExtensionSlot`).
 * - **Body**: the default slot, else `text` (cut after 3 lines). Always rendered, so cards in a
 *   row line up.
 * - **Tags** (`tags`, trimmed, empty ones dropped, at most `maxTags`): buttons calling the host's
 *   `@filter-tag` (the function prop `onFilterTag`) with the tag when it passes one; else links to
 *   `tagUrl` (a string with `{tag}`) when given; else plain chips. Their label, and with `tagTooltip`
 *   (default) their tooltip, is "Filter by …". The `tags` slot replaces them.
 * - **Footer**: the `actions` slot, each action a `.entity-card-action`; with `actionsLoading` a
 *   disabled placeholder instead, while the viewer's state loads.
 *
 * A host adds its own class (`class="course-card"`) to the root. Emits `stat-click` (the kind).
 * Messages of the `base` category.
 *
 * @since 1.20
 */
export default {
    name: 'EntityCard',
    props: {
        title: { type: String, required: true },
        url: { type: String, default: null },
        external: { type: Boolean, default: false },
        subtitle: { type: String, default: null },
        cover: { type: String, default: 'banner', validator: (value) => ['banner', 'plain', 'media', 'none'].includes(value) },
        coverUrl: { type: String, default: null },
        imageUrl: { type: String, default: null },
        stats: { type: Array, default: () => [] },
        badgesClass: { type: [String, Array, Object], default: null },
        text: { type: String, default: null },
        tags: { type: Array, default: () => [] },
        maxTags: { type: Number, default: 5 },
        tagUrl: { type: String, default: null },
        // "Filter by …" as tooltip of a tag that filters or links; off where the click does something else
        // for now (the Space and People cards run a search), the label stays
        tagTooltip: { type: Boolean, default: true },
        // `@filter-tag="…"` of the host: a function prop (Vue 3 passes a listener as `onFilterTag`),
        // so the card knows whether its tags filter
        onFilterTag: { type: Function, default: null },
        actionsLoading: { type: Boolean, default: false },
    },
    emits: ['stat-click'],
    computed: {
        coverClass() {
            if (this.cover === 'plain' || this.cover === 'none') {
                return 'entity-card-cover-plain';
            }
            return this.cover === 'media' ? 'entity-card-cover-media' : null;
        },
        coverStyle() {
            return this.coverUrl && (this.cover === 'banner' || this.cover === 'media')
                ? { backgroundImage: `url(${JSON.stringify(this.coverUrl)})` }
                : {};
        },
        linkTarget() {
            return this.external ? { target: '_blank', rel: 'noopener' } : {};
        },
        visibleTags() {
            return this.tags
                .map((tag) => String(tag).trim())
                .filter((tag) => tag !== '')
                .slice(0, this.maxTags);
        },
        tagMode() {
            if (this.onFilterTag) {
                return 'filter';
            }
            return this.tagUrl ? 'link' : null;
        },
    },
    methods: {
        tagLabel(tag) {
            return i18n.t('base', 'Filter by {value}', { value: tag });
        },
        tagTooltipAttrs(tag) {
            return this.tagTooltip ? { 'data-bs-toggle': 'tooltip', 'data-bs-title': this.tagLabel(tag) } : {};
        },
        tagHref(tag) {
            return this.tagUrl.replace('{tag}', encodeURIComponent(tag));
        },
    },
};
</script>
