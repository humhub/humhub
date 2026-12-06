/*!
 * AUTO-GENERATED FILE — do not edit.
 * Compiled from protected/humhub/vue/ via `grunt build-vue --module=core`.
 * See docs/develop/ui-js-vuejs-build.md
 */
import { g as getMenuEntries, f as isRegistered, i as i18n } from "./runtime-CIX9x5Lm.js";
import { resolveDirective, openBlock, createElementBlock, normalizeClass, createElementVNode, renderSlot, toDisplayString, createCommentVNode, Fragment, renderList, withDirectives, createBlock, resolveDynamicComponent, mergeProps, createTextVNode } from "vue";
import { _ as _export_sfc } from "./_plugin-vue_export-helper-CKhjWNk8.js";
const FOCUSABLE = "a[href], button, input, select, textarea, [tabindex]";
function isFocusLost(within = null) {
  const active = document.activeElement;
  return !active || active === document.body || !active.isConnected || Boolean(within && within.contains(active)) || Boolean(active.closest(".modal:not(.show)"));
}
function focusFirst(...elements) {
  return elements.some((element) => element && focusElement(element));
}
function focusElement(element) {
  const focus = window.humhub?.modules?.ui?.focus;
  if (typeof focus?.focus === "function") {
    return focus.focus(element);
  }
  if (!element.isConnected) {
    return false;
  }
  if (!element.matches(FOCUSABLE)) {
    element.setAttribute("tabindex", "-1");
  }
  element.focus({ preventScroll: true });
  return document.activeElement === element;
}
function resolveMenuEntries(menuId, entries = [], context = {}) {
  if (!menuId) {
    return [];
  }
  const registry = getMenuEntries(menuId);
  const registryById = new Map(registry.entries.map((entry) => [entry.id, entry]));
  const usedRegistryIds = /* @__PURE__ */ new Set();
  const merged = entries.map((entry) => {
    const override = registryById.get(entry.id);
    if (override) {
      usedRegistryIds.add(entry.id);
      return override;
    }
    return entry;
  });
  registry.entries.forEach((entry) => {
    if (!usedRegistryIds.has(entry.id)) {
      merged.push(entry);
    }
  });
  const removed = registry.removed;
  const sortOrderOf = (entry) => typeof entry.sortOrder === "number" ? entry.sortOrder : 1e3;
  return merged.filter((entry) => removed.indexOf(entry.id) === -1 && (!entry.condition || entry.condition(context)) && (!entry.component || isRegistered(entry.component))).map((entry, index) => ({ entry, index })).sort((a, b) => sortOrderOf(a.entry) - sortOrderOf(b.entry) || a.index - b.index).map((wrapped) => wrapped.entry);
}
const _sfc_main = {
  props: {
    toggleAriaLabel: { type: String, required: true },
    toggleTitle: { type: String, default: null },
    alignEnd: { type: Boolean, default: true },
    toggleClass: { type: String, default: "nav-link dropdown-toggle" },
    rootClass: { type: String, default: "nav nav-pills preferences" },
    menuId: { type: String, default: null },
    entries: { type: Array, default: () => [] },
    context: { type: Object, default: () => ({}) },
    // Renders a disabled spinner item while the consumer is still resolving what belongs
    // in this menu - see the `open` event below.
    loading: { type: Boolean, default: false }
  },
  // `open` fires when the menu is actually opened (not on the closing click), so a consumer
  // can load menu content on demand instead of up front - Bootstrap's own
  // `show.bs.dropdown` is the signal, since toggling is Bootstrap-owned (see the docblock).
  emits: ["open"],
  created() {
    this.pointerPosition = null;
    this.ownDropdown = null;
    this.shown = false;
  },
  mounted() {
    this.$refs.toggle.addEventListener("show.bs.dropdown", this.onShow);
    this.$refs.toggle.addEventListener("hidden.bs.dropdown", this.onHidden);
  },
  beforeUnmount() {
    this.$refs.toggle.removeEventListener("show.bs.dropdown", this.onShow);
    this.$refs.toggle.removeEventListener("hidden.bs.dropdown", this.onHidden);
    this.disposeOwnDropdown();
    if (typeof bootstrap !== "undefined" && this.$refs.toggle) {
      bootstrap.Dropdown.getInstance(this.$refs.toggle)?.dispose();
    }
  },
  computed: {
    loadingLabel() {
      return i18n.t("base", "Loading...");
    },
    resolvedEntries() {
      return resolveMenuEntries(this.menuId, this.entries, this.context);
    }
  },
  methods: {
    /**
     * Opens this menu — at the pointer when handed a mouse event, under the toggle
     * otherwise.
     *
     * The pointer case is what a host's `@contextmenu` handler wants: a right-click
     * anywhere on a row should raise that row's menu where the cursor is, which is what
     * the platform's legacy `$.fn.contextMenu` did for server-rendered lists (see
     * `humhub.ui.additions.js`). Hosts stay out of Bootstrap and out of positioning:
     *
     * ```html
     * <div @contextmenu.prevent="$refs.menu.open($event)">
     *     <DropdownMenu ref="menu" … />
     * </div>
     * ```
     *
     * Leave the argument off to open the menu as a click on the toggle would.
     */
    open(event = null) {
      const dropdown = this.dropdown();
      if (!dropdown) {
        this.$refs.toggle.click();
        return;
      }
      if (this.shown) {
        dropdown.hide();
      }
      this.pointerPosition = event ? { x: event.clientX, y: event.clientY } : null;
      dropdown.show();
    },
    /**
     * This menu's Bootstrap dropdown, positioned against {@link referenceRect}.
     *
     * Owned here rather than left to Bootstrap's data-api, because only an instance we
     * created can be given a `reference` — and that same instance goes on serving plain
     * clicks on the toggle, which is why the reference falls back to the toggle's own box.
     *
     * @return {?object} null when Bootstrap is not available
     */
    dropdown() {
      const Dropdown = typeof bootstrap === "undefined" ? null : bootstrap.Dropdown;
      if (!Dropdown) {
        return null;
      }
      const toggle = this.$refs.toggle;
      const current = Dropdown.getInstance(toggle);
      if (current && current === this.ownDropdown) {
        return current;
      }
      if (current) {
        current.dispose();
      }
      this.ownDropdown = new Dropdown(toggle, {
        reference: { getBoundingClientRect: this.referenceRect },
        // A context menu opens down and to the right of the cursor, whatever
        // `alignEnd` says about where the menu sits under its toggle.
        popperConfig: (_unused, defaults) => this.pointerPosition ? { ...defaults, placement: "bottom-start" } : defaults
      });
      return this.ownDropdown;
    },
    /**
     * The box Popper positions the menu against: a zero-size rect at the pointer while a
     * pointer-opened menu is up (Popper's virtual-element convention), and the toggle's
     * own box the rest of the time.
     */
    referenceRect() {
      if (!this.pointerPosition) {
        return this.$refs.toggle.getBoundingClientRect();
      }
      const { x, y } = this.pointerPosition;
      return { width: 0, height: 0, top: y, right: x, bottom: y, left: x, x, y };
    },
    disposeOwnDropdown() {
      if (this.ownDropdown) {
        this.ownDropdown.dispose();
        this.ownDropdown = null;
      }
    },
    onShow() {
      this.shown = true;
      this.$emit("open");
    },
    onHidden() {
      this.shown = false;
      this.pointerPosition = null;
      if (this.$refs.menu?.contains(document.activeElement)) {
        this.focusToggle();
      }
    },
    focusToggle() {
      this.$refs.toggle?.focus({ preventScroll: true });
    },
    resolveLabel(entry) {
      return typeof entry.label === "function" ? entry.label(this.context) : entry.label;
    },
    onEntryClick(entry, event) {
      if (typeof entry.onClick !== "function") {
        if (!entry.url) {
          event.preventDefault();
        }
        return;
      }
      event.preventDefault();
      entry.onClick(this.context);
      this.$nextTick(() => {
        if (isFocusLost() || this.$refs.menu?.contains(document.activeElement)) {
          this.focusToggle();
        }
      });
    }
  }
};
const _hoisted_1 = { class: "nav-item dropdown" };
const _hoisted_2 = ["aria-label", "title"];
const _hoisted_3 = { key: 0 };
const _hoisted_4 = { class: "dropdown-item disabled d-flex align-items-center gap-2" };
const _hoisted_5 = { role: "status" };
const _hoisted_6 = ["innerHTML"];
const _hoisted_7 = { key: 1 };
const _hoisted_8 = {
  key: 1,
  class: "dropdown-divider"
};
const _hoisted_9 = ["href", "onClick"];
const _hoisted_10 = ["href", "onClick"];
function _sfc_render(_ctx, _cache, $props, $setup, $data, $options) {
  const _directive_additions = resolveDirective("additions");
  return openBlock(), createElementBlock(
    "ul",
    {
      class: normalizeClass($props.rootClass)
    },
    [
      createElementVNode("li", _hoisted_1, [
        createElementVNode("a", {
          ref: "toggle",
          href: "#",
          class: normalizeClass($props.toggleClass),
          "data-bs-toggle": "dropdown",
          role: "button",
          "aria-haspopup": "true",
          "aria-expanded": "false",
          "aria-label": $props.toggleAriaLabel,
          title: $props.toggleTitle
        }, [
          renderSlot(_ctx.$slots, "toggle")
        ], 10, _hoisted_2),
        createElementVNode(
          "ul",
          {
            ref: "menu",
            class: normalizeClass(["dropdown-menu", { "dropdown-menu-end": $props.alignEnd }])
          },
          [
            renderSlot(_ctx.$slots, "default"),
            $props.loading ? (openBlock(), createElementBlock("li", _hoisted_3, [
              createElementVNode("span", _hoisted_4, [
                _cache[0] || (_cache[0] = createElementVNode(
                  "span",
                  {
                    class: "spinner-border spinner-border-sm",
                    "aria-hidden": "true"
                  },
                  null,
                  -1
                  /* CACHED */
                )),
                createElementVNode(
                  "span",
                  _hoisted_5,
                  toDisplayString($options.loadingLabel),
                  1
                  /* TEXT */
                )
              ])
            ])) : createCommentVNode("v-if", true),
            (openBlock(true), createElementBlock(
              Fragment,
              null,
              renderList($options.resolvedEntries, (entry) => {
                return openBlock(), createElementBlock(
                  Fragment,
                  {
                    key: entry.id
                  },
                  [
                    entry.html ? withDirectives((openBlock(), createElementBlock("li", {
                      key: 0,
                      innerHTML: entry.html
                    }, null, 8, _hoisted_6)), [
                      [_directive_additions]
                    ]) : (openBlock(), createElementBlock("li", _hoisted_7, [
                      entry.component ? (openBlock(), createBlock(resolveDynamicComponent(entry.component), {
                        key: 0,
                        context: $props.context
                      }, null, 8, ["context"])) : entry.divider ? (openBlock(), createElementBlock("hr", _hoisted_8)) : entry.icon ? (openBlock(), createElementBlock("a", mergeProps({
                        key: 2,
                        ref_for: true
                      }, entry.htmlOptions, {
                        href: entry.url || "#",
                        class: "dropdown-item",
                        onClick: ($event) => $options.onEntryClick(entry, $event)
                      }), [
                        createElementVNode(
                          "i",
                          {
                            class: normalizeClass("ti ti-" + entry.icon + " dropdown-item-icon"),
                            "aria-hidden": "true"
                          },
                          null,
                          2
                          /* CLASS */
                        ),
                        createTextVNode(
                          toDisplayString($options.resolveLabel(entry)),
                          1
                          /* TEXT */
                        )
                      ], 16, _hoisted_9)) : (openBlock(), createElementBlock("a", mergeProps({
                        key: 3,
                        ref_for: true
                      }, entry.htmlOptions, {
                        href: entry.url || "#",
                        class: "dropdown-item",
                        onClick: ($event) => $options.onEntryClick(entry, $event)
                      }), toDisplayString($options.resolveLabel(entry)), 17, _hoisted_10))
                    ]))
                  ],
                  64
                  /* STABLE_FRAGMENT */
                );
              }),
              128
              /* KEYED_FRAGMENT */
            ))
          ],
          2
          /* CLASS */
        )
      ])
    ],
    2
    /* CLASS */
  );
}
const __hhComponent = /* @__PURE__ */ _export_sfc(_sfc_main, [["render", _sfc_render]]);
__hhComponent.__hhMeta = { "i18n": ["base"], "uses": [] };
const DropdownMenu = /* @__PURE__ */ Object.freeze(/* @__PURE__ */ Object.defineProperty({
  __proto__: null,
  default: __hhComponent
}, Symbol.toStringTag, { value: "Module" }));
export {
  DropdownMenu as D,
  __hhComponent as _,
  focusFirst as f,
  isFocusLost as i,
  resolveMenuEntries as r
};
//# sourceMappingURL=DropdownMenu-Wn35iHl5.js.map
