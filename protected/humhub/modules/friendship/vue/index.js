/**
 * The friendship module's Vue entry (see "Module file layout" in docs/develop/ui-js-vuejs-components.md).
 *
 * Registers every top-level component under its filename, as the generated entry does, plus
 * the module's entry `friendship` of the user card's (`UserCard`) `user.card-actions` slot (see the user
 * module's `UserCard`).
 */
import { register, registerSlotComponent } from '@humhub/vue';
import UserCardFriendshipAction from './components/UserCardFriendshipAction.vue';

Object.entries(import.meta.glob('./*.vue', { eager: true, import: 'default' })).forEach(([path, component]) => {
    register(path.slice('./'.length, -'.vue'.length), component);
});

register('UserCardFriendshipAction', UserCardFriendshipAction);
registerSlotComponent('user.card-actions', 'UserCardFriendshipAction', { id: 'friendship', sortOrder: 100 });
