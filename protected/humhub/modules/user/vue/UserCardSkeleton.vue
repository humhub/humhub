<template>
    <EntityCardSkeleton class="people-card-skeleton" show-tags :icon="false" />
</template>

<script>
/**
 * The placeholder of a `UserCard` while a list of them loads (e.g. the `skeleton` slot of
 * `EntityBrowser`): the core `EntityCardSkeleton` in the user card's geometry — the full-width cover
 * with the 80px avatar, the name and the subtitle, two detail lines, a row of tags and the
 * full-width button. `user\widgets\PeopleBrowser`'s placeholder renders the same markup.
 *
 * @since 1.20
 */
export default {
    name: 'UserCardSkeleton',
};
</script>
