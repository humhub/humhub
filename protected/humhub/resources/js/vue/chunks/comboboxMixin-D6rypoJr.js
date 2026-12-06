/*!
 * AUTO-GENERATED FILE — do not edit.
 * Compiled from protected/humhub/vue/ via `grunt build-vue --module=core`.
 * See docs/develop/ui-js-vuejs-build.md
 */
const DRAWER_GAP = 2;
const positionDrawer = (field, drawer, maxHeight) => {
  drawer.style.position = "fixed";
  const box = field.getBoundingClientRect();
  drawer.style.width = `${box.width}px`;
  const viewport = window.visualViewport;
  const viewTop = viewport ? viewport.offsetTop : 0;
  const viewBottom = viewTop + (viewport ? viewport.height : window.innerHeight);
  const below = Math.max(0, viewBottom - box.bottom - DRAWER_GAP);
  const above = Math.max(0, box.top - viewTop - DRAWER_GAP);
  const border = Math.max(0, (drawer.offsetHeight || 0) - (drawer.clientHeight || 0));
  const natural = Math.min(drawer.scrollHeight ? drawer.scrollHeight + border : maxHeight, maxHeight);
  const dropUp = below < natural && above > below;
  const height = Math.min(natural, dropUp ? above : below);
  Object.assign(drawer.style, {
    position: "fixed",
    left: `${box.left}px`,
    width: `${box.width}px`,
    top: `${dropUp ? box.top - DRAWER_GAP - height : box.bottom + DRAWER_GAP}px`,
    bottom: "auto",
    maxHeight: `${height}px`,
    margin: "0"
  });
  return { dropUp };
};
const resetDrawer = (drawer) => {
  ["position", "left", "width", "top", "bottom", "maxHeight", "margin"].forEach((property) => {
    drawer.style[property] = "";
  });
};
const DRAWER_MAX_HEIGHT = 384;
const pageStep = (listbox) => {
  const option = listbox?.querySelector('[role="option"]');
  const height = option ? option.offsetHeight : 0;
  return height > 0 ? Math.max(1, Math.floor(listbox.clientHeight / height) - 1) : 10;
};
const comboboxMixin = {
  data() {
    return {
      open: false,
      activeIndex: -1,
      dropUp: false
    };
  },
  beforeUnmount() {
    this.unbindOutside();
  },
  methods: {
    optionId(index) {
      return `${this.listboxId}-${index}`;
    },
    // PageUp (-1) / PageDown (1): a page of options, stopping at the first and the last.
    movePage(direction) {
      const last = this.comboboxOptions.length - 1;
      const from = Math.max(this.activeIndex, 0);
      this.moveTo(Math.min(Math.max(from + direction * pageStep(this.$refs.listbox), 0), last));
    },
    moveTo(index) {
      if (index < 0 || !this.comboboxOptions.length) {
        return;
      }
      this.activeIndex = Math.min(index, this.comboboxOptions.length - 1);
      this.$nextTick(() => this.scrollActiveIntoView());
    },
    scrollActiveIntoView() {
      const node = this.activeIndex >= 0 ? this.$refs.listbox?.querySelectorAll('[role="option"]')[this.activeIndex] : null;
      if (node && typeof node.scrollIntoView === "function") {
        node.scrollIntoView({ block: "nearest" });
      }
    },
    placeDrawer() {
      const anchor = this.$refs.field || this.$refs.root;
      if (!this.open || !anchor || !this.$refs.listbox) {
        return;
      }
      this.dropUp = positionDrawer(anchor, this.$refs.listbox, DRAWER_MAX_HEIGHT).dropUp;
    },
    bindOutside() {
      if (this.outsideHandler) {
        return;
      }
      this.outsideHandler = (event) => {
        if (this.$refs.root && !this.$refs.root.contains(event.target)) {
          this.close();
        }
      };
      this.placeHandler = (event) => {
        if (!(event?.target instanceof Node) || !this.$refs.listbox?.contains(event.target)) {
          this.placeDrawer();
        }
      };
      document.addEventListener("pointerdown", this.outsideHandler, true);
      document.addEventListener("focusin", this.outsideHandler, true);
      window.addEventListener("scroll", this.placeHandler, true);
      window.addEventListener("resize", this.placeHandler);
      window.visualViewport?.addEventListener("resize", this.placeHandler);
      this.$nextTick(() => this.placeDrawer());
    },
    unbindOutside() {
      if (!this.outsideHandler) {
        return;
      }
      document.removeEventListener("pointerdown", this.outsideHandler, true);
      document.removeEventListener("focusin", this.outsideHandler, true);
      window.removeEventListener("scroll", this.placeHandler, true);
      window.removeEventListener("resize", this.placeHandler);
      window.visualViewport?.removeEventListener("resize", this.placeHandler);
      this.outsideHandler = null;
      this.placeHandler = null;
      this.dropUp = false;
      if (this.$refs.listbox) {
        resetDrawer(this.$refs.listbox);
      }
    }
  }
};
export {
  comboboxMixin as c,
  pageStep as p
};
//# sourceMappingURL=comboboxMixin-D6rypoJr.js.map
