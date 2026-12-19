/**
 * Filter types: the control `FilterBar` renders for a filter definition of a type a module adds.
 *
 * See docs/develop/ui-js-vuejs-extensions.md#filter-types
 */
import { reactive } from 'vue';
import { isValidName } from '../components.js';
import { ensureRegistration } from '../loader.js';
import { log } from '../log.js';
import { isNonEmptyString } from './lists.js';

// type -> component name
const types = reactive({});

// Built into FilterBar
const CORE_TYPES = ['text', 'select', 'picker', 'tags', 'checkbox'];

/**
 * Renders every filter of `type` (`<module>.<name>`) with the registered component `componentName`: props `filter`,
 * `modelValue` and `inputId`, event `update:modelValue`. The first registration of a type wins.
 */
export const registerFilterType = (type, componentName) => {
    if (!isNonEmptyString(type)) {
        log.error('Invalid filter type "' + type + '" — must be a non-empty string');
        return;
    }

    if (CORE_TYPES.includes(type)) {
        log.error('Filter type "' + type + '" is a core type of FilterBar and cannot be registered');
        return;
    }

    if (!isValidName(componentName)) {
        log.error('Invalid Vue component name "' + componentName + '" for filter type "' + type + '" — PascalCase producing a dashed tag name required');
        return;
    }

    if (types[type]) {
        if (types[type] === componentName) {
            log.debug('Component "' + componentName + '" is already registered for filter type "' + type + '"');
        } else {
            log.error('Filter type "' + type + '" is already registered to "' + types[type] + '" — "' + componentName + '" is ignored');
        }
        return;
    }

    types[type] = componentName;
};

/**
 * The component name of the filter type `type`, or `null`. Reactive.
 */
export const getFilterType = (type) => {
    if (!types[type]) {
        // A module's type: its bundle registers it, and the reactive registry shows it then
        ensureRegistration('filterType', type);
    }

    return types[type] || null;
};
