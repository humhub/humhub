/*!
 * AUTO-GENERATED FILE — do not edit.
 * Compiled from protected/humhub/vue/ via `grunt build-vue --module=core`.
 * See docs/develop/ui-js-vuejs-build.md
 */
import { t as getConfig, i as i18n } from "./runtime-CIX9x5Lm.js";
import "vue";
const SIZE_UNITS = ["B", "KB", "MB", "GB", "TB"];
function formatFileSize(bytes) {
  let value = Number(bytes) || 0;
  let unit = 0;
  while (value >= 1024 && unit < SIZE_UNITS.length - 1) {
    value /= 1024;
    unit++;
  }
  const formatted = value.toLocaleString(void 0, { maximumFractionDigits: unit === 0 ? 0 : 1 });
  return `${formatted} ${SIZE_UNITS[unit]}`;
}
function maxFileSize() {
  const upload = (getConfig("file") || {}).upload || {};
  return Number(upload.maxFileSize) || 0;
}
function tooLargeMessage(limit = maxFileSize()) {
  return limit > 0 ? i18n.t("FileModule.base", "The file is too large. Maximum: {size}", { size: formatFileSize(limit) }) : i18n.t("FileModule.base", "The file is too large.");
}
export {
  formatFileSize as f,
  maxFileSize as m,
  tooLargeMessage as t
};
//# sourceMappingURL=fileSize-Clm3OACe.js.map
