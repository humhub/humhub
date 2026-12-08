/**
 * Picker sources (where a picker searches) and picker images (how a picker shows an item's image).
 *
 * See docs/develop/ui-js-vuejs-picker.md
 */
import { reactive } from 'vue';
import { isValidName } from '../components.js';
import { ensureRegistration } from '../loader.js';
import { log } from '../log.js';
import { isNonEmptyString } from './lists.js';

// name -> factory; looked up when a picker mounts, not while rendering
const sources = {};
// type -> {component, toProps}
const images = reactive({});

// Built into PickerImage
const CORE_IMAGES = ['icon', 'color', 'url'];

/**
 * Registers the picker source `name`: `factory({itemKey, params})` returns `{search(term) → Promise<item[]>}`. Used
 * by `<select data-picker-source="name">` and `<PickerInput source="name">`. The first registration wins.
 *
 * @since 1.20
 */
export const registerPickerSource = (name, factory) => {
    if (!isNonEmptyString(name) || typeof factory !== 'function') {
        log.error('Invalid picker source "' + name + '" — a non-empty name and a factory function are required');
        return;
    }

    if (sources[name]) {
        if (sources[name] === factory) {
            log.debug('Picker source "' + name + '" is already registered');
        } else {
            log.error('Picker source "' + name + '" is already registered — the new factory is ignored');
        }
        return;
    }

    sources[name] = factory;
};

/**
 * The factory of the picker source `name`, or `null`.
 */
export const getPickerSource = (name) => sources[name] || null;

/**
 * Renders the images of `type` with the registered component `componentName`; `toProps(image, size)` maps an image
 * to its props (default: the image plus `size`). The first registration wins.
 *
 * @since 1.20
 */
export const registerPickerImage = (type, componentName, toProps) => {
    if (!isNonEmptyString(type) || CORE_IMAGES.includes(type)) {
        log.error('Invalid picker image type "' + type + '" — a non-empty name other than ' + CORE_IMAGES.join(', ') + ' is required');
        return;
    }

    if (!isValidName(componentName)) {
        log.error('Invalid Vue component name "' + componentName + '" for picker image type "' + type + '" — PascalCase producing a dashed tag name required');
        return;
    }

    if (images[type]) {
        if (images[type].component === componentName) {
            log.debug('Picker image type "' + type + '" is already registered');
        } else {
            log.error('Picker image type "' + type + '" is already registered to "' + images[type].component + '" — "' + componentName + '" is ignored');
        }
        return;
    }

    images[type] = {
        component: componentName,
        toProps: typeof toProps === 'function' ? toProps : (image, size) => ({ ...image, size }),
    };
};

/**
 * `{component, toProps}` of the picker image type `type`, or `null`. Reactive: the image of a module's type shows once
 * its bundle, loaded here, registered it.
 */
export const getPickerImage = (type) => {
    if (!images[type] && !CORE_IMAGES.includes(type)) {
        ensureRegistration('pickerImage', type);
    }

    return images[type] || null;
};
