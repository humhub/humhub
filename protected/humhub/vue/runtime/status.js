/**
 * Status messages through `humhub.ui.status`, which keeps a message until the status bar (StatusBar.vue) shows it.
 */
import { legacy } from './legacy.js';

/**
 * Shows a message in the status bar.
 *
 * @param {'success'|'info'|'warn'|'error'} level
 * @param {string} message text, not HTML
 * @param {string} [details] e.g. the trace of an error
 * @param {number} [closeAfter] milliseconds
 */
export const status = (level, message, details, closeAfter) => legacy('ui.status').show(level, message, details, closeAfter);

/**
 * Says a message to screen readers only, without a toast (WCAG 4.1.3).
 */
export const announce = (message) => legacy('ui.status').announce(message);

/**
 * For the status bar: the handler that shows the messages, or `null` while there is none.
 */
export const setStatusHandler = (handler) => legacy('ui.status').setHandler(handler);
