/*!
 * AUTO-GENERATED FILE — do not edit.
 * Compiled from protected/humhub/vue/ via `grunt build-vue --module=core`.
 * See docs/develop/ui-js-vuejs-build.md
 */
import { m as modal, i as i18n } from "./runtime-CIX9x5Lm.js";
import { _ as __hhComponent$1 } from "./DropdownMenu-Wn35iHl5.js";
import { resolveComponent, openBlock, createElementBlock, normalizeClass, Fragment, renderList, mergeProps, createElementVNode, renderSlot, createCommentVNode, createBlock, withCtx } from "vue";
import { _ as _export_sfc } from "./_plugin-vue_export-helper-CKhjWNk8.js";
let uid = 0;
const _sfc_main = {
  name: "HeaderActions",
  components: { DropdownMenu: __hhComponent$1 },
  props: {
    actions: { type: Array, default: () => [] },
    menu: { type: Array, default: () => [] },
    rootClass: { type: String, required: true },
    toolVariant: { type: String, default: "secondary" }
  },
  data() {
    return {
      menuId: `header-menu-${++uid}`
    };
  },
  computed: {
    groups() {
      const groups = { tools: [], primary: null };
      for (const action of this.actions) {
        if (action.primary && !groups.primary) {
          groups.primary = action;
        } else {
          groups.tools.push(action);
        }
      }
      return groups;
    },
    menuEntries() {
      return this.menu.map((action) => ({
        id: action.id,
        icon: action.icon,
        label: action.label,
        url: action.url,
        htmlOptions: action.htmlOptions || {},
        onClick: action.modal ? () => modal.load(action.url) : void 0
      }));
    },
    moreLabel() {
      return i18n.t("base", "More actions");
    }
  },
  methods: {
    /**
     * Opens a `modal: true` action in the global modal; any other action is a plain link.
     */
    onAction(event, action) {
      if (action.modal) {
        event.preventDefault();
        modal.load(action.url);
      }
    }
  }
};
const _hoisted_1 = ["href", "aria-label", "title", "data-action-id", "onClick"];
const _hoisted_2 = ["href", "aria-label", "title", "data-action-id"];
function _sfc_render(_ctx, _cache, $props, $setup, $data, $options) {
  const _component_DropdownMenu = resolveComponent("DropdownMenu");
  return openBlock(), createElementBlock(
    "div",
    {
      class: normalizeClass($props.rootClass)
    },
    [
      (openBlock(true), createElementBlock(
        Fragment,
        null,
        renderList($options.groups.tools, (action) => {
          return openBlock(), createElementBlock("a", mergeProps({
            key: action.id
          }, { ref_for: true }, action.htmlOptions || {}, {
            class: ["btn", `btn-${$props.toolVariant}`, "btn-icon-only"],
            href: action.url,
            "aria-label": action.label,
            title: action.label,
            "data-action-id": action.id,
            onClick: ($event) => $options.onAction($event, action)
          }), [
            createElementVNode(
              "i",
              {
                class: normalizeClass(["ti", `ti-${action.icon}`]),
                "aria-hidden": "true"
              },
              null,
              2
              /* CLASS */
            )
          ], 16, _hoisted_1);
        }),
        128
        /* KEYED_FRAGMENT */
      )),
      renderSlot(_ctx.$slots, "default"),
      $options.groups.primary ? (openBlock(), createElementBlock("a", mergeProps({ key: 0 }, $options.groups.primary.htmlOptions || {}, {
        class: ["btn", "btn-accent", "btn-icon-only"],
        href: $options.groups.primary.url,
        "aria-label": $options.groups.primary.label,
        title: $options.groups.primary.label,
        "data-action-id": $options.groups.primary.id,
        onClick: _cache[0] || (_cache[0] = ($event) => $options.onAction($event, $options.groups.primary))
      }), [
        createElementVNode(
          "i",
          {
            class: normalizeClass(["ti", `ti-${$options.groups.primary.icon}`]),
            "aria-hidden": "true"
          },
          null,
          2
          /* CLASS */
        )
      ], 16, _hoisted_2)) : createCommentVNode("v-if", true),
      $props.menu.length ? (openBlock(), createBlock(_component_DropdownMenu, {
        key: 1,
        "menu-id": $data.menuId,
        entries: $options.menuEntries,
        "toggle-aria-label": $options.moreLabel,
        "toggle-title": $options.moreLabel,
        "toggle-class": "btn btn-ghost btn-icon-only",
        "root-class": `${$props.rootClass}-menu list-unstyled m-0`
      }, {
        toggle: withCtx(() => [..._cache[1] || (_cache[1] = [
          createElementVNode(
            "i",
            {
              class: "ti ti-dots-vertical",
              "aria-hidden": "true"
            },
            null,
            -1
            /* CACHED */
          )
        ])]),
        _: 1
        /* STABLE */
      }, 8, ["menu-id", "entries", "toggle-aria-label", "toggle-title", "root-class"])) : createCommentVNode("v-if", true),
      renderSlot(_ctx.$slots, "end")
    ],
    2
    /* CLASS */
  );
}
const __hhComponent = /* @__PURE__ */ _export_sfc(_sfc_main, [["render", _sfc_render]]);
__hhComponent.__hhMeta = { "i18n": ["base"], "uses": ["dropdown-menu"] };
export {
  __hhComponent as _
};
//# sourceMappingURL=HeaderActions-CzB0ZXh3.js.map
