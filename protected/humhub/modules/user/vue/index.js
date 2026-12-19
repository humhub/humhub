/**
 * The user module's Vue entry (see "Module file layout" in docs/develop/ui-js-vuejs-components.md).
 *
 * Registers every top-level component under its filename, as the generated entry does, plus
 * the core's own entry of the user card's (`UserCard`) `user.card-actions` slot — registered like any
 * module's, so a module can reorder, replace or remove it by id (see `UserCard`) — and the
 * `user` filter type of `FilterBar` (`UserFilterControl`, the control of a `UserFilter`).
 * Also registers the `user` picker source and image type (see components/pickerSource.js).
 */
import { register, registerFilterType, registerPickerImage, registerPickerSource, registerSlotComponent } from '@humhub/vue';
import UserCardFollowAction from './components/UserCardFollowAction.vue';
import { userPickerImageProps, userPickerSource } from './components/pickerSource.js';

Object.entries(import.meta.glob('./*.vue', { eager: true, import: 'default' })).forEach(([path, component]) => {
    register(path.slice('./'.length, -'.vue'.length), component);
});

register('UserCardFollowAction', UserCardFollowAction);
registerSlotComponent('user.card-actions', 'UserCardFollowAction', { id: 'follow', sortOrder: 200 });

registerFilterType('user', 'UserFilterControl');

registerPickerSource('user', userPickerSource);
registerPickerImage('user', 'UserImage', userPickerImageProps);
