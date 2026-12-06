/*!
 * AUTO-GENERATED FILE — do not edit.
 * Compiled from user/vue/ via `grunt build-vue --module=user`.
 * See docs/develop/ui-js-vuejs-build.md
 */
import { i18n, client, apiUrl, createStateStore, events, modal, url, log, getConfig, register, registerSlotComponent, registerFilterType, registerPickerSource, registerPickerImage } from "@humhub/vue";
import { openBlock, createBlock, resolveDynamicComponent, normalizeClass, withCtx, createElementVNode, normalizeStyle, createElementBlock, createCommentVNode, resolveComponent, createSlots, Fragment, renderList, toDisplayString, createVNode, renderSlot, normalizeProps, guardReactiveProps, mergeProps, createTextVNode, withModifiers } from "vue";
const _export_sfc = (sfc, props) => {
  const target = sfc.__vccOpts || sfc;
  for (const [key, val] of props) {
    target[key] = val;
  }
  return target;
};
const _sfc_main$7 = {
  props: {
    // Part of the serialized user shape (`UserSerializer::short()`) and deliberately
    // unused: consumers spread that whole shape onto this component
    // (`v-bind="comment.author"`), and an undeclared `id` falls through to the DOM as an
    // `id` ATTRIBUTE — which puts the same element id on every avatar of a list.
    id: { type: Number, default: null },
    guid: { type: String, required: true },
    displayName: { type: String, required: true },
    url: { type: String, required: true },
    imageUrl: { type: String, required: true },
    imageAlt: { type: String, default: null },
    contentContainerId: { type: Number, default: null },
    // Tri-state: null (default) renders no online-status indicator at all -
    // distinct from `false` (renders the "offline" variant).
    online: { type: Boolean, default: null },
    size: { type: Number, default: 25 },
    link: { type: Boolean, default: true }
  },
  computed: {
    resolvedAlt() {
      return this.imageAlt || i18n.t("base", "Profile picture of {displayName}", { displayName: this.displayName });
    },
    imageStyle() {
      return `width: var(--hh-content-container-image-width, ${this.size}px); height: var(--hh-content-container-image-height, ${this.size}px)`;
    },
    hasOnlineIndicator() {
      return this.online !== null;
    },
    sizeBucketClass() {
      if (this.size < 28) {
        return "img-size-small";
      }
      if (this.size > 48) {
        return "img-size-large";
      }
      return "img-size-medium";
    },
    onlineLabel() {
      if (this.online === null) {
        return null;
      }
      return this.online ? i18n.t("UserModule.base", "Online") : i18n.t("UserModule.base", "Offline");
    }
  }
};
const _hoisted_1$4 = ["src", "alt", "data-contentcontainer-id", "data-guid"];
const _hoisted_2$3 = ["aria-label", "title"];
function _sfc_render$7(_ctx, _cache, $props, $setup, $data, $options) {
  return openBlock(), createBlock(resolveDynamicComponent($props.link ? "a" : "span"), {
    href: $props.link ? $props.url : void 0,
    class: normalizeClass({ "has-online-status": $options.hasOnlineIndicator, [$options.sizeBucketClass]: $options.hasOnlineIndicator })
  }, {
    default: withCtx(() => [
      createElementVNode("img", {
        class: "rounded",
        style: normalizeStyle($options.imageStyle),
        src: $props.imageUrl,
        alt: $options.resolvedAlt,
        "data-contentcontainer-id": $props.contentContainerId,
        "data-guid": $props.guid
      }, null, 12, _hoisted_1$4),
      $options.hasOnlineIndicator ? (openBlock(), createElementBlock("span", {
        key: 0,
        class: normalizeClass(["tt user-online-status", $props.online ? "user-is-online" : "user-is-offline"]),
        role: "img",
        "aria-label": $options.onlineLabel,
        title: $options.onlineLabel
      }, null, 10, _hoisted_2$3)) : createCommentVNode("v-if", true)
    ]),
    _: 1
    /* STABLE */
  }, 8, ["href", "class"]);
}
const __hhComponent$7 = /* @__PURE__ */ _export_sfc(_sfc_main$7, [["render", _sfc_render$7]]);
__hhComponent$7.__hhMeta = { "i18n": ["UserModule.base", "base"], "uses": [] };
const fetchStates = (ids) => {
  if (!ids.length) {
    return Promise.resolve({});
  }
  return client.get(apiUrl("user/states", { ids })).then((response) => response.results || {});
};
const fetchFollow = (userId) => client.get(followUrl(userId)).then(normalizeFollow);
const follow = (userId) => client.put(followUrl(userId)).then(normalizeFollow);
const unfollow = (userId) => client.del(followUrl(userId)).then(normalizeFollow);
const followUrl = (userId) => apiUrl(`user/${userId}/follow`);
const normalizeFollow = (response) => ({
  isFollowing: !!response.isFollowing,
  followerCount: response.followerCount ?? null,
  canFollow: !!response.canFollow
});
const STATE_FRIENDS = "friends";
let store = null;
const onFollowChanged = (event, payload) => {
  if (store && payload) {
    store.merge(payload.userId, { isFollowing: payload.isFollowing, canFollow: payload.canFollow, followerCount: payload.followerCount });
  }
};
const onFriendshipChanged = (event, payload) => {
  const state = store && payload ? store.get(payload.userId) : null;
  if (!state) {
    return;
  }
  const wasFriend = (state.friendship?.state ?? null) === STATE_FRIENDS;
  const isFriend = payload.state === STATE_FRIENDS;
  const patch = { friendship: { state: payload.state, isFollowing: payload.isFollowing } };
  if (typeof state.friendCount === "number" && wasFriend !== isFriend) {
    patch.friendCount = Math.max(0, state.friendCount + (isFriend ? 1 : -1));
  }
  store.merge(payload.userId, patch);
};
const getStore = () => {
  if (store) {
    return store;
  }
  store = createStateStore({ fetch: fetchStates });
  events.on("user:follow-changed", onFollowChanged);
  events.on("user:friendship-changed", onFriendshipChanged);
  return store;
};
const load = (id) => getStore().load(id);
const release = (id) => getStore().release(id);
const get = (id) => getStore().get(id);
const TAG_PLACEHOLDER = "TAG_PLACEHOLDER";
let warnedNoConfig = false;
const _sfc_main$6 = {
  name: "UserCard",
  // `EntityCard` and `ExtensionSlot` are core components (CoreVueAsset), the actions are
  // registered by their modules — all resolved through the global registry.
  components: { UserImage: __hhComponent$7 },
  props: {
    user: { type: Object, required: true },
    tagUrl: { type: String, default: null },
    // The host's `@filter-tag` (Vue 3 passes a listener as this function prop)
    onFilterTag: { type: Function, default: null },
    showStats: { type: Boolean, default: true }
  },
  emits: ["follow-change", "friendship-change"],
  computed: {
    // A guest has no state (the `states` endpoint answers guests 401): no request, no footer.
    isGuest() {
      return (getConfig("user") || {}).isGuest === true;
    },
    currentState() {
      return this.isGuest ? null : get(this.user.id);
    },
    config() {
      return getConfig("user.card") || {};
    },
    followEnabled() {
      return !!this.config.followEnabled;
    },
    friendshipEnabled() {
      return !!this.config.friendshipEnabled;
    },
    defaultTagUrl() {
      return url("user/people", { tag: TAG_PLACEHOLDER }).replace(TAG_PLACEHOLDER, "{tag}");
    },
    showFooter() {
      return this.currentState !== null && !(this.currentState && this.currentState.isSelf);
    },
    showExtensionActions() {
      return this.showFooter && this.currentState !== void 0;
    },
    actionContext() {
      return {
        user: this.user,
        state: this.currentState,
        icons: this.config.icons || {},
        followEnabled: this.followEnabled,
        friendshipEnabled: this.friendshipEnabled,
        onFollowChange: (payload) => this.$emit("follow-change", payload),
        onFriendshipChange: (payload) => this.$emit("friendship-change", payload)
      };
    },
    onlineStatus() {
      const state = this.currentState;
      return state && typeof state.isOnline === "boolean" ? state.isOnline : null;
    },
    friendCount() {
      const state = this.currentState;
      return state && state.friendCount !== void 0 && state.friendCount !== null ? state.friendCount : this.user.friendCount;
    },
    followerCount() {
      const state = this.currentState;
      return state && state.followerCount !== void 0 && state.followerCount !== null ? state.followerCount : this.user.followerCount;
    },
    stats() {
      if (!this.showStats) {
        return [];
      }
      const friends = this.friendCount;
      if (this.friendshipEnabled && friends !== null && friends !== void 0) {
        return [{
          kind: "friends",
          icon: "ti-users",
          count: friends,
          label: i18n.t("UserModule.base", "{count} Friends", { count: friends }),
          clickable: true
        }];
      }
      const followers = this.followerCount;
      if (followers !== null && followers !== void 0) {
        return [{
          kind: "followers",
          icon: "ti-user-check",
          count: followers,
          label: i18n.t("UserModule.base", "{count} Followers", { count: followers }),
          clickable: true
        }];
      }
      return [];
    },
    details() {
      return (this.user.details || []).filter((detail) => String(detail).trim() !== "");
    }
  },
  watch: {
    "user.id"(id, previous) {
      if (!this.isGuest) {
        release(previous);
        load(id);
      }
    }
  },
  created() {
    if (!warnedNoConfig && !Object.keys(this.config).length) {
      warnedNoConfig = true;
      log.warn("UserCard: the page has no `user.card` config, so its cards have no actions. Register them with VueExtensions::register($view, 'user.card').");
    }
    if (!this.isGuest) {
      load(this.user.id);
    }
  },
  unmounted() {
    if (!this.isGuest) {
      release(this.user.id);
    }
  },
  methods: {
    openStat(kind) {
      if (kind === "friends") {
        modal.load(url("friendship/list/popup", { userId: this.user.id }));
      } else {
        modal.load(url("user/profile/follower-list", { cguid: this.user.guid }));
      }
    }
  }
};
const _hoisted_1$3 = ["title"];
const _hoisted_2$2 = ["innerHTML"];
function _sfc_render$6(_ctx, _cache, $props, $setup, $data, $options) {
  const _component_UserImage = resolveComponent("UserImage");
  const _component_ExtensionSlot = resolveComponent("ExtensionSlot");
  const _component_EntityCard = resolveComponent("EntityCard");
  return openBlock(), createBlock(_component_EntityCard, {
    class: "user-card",
    title: $props.user.displayName,
    url: $props.user.url,
    subtitle: $props.user.title || null,
    "cover-url": $props.user.bannerUrl || null,
    stats: $options.stats,
    tags: $props.user.tags || [],
    "tag-url": $props.tagUrl || $options.defaultTagUrl,
    "on-filter-tag": $props.onFilterTag,
    "actions-loading": $options.showFooter && $options.currentState === void 0,
    onStatClick: $options.openStat
  }, createSlots({
    image: withCtx(() => [
      createVNode(_component_UserImage, {
        class: "entity-card-avatar",
        guid: $props.user.guid,
        "display-name": $props.user.displayName,
        url: $props.user.url,
        "image-url": $props.user.imageUrl,
        "content-container-id": $props.user.contentContainerId,
        online: $options.onlineStatus,
        size: 80,
        link: "",
        "aria-hidden": "true",
        tabindex: "-1"
      }, null, 8, ["guid", "display-name", "url", "image-url", "content-container-id", "online"])
    ]),
    subtitle: withCtx(() => [
      createVNode(_component_ExtensionSlot, {
        name: "user.card-subtitle",
        context: { user: $props.user }
      }, null, 8, ["context"])
    ]),
    default: withCtx(() => [
      (openBlock(true), createElementBlock(
        Fragment,
        null,
        renderList($options.details, (detail, index) => {
          return openBlock(), createElementBlock("p", {
            key: index,
            class: "user-card-detail",
            title: detail
          }, toDisplayString(detail), 9, _hoisted_1$3);
        }),
        128
        /* KEYED_FRAGMENT */
      )),
      $props.user.detailsHtml ? (openBlock(), createElementBlock("div", {
        key: 0,
        class: "user-card-details",
        innerHTML: $props.user.detailsHtml
      }, null, 8, _hoisted_2$2)) : createCommentVNode("v-if", true)
    ]),
    _: 2
    /* DYNAMIC */
  }, [
    $options.showExtensionActions || _ctx.$slots.actions ? {
      name: "actions",
      fn: withCtx(() => [
        $options.showExtensionActions ? (openBlock(), createBlock(_component_ExtensionSlot, {
          key: 0,
          name: "user.card-actions",
          context: $options.actionContext
        }, null, 8, ["context"])) : createCommentVNode("v-if", true),
        renderSlot(_ctx.$slots, "actions", normalizeProps(guardReactiveProps($options.actionContext)))
      ]),
      key: "0"
    } : void 0
  ]), 1032, ["title", "url", "subtitle", "cover-url", "stats", "tags", "tag-url", "on-filter-tag", "actions-loading", "onStatClick"]);
}
const __hhComponent$6 = /* @__PURE__ */ _export_sfc(_sfc_main$6, [["render", _sfc_render$6]]);
__hhComponent$6.__hhMeta = { "i18n": ["UserModule.base", "base"], "uses": ["entity-card", "extension-slot", "user-image"] };
const _sfc_main$5 = {
  name: "UserCardSkeleton"
};
function _sfc_render$5(_ctx, _cache, $props, $setup, $data, $options) {
  const _component_EntityCardSkeleton = resolveComponent("EntityCardSkeleton");
  return openBlock(), createBlock(_component_EntityCardSkeleton, {
    class: "user-card-skeleton",
    "show-tags": "",
    icon: false
  });
}
const __hhComponent$5 = /* @__PURE__ */ _export_sfc(_sfc_main$5, [["render", _sfc_render$5]]);
__hhComponent$5.__hhMeta = { "i18n": [], "uses": ["entity-card-skeleton"] };
const _sfc_main$4 = {
  name: "PeopleBrowser",
  // `EntityBrowser` is a core component, resolved through the global registry (CoreVueAsset).
  components: { UserCard: __hhComponent$6, UserCardSkeleton: __hhComponent$5 },
  props: {
    filters: { type: Array, default: () => [] },
    actions: { type: Array, default: () => [] }
  },
  computed: {
    listUrl() {
      return apiUrl("user", { purpose: "directory" });
    },
    labels() {
      return {
        title: i18n.t("UserModule.base", "People")
      };
    }
  },
  methods: {
    filterByTag(tag) {
      if (!this.$refs.directory.setFilter("tag", [tag], { add: true })) {
        this.$refs.directory.setFilter("q", tag);
      }
    }
  }
};
const _hoisted_1$2 = { class: "people-browser" };
function _sfc_render$4(_ctx, _cache, $props, $setup, $data, $options) {
  const _component_UserCard = resolveComponent("UserCard");
  const _component_UserCardSkeleton = resolveComponent("UserCardSkeleton");
  const _component_EntityBrowser = resolveComponent("EntityBrowser");
  return openBlock(), createElementBlock("div", _hoisted_1$2, [
    createVNode(_component_EntityBrowser, {
      ref: "directory",
      url: $options.listUrl,
      title: $options.labels.title,
      filters: $props.filters,
      actions: $props.actions,
      "page-size": 24,
      "id-prefix": "people-filter"
    }, {
      card: withCtx(({ item }) => [
        createVNode(_component_UserCard, {
          user: item,
          onFilterTag: $options.filterByTag
        }, null, 8, ["user", "onFilterTag"])
      ]),
      skeleton: withCtx(() => [
        createVNode(_component_UserCardSkeleton)
      ]),
      _: 1
      /* STABLE */
    }, 8, ["url", "title", "filters", "actions"])
  ]);
}
const __hhComponent$4 = /* @__PURE__ */ _export_sfc(_sfc_main$4, [["render", _sfc_render$4]]);
__hhComponent$4.__hhMeta = { "i18n": ["UserModule.base", "base"], "uses": ["entity-browser", "entity-card", "entity-card-skeleton", "extension-slot", "user-card", "user-card-skeleton", "user-image"] };
const _sfc_main$3 = {
  name: "UserFilterControl",
  // `PickerFilterControl` is a core component, resolved through the global registry.
  components: { UserImage: __hhComponent$7 },
  props: {
    filter: { type: Object, required: true },
    modelValue: { type: [String, Number], default: "" },
    inputId: { type: String, default: null }
  },
  emits: ["update:modelValue"],
  methods: {
    search(q, pageSize) {
      return client.get(apiUrl("user/picker", { q, pageSize })).then((response) => response.results || []);
    },
    // One id at most (the control takes a single user): within any page size.
    resolve(ids) {
      return client.get(apiUrl("user/picker", { ids: ids.join(",") })).then((response) => response.results || []);
    },
    itemLabel(user) {
      return user.displayName;
    },
    // What `UserImage` takes of a list item — the item carries more (`title`, `tags` …),
    // which would otherwise fall through to the DOM as attributes.
    imageProps(user) {
      return {
        guid: user.guid,
        displayName: user.displayName,
        url: user.url,
        imageUrl: user.imageUrl,
        contentContainerId: user.contentContainerId ?? null
      };
    }
  }
};
function _sfc_render$3(_ctx, _cache, $props, $setup, $data, $options) {
  const _component_UserImage = resolveComponent("UserImage");
  const _component_PickerFilterControl = resolveComponent("PickerFilterControl");
  return openBlock(), createBlock(_component_PickerFilterControl, {
    filter: $props.filter,
    "model-value": $props.modelValue,
    "input-id": $props.inputId,
    search: $options.search,
    resolve: $options.resolve,
    "item-label": $options.itemLabel,
    block: "user-filter",
    "onUpdate:modelValue": _cache[0] || (_cache[0] = ($event) => _ctx.$emit("update:modelValue", $event))
  }, {
    option: withCtx(({ item }) => [
      createVNode(
        _component_UserImage,
        mergeProps($options.imageProps(item), {
          size: 24,
          link: false
        }),
        null,
        16
        /* FULL_PROPS */
      )
    ]),
    chip: withCtx(({ item }) => [
      createVNode(
        _component_UserImage,
        mergeProps($options.imageProps(item), {
          size: 22,
          link: false
        }),
        null,
        16
        /* FULL_PROPS */
      )
    ]),
    _: 1
    /* STABLE */
  }, 8, ["filter", "model-value", "input-id", "search", "resolve", "item-label"]);
}
const __hhComponent$3 = /* @__PURE__ */ _export_sfc(_sfc_main$3, [["render", _sfc_render$3]]);
__hhComponent$3.__hhMeta = { "i18n": ["UserModule.base", "base"], "uses": ["picker-filter-control", "user-image"] };
const FOLLOW_CHANGED = "user:follow-changed";
const FRIENDSHIP_CHANGED = "user:friendship-changed";
const _sfc_main$2 = {
  props: {
    userId: { type: Number, required: true },
    // Used in the unfollow confirmation, as escaped markup (see `userNameHtml`).
    userName: { type: String, default: "" },
    // `{isFollowing, followerCount, canFollow}`, inlined by the widget. Fetched when absent.
    initial: { type: Object, default: null },
    followClass: { type: String, default: "btn btn-primary" },
    followingClass: { type: String, default: "btn btn-outline-primary" },
    // Optional Tabler icon name of the "Follow" state, resolved by the widget (`icon.alias`).
    followIcon: { type: String, default: "" }
  },
  emits: ["change"],
  data() {
    return {
      loaded: !!this.initial,
      isFollowing: this.initial ? !!this.initial.isFollowing : false,
      // `null` while following is disabled - never turned into a 0.
      followerCount: this.initial ? this.initial.followerCount ?? null : null,
      canFollow: this.initial ? !!this.initial.canFollow : false,
      busy: false,
      hovered: false,
      focused: false,
      // Set by a finished action: the pointer or focus that just clicked keeps reading
      // "Following" until it leaves - browsers re-dispatch `mouseenter` after the label
      // changes under a resting pointer, so resetting `hovered` alone is not enough.
      settled: false
    };
  },
  computed: {
    visible() {
      return this.loaded && (this.canFollow || this.isFollowing);
    },
    label() {
      if (!this.isFollowing) {
        return i18n.t("UserModule.base", "Follow");
      }
      return (this.hovered || this.focused) && !this.settled ? i18n.t("UserModule.base", "Unfollow") : i18n.t("UserModule.base", "Following");
    },
    payload() {
      return {
        userId: this.userId,
        isFollowing: this.isFollowing,
        followerCount: this.followerCount,
        canFollow: this.canFollow
      };
    },
    userNameHtml() {
      return `<strong>${this.escape(this.userName)}</strong>`;
    }
  },
  created() {
    this.dispatching = false;
    if (!this.loaded) {
      this.load();
    }
  },
  mounted() {
    events.on(FOLLOW_CHANGED, this.onFollowChanged);
    events.on(FRIENDSHIP_CHANGED, this.onFriendshipChanged);
  },
  beforeUnmount() {
    events.off(FOLLOW_CHANGED, this.onFollowChanged);
    events.off(FRIENDSHIP_CHANGED, this.onFriendshipChanged);
  },
  methods: {
    load() {
      return fetchFollow(this.userId).then((state) => {
        this.apply(state);
        this.loaded = true;
      }).catch((response) => {
        log.error(response, true);
      });
    },
    toggle() {
      if (this.busy) {
        return Promise.resolve();
      }
      if (!this.isFollowing) {
        return this.mutate(() => follow(this.userId));
      }
      return modal.confirm({
        body: i18n.t(
          "SpaceModule.base",
          "Would you like to unfollow {userName}?",
          { userName: this.userNameHtml }
        )
      }).then((confirmed) => {
        this.resetHover();
        return confirmed ? this.mutate(() => unfollow(this.userId)) : null;
      });
    },
    mutate(request) {
      if (this.busy) {
        return Promise.resolve();
      }
      this.busy = true;
      return request().then((state) => {
        this.busy = false;
        this.resetHover();
        this.settled = true;
        this.apply(state);
        this.dispatching = true;
        try {
          events.trigger(FOLLOW_CHANGED, [this.payload]);
        } finally {
          this.dispatching = false;
        }
      }).catch((response) => {
        this.busy = false;
        log.error(response, true);
      });
    },
    // Losing the focus also ends the hover: a dropdown entry is hidden with its menu, which
    // takes the focus with it, without a `mouseleave`.
    onBlur() {
      this.focused = false;
      this.hovered = false;
      this.settled = false;
    },
    onMouseleave() {
      this.hovered = false;
      this.settled = false;
    },
    resetHover() {
      this.hovered = false;
      this.focused = false;
    },
    apply(state) {
      this.isFollowing = !!state.isFollowing;
      this.followerCount = state.followerCount ?? null;
      this.canFollow = !!state.canFollow;
      this.$emit("change", this.payload);
    },
    onFollowChanged(event, payload) {
      if (this.dispatching || !payload || payload.userId !== this.userId) {
        return;
      }
      this.apply(payload);
      this.loaded = true;
    },
    onFriendshipChanged(event, payload) {
      if (!payload || payload.userId !== this.userId || !!payload.isFollowing === this.isFollowing) {
        return;
      }
      this.load();
    },
    escape(value) {
      const element = document.createElement("div");
      element.textContent = String(value);
      return element.innerHTML;
    }
  }
};
const _hoisted_1$1 = ["disabled", "aria-pressed", "aria-busy"];
const _hoisted_2$1 = {
  key: 0,
  class: "spinner-border spinner-border-sm",
  "aria-hidden": "true"
};
const _hoisted_3$1 = {
  key: 1,
  class: "ti ti-check",
  "aria-hidden": "true"
};
function _sfc_render$2(_ctx, _cache, $props, $setup, $data, $options) {
  return $options.visible ? (openBlock(), createElementBlock("button", {
    key: 0,
    type: "button",
    class: normalizeClass($data.isFollowing ? $props.followingClass : $props.followClass),
    disabled: $data.busy,
    "aria-pressed": $data.isFollowing ? "true" : "false",
    "aria-busy": $data.busy ? "true" : null,
    onClick: _cache[0] || (_cache[0] = (...args) => $options.toggle && $options.toggle(...args)),
    onMouseenter: _cache[1] || (_cache[1] = ($event) => $data.hovered = true),
    onMouseleave: _cache[2] || (_cache[2] = (...args) => $options.onMouseleave && $options.onMouseleave(...args)),
    onFocus: _cache[3] || (_cache[3] = ($event) => $data.focused = true),
    onBlur: _cache[4] || (_cache[4] = (...args) => $options.onBlur && $options.onBlur(...args))
  }, [
    $data.busy ? (openBlock(), createElementBlock("span", _hoisted_2$1)) : $data.isFollowing ? (openBlock(), createElementBlock("i", _hoisted_3$1)) : $props.followIcon ? (openBlock(), createElementBlock(
      "i",
      {
        key: 2,
        class: normalizeClass("ti ti-" + $props.followIcon),
        "aria-hidden": "true"
      },
      null,
      2
      /* CLASS */
    )) : createCommentVNode("v-if", true),
    createTextVNode(
      toDisplayString($options.label),
      1
      /* TEXT */
    )
  ], 42, _hoisted_1$1)) : createCommentVNode("v-if", true);
}
const __hhComponent$2 = /* @__PURE__ */ _export_sfc(_sfc_main$2, [["render", _sfc_render$2]]);
__hhComponent$2.__hhMeta = { "i18n": ["SpaceModule.base", "UserModule.base"], "uses": [] };
const _sfc_main$1 = {
  name: "UserList",
  props: {
    url: { type: String, required: true },
    pageSize: { type: Number, default: null }
  },
  // `user-click`: fired on every row click (in addition to, not instead of, that row's
  // own native navigation - the `<a href>` is never `preventDefault()`-ed here), with the
  // clicked user as payload. Mirrors legacy `UserListBox`'s `data-modal-close="1"` rows
  // (`userListBox.php`) closing whatever modal hosts the list on click - `LikeButton.vue`
  // listens for this to close its own `UiModal` the same way.
  emits: ["user-click"],
  data() {
    return {
      users: [],
      total: 0,
      hasMore: false,
      nextPage: null,
      busy: false,
      error: false
    };
  },
  computed: {
    emptyLabel() {
      return i18n.t("UserModule.base", "No users found.");
    },
    errorLabel() {
      return i18n.t("UserModule.base", "Could not load the user list.");
    },
    loadMoreLabel() {
      return i18n.t("base", "Show more");
    }
  },
  created() {
    this.load(1);
  },
  methods: {
    requestUrl(page) {
      const params = [`page=${page}`];
      if (this.pageSize) {
        params.push(`limit=${this.pageSize}`);
      }
      const separator = this.url.includes("?") ? "&" : "?";
      return `${this.url}${separator}${params.join("&")}`;
    },
    async load(page) {
      this.busy = true;
      this.error = false;
      try {
        const response = await client.get(this.requestUrl(page));
        let users;
        if (response.results) {
          users = response.results;
          this.total = response.total ?? users.length;
          const currentPage = response.page ?? page;
          const pages = response.pages ?? currentPage;
          this.hasMore = currentPage < pages;
          this.nextPage = this.hasMore ? currentPage + 1 : null;
        } else {
          users = response.users ?? [];
          this.total = response.total ?? users.length;
          this.hasMore = !!response.hasMore;
          this.nextPage = response.nextPage ?? null;
        }
        this.users = page === 1 ? users : this.users.concat(users);
      } catch (e) {
        this.error = true;
        log.error(e);
      } finally {
        this.busy = false;
      }
    },
    loadMore() {
      if (this.busy || !this.hasMore || !this.nextPage) {
        return;
      }
      this.load(this.nextPage);
    }
  }
};
const _hoisted_1 = { class: "user-list" };
const _hoisted_2 = { key: 0 };
const _hoisted_3 = {
  key: 1,
  class: "hh-list"
};
const _hoisted_4 = ["href", "onClick"];
const _hoisted_5 = { class: "flex-shrink-0 me-2" };
const _hoisted_6 = { class: "flex-grow-1" };
const _hoisted_7 = { class: "mt-0 fs-6" };
const _hoisted_8 = {
  key: 2,
  class: "text-danger"
};
const _hoisted_9 = {
  key: 3,
  class: "pagination-container text-center"
};
function _sfc_render$1(_ctx, _cache, $props, $setup, $data, $options) {
  const _component_UserImage = resolveComponent("UserImage");
  return openBlock(), createElementBlock("div", _hoisted_1, [
    !$data.busy && !$data.error && $data.users.length === 0 ? (openBlock(), createElementBlock(
      "p",
      _hoisted_2,
      toDisplayString($options.emptyLabel),
      1
      /* TEXT */
    )) : createCommentVNode("v-if", true),
    $data.users.length ? (openBlock(), createElementBlock("div", _hoisted_3, [
      (openBlock(true), createElementBlock(
        Fragment,
        null,
        renderList($data.users, (user) => {
          return openBlock(), createElementBlock("a", {
            key: user.guid,
            href: user.url,
            class: "d-flex",
            onClick: ($event) => _ctx.$emit("user-click", user)
          }, [
            createElementVNode("div", _hoisted_5, [
              createVNode(
                _component_UserImage,
                mergeProps({ ref_for: true }, user, {
                  size: 50,
                  link: false,
                  class: "m-0"
                }),
                null,
                16
                /* FULL_PROPS */
              )
            ]),
            createElementVNode("div", _hoisted_6, [
              createElementVNode(
                "h4",
                _hoisted_7,
                toDisplayString(user.displayName),
                1
                /* TEXT */
              )
            ])
          ], 8, _hoisted_4);
        }),
        128
        /* KEYED_FRAGMENT */
      ))
    ])) : createCommentVNode("v-if", true),
    $data.error ? (openBlock(), createElementBlock(
      "p",
      _hoisted_8,
      toDisplayString($options.errorLabel),
      1
      /* TEXT */
    )) : createCommentVNode("v-if", true),
    $data.hasMore ? (openBlock(), createElementBlock("div", _hoisted_9, [
      createElementVNode(
        "a",
        {
          href: "#",
          class: normalizeClass({ disabled: $data.busy }),
          onClick: _cache[0] || (_cache[0] = withModifiers((...args) => $options.loadMore && $options.loadMore(...args), ["prevent"]))
        },
        toDisplayString($options.loadMoreLabel),
        3
        /* TEXT, CLASS */
      )
    ])) : createCommentVNode("v-if", true)
  ]);
}
const __hhComponent$1 = /* @__PURE__ */ _export_sfc(_sfc_main$1, [["render", _sfc_render$1]]);
__hhComponent$1.__hhMeta = { "i18n": ["UserModule.base", "base"], "uses": ["user-image"] };
const _sfc_main = {
  name: "UserCardFollowAction",
  components: { UserFollowButton: __hhComponent$2 },
  // The whole context is spread onto the component; what it does not use must not become
  // attributes of the button.
  inheritAttrs: false,
  props: {
    user: { type: Object, required: true },
    state: { type: Object, required: true },
    followEnabled: { type: Boolean, default: false },
    friendshipEnabled: { type: Boolean, default: false }
  },
  emits: ["follow-change"],
  computed: {
    initial() {
      return {
        isFollowing: !!this.state.isFollowing,
        followerCount: this.user.followerCount ?? null,
        canFollow: !!this.state.canFollow
      };
    }
  }
};
function _sfc_render(_ctx, _cache, $props, $setup, $data, $options) {
  const _component_UserFollowButton = resolveComponent("UserFollowButton");
  return !$props.friendshipEnabled && ($props.followEnabled || $props.state.isFollowing) ? (openBlock(), createBlock(_component_UserFollowButton, {
    key: 0,
    class: "entity-card-action",
    "user-id": $props.user.id,
    "user-name": $props.user.displayName,
    initial: $options.initial,
    "follow-class": "btn btn-accent",
    "following-class": "btn btn-light",
    onChange: _cache[0] || (_cache[0] = ($event) => _ctx.$emit("follow-change", $event))
  }, null, 8, ["user-id", "user-name", "initial"])) : createCommentVNode("v-if", true);
}
const __hhComponent = /* @__PURE__ */ _export_sfc(_sfc_main, [["render", _sfc_render]]);
__hhComponent.__hhMeta = { "i18n": ["SpaceModule.base", "UserModule.base"], "uses": ["user-follow-button"] };
const PAGE_SIZE = 20;
const userPickerSource = ({ itemKey, params }) => ({
  search(term) {
    if (term === "" && !params.spaceId) {
      return Promise.resolve([]);
    }
    const query = { q: term, pageSize: PAGE_SIZE };
    if (params.spaceId) {
      query.spaceId = params.spaceId;
    }
    return client.get(apiUrl("user/picker", query)).then((response) => (response.results || []).map((user) => ({
      id: String(itemKey === "guid" ? user.guid : user.id),
      text: user.displayName,
      subText: user.displayNameSub || null,
      image: { type: "user", guid: user.guid, displayName: user.displayName, imageUrl: user.imageUrl, url: user.url }
    })));
  }
});
const userPickerImageProps = (image, size) => ({
  guid: image.guid || "",
  displayName: image.displayName || "",
  url: image.url || "",
  imageUrl: image.imageUrl || "",
  size,
  link: false
});
Object.entries(/* @__PURE__ */ Object.assign({ "./PeopleBrowser.vue": __hhComponent$4, "./UserCard.vue": __hhComponent$6, "./UserCardSkeleton.vue": __hhComponent$5, "./UserFilterControl.vue": __hhComponent$3, "./UserFollowButton.vue": __hhComponent$2, "./UserImage.vue": __hhComponent$7, "./UserList.vue": __hhComponent$1 })).forEach(([path, component]) => {
  register(path.slice("./".length, -".vue".length), component);
});
register("UserCardFollowAction", __hhComponent);
registerSlotComponent("user.card-actions", "UserCardFollowAction", { id: "follow", sortOrder: 200 });
registerFilterType("user", "UserFilterControl");
registerPickerSource("user", userPickerSource);
registerPickerImage("user", "UserImage", userPickerImageProps);
//# sourceMappingURL=humhub.user.vue.js.map
