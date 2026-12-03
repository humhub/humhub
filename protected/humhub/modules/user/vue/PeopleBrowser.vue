<template>
    <div class="people-browser">
        <EntityBrowser
            ref="directory"
            :url="listUrl"
            :title="labels.title"
            :filters="filters"
            :actions="actions"
            :page-size="24"
            id-prefix="people-filter"
        >
            <template #card="{ item }">
                <UserCard :user="item" @filter-tag="filterByTag" />
            </template>
            <template #skeleton>
                <UserCardSkeleton />
            </template>
        </EntityBrowser>
    </div>
</template>

<script>
import { apiUrl, i18n } from '@humhub/vue';
import UserCard from './UserCard.vue';
import UserCardSkeleton from './UserCardSkeleton.vue';

/**
 * The People browser (`/people`), mounted by `user\widgets\PeopleBrowser`: the core
 * `EntityBrowser` titled "People", fed by `GET /api/v2/user?purpose=directory` (the platform's
 * user search, see `UserList`), with the page header actions (`PeopleHeaderActions` as data)
 * and the filters (`UserList::definitions()`). Each `UserCard` loads the viewer's state from the
 * page's store (`components/userStates.js`: one `GET user/states` for the cards of a loaded
 * page), which follows the follow and friendship changes; the button classes, icons and the
 * follow and friendship switches are the page's `user.card` config.
 *
 * A card's tag adds itself to the tag picker (`setFilter('tag', [tag], { add: true })`), or sets
 * the search where there is no tag filter.
 *
 * Props: `filters`, `actions`.
 *
 * @since 1.20
 */
export default {
    name: 'PeopleBrowser',
    i18nCategories: ['UserModule.base', 'FriendshipModule.base', 'base'],
    // `EntityBrowser` is a core component, resolved through the global registry (CoreVueAsset).
    components: { UserCard, UserCardSkeleton },
    props: {
        filters: { type: Array, default: () => [] },
        actions: { type: Array, default: () => [] },
    },
    computed: {
        listUrl() {
            return apiUrl('user', { purpose: 'directory' });
        },
        labels() {
            return {
                title: i18n.t('UserModule.base', 'People'),
            };
        },
    },
    methods: {
        filterByTag(tag) {
            // No tag picker while no user has a tag: fall back to the search.
            if (!this.$refs.directory.setFilter('tag', [tag], { add: true })) {
                this.$refs.directory.setFilter('q', tag);
            }
        },
    },
};
</script>
