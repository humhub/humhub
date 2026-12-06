/*!
 * AUTO-GENERATED FILE — do not edit.
 * Compiled from protected/humhub/vue/ via `grunt build-vue --module=core`.
 * See docs/develop/ui-js-vuejs-build.md
 */
const FORM_CONTEXT_KEY = "humhubForm";
const ID_REPLACEMENTS = [
  ["[]", ""],
  ["][", "-"],
  ["[", "-"],
  ["]", ""],
  [" ", "-"],
  [".", "-"],
  ["--", "-"]
];
function toInputId(name) {
  return ID_REPLACEMENTS.reduce(
    (value, [search, replace]) => value.split(search).join(replace),
    name.toLowerCase()
  );
}
export {
  FORM_CONTEXT_KEY as F,
  toInputId as t
};
//# sourceMappingURL=formContext-BVYe76sz.js.map
