<template>
    <EntityCardSkeleton class="space-card-skeleton" :subtitle="false" :lines="3" show-tags :icon="false" />
</template>

<script>
/**
 * The placeholder of a `SpaceCard` while a list of them loads (e.g. the `skeleton` slot of
 * `EntityBrowser`): the core `EntityCardSkeleton` in the space card's geometry — the full-width cover
 * with the 80px avatar, the name, three description lines, a row of tags and the full-width
 * button. `space\widgets\SpacesBrowser`'s placeholder renders the same markup.
 *
 * @since 1.20
 */
export default {
    name: 'SpaceCardSkeleton',
};
</script>
