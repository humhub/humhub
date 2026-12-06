/*!
 * AUTO-GENERATED FILE — do not edit.
 * Compiled from notification/vue/ via `grunt build-vue --module=notification`.
 * See docs/develop/ui-js-vuejs-build.md
 */
import { client, apiUrl, modal, status, log, i18n } from "@humhub/vue";
import { resolveComponent, openBlock, createBlock, normalizeClass, withCtx, createElementBlock, createElementVNode, toDisplayString, Fragment, renderList, createCommentVNode, resolveDynamicComponent, createTextVNode, createVNode, mergeProps } from "vue";
import { _ as _export_sfc } from "./_plugin-vue_export-helper-Dd5hpZII.js";
const clone = (value) => JSON.parse(JSON.stringify(value));
const SPACES_DEBOUNCE_MS = 600;
const mergePatch = (target, patch) => {
  Object.entries(patch.categories || {}).forEach(([categoryId, switches]) => {
    target.categories = target.categories || {};
    target.categories[categoryId] = { ...target.categories[categoryId] || {}, ...switches };
  });
  if (patch.spaces !== void 0) {
    target.spaces = patch.spaces;
  }
  if (patch.privacy !== void 0) {
    target.privacy = patch.privacy;
  }
  return target;
};
let radioUid = 0;
const _sfc_main = {
  name: "NotificationSettings",
  props: {
    initial: { type: Object, required: true },
    settingsUrl: { type: String, required: true },
    resetUrl: { type: String, default: null },
    resetAllUrl: { type: String, default: null },
    scope: { type: String, default: "user" }
  },
  data() {
    return {
      ...this.stateOf(this.initial),
      expanded: {},
      resetting: false,
      spacesInputId: "notificationsettings-spaces",
      radioName: `notificationsettings-${++radioUid}`
    };
  },
  created() {
    this.knownSpaces = this.spacesOf(this.initial);
    this.saved = this.snapshot();
    this.inFlight = null;
    this.pending = null;
    this.spacesTimer = null;
  },
  beforeUnmount() {
    clearTimeout(this.spacesTimer);
  },
  computed: {
    labels() {
      return {
        intro: i18n.t("NotificationModule.base", "Pick a profile for where your notifications reach you. Any change below turns it into “Custom”."),
        profile: i18n.t("NotificationModule.base", "Profile"),
        categories: i18n.t("NotificationModule.base", "Categories"),
        fromModules: i18n.t("NotificationModule.base", "From modules"),
        alwaysOn: i18n.t("NotificationModule.base", "Always on"),
        on: i18n.t("NotificationModule.base", "on"),
        off: i18n.t("NotificationModule.base", "off"),
        spaces: i18n.t("NotificationModule.base", "From these Spaces"),
        spacesPlaceholder: i18n.t("NotificationModule.base", "Add a Space…"),
        saved: i18n.t("base", "Saved"),
        autosave: i18n.t("NotificationModule.base", "Changes are saved right away."),
        reset: i18n.t("NotificationModule.base", "Reset to defaults"),
        resetConfirm: i18n.t("NotificationModule.base", "Do you want to reset your notification settings to the defaults?"),
        resetAll: i18n.t("NotificationModule.base", "Reset all users"),
        resetAllConfirm: i18n.t("NotificationModule.base", "Do you want to reset the settings concerning notifications for all users?"),
        privacy: i18n.t("NotificationModule.base", "Privacy of e-mails and push messages"),
        privacyIntro: i18n.t("NotificationModule.base", "How much notification e-mails, push messages and the activity summary e-mail (E-Mail Summaries) show. They leave the network and may be read on a lock screen or in a shared mailbox. The notifications in the network always show everything."),
        privacyFixed: i18n.t("NotificationModule.base", "This setting is set in the configuration file and cannot be changed here.")
      };
    },
    privacyModes() {
      return [
        {
          id: "full",
          title: i18n.t("NotificationModule.base", "Full details"),
          description: i18n.t("NotificationModule.base", "Names, content previews and the content itself."),
          example: i18n.t("NotificationModule.base", "Jane Doe commented on your post “Budget 2027”.")
        },
        {
          id: "redacted",
          title: i18n.t("NotificationModule.base", "Hide content"),
          description: i18n.t("NotificationModule.base", "Who did what, without the content, titles or Space names."),
          example: i18n.t("NotificationModule.base", "Jane Doe commented on your post.")
        },
        {
          id: "minimal",
          title: i18n.t("NotificationModule.base", "Minimal"),
          description: i18n.t("NotificationModule.base", "Only the kind of notification and how many, without names."),
          example: i18n.t("NotificationModule.base", "New notification: Reactions on my content")
        }
      ];
    },
    profiles() {
      return [
        { id: "everything", title: i18n.t("NotificationModule.base", "Everything"), description: i18n.t("NotificationModule.base", "Every category on all channels.") },
        { id: "recommended", title: i18n.t("NotificationModule.base", "Recommended"), description: i18n.t("NotificationModule.base", "The defaults of this network.") },
        { id: "important", title: i18n.t("NotificationModule.base", "Important only"), description: i18n.t("NotificationModule.base", "Only what is addressed to you by e-mail and push.") },
        { id: "custom", title: i18n.t("NotificationModule.base", "Custom"), description: i18n.t("NotificationModule.base", "Your own choice below.") }
      ];
    },
    showProfiles() {
      return this.scope === "user" && this.defaults !== null;
    },
    // The profile the current switches equal, else `custom`.
    profile() {
      const current = this.switches();
      const match = ["recommended", "everything", "important"].find((id) => this.categories.every((category) => Object.keys(category.channels).every((channelId) => current[category.id][channelId] === this.profileValue(id, category, channelId))));
      return match || "custom";
    },
    // The core's categories, then those of modules under their own heading; each an accordion.
    categoryGroups() {
      return [false, true].map((module) => ({ module, items: this.categories.filter((category) => !!category.module === module) })).filter((group) => group.items.length);
    },
    spacesFilter() {
      return { key: "spaces", label: this.labels.spaces, placeholder: this.labels.spacesPlaceholder, multiple: true };
    }
  },
  methods: {
    // The editable state of a payload: a copy, so a reset can replace it wholesale.
    stateOf(payload) {
      const selected = payload.spaces?.selected || [];
      return {
        channels: clone(payload.channels || []),
        categories: clone(payload.categories || []).map((category) => ({ ...category, channels: category.channels || {} })),
        defaults: payload.defaults ? clone(payload.defaults) : null,
        spaces: { enabled: payload.spaces?.enabled !== false },
        spaceIds: selected.map((space) => String(space.id)),
        privacy: payload.privacy ? clone(payload.privacy) : null
      };
    },
    applyState(payload) {
      this.knownSpaces = this.spacesOf(payload);
      Object.assign(this, this.stateOf(payload));
      this.saved = this.snapshot();
    },
    spacesOf(payload) {
      return Object.fromEntries((payload.spaces?.selected || []).map((space) => [String(space.id), space]));
    },
    // `{<category>: {<channel>: bool}}` of the current switches.
    switches() {
      return Object.fromEntries(this.categories.map((category) => [category.id, { ...category.channels }]));
    },
    snapshot() {
      return { categories: this.switches(), spaceIds: [...this.spaceIds], privacy: this.privacy?.mode ?? null };
    },
    channelsOf(category) {
      return this.channels.filter((channel) => Object.prototype.hasOwnProperty.call(category.channels, channel.id));
    },
    // Whether the category is always on for the channel: not switchable, or one of its `fixedChannels`.
    isFixedChannel(category, channelId) {
      return !!category.fixed || (category.fixedChannels || []).includes(channelId);
    },
    // What the profile sets the channel of the category to.
    profileValue(profileId, category, channelId) {
      if (this.isFixedChannel(category, channelId)) {
        return true;
      }
      switch (profileId) {
        case "everything":
          return true;
        case "recommended":
          return this.defaults?.[category.id]?.[channelId] !== false;
        case "important":
          return channelId === "web";
        default:
          return category.channels[channelId];
      }
    },
    isExpanded(category) {
      return !category.fixed && !!this.expanded[category.id];
    },
    toggle(category) {
      if (!category.fixed) {
        this.expanded[category.id] = !this.expanded[category.id];
      }
    },
    panelId(category) {
      return `notification-settings-category-${category.id}`;
    },
    category(id) {
      return this.categories.find((category) => category.id === id);
    },
    setSwitch(category, channelId, value) {
      category.channels[channelId] = !!value;
      this.enqueue({ categories: { [category.id]: { [channelId]: !!value } } });
    },
    setSpaces(ids) {
      this.spaceIds = ids.map(String);
      clearTimeout(this.spacesTimer);
      this.spacesTimer = setTimeout(() => {
        this.spacesTimer = null;
        this.enqueue({ spaces: this.spaceIds.map(Number) });
      }, SPACES_DEBOUNCE_MS);
    },
    selectProfile(profileId) {
      if (profileId === "custom" || profileId === this.profile) {
        return;
      }
      const patch = { categories: {} };
      this.categories.filter((category) => !category.fixed).forEach((category) => {
        Object.keys(category.channels).filter((channelId) => !this.isFixedChannel(category, channelId)).forEach((channelId) => {
          const value = this.profileValue(profileId, category, channelId);
          category.channels[channelId] = value;
          patch.categories[category.id] = patch.categories[category.id] || {};
          patch.categories[category.id][channelId] = profileId === "recommended" ? null : value;
        });
      });
      if (Object.keys(patch.categories).length) {
        this.enqueue(patch);
      }
    },
    selectPrivacy(mode) {
      if (!this.privacy || this.privacy.fixed || this.privacy.mode === mode) {
        return;
      }
      this.privacy.mode = mode;
      this.enqueue({ privacy: mode });
    },
    // A radio of a group (arrow keys move the choice natively). A choice the state does not
    // take (Custom) is put back: the group is checked by the state, not by the click.
    onRadioChange(event, select, current) {
      select();
      const group = this.$el.querySelectorAll(`input[name="${event.target.name}"]`);
      this.$nextTick(() => group.forEach((input) => {
        input.checked = input.value === current();
      }));
    },
    enqueue(patch) {
      this.pending = mergePatch(this.pending || {}, patch);
      this.flush();
    },
    flush() {
      if (this.inFlight || !this.pending) {
        return Promise.resolve();
      }
      const patch = this.pending;
      this.pending = null;
      this.$refs.form?.clearErrors();
      this.inFlight = this.request("patch", this.settingsUrl, patch).then((response) => {
        this.inFlight = null;
        this.remember(patch, response);
        if (this.pending) {
          return this.flush();
        }
        status("success", this.labels.saved);
        return null;
      }).catch((response) => {
        this.inFlight = null;
        this.revert(patch);
        if (response && response.status === 422) {
          this.$refs.form?.setErrors(response);
        } else {
          log.error(response, true);
        }
        return this.pending ? this.flush() : null;
      });
      return this.inFlight;
    },
    // A saved patch becomes the state failed requests return to; without further changes
    // waiting, the answer is the state.
    remember(patch, response) {
      Object.entries(patch.categories || {}).forEach(([categoryId, switches]) => {
        Object.keys(switches).forEach((channelId) => {
          const answered = (response?.categories || []).find((category) => category.id === categoryId)?.channels?.[channelId];
          const value = answered !== void 0 ? answered : this.category(categoryId)?.channels[channelId];
          this.saved.categories[categoryId] = { ...this.saved.categories[categoryId] || {}, [channelId]: value };
        });
      });
      if (patch.spaces !== void 0) {
        this.saved.spaceIds = patch.spaces.map(String);
      }
      if (patch.privacy !== void 0) {
        this.saved.privacy = response?.privacy?.mode ?? patch.privacy;
      }
      if (!this.pending && !this.spacesTimer && response && Array.isArray(response.categories)) {
        const expanded = this.expanded;
        this.applyState(response);
        this.expanded = expanded;
      }
    },
    // Puts what a failed patch carried back to the last saved state — unless a later change
    // of the same switch waits to be sent.
    revert(patch) {
      Object.entries(patch.categories || {}).forEach(([categoryId, switches]) => {
        const category = this.category(categoryId);
        Object.keys(switches).forEach((channelId) => {
          if (category && this.pending?.categories?.[categoryId]?.[channelId] === void 0) {
            category.channels[channelId] = this.saved.categories[categoryId]?.[channelId] ?? category.channels[channelId];
          }
        });
      });
      if (patch.spaces !== void 0 && this.pending?.spaces === void 0 && !this.spacesTimer) {
        this.spaceIds = [...this.saved.spaceIds];
      }
      if (patch.privacy !== void 0 && this.pending?.privacy === void 0 && this.privacy) {
        this.privacy.mode = this.saved.privacy;
      }
    },
    request(method, url, data) {
      const cfg = data === void 0 ? {} : { data: JSON.stringify(data), contentType: "application/json" };
      return client[method](url, cfg);
    },
    reset() {
      return this.confirmAndPost(this.resetUrl, { body: this.labels.resetConfirm }, true);
    },
    resetAll() {
      return this.confirmAndPost(this.resetAllUrl, { body: this.labels.resetAllConfirm }, false);
    },
    confirmAndPost(url, options, replace) {
      if (this.resetting || !url) {
        return Promise.resolve();
      }
      return modal.confirm(options).then((confirmed) => {
        if (!confirmed) {
          return null;
        }
        this.resetting = true;
        this.$refs.form.clearErrors();
        return client.post(url).then((response) => {
          this.resetting = false;
          if (replace) {
            this.applyState(response);
          }
          status("success", this.labels.saved);
        }).catch((response) => {
          this.resetting = false;
          log.error(response, true);
        });
      });
    },
    searchSpaces(q, pageSize) {
      return client.get(apiUrl("space", { purpose: "picker", scope: "all", q, pageSize })).then((response) => response.results || []);
    },
    // The selection comes with the payload; an id it does not name (none, normally) is asked
    // for like `SpaceFilterControl` does.
    resolveSpaces(ids) {
      const known = ids.map((id) => this.knownSpaces[id]).filter(Boolean);
      const unknown = ids.filter((id) => !this.knownSpaces[id]);
      if (!unknown.length) {
        return Promise.resolve(known);
      }
      return client.get(apiUrl("space", { purpose: "picker", scope: "all", ids: unknown.join(","), pageSize: unknown.length })).then((response) => known.concat(response.results || []));
    },
    spaceLabel(space) {
      return space.name;
    },
    spaceImageProps(space) {
      return {
        id: space.id,
        name: space.name,
        url: space.url,
        color: space.color,
        imageUrl: space.imageUrl,
        contentContainerId: space.contentContainerId ?? null
      };
    }
  }
};
const _hoisted_1 = {
  key: 0,
  class: "card content-card notification-settings-intro"
};
const _hoisted_2 = { class: "card-header" };
const _hoisted_3 = { class: "card-title notification-settings-title" };
const _hoisted_4 = { class: "card-body" };
const _hoisted_5 = { class: "notification-settings-lead" };
const _hoisted_6 = ["aria-label"];
const _hoisted_7 = ["name", "value", "checked", "data-profile", "onChange"];
const _hoisted_8 = { class: "form-check-card-body" };
const _hoisted_9 = { class: "form-check-card-title" };
const _hoisted_10 = { class: "form-check-card-text" };
const _hoisted_11 = {
  key: 0,
  class: "notification-settings-divider"
};
const _hoisted_12 = ["data-category"];
const _hoisted_13 = { class: "accordion-header" };
const _hoisted_14 = {
  class: "accordion-icon",
  "aria-hidden": "true"
};
const _hoisted_15 = { class: "accordion-title" };
const _hoisted_16 = {
  key: 0,
  class: "accordion-subtitle"
};
const _hoisted_17 = { class: "notification-settings-badges" };
const _hoisted_18 = ["data-channel", "data-on"];
const _hoisted_19 = { class: "visually-hidden" };
const _hoisted_20 = ["title"];
const _hoisted_21 = { class: "visually-hidden" };
const _hoisted_22 = ["id"];
const _hoisted_23 = { class: "accordion-body notification-settings-category-body" };
const _hoisted_24 = ["aria-label"];
const _hoisted_25 = {
  key: 0,
  class: "notification-settings-spaces"
};
const _hoisted_26 = ["for"];
const _hoisted_27 = {
  key: 1,
  class: "notification-settings-privacy"
};
const _hoisted_28 = { class: "notification-settings-subtitle" };
const _hoisted_29 = { class: "notification-settings-lead" };
const _hoisted_30 = {
  key: 0,
  class: "notification-settings-privacy-fixed"
};
const _hoisted_31 = ["aria-label", "aria-disabled"];
const _hoisted_32 = ["name", "value", "checked", "disabled", "data-privacy", "onChange"];
const _hoisted_33 = { class: "form-check-card-body" };
const _hoisted_34 = { class: "form-check-card-title" };
const _hoisted_35 = { class: "form-check-card-text" };
const _hoisted_36 = { class: "notification-settings-privacy-example" };
const _hoisted_37 = { class: "notification-settings-footer" };
const _hoisted_38 = { class: "notification-settings-autosave" };
const _hoisted_39 = ["disabled"];
const _hoisted_40 = ["disabled"];
function _sfc_render(_ctx, _cache, $props, $setup, $data, $options) {
  const _component_CheckboxField = resolveComponent("CheckboxField");
  const _component_SpaceImage = resolveComponent("SpaceImage");
  const _component_PickerFilterControl = resolveComponent("PickerFilterControl");
  const _component_HumHubForm = resolveComponent("HumHubForm");
  return openBlock(), createBlock(_component_HumHubForm, {
    ref: "form",
    class: normalizeClass(["notification-settings", `notification-settings-${$props.scope}`]),
    "model-name": "NotificationSettings"
  }, {
    default: withCtx(() => [
      $options.showProfiles ? (openBlock(), createElementBlock("section", _hoisted_1, [
        createElementVNode("div", _hoisted_2, [
          createElementVNode(
            "h2",
            _hoisted_3,
            toDisplayString($options.labels.profile),
            1
            /* TEXT */
          )
        ]),
        createElementVNode("div", _hoisted_4, [
          createElementVNode(
            "p",
            _hoisted_5,
            toDisplayString($options.labels.intro),
            1
            /* TEXT */
          ),
          createElementVNode("div", {
            class: "form-check-cards",
            role: "radiogroup",
            "aria-label": $options.labels.profile
          }, [
            (openBlock(true), createElementBlock(
              Fragment,
              null,
              renderList($options.profiles, (option) => {
                return openBlock(), createElementBlock("label", {
                  key: option.id,
                  class: "form-check-card"
                }, [
                  createElementVNode("input", {
                    class: "form-check-input",
                    type: "radio",
                    name: `${$data.radioName}-profile`,
                    value: option.id,
                    checked: $options.profile === option.id,
                    "data-profile": option.id,
                    onChange: ($event) => $options.onRadioChange($event, () => $options.selectProfile(option.id), () => $options.profile)
                  }, null, 40, _hoisted_7),
                  createElementVNode("span", _hoisted_8, [
                    createElementVNode(
                      "span",
                      _hoisted_9,
                      toDisplayString(option.title),
                      1
                      /* TEXT */
                    ),
                    createElementVNode(
                      "span",
                      _hoisted_10,
                      toDisplayString(option.description),
                      1
                      /* TEXT */
                    )
                  ])
                ]);
              }),
              128
              /* KEYED_FRAGMENT */
            ))
          ], 8, _hoisted_6)
        ])
      ])) : createCommentVNode("v-if", true),
      createElementVNode(
        "section",
        {
          class: normalizeClass(["notification-settings-categories", { "card content-card": $options.showProfiles }])
        },
        [
          createElementVNode(
            "div",
            {
              class: normalizeClass(["notification-settings-head", { "card-header": $options.showProfiles }])
            },
            [
              createElementVNode(
                "h3",
                {
                  class: normalizeClass(["notification-settings-subtitle", { "card-title": $options.showProfiles }])
                },
                toDisplayString($options.labels.categories),
                3
                /* TEXT, CLASS */
              )
            ],
            2
            /* CLASS */
          ),
          (openBlock(true), createElementBlock(
            Fragment,
            null,
            renderList($options.categoryGroups, (group) => {
              return openBlock(), createElementBlock(
                Fragment,
                {
                  key: group.module ? "modules" : "core"
                },
                [
                  group.module ? (openBlock(), createElementBlock(
                    "h4",
                    _hoisted_11,
                    toDisplayString($options.labels.fromModules),
                    1
                    /* TEXT */
                  )) : createCommentVNode("v-if", true),
                  createElementVNode(
                    "div",
                    {
                      class: normalizeClass(["accordion notification-settings-accordion", { "accordion-flush": $options.showProfiles }])
                    },
                    [
                      (openBlock(true), createElementBlock(
                        Fragment,
                        null,
                        renderList(group.items, (category) => {
                          return openBlock(), createElementBlock("div", {
                            key: category.id,
                            class: "accordion-item notification-settings-category",
                            "data-category": category.id
                          }, [
                            createElementVNode("h5", _hoisted_13, [
                              (openBlock(), createBlock(resolveDynamicComponent(category.fixed ? "div" : "button"), {
                                type: category.fixed ? null : "button",
                                class: normalizeClass(["accordion-button", { collapsed: !$options.isExpanded(category), "accordion-button-static": category.fixed }]),
                                "aria-expanded": category.fixed ? null : $options.isExpanded(category) ? "true" : "false",
                                "aria-controls": category.fixed ? null : $options.panelId(category),
                                onClick: ($event) => $options.toggle(category)
                              }, {
                                default: withCtx(() => [
                                  createElementVNode("span", _hoisted_14, [
                                    createElementVNode(
                                      "i",
                                      {
                                        class: normalizeClass(["ti", category.icon])
                                      },
                                      null,
                                      2
                                      /* CLASS */
                                    )
                                  ]),
                                  createElementVNode("span", _hoisted_15, [
                                    createTextVNode(
                                      toDisplayString(category.title) + " ",
                                      1
                                      /* TEXT */
                                    ),
                                    category.description ? (openBlock(), createElementBlock(
                                      "span",
                                      _hoisted_16,
                                      toDisplayString(category.description),
                                      1
                                      /* TEXT */
                                    )) : createCommentVNode("v-if", true)
                                  ]),
                                  createElementVNode("span", _hoisted_17, [
                                    (openBlock(true), createElementBlock(
                                      Fragment,
                                      null,
                                      renderList($options.channelsOf(category), (channel) => {
                                        return openBlock(), createElementBlock("span", {
                                          key: channel.id,
                                          class: normalizeClass(["badge", { "badge-accent": category.channels[channel.id] }]),
                                          "data-channel": channel.id,
                                          "data-on": category.channels[channel.id] ? "true" : "false"
                                        }, [
                                          createTextVNode(
                                            toDisplayString(channel.title),
                                            1
                                            /* TEXT */
                                          ),
                                          createElementVNode("span", _hoisted_19, [
                                            createTextVNode(
                                              ": " + toDisplayString(category.channels[channel.id] ? $options.labels.on : $options.labels.off),
                                              1
                                              /* TEXT */
                                            ),
                                            !category.fixed && $options.isFixedChannel(category, channel.id) ? (openBlock(), createElementBlock(
                                              Fragment,
                                              { key: 0 },
                                              [
                                                createTextVNode(
                                                  ", " + toDisplayString($options.labels.alwaysOn),
                                                  1
                                                  /* TEXT */
                                                )
                                              ],
                                              64
                                              /* STABLE_FRAGMENT */
                                            )) : createCommentVNode("v-if", true)
                                          ])
                                        ], 10, _hoisted_18);
                                      }),
                                      128
                                      /* KEYED_FRAGMENT */
                                    ))
                                  ]),
                                  category.fixed ? (openBlock(), createElementBlock("span", {
                                    key: 0,
                                    class: "accordion-static-icon",
                                    title: $options.labels.alwaysOn
                                  }, [
                                    _cache[2] || (_cache[2] = createElementVNode(
                                      "i",
                                      {
                                        class: "ti ti-lock",
                                        "aria-hidden": "true"
                                      },
                                      null,
                                      -1
                                      /* CACHED */
                                    )),
                                    createElementVNode(
                                      "span",
                                      _hoisted_21,
                                      toDisplayString($options.labels.alwaysOn),
                                      1
                                      /* TEXT */
                                    )
                                  ], 8, _hoisted_20)) : createCommentVNode("v-if", true)
                                ]),
                                _: 2
                                /* DYNAMIC */
                              }, 1032, ["type", "class", "aria-expanded", "aria-controls", "onClick"]))
                            ]),
                            !category.fixed && $options.isExpanded(category) ? (openBlock(), createElementBlock("div", {
                              key: 0,
                              id: $options.panelId(category),
                              class: "accordion-collapse collapse show"
                            }, [
                              createElementVNode("div", _hoisted_23, [
                                createElementVNode("div", {
                                  class: "notification-settings-channels",
                                  role: "group",
                                  "aria-label": category.title
                                }, [
                                  (openBlock(true), createElementBlock(
                                    Fragment,
                                    null,
                                    renderList($options.channelsOf(category), (channel) => {
                                      return openBlock(), createBlock(_component_CheckboxField, {
                                        key: channel.id,
                                        "model-value": $options.isFixedChannel(category, channel.id) || category.channels[channel.id],
                                        attribute: `categories.${category.id}.${channel.id}`,
                                        label: channel.title,
                                        disabled: $options.isFixedChannel(category, channel.id),
                                        hint: $options.isFixedChannel(category, channel.id) ? $options.labels.alwaysOn : null,
                                        "onUpdate:modelValue": ($event) => $options.setSwitch(category, channel.id, $event)
                                      }, null, 8, ["model-value", "attribute", "label", "disabled", "hint", "onUpdate:modelValue"]);
                                    }),
                                    128
                                    /* KEYED_FRAGMENT */
                                  ))
                                ], 8, _hoisted_24),
                                category.id === "content" && _ctx.spaces.enabled ? (openBlock(), createElementBlock("div", _hoisted_25, [
                                  createElementVNode("label", {
                                    for: $data.spacesInputId,
                                    class: "form-label"
                                  }, toDisplayString($options.labels.spaces), 9, _hoisted_26),
                                  createVNode(_component_PickerFilterControl, {
                                    "model-value": _ctx.spaceIds,
                                    filter: $options.spacesFilter,
                                    "input-id": $data.spacesInputId,
                                    multiple: true,
                                    "keep-placeholder": "",
                                    search: $options.searchSpaces,
                                    resolve: $options.resolveSpaces,
                                    "item-label": $options.spaceLabel,
                                    icon: "ti-users-group",
                                    block: "space-filter",
                                    "onUpdate:modelValue": $options.setSpaces
                                  }, {
                                    option: withCtx(({ item }) => [
                                      createVNode(
                                        _component_SpaceImage,
                                        mergeProps({ ref_for: true }, $options.spaceImageProps(item), {
                                          width: 24,
                                          link: false
                                        }),
                                        null,
                                        16
                                        /* FULL_PROPS */
                                      )
                                    ]),
                                    chip: withCtx(({ item }) => [
                                      createVNode(
                                        _component_SpaceImage,
                                        mergeProps({ ref_for: true }, $options.spaceImageProps(item), {
                                          width: 18,
                                          link: false
                                        }),
                                        null,
                                        16
                                        /* FULL_PROPS */
                                      )
                                    ]),
                                    _: 1
                                    /* STABLE */
                                  }, 8, ["model-value", "filter", "input-id", "search", "resolve", "item-label", "onUpdate:modelValue"])
                                ])) : createCommentVNode("v-if", true)
                              ])
                            ], 8, _hoisted_22)) : createCommentVNode("v-if", true)
                          ], 8, _hoisted_12);
                        }),
                        128
                        /* KEYED_FRAGMENT */
                      ))
                    ],
                    2
                    /* CLASS */
                  )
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
      ),
      _ctx.privacy ? (openBlock(), createElementBlock("section", _hoisted_27, [
        createElementVNode(
          "h3",
          _hoisted_28,
          toDisplayString($options.labels.privacy),
          1
          /* TEXT */
        ),
        createElementVNode(
          "p",
          _hoisted_29,
          toDisplayString($options.labels.privacyIntro),
          1
          /* TEXT */
        ),
        _ctx.privacy.fixed ? (openBlock(), createElementBlock("p", _hoisted_30, [
          _cache[3] || (_cache[3] = createElementVNode(
            "i",
            {
              class: "ti ti-lock",
              "aria-hidden": "true"
            },
            null,
            -1
            /* CACHED */
          )),
          createTextVNode(
            toDisplayString($options.labels.privacyFixed),
            1
            /* TEXT */
          )
        ])) : createCommentVNode("v-if", true),
        createElementVNode("div", {
          class: "form-check-cards",
          role: "radiogroup",
          "aria-label": $options.labels.privacy,
          "aria-disabled": _ctx.privacy.fixed ? "true" : null,
          "data-field": "privacy"
        }, [
          (openBlock(true), createElementBlock(
            Fragment,
            null,
            renderList($options.privacyModes, (option) => {
              return openBlock(), createElementBlock("label", {
                key: option.id,
                class: "form-check-card"
              }, [
                createElementVNode("input", {
                  class: "form-check-input",
                  type: "radio",
                  name: `${$data.radioName}-privacy`,
                  value: option.id,
                  checked: _ctx.privacy.mode === option.id,
                  disabled: _ctx.privacy.fixed,
                  "data-privacy": option.id,
                  onChange: ($event) => $options.onRadioChange($event, () => $options.selectPrivacy(option.id), () => _ctx.privacy.mode)
                }, null, 40, _hoisted_32),
                createElementVNode("span", _hoisted_33, [
                  createElementVNode(
                    "span",
                    _hoisted_34,
                    toDisplayString(option.title),
                    1
                    /* TEXT */
                  ),
                  createElementVNode(
                    "span",
                    _hoisted_35,
                    toDisplayString(option.description),
                    1
                    /* TEXT */
                  ),
                  createElementVNode(
                    "span",
                    _hoisted_36,
                    toDisplayString(option.example),
                    1
                    /* TEXT */
                  )
                ])
              ]);
            }),
            128
            /* KEYED_FRAGMENT */
          ))
        ], 8, _hoisted_31)
      ])) : createCommentVNode("v-if", true),
      createElementVNode("div", _hoisted_37, [
        createElementVNode(
          "span",
          _hoisted_38,
          toDisplayString($options.labels.autosave),
          1
          /* TEXT */
        ),
        $props.scope === "user" && $props.resetUrl ? (openBlock(), createElementBlock("button", {
          key: 0,
          type: "button",
          class: "btn btn-light notification-settings-reset",
          disabled: $data.resetting,
          onClick: _cache[0] || (_cache[0] = (...args) => $options.reset && $options.reset(...args))
        }, toDisplayString($options.labels.reset), 9, _hoisted_39)) : createCommentVNode("v-if", true),
        $props.scope === "global" && $props.resetAllUrl ? (openBlock(), createElementBlock("button", {
          key: 1,
          type: "button",
          class: "btn btn-danger notification-settings-reset-all",
          disabled: $data.resetting,
          onClick: _cache[1] || (_cache[1] = (...args) => $options.resetAll && $options.resetAll(...args))
        }, toDisplayString($options.labels.resetAll), 9, _hoisted_40)) : createCommentVNode("v-if", true)
      ])
    ]),
    _: 1
    /* STABLE */
  }, 8, ["class"]);
}
const __hhComponent = /* @__PURE__ */ _export_sfc(_sfc_main, [["render", _sfc_render]]);
__hhComponent.__hhMeta = { "i18n": ["NotificationModule.base", "base"], "uses": ["checkbox-field", "hum-hub-form", "picker-filter-control", "space-image"] };
export {
  SPACES_DEBOUNCE_MS,
  __hhComponent as default
};
//# sourceMappingURL=NotificationSettings-0LYUDFK5.js.map
