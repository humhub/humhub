<template>
    <div class="spaces-browser">
        <EntityBrowser
            ref="directory"
            :url="listUrl"
            :title="labels.title"
            :filters="filters"
            :actions="actions"
            :page-size="24"
            id-prefix="space-filter"
        >
            <template #card="{ item }">
                <SpaceCard :space="item" @filter-tag="filterByTag" />
            </template>
            <template #skeleton>
                <SpaceCardSkeleton />
            </template>
        </EntityBrowser>
    </div>
</template>

<script>
import { apiUrl, i18n } from '@humhub/vue';
import SpaceCard from './SpaceCard.vue';
import SpaceCardSkeleton from './SpaceCardSkeleton.vue';

/**
 * The spaces browser (`/spaces`), mounted by `space\widgets\SpacesBrowser`: the core
 * `EntityBrowser` titled "Spaces", fed by `GET /api/v2/space?purpose=directory` (the platform's
 * space search, see `SpaceList`), with the page header actions (`SpacesHeaderActions` as
 * data) and the filter definitions of the `SpaceList`. Each `SpaceCard` loads the viewer's state
 * from the page's store (`components/spaceStates.js`: one `GET space/states` for the cards of a
 * loaded page), which follows the follow and membership changes; the button classes and icons
 * are the page's `space.card` config.
 *
 * A card's tag sets the search (`setFilter('q', tag)`).
 *
 * Props: `filters`, `actions`.
 *
 * @since 1.20
 */
export default {
    name: 'SpacesBrowser',
    i18nCategories: ['SpaceModule.base', 'base'],
    // `EntityBrowser` is a core component, resolved through the global registry (CoreVueAsset).
    components: { SpaceCard, SpaceCardSkeleton },
    props: {
        filters: { type: Array, default: () => [] },
        actions: { type: Array, default: () => [] },
    },
    computed: {
        listUrl() {
            return apiUrl('space', { purpose: 'directory' });
        },
        labels() {
            return {
                title: i18n.t('SpaceModule.base', 'Spaces'),
            };
        },
    },
    methods: {
        filterByTag(tag) {
            this.$refs.directory.setFilter('q', tag);
        },
    },
};
</script>
