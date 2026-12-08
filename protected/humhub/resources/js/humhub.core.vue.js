/*!
 * AUTO-GENERATED FILE — do not edit.
 * Compiled from protected/humhub/vue/ via `grunt build-vue --module=core`.
 * See docs/develop/ui-js-vuejs-build.md
 */
import { reactive, createApp, openBlock, createElementBlock, normalizeClass, createElementVNode, withDirectives, vModelCheckbox, toDisplayString, createCommentVNode, Fragment, renderList, resolveComponent, createVNode, resolveDirective, renderSlot, createBlock, resolveDynamicComponent, mergeProps, createTextVNode, withCtx, withModifiers, Transition, withKeys, normalizeStyle, Teleport, createSlots, normalizeProps, guardReactiveProps, readonly, computed, vModelDynamic, toHandlers, vModelSelect, vModelText, TransitionGroup, shallowReactive } from "vue";
const target = () => window.humhub.modules.vue.log;
const log = {
  error: (...args) => target().error(...args),
  warn: (...args) => target().warn(...args),
  info: (...args) => target().info(...args),
  debug: (...args) => target().debug(...args)
};
const NAME_PATTERN = /^[A-Z][A-Za-z0-9]*$/;
const toTagName = (name) => name.replace(/([a-z0-9])([A-Z])/g, "$1-$2").replace(/([A-Z])([A-Z][a-z])/g, "$1-$2").toLowerCase();
const isValidName = (name) => typeof name === "string" && NAME_PATTERN.test(name) && toTagName(name).includes("-");
const entries = /* @__PURE__ */ new Map();
const tags = /* @__PURE__ */ new Map();
const generation = reactive({ count: 0 });
const listeners = /* @__PURE__ */ new Set();
const vueConfig = () => window.humhub && window.humhub.config && window.humhub.config.module("vue") || {};
const providerOf = (name) => (vueConfig().components || {})[name];
const overridersOf = (name) => (vueConfig().overrides || {})[name] || [];
const winnerOf = (layer, name) => {
  const ranked = overridersOf(name);
  const listed = ranked.map((moduleId) => layer.find((entry) => entry.module === moduleId)).find(Boolean);
  return (listed || layer.filter((entry) => !ranked.includes(entry.module)).at(-1) || {}).component;
};
const componentOf = (name) => {
  const entry = entries.get(name);
  return entry ? winnerOf(entry.theme, name) || winnerOf(entry.module, name) || entry.base : void 0;
};
const changed = (name) => {
  generation.count++;
  listeners.forEach((listener) => listener(name));
};
const entryFor = (name) => {
  if (!isValidName(name)) {
    log.error('Invalid Vue component name "' + name + '" — PascalCase producing a dashed tag name required');
    return null;
  }
  if (!entries.has(name)) {
    const tag = toTagName(name);
    if (tags.has(tag)) {
      log.error('Vue component "' + name + '" derives tag <' + tag + '>, which is already used by "' + tags.get(tag) + '"');
      return null;
    }
    tags.set(tag, name);
    entries.set(name, { base: null, module: [], theme: [] });
  }
  return entries.get(name);
};
const register$1 = (name, component, options = {}) => {
  const entry = entryFor(name);
  if (!entry) {
    return;
  }
  if (!component) {
    log.error('No component given for Vue component "' + name + '"');
    return;
  }
  const provider = providerOf(name);
  if (options.module && provider && options.module !== provider) {
    log.warn('Vue component "' + name + '" of the module "' + options.module + '" is ignored: the module "' + provider + '" provides it too');
    return;
  }
  if (entry.base) {
    if (entry.base !== component) {
      log.error('Vue component "' + name + '" is already registered — use override() to replace it');
    }
    return;
  }
  entry.base = component;
  changed(name);
};
const override = (name, component, options = {}) => {
  const entry = entryFor(name);
  if (!entry) {
    return;
  }
  if (!component) {
    log.error('No component given to override Vue component "' + name + '"');
    return;
  }
  const layer = options.theme ? entry.theme : entry.module;
  if (!layer.some((existing) => existing.component === component)) {
    layer.push({ component, module: options.module || null });
    changed(name);
  }
};
const isRegistered = (name) => {
  void generation.count;
  return !!componentOf(name);
};
const trackComponents = () => {
  void generation.count;
};
const onRegistered = (listener) => {
  listeners.add(listener);
};
const registeredNames = () => Array.from(entries.keys()).filter((name) => !!componentOf(name));
const nameOfTag = (tag) => tags.get(tag);
const metaOf = (name) => {
  const component = componentOf(name);
  return component && component.__hhMeta || null;
};
const config = () => window.humhub.config.module("vue");
const loading = /* @__PURE__ */ new Map();
const autoloadNames = () => Object.keys(config().components || {}).filter(isValidName);
const reported = /* @__PURE__ */ new Set();
const nameOfUse = (tag) => nameOfTag(tag) || autoloadNames().find((name) => toTagName(name) === tag);
const load$1 = (moduleId) => {
  const url2 = (config().modules || {})[moduleId];
  if (!url2) {
    return Promise.resolve();
  }
  if (!loading.has(moduleId)) {
    loading.set(moduleId, import(
      /* @vite-ignore */
      url2
    ).catch((error) => {
      loading.delete(moduleId);
      log.error('The Vue bundle of the module "' + moduleId + '" could not be loaded', error);
    }));
  }
  return loading.get(moduleId);
};
const ensureComponents = async (names, seen = /* @__PURE__ */ new Set()) => {
  const next = names.filter((name) => !seen.has(name));
  next.forEach((name) => seen.add(name));
  const moduleIds = next.flatMap((name) => {
    const overriders = overridersOf(name);
    if (overriders.length > 1 && !reported.has(name)) {
      reported.add(name);
      log.warn('Vue component "' + name + '" is overridden by several modules (' + overriders.join(", ") + '): the override of "' + overriders[0] + '" applies');
    }
    return [isRegistered(name) ? null : providerOf(name), overriders[0]];
  });
  await Promise.all([...new Set(moduleIds.filter(Boolean))].map(load$1));
  const used = next.flatMap((name) => ((metaOf(name) || {}).uses || []).map(nameOfUse).filter(Boolean));
  if (used.length) {
    await ensureComponents(used, seen);
  }
};
const legacy = (id) => window.humhub.require(id);
const jQuery$1 = () => window.jQuery;
let navigation = null;
let finish = null;
const ready = () => window.humhub.initialized ? navigation || Promise.resolve() : new Promise((resolve) => {
  jQuery$1()(document).one("humhub:ready", () => resolve());
});
const watchNavigations = () => {
  jQuery$1()(document).on("pjax:send", () => {
    if (!finish) {
      navigation = new Promise((resolve) => {
        finish = resolve;
      });
    }
  }).on("humhub:ready", (event, isPjax) => {
    if (!isPjax || !finish) {
      return;
    }
    const resolve = finish;
    const current2 = navigation;
    finish = null;
    const scripts = Array.from(document.querySelectorAll('body script[type="module"][src]'));
    Promise.all(scripts.map((script) => import(
      /* @vite-ignore */
      script.src
    ).catch(() => null))).then(() => {
      if (navigation === current2) {
        navigation = null;
      }
      resolve();
    });
  });
};
const categoriesOf = (name, seen = /* @__PURE__ */ new Set()) => {
  if (!name || seen.has(name)) {
    return [];
  }
  seen.add(name);
  const meta = metaOf(name) || {};
  const definition = componentOf(name);
  const categories = /* @__PURE__ */ new Set([...meta.i18n || [], ...definition && definition.i18nCategories || []]);
  (meta.uses || []).forEach((tag) => categoriesOf(nameOfTag(tag), seen).forEach((category) => categories.add(category)));
  return Array.from(categories);
};
const preloadCategories = (categories) => {
  if (!categories.length) {
    return Promise.resolve();
  }
  let preload;
  try {
    preload = Promise.resolve(legacy("i18n").preload(categories));
  } catch (error) {
    preload = Promise.reject(error);
  }
  return preload.then(() => void 0, (error) => {
    log.warn("Translation preload failed for " + categories.join(", "), error);
  });
};
const arrivals = reactive({ count: 0 });
const requested = /* @__PURE__ */ new Set();
const failed$1 = /* @__PURE__ */ new Set();
const translationsReady = (categories) => {
  void arrivals.count;
  const i18n2 = legacy("i18n");
  const missing = (categories || []).filter((category) => !i18n2.isLoaded(category));
  if (!missing.length) {
    return true;
  }
  const toRequest = missing.filter((category) => !requested.has(category));
  if (toRequest.length) {
    toRequest.forEach((category) => requested.add(category));
    i18n2.preload(toRequest).then(() => {
      arrivals.count++;
    }, (error) => {
      log.warn("Translation preload failed for " + toRequest.join(", "), error);
      toRequest.forEach((category) => {
        requested.delete(category);
        failed$1.add(category);
      });
      arrivals.count++;
    });
  }
  return missing.every((category) => failed$1.has(category));
};
const apps = /* @__PURE__ */ new Map();
const pending = /* @__PURE__ */ new Map();
const isApp = (value) => !!value && typeof value.unmount === "function";
class IslandElement extends HTMLElement {
  connectedCallback() {
    mountElement(this);
  }
  disconnectedCallback() {
    queueMicrotask(() => {
      if (!this.isConnected) {
        unmountElement(this);
      }
    });
  }
}
const defineElement = (name) => {
  const tag = toTagName(name);
  if (!customElements.get(tag)) {
    customElements.define(tag, class extends IslandElement {
      static islandName = name;
    });
  }
};
const coerce = (value, declaration) => {
  const type = declaration && declaration.type !== void 0 ? declaration.type : declaration;
  const types2 = Array.isArray(type) ? type : [type];
  if (types2.includes(Boolean)) {
    return value !== "false" && value !== "0";
  }
  if (types2.includes(Number) && value !== "") {
    return Number(value);
  }
  return value;
};
const IGNORED_ATTRIBUTES = ["props", "class", "style", "id"];
const parseProps = (element, component) => {
  const props = {};
  const json = element.getAttribute("props");
  if (json) {
    try {
      Object.assign(props, JSON.parse(json));
    } catch (error) {
      log.error('Invalid JSON in the "props" attribute of <' + element.localName + ">", error);
    }
  }
  const declarations = component.props && !Array.isArray(component.props) ? component.props : {};
  Array.from(element.attributes).forEach(({ name, value }) => {
    if (IGNORED_ATTRIBUTES.includes(name) || name.startsWith("data-")) {
      return;
    }
    const prop = name.replace(/-([a-z])/g, (match, character) => character.toUpperCase());
    props[prop] = coerce(value, Object.prototype.hasOwnProperty.call(declarations, prop) ? declarations[prop] : void 0);
  });
  return props;
};
const additions = {
  mounted: (el) => legacy("ui.additions").applyTo(jQuery$1()(el)),
  updated: (el, binding) => {
    if (binding.value === void 0 || binding.value !== binding.oldValue) {
      legacy("ui.additions").applyTo(jQuery$1()(el));
    }
  }
};
const createIsland = (name, component, element) => {
  const app = createApp(component, parseProps(element, component));
  registeredNames().forEach((registered) => app.component(registered, componentOf(registered)));
  app.directive("additions", additions);
  app.config.errorHandler = (error, instance, info) => {
    log.error('Vue component error in "' + name + '" (' + info + ")", error);
  };
  app.mount(element);
  return app;
};
const prepare = async (name) => {
  await ready();
  await ensureComponents([name]);
  await preloadCategories(categoriesOf(name));
  return componentOf(name);
};
const mountElement = (element) => {
  const current2 = apps.get(element);
  if (current2) {
    return isApp(current2) ? Promise.resolve(current2) : pending.get(element);
  }
  const name = element.constructor.islandName || nameOfUse(element.localName);
  if (!name) {
    log.warn("No Vue component for <" + element.localName + ">");
    return Promise.resolve(null);
  }
  const token = {};
  apps.set(element, token);
  const promise = prepare(name).then((component) => {
    if (apps.get(element) !== token) {
      return null;
    }
    if (!component) {
      throw new Error("No component is registered under this name");
    }
    const app = createIsland(name, component, element);
    apps.set(element, app);
    return app;
  }).catch((error) => {
    if (apps.get(element) === token) {
      apps.delete(element);
    }
    log.error('Vue component "' + name + '" could not be mounted', error);
    return null;
  }).finally(() => {
    if (pending.get(element) === promise) {
      pending.delete(element);
    }
  });
  pending.set(element, promise);
  return promise;
};
const unmountElement = (element) => {
  const app = apps.get(element);
  apps.delete(element);
  if (isApp(app)) {
    app.unmount();
  }
};
onRegistered((name) => {
  defineElement(name);
  apps.forEach((app) => {
    if (isApp(app) && !app.component(name)) {
      app.component(name, componentOf(name));
    }
  });
});
const listOf = (store, key) => {
  if (!store[key]) {
    store[key] = [];
  }
  return store[key];
};
const upsertById = (list, entry) => {
  const index = list.findIndex((existing) => existing.id === entry.id);
  if (index === -1) {
    list.push(entry);
  } else {
    list.splice(index, 1, entry);
  }
};
const recordRemoval = (store, key, id) => {
  const removed = listOf(store, key);
  if (!removed.includes(id)) {
    removed.push(id);
  }
};
const isNonEmptyString = (value) => typeof value === "string" && value !== "";
const slots = reactive({});
const removals$1 = reactive({});
let sequence = 0;
const registerSlotComponent = (slotName, componentName, options = {}) => {
  if (!isNonEmptyString(slotName)) {
    log.error('Invalid extension slot name "' + slotName + '" — must be a non-empty string');
    return;
  }
  if (!NAME_PATTERN.test(componentName)) {
    log.error('Invalid Vue component name "' + componentName + '" for extension slot "' + slotName + '" — PascalCase required');
    return;
  }
  if (options.id !== void 0 && !isNonEmptyString(options.id)) {
    log.error('Invalid entry id "' + options.id + '" for extension slot "' + slotName + '" — must be a non-empty string');
    return;
  }
  if (!isRegistered(componentName)) {
    log.debug('Component "' + componentName + '" of extension slot "' + slotName + '" is not registered (yet) — it shows once it is');
  }
  const id = options.id ?? componentName;
  const entries2 = listOf(slots, slotName);
  const existing = entries2.find((entry) => entry.id === id);
  upsertById(entries2, {
    id,
    component: componentName,
    sortOrder: typeof options.sortOrder === "number" ? options.sortOrder : 100,
    order: existing ? existing.order : sequence++
  });
};
const removeSlotComponent = (slotName, entryId) => {
  if (!isNonEmptyString(slotName)) {
    log.error('Invalid extension slot name "' + slotName + '" — must be a non-empty string');
    return;
  }
  if (!isNonEmptyString(entryId)) {
    log.error('Invalid entry id to remove from extension slot "' + slotName + '" — must be a non-empty string');
    return;
  }
  recordRemoval(removals$1, slotName, entryId);
};
const getSlotComponents = (slotName) => {
  const removed = removals$1[slotName] || [];
  trackComponents();
  return (slots[slotName] || []).filter((entry) => !removed.includes(entry.id) && translationsReady(categoriesOf(entry.component))).sort((a, b) => a.sortOrder - b.sortOrder || a.order - b.order).map(({ id, component, sortOrder }) => ({ id, component, sortOrder }));
};
const menus = reactive({});
const removals = reactive({});
const registerMenuEntry = (menuId, entry) => {
  if (!isNonEmptyString(menuId)) {
    log.error('Invalid menu id "' + menuId + '" — must be a non-empty string');
    return;
  }
  if (!entry || typeof entry !== "object") {
    log.error('Invalid menu entry for menu "' + menuId + '" — an entry object is required');
    return;
  }
  if (!isNonEmptyString(entry.id)) {
    log.error('Invalid menu entry id for menu "' + menuId + '" — entry.id must be a non-empty string');
    return;
  }
  const hasLabel = typeof entry.label === "string" || typeof entry.label === "function";
  const hasComponent = isNonEmptyString(entry.component);
  if (!hasLabel && !hasComponent) {
    log.error('Invalid menu entry "' + entry.id + '" for menu "' + menuId + '" — either label or component is required');
    return;
  }
  upsertById(listOf(menus, menuId), {
    id: entry.id,
    label: entry.label,
    icon: entry.icon || null,
    sortOrder: typeof entry.sortOrder === "number" ? entry.sortOrder : 1e3,
    condition: typeof entry.condition === "function" ? entry.condition : null,
    onClick: typeof entry.onClick === "function" ? entry.onClick : null,
    component: hasComponent ? entry.component : null,
    i18nCategories: Array.isArray(entry.i18nCategories) ? entry.i18nCategories.slice() : []
  });
};
const removeMenuEntry = (menuId, entryId) => {
  if (!isNonEmptyString(menuId)) {
    log.error('Invalid menu id "' + menuId + '" — must be a non-empty string');
    return;
  }
  if (!isNonEmptyString(entryId)) {
    log.error('Invalid menu entry id to remove from menu "' + menuId + '" — must be a non-empty string');
    return;
  }
  recordRemoval(removals, menuId, entryId);
};
const getMenuEntries = (menuId) => {
  trackComponents();
  return {
    entries: (menus[menuId] || []).filter((entry) => translationsReady(entry.i18nCategories) && translationsReady(categoriesOf(entry.component))).map(({ id, label, icon, sortOrder, condition, onClick, component }) => ({ id, label, icon, sortOrder, condition, onClick, component })),
    removed: (removals[menuId] || []).slice()
  };
};
const types = reactive({});
const CORE_TYPES$1 = ["text", "select", "picker", "tags", "checkbox"];
const registerFilterType = (type, componentName) => {
  if (!isNonEmptyString(type)) {
    log.error('Invalid filter type "' + type + '" — must be a non-empty string');
    return;
  }
  if (CORE_TYPES$1.includes(type)) {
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
const getFilterType = (type) => types[type] || null;
const sources = {};
const images = reactive({});
const CORE_IMAGES = ["icon", "color", "url"];
const registerPickerSource = (name, factory) => {
  if (!isNonEmptyString(name) || typeof factory !== "function") {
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
const getPickerSource = (name) => sources[name] || null;
const registerPickerImage = (type, componentName, toProps) => {
  if (!isNonEmptyString(type) || CORE_IMAGES.includes(type)) {
    log.error('Invalid picker image type "' + type + '" — a non-empty name other than ' + CORE_IMAGES.join(", ") + " is required");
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
    toProps: typeof toProps === "function" ? toProps : (image, size) => ({ ...image, size })
  };
};
const getPickerImage = (type) => images[type] || null;
const handlers = {};
const registerUploadHandler = (id, handler) => {
  if (typeof id !== "string" || !id || !handler || typeof handler.accepts !== "function" || typeof handler.upload !== "function") {
    log.error('Invalid upload handler "' + id + '" — a non-empty id and the functions accepts() and upload() are required');
    return;
  }
  handlers[id] = handler;
};
const getUploadHandlers = () => Object.values(handlers);
const status = (level, message, details, closeAfter) => legacy("ui.status").show(level, message, details, closeAfter);
const announce = (message) => legacy("ui.status").announce(message);
const setStatusHandler = (handler) => legacy("ui.status").setHandler(handler);
const apiUrl = (path, params) => {
  const base = window.humhub.config.get("client", "apiUrl") || "/api/v2/";
  let result = base.replace(/\/+$/, "") + "/" + String(path).replace(/^\/+/, "");
  const query = params ? jQuery$1().param(params) : "";
  if (query) {
    result += (result.includes("?") ? "&" : "?") + query;
  }
  return result;
};
const send = (method) => (url2, cfg = {}) => {
  cfg.type = cfg.method = method;
  return legacy("client").ajax(url2, cfg);
};
const client = {
  get: (...args) => legacy("client").get(...args),
  post: (...args) => legacy("client").post(...args),
  patch: send("PATCH"),
  put: send("PUT"),
  del: send("DELETE")
};
const i18n = {
  t: (...args) => legacy("i18n").t(...args),
  preload: (...args) => legacy("i18n").preload(...args)
};
const url = (route, params) => legacy("url").to(route, params);
const getConfig = (moduleId) => window.humhub.config.module(moduleId);
const modal = {
  /**
   * @returns {Promise<boolean>} true when confirmed
   */
  confirm: (options) => legacy("ui.modal").confirm(options),
  /**
   * Loads a URL into the global modal.
   */
  load: (url2) => legacy("ui.modal").global.load(url2)
};
const oembed = {
  load: (urls, options) => legacy("oembed").load(urls, options)
};
const events = {
  on: (type, handler) => legacy("event").on(type, handler),
  off: (type, handler) => legacy("event").off(type, handler),
  trigger: (type, data) => legacy("event").trigger(type, data)
};
const pageTitle = () => legacy("ui.view").getTitle();
const createStateStore = (options) => {
  const maxIds = options.maxIds || 100;
  const states = reactive({});
  const queue = /* @__PURE__ */ new Set();
  const pending2 = /* @__PURE__ */ new Map();
  const holders = /* @__PURE__ */ new Map();
  let scheduled = false;
  let requestCount = 0;
  const request = (ids) => {
    const number = ++requestCount;
    ids.forEach((id) => pending2.set(id, number));
    const settle = (results) => ids.forEach((id) => {
      if (pending2.get(id) !== number) {
        return;
      }
      pending2.delete(id);
      if (!holders.has(id)) {
        return;
      }
      if (results && results[id] !== void 0) {
        states[id] = results[id];
      } else if (!(id in states)) {
        states[id] = null;
      }
    });
    return Promise.resolve().then(() => options.fetch(ids)).then(settle, (error) => {
      log.error(error);
      settle(null);
    });
  };
  const flush = () => {
    scheduled = false;
    const ids = Array.from(queue);
    queue.clear();
    for (let offset = 0; offset < ids.length; offset += maxIds) {
      request(ids.slice(offset, offset + maxIds));
    }
  };
  return {
    load(id) {
      const key = String(id);
      holders.set(key, (holders.get(key) || 0) + 1);
      if (key in states || queue.has(key) || pending2.has(key)) {
        return;
      }
      queue.add(key);
      if (!scheduled) {
        scheduled = true;
        Promise.resolve().then(flush);
      }
    },
    release(id) {
      const key = String(id);
      const count = (holders.get(key) || 0) - 1;
      if (count > 0) {
        holders.set(key, count);
        return;
      }
      holders.delete(key);
      queue.delete(key);
      pending2.delete(key);
      delete states[key];
    },
    get(id) {
      return states[String(id)];
    },
    merge(id, patch) {
      const key = String(id);
      if (states[key]) {
        states[key] = { ...states[key], ...patch };
      }
    },
    refresh(id) {
      const key = String(id);
      return holders.has(key) ? request([key]) : Promise.resolve();
    },
    reset() {
      Object.keys(states).forEach((id) => delete states[id]);
      queue.clear();
      pending2.clear();
      holders.clear();
    }
  };
};
const MIN_CONTRAST_RATIO = 4.5;
const colorContrast = (color) => {
  const value = String(color || "").trim();
  const hex = value.match(/^#([0-9a-f]{3}|[0-9a-f]{6})$/i);
  const rgb = value.match(/^rgba?\((\d+),\s*(\d+),\s*(\d+)/);
  let channels;
  if (hex) {
    const digits = hex[1].length === 3 ? hex[1].replace(/(.)/g, "$1$1") : hex[1];
    channels = [0, 2, 4].map((index) => parseInt(digits.substr(index, 2), 16));
  } else if (rgb) {
    channels = [rgb[1], rgb[2], rgb[3]].map(Number);
  } else {
    return null;
  }
  const luminance = [0.2126, 0.7152, 0.0722].reduce((sum, weight, index) => {
    const channel = channels[index] / 255;
    return sum + weight * (channel <= 0.04045 ? channel / 12.92 : Math.pow((channel + 0.055) / 1.055, 2.4));
  }, 0);
  return 1.05 / (luminance + 0.05) >= MIN_CONTRAST_RATIO ? "#FFFFFF" : "#000000";
};
const api = /* @__PURE__ */ Object.freeze(/* @__PURE__ */ Object.defineProperty({
  __proto__: null,
  announce,
  apiUrl,
  client,
  colorContrast,
  createStateStore,
  events,
  getConfig,
  i18n,
  isRegistered,
  log,
  modal,
  mountElement,
  oembed,
  override,
  pageTitle,
  register: register$1,
  registerFilterType,
  registerMenuEntry,
  registerPickerImage,
  registerPickerSource,
  registerSlotComponent,
  registerUploadHandler,
  removeMenuEntry,
  removeSlotComponent,
  status,
  url
}, Symbol.toStringTag, { value: "Module" }));
window.humhub.module("vue", (module, require2) => {
  const { log: log2, ...exports } = api;
  module.export(exports);
  module.log = require2("log").module(module);
});
autoloadNames().forEach(defineElement);
watchNavigations();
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
const fieldMixin = {
  inject: {
    humhubForm: { from: FORM_CONTEXT_KEY, default: null }
  },
  props: {
    attribute: { type: String, required: true },
    label: { type: String, default: null },
    hint: { type: String, default: null },
    placeholder: { type: String, default: null },
    // Visual marker only (a "required" wrapper class + aria-required on the
    // input) — see each field's own docblock. Validation stays server-side (Yii
    // model rules are the single source of truth); this prop never blocks
    // submission client-side.
    required: { type: Boolean, default: false },
    disabled: { type: Boolean, default: false }
  },
  computed: {
    formModelName() {
      return this.humhubForm ? this.humhubForm.modelName.value : "";
    },
    formErrors() {
      return this.humhubForm ? this.humhubForm.errors.value : {};
    },
    formBusy() {
      return this.humhubForm ? this.humhubForm.busy.value : false;
    },
    fieldName() {
      return this.formModelName ? `${this.formModelName}[${this.attribute}]` : this.attribute;
    },
    fieldId() {
      return toInputId(this.fieldName);
    },
    hintId() {
      return this.hint ? `${this.fieldId}-hint` : null;
    },
    errorId() {
      return this.hasError ? `${this.fieldId}-error` : null;
    },
    describedBy() {
      return [this.hintId, this.errorId].filter(Boolean).join(" ") || null;
    },
    errorMessages() {
      const messages = this.formErrors[this.attribute];
      return Array.isArray(messages) ? messages : [];
    },
    hasError() {
      return this.errorMessages.length > 0;
    },
    isDisabled() {
      return this.disabled || this.formBusy;
    }
  },
  methods: {
    refuseWhileDisabled() {
      if (!this.isDisabled) {
        return false;
      }
      const input = this.$refs.input;
      if (input?.type === "checkbox") {
        input.checked = !!this.modelValue;
      } else if (input) {
        input.value = this.modelValue ?? "";
      }
      return true;
    },
    clearOwnError() {
      if (this.hasError && this.humhubForm) {
        this.humhubForm.clearError(this.attribute);
      }
    }
  },
  mounted() {
    if (this.humhubForm) {
      this.humhubForm.registerField(this.attribute, this);
    }
  },
  beforeUnmount() {
    if (this.humhubForm) {
      this.humhubForm.unregisterField(this.attribute, this);
    }
  }
};
const _export_sfc = (sfc, props) => {
  const target2 = sfc.__vccOpts || sfc;
  for (const [key, val] of props) {
    target2[key] = val;
  }
  return target2;
};
const _sfc_main$H = {
  mixins: [fieldMixin],
  props: {
    modelValue: { type: Boolean, default: false }
  },
  emits: ["update:modelValue"],
  computed: {
    internalValue: {
      get() {
        return this.modelValue;
      },
      set(value) {
        if (this.refuseWhileDisabled()) {
          return;
        }
        this.$emit("update:modelValue", value);
        this.clearOwnError();
      }
    }
  },
  methods: {
    // A disabled checkbox keeps its state: the cancelled click neither toggles it nor fires `change`
    onClick(event) {
      if (this.isDisabled) {
        event.preventDefault();
      }
    },
    focus() {
      if (this.$refs.input) {
        this.$refs.input.focus();
      }
    }
  }
};
const _hoisted_1$D = { class: "form-check" };
const _hoisted_2$z = ["id", "name", "aria-disabled", "aria-required", "aria-invalid", "aria-describedby"];
const _hoisted_3$u = ["for"];
const _hoisted_4$q = ["id"];
const _hoisted_5$m = ["id"];
function _sfc_render$H(_ctx, _cache, $props, $setup, $data, $options) {
  return openBlock(), createElementBlock(
    "div",
    {
      class: normalizeClass(["mb-3", [`field-${_ctx.fieldId}`, { required: _ctx.required }]])
    },
    [
      createElementVNode("div", _hoisted_1$D, [
        withDirectives(createElementVNode("input", {
          ref: "input",
          id: _ctx.fieldId,
          name: _ctx.fieldName,
          type: "checkbox",
          class: normalizeClass(["form-check-input", { "is-invalid": _ctx.hasError }]),
          value: "1",
          "aria-disabled": _ctx.isDisabled ? "true" : null,
          "aria-required": _ctx.required ? "true" : null,
          "aria-invalid": _ctx.hasError ? "true" : null,
          "aria-describedby": _ctx.describedBy,
          "onUpdate:modelValue": _cache[0] || (_cache[0] = ($event) => $options.internalValue = $event),
          onClick: _cache[1] || (_cache[1] = (...args) => $options.onClick && $options.onClick(...args))
        }, null, 10, _hoisted_2$z), [
          [vModelCheckbox, $options.internalValue]
        ]),
        _ctx.label ? (openBlock(), createElementBlock("label", {
          key: 0,
          for: _ctx.fieldId,
          class: "form-check-label"
        }, toDisplayString(_ctx.label), 9, _hoisted_3$u)) : createCommentVNode("v-if", true),
        _ctx.hasError ? (openBlock(), createElementBlock("div", {
          key: 1,
          id: _ctx.errorId,
          class: "invalid-feedback"
        }, [
          (openBlock(true), createElementBlock(
            Fragment,
            null,
            renderList(_ctx.errorMessages, (message, index) => {
              return openBlock(), createElementBlock(
                "div",
                { key: index },
                toDisplayString(message),
                1
                /* TEXT */
              );
            }),
            128
            /* KEYED_FRAGMENT */
          ))
        ], 8, _hoisted_4$q)) : createCommentVNode("v-if", true),
        _ctx.hint ? (openBlock(), createElementBlock("div", {
          key: 2,
          id: _ctx.hintId,
          class: "form-text text-muted"
        }, toDisplayString(_ctx.hint), 9, _hoisted_5$m)) : createCommentVNode("v-if", true)
      ])
    ],
    2
    /* CLASS */
  );
}
const __hhComponent$H = /* @__PURE__ */ _export_sfc(_sfc_main$H, [["render", _sfc_render$H]]);
__hhComponent$H.__hhMeta = { "i18n": [], "uses": [] };
const HEX = /^#([0-9a-f]{3}|[0-9a-f]{6})$/i;
const normalizeHex = (value) => {
  const text = String(value ?? "").trim();
  if (!HEX.test(text)) {
    return null;
  }
  const hex = text.slice(1).toLowerCase();
  return `#${hex.length === 3 ? hex.split("").map((char) => char + char).join("") : hex}`;
};
const _sfc_main$G = {
  name: "ColorInput",
  props: {
    // Native mode: the id of the text input to mount over
    inputId: { type: String, default: null },
    modelValue: { type: String, default: "" },
    name: { type: String, default: null },
    id: { type: String, default: null },
    label: { type: String, default: null },
    placeholder: { type: String, default: "#rrggbb" },
    disabled: { type: Boolean, default: false },
    invalid: { type: Boolean, default: false },
    describedBy: { type: String, default: null }
  },
  emits: ["update:modelValue", "change"],
  data() {
    return {
      text: "",
      swatch: "#000000",
      nativeDisabled: false,
      nativeInvalid: false,
      nativeDescribedBy: null,
      nativeLabel: null,
      writing: false
    };
  },
  computed: {
    isNative() {
      return !!this.inputId;
    },
    isDisabled() {
      return this.disabled || this.nativeDisabled;
    },
    isInvalid() {
      return this.invalid || this.nativeInvalid;
    },
    isDescribedBy() {
      return this.describedBy || this.nativeDescribedBy || null;
    },
    textId() {
      return this.isNative ? `${this.inputId}-hex` : this.id;
    },
    textName() {
      return this.isNative ? null : this.name;
    },
    textLabel() {
      return this.isNative ? this.nativeLabel : this.label;
    },
    swatchLabel() {
      return this.textLabel;
    }
  },
  watch: {
    modelValue(value) {
      if (!this.isNative) {
        this.setText(value);
      }
    }
  },
  created() {
    if (this.isNative) {
      this.initNative();
    } else {
      this.setText(normalizeHex(this.modelValue) ?? this.modelValue);
    }
  },
  mounted() {
    this.mountNative();
  },
  beforeUnmount() {
    this.unmountNative();
  },
  methods: {
    setText(value) {
      this.text = String(value ?? "");
      const hex = normalizeHex(this.text);
      if (hex) {
        this.swatch = hex;
      }
    },
    // A click into the text field opens the picker too, a click within the focused field only moves the caret;
    // focusing it with the keyboard opens nothing. `showPicker()` needs the click's activation
    onTextMousedown(event) {
      this.textWasFocused = document.activeElement === event.target;
    },
    onTextClick() {
      if (!this.textWasFocused) {
        this.openPicker();
      }
    },
    openPicker() {
      const swatch = this.$refs.swatch;
      if (!swatch || this.isDisabled || typeof swatch.showPicker !== "function") {
        return;
      }
      try {
        swatch.showPicker();
      } catch (e) {
      }
    },
    onType(event) {
      this.setText(event.target.value);
      this.write(false);
    },
    onPick(event) {
      this.setText(event.target.value);
      this.write(false);
    },
    onCommit() {
      const hex = normalizeHex(this.text);
      if (hex) {
        this.text = hex;
      }
      this.write(true);
    },
    // The value goes to the native input, or to the model; while disabled nothing is written
    write(committed) {
      if (this.isDisabled) {
        return;
      }
      if (this.isNative) {
        if (!this.native) {
          return;
        }
        this.writing = true;
        this.native.value = this.text;
        this.native.dispatchEvent(new Event("input", { bubbles: true }));
        if (committed) {
          this.native.dispatchEvent(new Event("change", { bubbles: true }));
        }
        this.writing = false;
        return;
      }
      this.$emit("update:modelValue", this.text);
      if (committed) {
        this.$emit("change", this.text);
      }
    },
    initNative() {
      const native = document.getElementById(this.inputId);
      if (!native) {
        log.error(`ColorInput: no <input id="${this.inputId}">`);
        return;
      }
      this.native = native;
      this.setText(normalizeHex(native.value) ?? native.value);
      this.readNative();
      const label = native.id ? document.querySelector(`label[for="${native.id}"]`) : null;
      if (label) {
        this.labelEl = label;
        this.nativeLabel = label.textContent.trim();
      }
    },
    mountNative() {
      const native = this.native;
      if (!native) {
        return;
      }
      this.nativeAttributes = Object.fromEntries(["tabindex", "aria-hidden"].map((name) => [name, native.getAttribute(name)]));
      native.classList.add("visually-hidden");
      native.setAttribute("tabindex", "-1");
      native.setAttribute("aria-hidden", "true");
      this.onNativeInput = () => {
        if (!this.writing) {
          this.setText(native.value);
        }
      };
      if (window.jQuery) {
        window.jQuery(native).on("input.colorInput change.colorInput", this.onNativeInput);
      } else {
        native.addEventListener("input", this.onNativeInput);
        native.addEventListener("change", this.onNativeInput);
      }
      this.onNativeReset = () => {
        this.resetTimer = setTimeout(() => this.setText(native.value), 0);
      };
      this.nativeForm = native.form;
      this.nativeForm?.addEventListener("reset", this.onNativeReset);
      this.observer = new MutationObserver(() => this.readNative());
      this.observer.observe(native, { attributes: true, attributeFilter: ["disabled", "class", "aria-describedby"] });
      if (this.labelEl) {
        this.onLabelClick = (event) => {
          event.preventDefault();
          this.focus();
        };
        this.labelEl.addEventListener("click", this.onLabelClick);
      }
    },
    readNative() {
      const native = this.native;
      this.nativeDisabled = native.disabled;
      this.nativeInvalid = native.classList.contains("is-invalid");
      this.nativeDescribedBy = native.getAttribute("aria-describedby");
    },
    unmountNative() {
      const native = this.native;
      if (!native) {
        return;
      }
      clearTimeout(this.resetTimer);
      this.observer?.disconnect();
      if (window.jQuery) {
        window.jQuery(native).off(".colorInput");
      } else {
        native.removeEventListener("input", this.onNativeInput);
        native.removeEventListener("change", this.onNativeInput);
      }
      this.nativeForm?.removeEventListener("reset", this.onNativeReset);
      this.labelEl?.removeEventListener("click", this.onLabelClick);
      native.classList.remove("visually-hidden");
      Object.entries(this.nativeAttributes).forEach(([name, value]) => {
        if (value === null) {
          native.removeAttribute(name);
        } else {
          native.setAttribute(name, value);
        }
      });
      this.native = null;
    },
    focus() {
      this.$refs.input?.focus();
    }
  }
};
const _hoisted_1$C = {
  ref: "root",
  class: "input-group color-input"
};
const _hoisted_2$y = ["value", "disabled", "aria-label", "title"];
const _hoisted_3$t = ["id", "name", "value", "placeholder", "readonly", "aria-disabled", "aria-label", "aria-invalid", "aria-describedby"];
function _sfc_render$G(_ctx, _cache, $props, $setup, $data, $options) {
  return openBlock(), createElementBlock(
    "div",
    _hoisted_1$C,
    [
      createElementVNode("input", {
        ref: "swatch",
        type: "color",
        class: "form-control form-control-color",
        value: $data.swatch,
        disabled: $options.isDisabled,
        "aria-label": $options.swatchLabel,
        title: $options.swatchLabel,
        onInput: _cache[0] || (_cache[0] = (...args) => $options.onPick && $options.onPick(...args)),
        onChange: _cache[1] || (_cache[1] = (...args) => $options.onCommit && $options.onCommit(...args))
      }, null, 40, _hoisted_2$y),
      createElementVNode("input", {
        ref: "input",
        id: $options.textId,
        name: $options.textName,
        type: "text",
        class: normalizeClass(["form-control color-input-hex", { "is-invalid": $options.isInvalid }]),
        value: $data.text,
        placeholder: $props.placeholder,
        readonly: $options.isDisabled,
        "aria-disabled": $options.isDisabled ? "true" : null,
        "aria-label": $options.textLabel,
        "aria-invalid": $options.isInvalid ? "true" : null,
        "aria-describedby": $options.isDescribedBy,
        maxlength: "7",
        spellcheck: "false",
        autocomplete: "off",
        onMousedown: _cache[2] || (_cache[2] = (...args) => $options.onTextMousedown && $options.onTextMousedown(...args)),
        onClick: _cache[3] || (_cache[3] = (...args) => $options.onTextClick && $options.onTextClick(...args)),
        onInput: _cache[4] || (_cache[4] = (...args) => $options.onType && $options.onType(...args)),
        onChange: _cache[5] || (_cache[5] = (...args) => $options.onCommit && $options.onCommit(...args))
      }, null, 42, _hoisted_3$t)
    ],
    512
    /* NEED_PATCH */
  );
}
const __hhComponent$G = /* @__PURE__ */ _export_sfc(_sfc_main$G, [["render", _sfc_render$G]]);
__hhComponent$G.__hhMeta = { "i18n": [], "uses": [] };
const _sfc_main$F = {
  name: "ColorField",
  components: { ColorInput: __hhComponent$G },
  mixins: [fieldMixin],
  props: {
    modelValue: { type: String, default: "" }
  },
  emits: ["update:modelValue", "change"],
  methods: {
    onUpdate(value) {
      this.clearOwnError();
      this.$emit("update:modelValue", value);
    },
    focus() {
      this.$refs.color?.focus();
    }
  }
};
const _hoisted_1$B = ["for"];
const _hoisted_2$x = ["id"];
const _hoisted_3$s = ["id"];
function _sfc_render$F(_ctx, _cache, $props, $setup, $data, $options) {
  const _component_ColorInput = resolveComponent("ColorInput");
  return openBlock(), createElementBlock(
    "div",
    {
      class: normalizeClass(["mb-3", [`field-${_ctx.fieldId}`, { required: _ctx.required }]])
    },
    [
      _ctx.label ? (openBlock(), createElementBlock("label", {
        key: 0,
        for: _ctx.fieldId,
        class: "form-label"
      }, toDisplayString(_ctx.label), 9, _hoisted_1$B)) : createCommentVNode("v-if", true),
      createVNode(_component_ColorInput, {
        ref: "color",
        id: _ctx.fieldId,
        name: _ctx.fieldName,
        label: _ctx.label,
        placeholder: _ctx.placeholder || "#rrggbb",
        disabled: _ctx.isDisabled,
        invalid: _ctx.hasError,
        "described-by": _ctx.describedBy,
        "model-value": $props.modelValue,
        "onUpdate:modelValue": $options.onUpdate,
        onChange: _cache[0] || (_cache[0] = ($event) => _ctx.$emit("change", $event))
      }, null, 8, ["id", "name", "label", "placeholder", "disabled", "invalid", "described-by", "model-value", "onUpdate:modelValue"]),
      _ctx.hint ? (openBlock(), createElementBlock("div", {
        key: 1,
        id: _ctx.hintId,
        class: "form-text text-muted"
      }, toDisplayString(_ctx.hint), 9, _hoisted_2$x)) : createCommentVNode("v-if", true),
      _ctx.hasError ? (openBlock(), createElementBlock("div", {
        key: 2,
        id: _ctx.errorId,
        class: "invalid-feedback d-block"
      }, [
        (openBlock(true), createElementBlock(
          Fragment,
          null,
          renderList(_ctx.errorMessages, (message, index) => {
            return openBlock(), createElementBlock(
              "div",
              { key: index },
              toDisplayString(message),
              1
              /* TEXT */
            );
          }),
          128
          /* KEYED_FRAGMENT */
        ))
      ], 8, _hoisted_3$s)) : createCommentVNode("v-if", true)
    ],
    2
    /* CLASS */
  );
}
const __hhComponent$F = /* @__PURE__ */ _export_sfc(_sfc_main$F, [["render", _sfc_render$F]]);
__hhComponent$F.__hhMeta = { "i18n": [], "uses": ["color-input"] };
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
function resolveMenuEntries(menuId, entries2 = [], context = {}) {
  if (!menuId) {
    return [];
  }
  const registry = getMenuEntries(menuId);
  const registryById = new Map(registry.entries.map((entry) => [entry.id, entry]));
  const usedRegistryIds = /* @__PURE__ */ new Set();
  const merged = entries2.map((entry) => {
    const override2 = registryById.get(entry.id);
    if (override2) {
      usedRegistryIds.add(entry.id);
      return override2;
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
const _sfc_main$E = {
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
      const toggle2 = this.$refs.toggle;
      const current2 = Dropdown.getInstance(toggle2);
      if (current2 && current2 === this.ownDropdown) {
        return current2;
      }
      if (current2) {
        current2.dispose();
      }
      this.ownDropdown = new Dropdown(toggle2, {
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
const _hoisted_1$A = { class: "nav-item dropdown" };
const _hoisted_2$w = ["aria-label", "title"];
const _hoisted_3$r = { key: 0 };
const _hoisted_4$p = { class: "dropdown-item disabled d-flex align-items-center gap-2" };
const _hoisted_5$l = { role: "status" };
const _hoisted_6$j = ["innerHTML"];
const _hoisted_7$g = { key: 1 };
const _hoisted_8$e = {
  key: 1,
  class: "dropdown-divider"
};
const _hoisted_9$b = ["href", "onClick"];
const _hoisted_10$9 = ["href", "onClick"];
function _sfc_render$E(_ctx, _cache, $props, $setup, $data, $options) {
  const _directive_additions = resolveDirective("additions");
  return openBlock(), createElementBlock(
    "ul",
    {
      class: normalizeClass($props.rootClass)
    },
    [
      createElementVNode("li", _hoisted_1$A, [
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
        ], 10, _hoisted_2$w),
        createElementVNode(
          "ul",
          {
            ref: "menu",
            class: normalizeClass(["dropdown-menu", { "dropdown-menu-end": $props.alignEnd }])
          },
          [
            renderSlot(_ctx.$slots, "default"),
            $props.loading ? (openBlock(), createElementBlock("li", _hoisted_3$r, [
              createElementVNode("span", _hoisted_4$p, [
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
                  _hoisted_5$l,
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
                    }, null, 8, _hoisted_6$j)), [
                      [_directive_additions]
                    ]) : (openBlock(), createElementBlock("li", _hoisted_7$g, [
                      entry.component ? (openBlock(), createBlock(resolveDynamicComponent(entry.component), {
                        key: 0,
                        context: $props.context
                      }, null, 8, ["context"])) : entry.divider ? (openBlock(), createElementBlock("hr", _hoisted_8$e)) : entry.icon ? (openBlock(), createElementBlock("a", mergeProps({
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
                      ], 16, _hoisted_9$b)) : (openBlock(), createElementBlock("a", mergeProps({
                        key: 3,
                        ref_for: true
                      }, entry.htmlOptions, {
                        href: entry.url || "#",
                        class: "dropdown-item",
                        onClick: ($event) => $options.onEntryClick(entry, $event)
                      }), toDisplayString($options.resolveLabel(entry)), 17, _hoisted_10$9))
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
const __hhComponent$E = /* @__PURE__ */ _export_sfc(_sfc_main$E, [["render", _sfc_render$E]]);
__hhComponent$E.__hhMeta = { "i18n": ["base"], "uses": [] };
let uid$9 = 0;
const _sfc_main$D = {
  name: "HeaderActions",
  components: { DropdownMenu: __hhComponent$E },
  props: {
    actions: { type: Array, default: () => [] },
    menu: { type: Array, default: () => [] },
    rootClass: { type: String, required: true },
    toolVariant: { type: String, default: "secondary" }
  },
  data() {
    return {
      menuId: `header-menu-${++uid$9}`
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
const _hoisted_1$z = ["href", "aria-label", "title", "data-action-id", "onClick"];
const _hoisted_2$v = ["href", "aria-label", "title", "data-action-id"];
function _sfc_render$D(_ctx, _cache, $props, $setup, $data, $options) {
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
          ], 16, _hoisted_1$z);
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
      ], 16, _hoisted_2$v)) : createCommentVNode("v-if", true),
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
const __hhComponent$D = /* @__PURE__ */ _export_sfc(_sfc_main$D, [["render", _sfc_render$D]]);
__hhComponent$D.__hhMeta = { "i18n": ["base"], "uses": ["dropdown-menu"] };
let uid$8 = 0;
const _sfc_main$C = {
  name: "ContentCard",
  components: { HeaderActions: __hhComponent$D },
  props: {
    title: { type: String, default: "" },
    titleTag: { type: String, default: "h2" },
    description: { type: String, default: "" },
    actions: { type: Array, default: () => [] },
    menu: { type: Array, default: () => [] }
  },
  data() {
    return {
      titleId: `card-title-${++uid$8}`
    };
  },
  methods: {
    // A method, not a computed: `$slots` is not reactive, so a computed would keep the answer
    // of the first render and miss a header slot the parent passes later.
    hasHeader() {
      return !!(this.title || this.actions.length || this.menu.length || this.$slots.header || this.$slots.actions);
    }
  }
};
const _hoisted_1$y = {
  key: 0,
  class: "card-header"
};
const _hoisted_2$u = {
  key: 0,
  class: "card-heading"
};
const _hoisted_3$q = {
  key: 0,
  class: "card-subtitle"
};
const _hoisted_4$o = { class: "card-body" };
const _hoisted_5$k = {
  key: 1,
  class: "card-footer"
};
function _sfc_render$C(_ctx, _cache, $props, $setup, $data, $options) {
  const _component_HeaderActions = resolveComponent("HeaderActions");
  return openBlock(), createBlock(resolveDynamicComponent($props.title ? "section" : "div"), {
    class: "card content-card",
    "aria-labelledby": $props.title ? $data.titleId : null
  }, {
    default: withCtx(() => [
      $options.hasHeader() ? (openBlock(), createElementBlock("div", _hoisted_1$y, [
        $props.title ? (openBlock(), createElementBlock("div", _hoisted_2$u, [
          (openBlock(), createBlock(resolveDynamicComponent($props.titleTag), {
            id: $data.titleId,
            class: "card-title"
          }, {
            default: withCtx(() => [
              createTextVNode(
                toDisplayString($props.title),
                1
                /* TEXT */
              )
            ]),
            _: 1
            /* STABLE */
          }, 8, ["id"])),
          $props.description ? (openBlock(), createElementBlock(
            "p",
            _hoisted_3$q,
            toDisplayString($props.description),
            1
            /* TEXT */
          )) : createCommentVNode("v-if", true)
        ])) : createCommentVNode("v-if", true),
        renderSlot(_ctx.$slots, "header"),
        $props.actions.length || $props.menu.length || _ctx.$slots.actions ? (openBlock(), createBlock(_component_HeaderActions, {
          key: 1,
          actions: $props.actions,
          menu: $props.menu,
          "root-class": "card-header-actions",
          "tool-variant": "ghost"
        }, {
          default: withCtx(() => [
            renderSlot(_ctx.$slots, "actions")
          ]),
          _: 3
          /* FORWARDED */
        }, 8, ["actions", "menu"])) : createCommentVNode("v-if", true)
      ])) : createCommentVNode("v-if", true),
      createElementVNode("div", _hoisted_4$o, [
        renderSlot(_ctx.$slots, "default")
      ]),
      _ctx.$slots.footer ? (openBlock(), createElementBlock("div", _hoisted_5$k, [
        renderSlot(_ctx.$slots, "footer")
      ])) : createCommentVNode("v-if", true)
    ]),
    _: 3
    /* FORWARDED */
  }, 8, ["aria-labelledby"]);
}
const __hhComponent$C = /* @__PURE__ */ _export_sfc(_sfc_main$C, [["render", _sfc_render$C]]);
__hhComponent$C.__hhMeta = { "i18n": ["base"], "uses": ["dropdown-menu", "header-actions"] };
const SINGLE_VALUE_TYPES = ["text", "select", "checkbox", "daterange"];
const DATE_RANGE_PATTERN = /^(\d{4}-\d{2}-\d{2})?\.\.(\d{4}-\d{2}-\d{2})?$/;
const parseDateRange = (value) => {
  const match = DATE_RANGE_PATTERN.exec(String(value ?? ""));
  return match ? { from: match[1] || "", to: match[2] || "" } : { from: "", to: "" };
};
const serializeDateRange = ({ from, to }) => from || to ? `${from || ""}..${to || ""}` : "";
const isMultiple = (filter) => filter.multiple === true && !SINGLE_VALUE_TYPES.includes(filter.type);
const toArray = (value) => Array.isArray(value) ? value.map(String) : String(value).split(",").filter((part) => part !== "");
const defaultValue = (filter) => {
  if (filter.default !== void 0 && filter.default !== null) {
    if (filter.type === "checkbox") {
      return filter.default === true || filter.default === 1 || filter.default === "1";
    }
    return isMultiple(filter) ? toArray(filter.default) : String(filter.default);
  }
  if (filter.type === "checkbox") {
    return false;
  }
  return isMultiple(filter) ? [] : "";
};
const defaultValues = (filters) => Object.fromEntries(filters.map((filter) => [filter.key, defaultValue(filter)]));
const parseValue = (filter, raw) => {
  if (filter.type === "checkbox") {
    return raw === "1" || raw === "true";
  }
  return isMultiple(filter) ? toArray(raw) : String(raw);
};
const serializeValue = (filter, value) => {
  if (filter.type === "checkbox") {
    return value ? "1" : "0";
  }
  return Array.isArray(value) ? value.join(",") : String(value ?? "");
};
const isDefault = (filter, value) => serializeValue(filter, value) === serializeValue(filter, defaultValue(filter));
const sanitizeValue = (filter, value) => {
  if (filter.type === "daterange") {
    return serializeDateRange(parseDateRange(value));
  }
  if (!["select", "picker", "tags"].includes(filter.type) || filter.optionsUrl || !Array.isArray(filter.options)) {
    return value;
  }
  const known = new Set(filter.options.map((option) => String(option.value)));
  if (isMultiple(filter)) {
    return toArray(value ?? []).filter((entry) => known.has(entry));
  }
  const serialized = String(value ?? "");
  return serialized === "" || known.has(serialized) ? value : defaultValue(filter);
};
const sanitizeValues = (filters, values) => {
  const sanitized = { ...values };
  for (const filter of filters) {
    if (filter.key in sanitized) {
      sanitized[filter.key] = sanitizeValue(filter, sanitized[filter.key]);
    }
  }
  return sanitized;
};
const readValues = (filters, search, base = defaultValues(filters)) => {
  const params = new URLSearchParams(search);
  const values = { ...base };
  for (const filter of filters) {
    if (params.has(filter.key)) {
      const raw = isMultiple(filter) ? params.getAll(filter.key).join(",") : params.get(filter.key);
      values[filter.key] = sanitizeValue(filter, parseValue(filter, raw));
    }
  }
  return values;
};
const writeQuery = (filters, values, search) => {
  const params = new URLSearchParams(search);
  for (const filter of filters) {
    const value = values[filter.key];
    if (isDefault(filter, value)) {
      params.delete(filter.key);
    } else {
      params.set(filter.key, serializeValue(filter, value));
    }
  }
  const query = params.toString();
  return query === "" ? "" : `?${query}`;
};
const serializeFixed = (value) => {
  if (typeof value === "boolean") {
    return value ? "1" : "0";
  }
  return Array.isArray(value) ? value.join(",") : String(value ?? "");
};
const fixedSignature = (fixed) => JSON.stringify(Object.keys(fixed || {}).sort().map((key) => [key, serializeFixed(fixed[key])]));
const requestParams = (filters, values, fixed = {}) => {
  const params = {};
  for (const filter of filters) {
    const serialized = serializeValue(filter, values[filter.key]);
    if (filter.type === "checkbox" || serialized !== "") {
      params[filter.key] = serialized;
    }
  }
  for (const [key, value] of Object.entries(fixed || {})) {
    params[key] = serializeFixed(value);
  }
  return params;
};
const _sfc_main$B = {
  name: "FilterDateRange",
  props: {
    filter: { type: Object, required: true },
    modelValue: { type: String, default: "" },
    inputId: { type: String, required: true }
  },
  emits: ["update:modelValue"],
  computed: {
    range() {
      return parseDateRange(this.modelValue);
    },
    labels() {
      return {
        from: i18n.t("base", "From"),
        to: i18n.t("base", "To")
      };
    }
  },
  methods: {
    title(part) {
      return this.filter.label ? `${this.filter.label}: ${part}` : part;
    },
    change(event, end) {
      if (!event.target.validity.valid) {
        return;
      }
      const { from, to } = { ...this.range, [end]: event.target.value };
      const swap = from && to && from > to;
      this.$emit("update:modelValue", serializeDateRange(swap ? { from: to, to: from } : { from, to }));
    }
  }
};
const _hoisted_1$x = ["aria-label"];
const _hoisted_2$t = {
  key: 0,
  class: "filter-date-range-label",
  "aria-hidden": "true"
};
const _hoisted_3$p = { class: "filter-date-range-fields" };
const _hoisted_4$n = ["for"];
const _hoisted_5$j = ["id", "value", "title"];
const _hoisted_6$i = ["for"];
const _hoisted_7$f = ["id", "value", "title"];
function _sfc_render$B(_ctx, _cache, $props, $setup, $data, $options) {
  return openBlock(), createElementBlock("div", {
    class: "filter-date-range",
    role: "group",
    "aria-label": $props.filter.label || null
  }, [
    $props.filter.label ? (openBlock(), createElementBlock(
      "span",
      _hoisted_2$t,
      toDisplayString($props.filter.label),
      1
      /* TEXT */
    )) : createCommentVNode("v-if", true),
    createElementVNode("span", _hoisted_3$p, [
      createElementVNode("label", {
        class: "visually-hidden",
        for: $props.inputId
      }, toDisplayString($options.labels.from), 9, _hoisted_4$n),
      createElementVNode("input", {
        id: $props.inputId,
        type: "date",
        class: "form-control filter-date-range-input",
        value: $options.range.from,
        min: "1000-01-01",
        max: "9999-12-31",
        title: $options.title($options.labels.from),
        onChange: _cache[0] || (_cache[0] = ($event) => $options.change($event, "from"))
      }, null, 40, _hoisted_5$j),
      _cache[2] || (_cache[2] = createElementVNode(
        "span",
        {
          class: "filter-date-range-separator",
          "aria-hidden": "true"
        },
        "–",
        -1
        /* CACHED */
      )),
      createElementVNode("label", {
        class: "visually-hidden",
        for: `${$props.inputId}-to`
      }, toDisplayString($options.labels.to), 9, _hoisted_6$i),
      createElementVNode("input", {
        id: `${$props.inputId}-to`,
        type: "date",
        class: "form-control filter-date-range-input",
        value: $options.range.to,
        min: "1000-01-01",
        max: "9999-12-31",
        title: $options.title($options.labels.to),
        onChange: _cache[1] || (_cache[1] = ($event) => $options.change($event, "to"))
      }, null, 40, _hoisted_7$f)
    ])
  ], 8, _hoisted_1$x);
}
const __hhComponent$B = /* @__PURE__ */ _export_sfc(_sfc_main$B, [["render", _sfc_render$B]]);
__hhComponent$B.__hhMeta = { "i18n": ["base"], "uses": [] };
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
const SEARCH_DEBOUNCE_MS$2 = 250;
let uid$7 = 0;
const toValues = (value) => {
  if (Array.isArray(value)) {
    return value.map(String).filter((entry) => entry !== "");
  }
  return value === null || value === void 0 || value === "" ? [] : [String(value)];
};
const normalize = (option) => ({
  value: String(option.value),
  label: String(option.label ?? option.value),
  count: option.count !== void 0 && option.count !== null ? Number(option.count) : null
});
const contains = (label, term) => term === "" || label.toLocaleLowerCase().includes(term.toLocaleLowerCase());
const _sfc_main$A = {
  name: "FilterPicker",
  mixins: [comboboxMixin],
  props: {
    modelValue: { type: [String, Array], default: "" },
    options: { type: Array, default: () => [] },
    optionsUrl: { type: String, default: null },
    multiple: { type: Boolean, default: false },
    allowCustom: { type: Boolean, default: false },
    placeholder: { type: String, default: "" },
    label: { type: String, default: "" },
    disabled: { type: Boolean, default: false },
    id: { type: String, default: null },
    reloadKey: { type: [Number, String], default: 0 }
  },
  emits: ["update:modelValue"],
  data() {
    const key = ++uid$7;
    return {
      // The typed text, and (single mode) whether the input shows it instead of the choice.
      query: "",
      editing: false,
      // The last applied answer of `optionsUrl` and the text it answered (`null`: none yet).
      remote: [],
      remoteTerm: null,
      loading: false,
      failed: false,
      // Labels of values once seen among the options, by value.
      labels: {},
      listboxId: `filter-picker-${key}-listbox`,
      fallbackId: `filter-picker-${key}`
    };
  },
  computed: {
    inputId() {
      return this.id || this.fallbackId;
    },
    values() {
      return this.multiple ? toValues(this.modelValue) : toValues(this.modelValue).slice(0, 1);
    },
    hasSelection() {
      return this.values.length > 0;
    },
    term() {
      return this.query.trim();
    },
    staticOptions() {
      return this.options.filter((option) => String(option.value) !== "").map(normalize);
    },
    suggestions() {
      const seen = new Set(this.multiple ? this.values : []);
      const remote = this.remoteTerm === this.term ? this.remote : this.remote.filter((option) => contains(option.label, this.term));
      return [...this.staticOptions.filter((option) => contains(option.label, this.term)), ...remote].filter((option) => {
        if (seen.has(option.value)) {
          return false;
        }
        seen.add(option.value);
        return true;
      });
    },
    // The typed text as a choice of its own (`allowCustom`), unless a suggestion carries it.
    customChoice() {
      if (!this.allowCustom || this.multiple || this.term === "" || this.suggestions.some((option) => option.value === this.term)) {
        return null;
      }
      return { value: this.term, label: this.term, count: null, custom: true };
    },
    comboboxOptions() {
      return this.choices;
    },
    choices() {
      return this.customChoice ? [this.customChoice, ...this.suggestions] : this.suggestions;
    },
    chips() {
      return this.multiple ? this.values.map((value) => ({ value, label: this.labelOf(value) })) : [];
    },
    inputText() {
      if (this.multiple || this.editing) {
        return this.query;
      }
      return this.hasSelection ? this.labelOf(this.values[0]) : "";
    },
    placeholderText() {
      return this.placeholder || this.label;
    },
    inputPlaceholder() {
      if (this.multiple) {
        return this.hasSelection ? "" : this.placeholderText;
      }
      return this.editing && this.hasSelection ? this.labelOf(this.values[0]) : this.placeholderText;
    },
    activeDescendant() {
      return this.open && this.activeIndex >= 0 && this.activeIndex < this.choices.length ? this.optionId(this.activeIndex) : null;
    },
    accessibleName() {
      return this.label || this.placeholder || null;
    },
    feedback() {
      if (this.suggestions.length) {
        return null;
      }
      if (this.loading) {
        return this.loadingLabel;
      }
      return this.term !== "" ? i18n.t("base", "No results found!") : i18n.t("base", "No options");
    },
    statusText() {
      return this.feedback || "";
    },
    clearLabel() {
      return i18n.t("base", "Clear selection");
    },
    loadingLabel() {
      return i18n.t("base", "Loading...");
    }
  },
  watch: {
    disabled(disabled) {
      if (disabled) {
        this.close();
      }
    },
    options: {
      immediate: true,
      handler(options) {
        this.remember(options.map(normalize));
      }
    },
    comboboxOptions() {
      this.$nextTick(() => this.placeDrawer());
    },
    choices(choices) {
      if (this.activeIndex >= choices.length) {
        this.activeIndex = choices.length - 1;
      }
    },
    reloadKey() {
      this.cache.clear();
      this.remote = [];
      this.remoteTerm = null;
      if (this.open) {
        this.load(this.term);
      }
    }
  },
  created() {
    this.cache = /* @__PURE__ */ new Map();
    this.requestSeq = 0;
    this.searchTimer = null;
  },
  beforeUnmount() {
    clearTimeout(this.searchTimer);
  },
  methods: {
    labelOf(value) {
      return this.labels[value] ?? value;
    },
    remember(options) {
      options.forEach((option) => {
        this.labels[option.value] = option.label;
      });
    },
    isChosen(value) {
      return this.values.includes(value);
    },
    customLabel(text) {
      return i18n.t("base", "Use “{text}”", { text });
    },
    removeLabel(label) {
      return i18n.t("base", "Remove {label}", { label });
    },
    requestUrl(term) {
      if (term === "") {
        return this.optionsUrl;
      }
      return `${this.optionsUrl}${this.optionsUrl.includes("?") ? "&" : "?"}q=${encodeURIComponent(term)}`;
    },
    // Loads the suggestions for a text; only the answer to the latest request is applied.
    load(term) {
      if (!this.optionsUrl) {
        return;
      }
      clearTimeout(this.searchTimer);
      const seq = ++this.requestSeq;
      if (this.cache.has(term)) {
        this.remote = this.cache.get(term);
        this.remoteTerm = term;
        this.loading = false;
        this.failed = false;
        return;
      }
      this.loading = true;
      client.get(this.requestUrl(term)).then((response) => {
        if (seq !== this.requestSeq) {
          return;
        }
        const options = (response.results || []).map((result) => normalize({ value: result.id, label: result.name, count: result.count }));
        this.cache.set(term, options);
        this.remember(options);
        this.remote = options;
        this.remoteTerm = term;
        this.failed = false;
      }).catch((response) => {
        if (seq !== this.requestSeq) {
          return;
        }
        this.failed = true;
        log.error(response);
      }).finally(() => {
        if (seq === this.requestSeq) {
          this.loading = false;
        }
      });
    },
    // The first page is fetched once the input gets the focus, before anything is typed.
    onFocus() {
      if (!this.disabled && this.optionsUrl && this.remoteTerm === null && !this.loading) {
        this.load("");
      }
    },
    onFieldClick() {
      if (this.disabled) {
        return;
      }
      this.$refs.input?.focus();
      this.show(-1);
    },
    onInput(event) {
      this.query = event.target.value;
      this.editing = true;
      this.search();
      this.show(0, false);
      this.activeIndex = 0;
    },
    search() {
      if (!this.optionsUrl) {
        return;
      }
      clearTimeout(this.searchTimer);
      const term = this.term;
      if (term === "" || this.cache.has(term)) {
        this.load(term);
        return;
      }
      this.requestSeq++;
      this.loading = true;
      this.searchTimer = setTimeout(() => this.load(term), SEARCH_DEBOUNCE_MS$2);
    },
    show(activeIndex = -1, load2 = true) {
      if (this.disabled || this.open) {
        return;
      }
      this.open = true;
      this.activeIndex = activeIndex;
      this.bindOutside();
      if (load2 && this.optionsUrl && this.remoteTerm !== this.term && !this.loading) {
        this.load(this.term);
      }
    },
    close() {
      clearTimeout(this.searchTimer);
      if (this.loading && this.remoteTerm !== this.term) {
        this.requestSeq++;
        this.loading = false;
      }
      this.query = "";
      this.editing = false;
      if (!this.open) {
        return;
      }
      this.open = false;
      this.activeIndex = -1;
      this.unbindOutside();
    },
    choose(option) {
      this.remember([option]);
      if (this.multiple) {
        this.query = "";
        this.search();
        this.$refs.input?.focus();
        if (!this.values.includes(option.value)) {
          this.emitValue([...this.values, option.value]);
        }
        return;
      }
      this.close();
      if (option.value !== this.values[0]) {
        this.emitValue(option.value);
      }
    },
    // Every change of the value goes through here; while disabled there is none
    emitValue(value) {
      if (!this.disabled) {
        this.$emit("update:modelValue", value);
      }
    },
    remove(value) {
      this.$refs.input?.focus();
      this.emitValue(this.values.filter((entry) => entry !== value));
    },
    clear() {
      this.query = "";
      this.editing = false;
      this.$refs.input?.focus();
      if (this.hasSelection) {
        this.emitValue(this.multiple ? [] : "");
      }
    },
    onKeydown(event) {
      const last = this.choices.length - 1;
      switch (event.key) {
        case "ArrowDown":
          event.preventDefault();
          if (!this.open) {
            this.show(0);
          } else {
            this.moveTo(Math.min(this.activeIndex + 1, last));
          }
          break;
        case "ArrowUp":
          event.preventDefault();
          if (!this.open) {
            this.show(last);
          } else {
            this.moveTo(Math.max(this.activeIndex - 1, 0));
          }
          break;
        case "PageDown":
        case "PageUp":
          if (this.open && this.choices.length) {
            event.preventDefault();
            this.movePage(event.key === "PageDown" ? 1 : -1);
          }
          break;
        case "Home":
        case "End":
          if (this.open && this.choices.length) {
            event.preventDefault();
            this.moveTo(event.key === "Home" ? 0 : last);
          }
          break;
        case "Enter":
          if (this.open || this.customChoice) {
            event.preventDefault();
            const active = this.open ? this.choices[this.activeIndex] : null;
            if (active || this.customChoice) {
              this.choose(active || this.customChoice);
            }
          }
          break;
        case "Escape":
          if (this.open || this.query !== "") {
            event.preventDefault();
            event.stopPropagation();
            if (this.open) {
              this.open = false;
              this.activeIndex = -1;
              this.unbindOutside();
            } else {
              this.close();
            }
          }
          break;
        case "Backspace":
          if (this.multiple && this.query === "" && this.hasSelection) {
            event.preventDefault();
            this.remove(this.values[this.values.length - 1]);
          }
          break;
        case "Tab":
          this.close();
          break;
      }
    }
  }
};
const _hoisted_1$w = { class: "picker-chip-label" };
const _hoisted_2$s = ["aria-label", "data-bs-title", "onClick"];
const _hoisted_3$o = ["id", "aria-expanded", "aria-controls", "aria-activedescendant", "aria-label", "aria-busy", "placeholder", "value", "readonly", "aria-disabled"];
const _hoisted_4$m = {
  key: 0,
  class: "spinner-border spinner-border-sm select-menu-spinner",
  "aria-hidden": "true"
};
const _hoisted_5$i = {
  key: 1,
  class: "ti ti-chevron-down select-menu-chevron",
  "aria-hidden": "true"
};
const _hoisted_6$h = ["disabled", "aria-hidden", "aria-label", "title"];
const _hoisted_7$e = ["id", "aria-label", "aria-multiselectable", "aria-busy"];
const _hoisted_8$d = ["id", "aria-selected", "onClick", "onMousemove"];
const _hoisted_9$a = { class: "picker-option-label" };
const _hoisted_10$8 = {
  key: 0,
  class: "picker-option-count"
};
const _hoisted_11$6 = {
  key: 0,
  class: "dropdown-item-text select-menu-feedback",
  role: "presentation"
};
const _hoisted_12$6 = {
  class: "visually-hidden",
  role: "status"
};
function _sfc_render$A(_ctx, _cache, $props, $setup, $data, $options) {
  return openBlock(), createElementBlock(
    "div",
    {
      ref: "root",
      class: normalizeClass(["select-menu picker", { "is-open": _ctx.open, "has-selection": $options.hasSelection, "is-disabled": $props.disabled, "is-loading": $data.loading, "is-multiple": $props.multiple, "is-drop-up": _ctx.dropUp }])
    },
    [
      createElementVNode(
        "div",
        {
          ref: "field",
          class: "form-control picker-field",
          onClick: _cache[3] || (_cache[3] = (...args) => $options.onFieldClick && $options.onFieldClick(...args))
        },
        [
          (openBlock(true), createElementBlock(
            Fragment,
            null,
            renderList($options.chips, (chip) => {
              return openBlock(), createElementBlock("span", {
                key: chip.value,
                class: "picker-chip"
              }, [
                createElementVNode(
                  "span",
                  _hoisted_1$w,
                  toDisplayString(chip.label),
                  1
                  /* TEXT */
                ),
                !$props.disabled ? (openBlock(), createElementBlock("button", {
                  key: 0,
                  type: "button",
                  class: "picker-chip-remove",
                  "aria-label": $options.removeLabel(chip.label),
                  "data-bs-toggle": "tooltip",
                  "data-bs-title": $options.removeLabel(chip.label),
                  onClick: withModifiers(($event) => $options.remove(chip.value), ["stop"])
                }, [..._cache[6] || (_cache[6] = [
                  createElementVNode(
                    "i",
                    {
                      class: "ti ti-circle-x",
                      "aria-hidden": "true"
                    },
                    null,
                    -1
                    /* CACHED */
                  )
                ])], 8, _hoisted_2$s)) : createCommentVNode("v-if", true)
              ]);
            }),
            128
            /* KEYED_FRAGMENT */
          )),
          createElementVNode("input", {
            id: $options.inputId,
            ref: "input",
            type: "text",
            class: "picker-input",
            role: "combobox",
            autocomplete: "off",
            spellcheck: "false",
            autocapitalize: "off",
            "aria-autocomplete": "list",
            "aria-expanded": _ctx.open ? "true" : "false",
            "aria-controls": $data.listboxId,
            "aria-activedescendant": $options.activeDescendant,
            "aria-label": $options.accessibleName,
            "aria-busy": $data.loading ? "true" : null,
            placeholder: $options.inputPlaceholder,
            value: $options.inputText,
            readonly: $props.disabled,
            "aria-disabled": $props.disabled ? "true" : null,
            onInput: _cache[0] || (_cache[0] = (...args) => $options.onInput && $options.onInput(...args)),
            onKeydown: _cache[1] || (_cache[1] = (...args) => $options.onKeydown && $options.onKeydown(...args)),
            onFocus: _cache[2] || (_cache[2] = (...args) => $options.onFocus && $options.onFocus(...args))
          }, null, 40, _hoisted_3$o)
        ],
        512
        /* NEED_PATCH */
      ),
      $data.loading ? (openBlock(), createElementBlock("span", _hoisted_4$m)) : (openBlock(), createElementBlock("i", _hoisted_5$i)),
      createElementVNode("button", {
        type: "button",
        class: "select-menu-clear",
        disabled: !$options.hasSelection || $props.disabled,
        "aria-hidden": $options.hasSelection ? null : "true",
        "aria-label": $options.clearLabel,
        title: $options.clearLabel,
        onClick: _cache[4] || (_cache[4] = withModifiers((...args) => $options.clear && $options.clear(...args), ["stop"]))
      }, [..._cache[7] || (_cache[7] = [
        createElementVNode(
          "i",
          {
            class: "ti ti-x",
            "aria-hidden": "true"
          },
          null,
          -1
          /* CACHED */
        )
      ])], 8, _hoisted_6$h),
      createElementVNode("ul", {
        id: $data.listboxId,
        ref: "listbox",
        class: normalizeClass(["dropdown-menu select-menu-drawer", { show: _ctx.open }]),
        "data-bs-popper": "static",
        role: "listbox",
        "aria-label": $options.accessibleName,
        "aria-multiselectable": $props.multiple ? "true" : null,
        "aria-busy": $data.loading ? "true" : null
      }, [
        (openBlock(true), createElementBlock(
          Fragment,
          null,
          renderList($options.choices, (option, index) => {
            return openBlock(), createElementBlock("li", {
              id: _ctx.optionId(index),
              key: option.custom ? `custom:${option.value}` : option.value,
              class: normalizeClass(["dropdown-item select-menu-option", { active: !option.custom && $options.isChosen(option.value), "is-focused": index === _ctx.activeIndex, "is-custom": option.custom }]),
              role: "option",
              "aria-selected": !option.custom && $options.isChosen(option.value) ? "true" : "false",
              onPointerdown: _cache[5] || (_cache[5] = withModifiers(() => {
              }, ["prevent"])),
              onClick: ($event) => $options.choose(option),
              onMousemove: ($event) => _ctx.activeIndex = index
            }, [
              createElementVNode(
                "span",
                _hoisted_9$a,
                toDisplayString(option.custom ? $options.customLabel(option.value) : option.label),
                1
                /* TEXT */
              ),
              option.count !== null ? (openBlock(), createElementBlock(
                "span",
                _hoisted_10$8,
                toDisplayString(option.count),
                1
                /* TEXT */
              )) : createCommentVNode("v-if", true)
            ], 42, _hoisted_8$d);
          }),
          128
          /* KEYED_FRAGMENT */
        )),
        $options.feedback ? (openBlock(), createElementBlock(
          "li",
          _hoisted_11$6,
          toDisplayString($options.feedback),
          1
          /* TEXT */
        )) : createCommentVNode("v-if", true)
      ], 10, _hoisted_7$e),
      createElementVNode(
        "span",
        _hoisted_12$6,
        toDisplayString(_ctx.open ? $options.statusText : ""),
        1
        /* TEXT */
      )
    ],
    2
    /* CLASS */
  );
}
const __hhComponent$A = /* @__PURE__ */ _export_sfc(_sfc_main$A, [["render", _sfc_render$A]]);
__hhComponent$A.__hhMeta = { "i18n": ["base"], "uses": [] };
let uid$6 = 0;
const _sfc_main$z = {
  name: "FilterSelect",
  props: {
    modelValue: { type: String, default: "" },
    options: { type: Array, default: () => [] },
    placeholder: { type: String, default: "" },
    label: { type: String, default: "" },
    disabled: { type: Boolean, default: false },
    loading: { type: Boolean, default: false },
    id: { type: String, default: null },
    clearable: { type: Boolean, default: true },
    dropUp: { type: Boolean, default: false }
  },
  emits: ["update:modelValue"],
  data() {
    const key = ++uid$6;
    return {
      open: false,
      activeIndex: -1,
      listboxId: `filter-select-${key}-listbox`,
      nameId: `filter-select-${key}-name`,
      valueId: `filter-select-${key}-value`,
      fallbackId: `filter-select-${key}`
    };
  },
  computed: {
    buttonId() {
      return this.id || this.fallbackId;
    },
    choices() {
      return this.options.filter((option) => String(option.value) !== "").map((option) => ({ value: String(option.value), label: String(option.label) }));
    },
    placeholderText() {
      if (this.placeholder) {
        return this.placeholder;
      }
      const empty = this.options.find((option) => String(option.value) === "");
      if (empty) {
        return String(empty.label);
      }
      return this.label;
    },
    selected() {
      return this.choices.find((option) => option.value === this.modelValue) || null;
    },
    hasSelection() {
      return this.modelValue !== "" && this.modelValue !== null && this.modelValue !== void 0;
    },
    displayLabel() {
      if (!this.hasSelection) {
        return this.placeholderText;
      }
      return this.selected ? this.selected.label : this.modelValue;
    },
    accessibleName() {
      return this.label || this.placeholderText || null;
    },
    // The toggle's name is the field's name and the text it shows, where that text does not contain the name as
    // words (a chosen option, the rows per page, "All"): what can be read on it is part of its name (WCAG 2.5.3)
    nameIds() {
      const words = (text) => ` ${String(text || "").toLowerCase().split(/[^\p{L}\p{N}]+/u).filter(Boolean).join(" ")} `;
      const shown = words(this.displayLabel);
      return this.accessibleName && shown.trim() && !shown.includes(words(this.accessibleName)) ? `${this.nameId} ${this.valueId}` : null;
    },
    isDisabled() {
      return this.disabled || this.loading;
    },
    clearLabel() {
      return i18n.t("base", "Clear selection");
    },
    loadingLabel() {
      return i18n.t("base", "Loading...");
    },
    emptyLabel() {
      return i18n.t("base", "No options");
    }
  },
  watch: {
    isDisabled(disabled) {
      if (disabled) {
        this.close(false);
      }
    }
  },
  beforeUnmount() {
    this.unbindOutside();
  },
  methods: {
    optionId(index) {
      return `${this.listboxId}-${index}`;
    },
    toggle() {
      if (this.open) {
        this.close(true);
      } else {
        this.show();
      }
    },
    show(activeIndex) {
      if (this.isDisabled || this.open) {
        return;
      }
      const current2 = this.choices.findIndex((option) => option.value === this.modelValue);
      this.activeIndex = activeIndex !== void 0 ? activeIndex : Math.max(current2, 0);
      if (!this.choices.length) {
        this.activeIndex = -1;
      }
      this.open = true;
      this.bindOutside();
      this.$nextTick(() => {
        this.$refs.listbox?.focus();
        this.scrollActiveIntoView();
      });
    },
    close(returnFocus) {
      if (!this.open) {
        return;
      }
      this.open = false;
      this.unbindOutside();
      if (returnFocus) {
        this.$refs.button?.focus();
      }
    },
    select(option) {
      if (this.isDisabled) {
        return;
      }
      this.close(true);
      if (option.value !== this.modelValue) {
        this.$emit("update:modelValue", option.value);
      }
    },
    clear() {
      if (this.isDisabled) {
        return;
      }
      this.close(false);
      this.$refs.button?.focus();
      if (this.hasSelection) {
        this.$emit("update:modelValue", "");
      }
    },
    onButtonKeydown(event) {
      if (["Enter", " ", "ArrowDown", "ArrowUp"].includes(event.key)) {
        event.preventDefault();
        const last = this.choices.length - 1;
        this.show(event.key === "ArrowUp" && !this.hasSelection ? last : void 0);
      }
    },
    onListKeydown(event) {
      const last = this.choices.length - 1;
      switch (event.key) {
        case "ArrowDown":
          event.preventDefault();
          this.moveTo(Math.min(this.activeIndex + 1, last));
          break;
        case "ArrowUp":
          event.preventDefault();
          this.moveTo(Math.max(this.activeIndex - 1, 0));
          break;
        case "PageDown":
        case "PageUp":
          event.preventDefault();
          this.moveTo(Math.min(Math.max(Math.max(this.activeIndex, 0) + (event.key === "PageDown" ? 1 : -1) * pageStep(this.$refs.listbox), 0), last));
          break;
        case "Home":
          event.preventDefault();
          this.moveTo(0);
          break;
        case "End":
          event.preventDefault();
          this.moveTo(last);
          break;
        case "Enter":
        case " ":
          event.preventDefault();
          if (this.choices[this.activeIndex]) {
            this.select(this.choices[this.activeIndex]);
          } else {
            this.close(true);
          }
          break;
        case "Escape":
          event.preventDefault();
          event.stopPropagation();
          this.close(true);
          break;
        case "Tab":
          this.close(false);
          break;
        default:
          if (event.key.length === 1 && /\S/.test(event.key)) {
            this.typeAhead(event.key.toLowerCase());
          }
      }
    },
    moveTo(index) {
      if (index < 0) {
        return;
      }
      this.activeIndex = index;
      this.$nextTick(() => this.scrollActiveIntoView());
    },
    typeAhead(char) {
      const count = this.choices.length;
      for (let step = 1; step <= count; step++) {
        const index = (this.activeIndex + step) % count;
        if (this.choices[index].label.toLowerCase().startsWith(char)) {
          this.moveTo(index);
          return;
        }
      }
    },
    scrollActiveIntoView() {
      const node = this.activeIndex >= 0 ? this.$refs.listbox?.children[this.activeIndex] : null;
      if (node && typeof node.scrollIntoView === "function") {
        node.scrollIntoView({ block: "nearest" });
      }
    },
    bindOutside() {
      if (this.outsideHandler) {
        return;
      }
      this.outsideHandler = (event) => {
        if (this.$refs.root && !this.$refs.root.contains(event.target)) {
          this.close(false);
        }
      };
      document.addEventListener("pointerdown", this.outsideHandler, true);
      document.addEventListener("focusin", this.outsideHandler, true);
    },
    unbindOutside() {
      if (!this.outsideHandler) {
        return;
      }
      document.removeEventListener("pointerdown", this.outsideHandler, true);
      document.removeEventListener("focusin", this.outsideHandler, true);
      this.outsideHandler = null;
    }
  }
};
const _hoisted_1$v = ["id", "aria-expanded", "aria-controls", "aria-label", "aria-labelledby", "aria-busy", "aria-disabled"];
const _hoisted_2$r = ["id"];
const _hoisted_3$n = ["id"];
const _hoisted_4$l = ["aria-label"];
const _hoisted_5$h = {
  key: 2,
  class: "ti ti-chevron-down select-menu-chevron",
  "aria-hidden": "true"
};
const _hoisted_6$g = ["disabled", "aria-hidden", "aria-label", "title"];
const _hoisted_7$d = ["id", "aria-label", "aria-activedescendant"];
const _hoisted_8$c = ["id", "aria-selected", "onClick", "onMousemove"];
const _hoisted_9$9 = {
  key: 0,
  class: "dropdown-item-text select-menu-feedback",
  role: "presentation"
};
function _sfc_render$z(_ctx, _cache, $props, $setup, $data, $options) {
  return openBlock(), createElementBlock(
    "div",
    {
      ref: "root",
      class: normalizeClass(["select-menu", { "is-open": $data.open, "has-selection": $options.hasSelection, "is-disabled": $options.isDisabled, "is-loading": $props.loading, "is-required": !$props.clearable, "is-drop-up": $props.dropUp }])
    },
    [
      createElementVNode("button", {
        id: $options.buttonId,
        ref: "button",
        type: "button",
        class: "form-control select-menu-button",
        "aria-haspopup": "listbox",
        "aria-expanded": $data.open ? "true" : "false",
        "aria-controls": $data.listboxId,
        "aria-label": $options.nameIds ? null : $options.accessibleName,
        "aria-labelledby": $options.nameIds,
        "aria-busy": $props.loading ? "true" : null,
        "aria-disabled": $options.isDisabled ? "true" : null,
        onClick: _cache[0] || (_cache[0] = (...args) => $options.toggle && $options.toggle(...args)),
        onKeydown: _cache[1] || (_cache[1] = (...args) => $options.onButtonKeydown && $options.onButtonKeydown(...args))
      }, [
        createElementVNode("span", {
          id: $data.valueId,
          class: "select-menu-value"
        }, toDisplayString($options.displayLabel), 9, _hoisted_2$r)
      ], 40, _hoisted_1$v),
      $options.nameIds ? (openBlock(), createElementBlock("span", {
        key: 0,
        id: $data.nameId,
        hidden: ""
      }, toDisplayString($options.accessibleName), 9, _hoisted_3$n)) : createCommentVNode("v-if", true),
      $props.loading ? (openBlock(), createElementBlock("span", {
        key: 1,
        class: "spinner-border spinner-border-sm select-menu-spinner",
        role: "status",
        "aria-label": $options.loadingLabel
      }, null, 8, _hoisted_4$l)) : (openBlock(), createElementBlock("i", _hoisted_5$h)),
      $props.clearable ? (openBlock(), createElementBlock("button", {
        key: 3,
        type: "button",
        class: "select-menu-clear",
        disabled: !$options.hasSelection || $options.isDisabled,
        "aria-hidden": $options.hasSelection ? null : "true",
        "aria-label": $options.clearLabel,
        title: $options.clearLabel,
        onClick: _cache[2] || (_cache[2] = (...args) => $options.clear && $options.clear(...args))
      }, [..._cache[4] || (_cache[4] = [
        createElementVNode(
          "i",
          {
            class: "ti ti-x",
            "aria-hidden": "true"
          },
          null,
          -1
          /* CACHED */
        )
      ])], 8, _hoisted_6$g)) : createCommentVNode("v-if", true),
      createElementVNode("ul", {
        id: $data.listboxId,
        ref: "listbox",
        class: normalizeClass(["dropdown-menu select-menu-drawer", { show: $data.open }]),
        "data-bs-popper": "static",
        role: "listbox",
        tabindex: "-1",
        "aria-label": $options.accessibleName,
        "aria-activedescendant": $data.open && $data.activeIndex >= 0 ? $options.optionId($data.activeIndex) : null,
        onKeydown: _cache[3] || (_cache[3] = (...args) => $options.onListKeydown && $options.onListKeydown(...args))
      }, [
        (openBlock(true), createElementBlock(
          Fragment,
          null,
          renderList($options.choices, (option, index) => {
            return openBlock(), createElementBlock("li", {
              id: $options.optionId(index),
              key: option.value,
              class: normalizeClass(["dropdown-item select-menu-option", { active: option.value === $props.modelValue, "is-focused": index === $data.activeIndex }]),
              role: "option",
              "aria-selected": option.value === $props.modelValue ? "true" : "false",
              onClick: ($event) => $options.select(option),
              onMousemove: ($event) => $data.activeIndex = index
            }, toDisplayString(option.label), 43, _hoisted_8$c);
          }),
          128
          /* KEYED_FRAGMENT */
        )),
        !$options.choices.length ? (openBlock(), createElementBlock(
          "li",
          _hoisted_9$9,
          toDisplayString($options.emptyLabel),
          1
          /* TEXT */
        )) : createCommentVNode("v-if", true)
      ], 42, _hoisted_7$d)
    ],
    2
    /* CLASS */
  );
}
const __hhComponent$z = /* @__PURE__ */ _export_sfc(_sfc_main$z, [["render", _sfc_render$z]]);
__hhComponent$z.__hhMeta = { "i18n": ["base"], "uses": [] };
const _sfc_main$y = {
  name: "FilterControl",
  components: { FilterDateRange: __hhComponent$B, FilterPicker: __hhComponent$A, FilterSelect: __hhComponent$z },
  props: {
    filter: { type: Object, required: true },
    modelValue: { type: [String, Array, Boolean, Number], default: "" },
    inputId: { type: String, required: true },
    options: { type: Array, default: () => [] },
    loading: { type: Boolean, default: false },
    component: { type: String, default: null },
    // Changed by the bar's `reloadOptions()`: a picker drops the suggestions it loaded.
    reloadKey: { type: Number, default: 0 }
  },
  emits: ["update:modelValue"],
  methods: {
    isTagActive(value) {
      if (this.filter.multiple === true) {
        return value === "" ? this.modelValue.length === 0 : this.modelValue.includes(value);
      }
      return this.modelValue === value;
    },
    toggleTag(value) {
      const current2 = this.modelValue;
      if (this.filter.multiple !== true) {
        this.$emit("update:modelValue", current2 === value ? "" : value);
        return;
      }
      if (value === "") {
        this.$emit("update:modelValue", []);
        return;
      }
      this.$emit("update:modelValue", current2.includes(value) ? current2.filter((v) => v !== value) : [...current2, value]);
    }
  }
};
const _hoisted_1$u = {
  key: 0,
  class: "search-field"
};
const _hoisted_2$q = ["id", "value", "placeholder", "aria-label"];
const _hoisted_3$m = ["aria-label"];
const _hoisted_4$k = {
  key: 0,
  class: "filter-tags-label",
  "aria-hidden": "true"
};
const _hoisted_5$g = ["aria-pressed", "onClick"];
const _hoisted_6$f = {
  key: 4,
  class: "filter-check form-check"
};
const _hoisted_7$c = ["id", "checked"];
const _hoisted_8$b = ["for"];
function _sfc_render$y(_ctx, _cache, $props, $setup, $data, $options) {
  const _component_FilterSelect = resolveComponent("FilterSelect");
  const _component_FilterPicker = resolveComponent("FilterPicker");
  const _component_FilterDateRange = resolveComponent("FilterDateRange");
  return $props.filter.type === "text" ? (openBlock(), createElementBlock("div", _hoisted_1$u, [
    _cache[6] || (_cache[6] = createElementVNode(
      "i",
      {
        class: "ti ti-search search-field-icon",
        "aria-hidden": "true"
      },
      null,
      -1
      /* CACHED */
    )),
    createElementVNode("input", {
      id: $props.inputId,
      type: "text",
      class: "form-control search-field-input",
      autocomplete: "off",
      value: $props.modelValue,
      placeholder: $props.filter.placeholder || $props.filter.label || "",
      "aria-label": $props.filter.label || $props.filter.placeholder || null,
      onInput: _cache[0] || (_cache[0] = ($event) => _ctx.$emit("update:modelValue", $event.target.value))
    }, null, 40, _hoisted_2$q)
  ])) : $props.filter.type === "select" ? (openBlock(), createBlock(_component_FilterSelect, {
    key: 1,
    id: $props.inputId,
    "model-value": String($props.modelValue ?? ""),
    options: $props.options,
    placeholder: $props.filter.placeholder || "",
    label: $props.filter.label || "",
    loading: $props.loading,
    "onUpdate:modelValue": _cache[1] || (_cache[1] = ($event) => _ctx.$emit("update:modelValue", $event))
  }, null, 8, ["id", "model-value", "options", "placeholder", "label", "loading"])) : $props.filter.type === "picker" ? (openBlock(), createBlock(_component_FilterPicker, {
    key: 2,
    id: $props.inputId,
    "model-value": $props.filter.multiple === true ? Array.isArray($props.modelValue) ? $props.modelValue : [] : String($props.modelValue ?? ""),
    multiple: $props.filter.multiple === true,
    "allow-custom": $props.filter.custom === true,
    options: $props.options,
    "options-url": $props.filter.optionsUrl || null,
    placeholder: $props.filter.placeholder || "",
    label: $props.filter.label || "",
    "reload-key": $props.reloadKey,
    "onUpdate:modelValue": _cache[2] || (_cache[2] = ($event) => _ctx.$emit("update:modelValue", $event))
  }, null, 8, ["id", "model-value", "multiple", "allow-custom", "options", "options-url", "placeholder", "label", "reload-key"])) : $props.filter.type === "tags" ? (openBlock(), createElementBlock("div", {
    key: 3,
    class: "filter-tags",
    role: "group",
    "aria-label": $props.filter.label
  }, [
    $props.filter.label ? (openBlock(), createElementBlock(
      "span",
      _hoisted_4$k,
      toDisplayString($props.filter.label),
      1
      /* TEXT */
    )) : createCommentVNode("v-if", true),
    (openBlock(true), createElementBlock(
      Fragment,
      null,
      renderList($props.options, (option) => {
        return openBlock(), createElementBlock("button", {
          key: option.value,
          type: "button",
          class: normalizeClass(["btn btn-light btn-sm rounded-pill filter-tags-tag", { active: $options.isTagActive(option.value) }]),
          "aria-pressed": $options.isTagActive(option.value) ? "true" : "false",
          onClick: ($event) => $options.toggleTag(option.value)
        }, toDisplayString(option.label), 11, _hoisted_5$g);
      }),
      128
      /* KEYED_FRAGMENT */
    ))
  ], 8, _hoisted_3$m)) : $props.filter.type === "checkbox" ? (openBlock(), createElementBlock("div", _hoisted_6$f, [
    createElementVNode("input", {
      id: $props.inputId,
      class: "form-check-input",
      type: "checkbox",
      checked: $props.modelValue,
      onChange: _cache[3] || (_cache[3] = ($event) => _ctx.$emit("update:modelValue", $event.target.checked))
    }, null, 40, _hoisted_7$c),
    createElementVNode("label", {
      class: "form-check-label",
      for: $props.inputId
    }, toDisplayString($props.filter.label), 9, _hoisted_8$b)
  ])) : $props.filter.type === "daterange" ? (openBlock(), createBlock(_component_FilterDateRange, {
    key: 5,
    filter: $props.filter,
    "model-value": String($props.modelValue ?? ""),
    "input-id": $props.inputId,
    "onUpdate:modelValue": _cache[4] || (_cache[4] = ($event) => _ctx.$emit("update:modelValue", $event))
  }, null, 8, ["filter", "model-value", "input-id"])) : $props.component ? (openBlock(), createBlock(resolveDynamicComponent($props.component), {
    key: 6,
    filter: $props.filter,
    "model-value": $props.modelValue,
    "input-id": $props.inputId,
    "onUpdate:modelValue": _cache[5] || (_cache[5] = ($event) => _ctx.$emit("update:modelValue", $event))
  }, null, 8, ["filter", "model-value", "input-id"])) : createCommentVNode("v-if", true);
}
const __hhComponent$y = /* @__PURE__ */ _export_sfc(_sfc_main$y, [["render", _sfc_render$y]]);
__hhComponent$y.__hhMeta = { "i18n": ["base"], "uses": ["filter-date-range", "filter-picker", "filter-select"] };
const TEXT_DEBOUNCE_MS = 300;
const ANIMATION_MS = 300;
const CORE_TYPES = ["text", "select", "picker", "tags", "checkbox", "daterange"];
let uid$5 = 0;
const reducedMotion = () => {
  const motion = document.documentElement.getAttribute("data-hh-motion");
  return motion ? motion === "reduce" : typeof window.matchMedia === "function" && window.matchMedia("(prefers-reduced-motion: reduce)").matches;
};
const same = (keys, a, b) => keys.every((key) => JSON.stringify(a?.[key]) === JSON.stringify(b?.[key]));
const keysOf = (filters, fixed) => [.../* @__PURE__ */ new Set([...filters.map((filter) => filter.key), ...Object.keys(fixed || {})])];
const isPanel = (filter) => filter.placement === "panel";
const keySlug = (filter) => String(filter.key).replace(/[^A-Za-z0-9_-]+/g, "-").replace(/^-+|-+$/g, "");
const _sfc_main$x = {
  name: "FilterBar",
  components: { FilterControl: __hhComponent$y },
  props: {
    filters: { type: Array, required: true },
    modelValue: { type: Object, default: () => ({}) },
    syncUrl: { type: Boolean, default: true },
    idPrefix: { type: String, default: "filter" },
    /**
     * Values set by the embedding page or component: sent, not rendered, not URL-synced.
     * @since 1.20
     */
    fixed: { type: Object, default: () => ({}) }
  },
  emits: ["update:modelValue"],
  data() {
    const own = this.filters.filter((filter) => !Object.hasOwn(this.fixed, filter.key));
    const base = sanitizeValues(own, { ...defaultValues(this.filters), ...this.modelValue });
    const initial = { ...this.syncUrl ? readValues(own, window.location.search, base) : base, ...this.fixed };
    return {
      draft: initial,
      remoteOptions: {},
      loading: {},
      // Counted up by `reloadOptions()`: the pickers drop the suggestions they loaded.
      optionsVersion: 0,
      // A panel filter set on load opens the panel.
      open: own.some((filter) => isPanel(filter) && !filter.hidden && !isDefault(filter, initial[filter.key])),
      collapsing: false,
      animating: false,
      barId: `filter-bar-${++uid$5}`
    };
  },
  computed: {
    // The filters the bar owns: every definition whose key is not fixed.
    ownFilters() {
      return this.filters.filter((filter) => !Object.hasOwn(this.fixed, filter.key));
    },
    visibleFilters() {
      return this.ownFilters.filter((filter) => !filter.hidden);
    },
    primaryFilters() {
      return this.visibleFilters.filter((filter) => !isPanel(filter));
    },
    panelFilters() {
      return this.visibleFilters.filter(isPanel);
    },
    hasPanel() {
      return this.panelFilters.length > 0;
    },
    panelId() {
      return `${this.barId}-panel`;
    },
    // The item that stays visible while the bar is collapsed: the first search field.
    keepIndex() {
      return this.primaryFilters.findIndex((filter) => filter.type === "text");
    },
    collapsible() {
      return this.hasPanel || this.primaryFilters.length > (this.keepIndex === -1 ? 0 : 1);
    },
    // The row: the primary filters and the toggle, which follows the kept search field (or
    // leads the row without one).
    rowEntries() {
      const entries2 = this.primaryFilters.map((filter, index) => ({ key: `filter-${filter.key}`, filter, keep: index === this.keepIndex }));
      if (this.collapsible) {
        entries2.splice(Math.max(this.keepIndex, 0) + 1, 0, { key: "toggle", filter: null });
      }
      return entries2;
    },
    resettable() {
      return this.visibleFilters.some((filter) => !isDefault(filter, this.draft[filter.key]));
    },
    activePanelCount() {
      return this.panelFilters.filter((filter) => !isDefault(filter, this.draft[filter.key])).length;
    },
    resetLabel() {
      return i18n.t("base", "Clear all filters");
    },
    toggleLabel() {
      return this.open ? i18n.t("base", "Hide filters") : i18n.t("base", "Show filters");
    },
    panelLabel() {
      return i18n.t("base", "Filters");
    },
    activePanelCountLabel() {
      return i18n.t("base", "{count} active", { count: this.activePanelCount });
    }
  },
  watch: {
    draft: "onDraftChange",
    modelValue(value) {
      if (!same(keysOf(this.filters, this.fixed), { ...value, ...this.fixed }, this.applied)) {
        clearTimeout(this.debounceTimer);
        this.applied = { ...sanitizeValues(this.ownFilters, { ...defaultValues(this.filters), ...value }), ...this.fixed };
        this.draft = { ...this.applied };
        this.writeUrl();
        if (!same(keysOf(this.filters, this.fixed), { ...value, ...this.fixed }, this.applied)) {
          this.$emit("update:modelValue", { ...this.applied });
        }
      }
    },
    fixed: {
      deep: true,
      handler(value) {
        const signature = fixedSignature(value);
        if (signature === this.fixedSignature) {
          return;
        }
        const removed = Object.keys(this.appliedFixed).filter((key) => !Object.hasOwn(value, key));
        this.fixedSignature = signature;
        this.appliedFixed = { ...value };
        const draft = { ...this.draft, ...value };
        removed.forEach((key) => {
          const filter = this.filters.find((candidate) => candidate.key === key);
          if (filter) {
            draft[key] = defaultValue(filter);
          } else {
            delete draft[key];
          }
        });
        this.draft = draft;
        this.apply();
      }
    }
  },
  created() {
    this.debounceTimer = null;
    this.applyNow = false;
    this.reportedTypes = /* @__PURE__ */ new Set();
    this.fixedSignature = fixedSignature(this.fixed);
    this.appliedFixed = { ...this.fixed };
    this.applied = { ...this.draft };
    if (!same(keysOf(this.filters, this.fixed), this.applied, this.modelValue)) {
      this.$emit("update:modelValue", { ...this.applied });
    }
    this.reloadOptions();
  },
  mounted() {
    if (typeof ResizeObserver === "function") {
      this.resizeObserver = new ResizeObserver(() => this.sync());
      this.resizeObserver.observe(this.$refs.bar);
    }
  },
  beforeUnmount() {
    clearTimeout(this.debounceTimer);
    clearTimeout(this.settleTimer);
    clearTimeout(this.flipTimer);
    this.resizeObserver?.disconnect();
  },
  methods: {
    setFilter(key, value, { add = false } = {}) {
      const filter = this.ownFilters.find((candidate) => candidate.key === key);
      if (!filter) {
        return false;
      }
      if (add && Array.isArray(this.draft[key])) {
        const current2 = this.draft[key];
        const added = (Array.isArray(value) ? value : [value]).map(String).filter((entry) => entry !== "" && !current2.includes(entry));
        value = [...current2, ...added];
      }
      this.applyNow = true;
      this.update(key, sanitizeValue(filter, value));
      return true;
    },
    reset() {
      this.applyNow = true;
      this.draft = { ...defaultValues(this.filters), ...this.fixed };
    },
    reloadOptions() {
      this.ownFilters.filter((filter) => filter.optionsUrl && filter.type !== "picker").forEach((filter) => this.loadOptions(filter));
      this.optionsVersion++;
    },
    inputId(filter) {
      return `${this.idPrefix}-${keySlug(filter)}`;
    },
    itemClass(filter) {
      return ["filter-bar-item", `filter-bar-item-${filter.type}`, `form-search-filter-${keySlug(filter)}`, { "filter-bar-item-wide": filter.wide }];
    },
    // The component registered for a filter's type, once both halves of the registration
    // are there (read from the reactive registry, so a late registration re-renders the bar).
    customType(filter) {
      if (CORE_TYPES.includes(filter.type)) {
        return null;
      }
      const name = getFilterType(filter.type);
      return name && isRegistered(name) ? name : null;
    },
    // `$slots` is not reactive, so this is called from the template, not a computed.
    hasControl(filter) {
      if (CORE_TYPES.includes(filter.type) || this.$slots[`filter-${filter.key}`] || this.customType(filter)) {
        return true;
      }
      if (!this.reportedTypes.has(filter.type)) {
        this.reportedTypes.add(filter.type);
        log.debug(`FilterBar: no component is registered for the filter type "${filter.type}" (filter "${filter.key}") — not rendered`);
      }
      return false;
    },
    loadOptions(filter) {
      this.loading[filter.key] = true;
      client.get(filter.optionsUrl).then((response) => {
        this.remoteOptions[filter.key] = (response.results || []).map((option) => ({
          value: String(option.id),
          label: option.count !== void 0 && option.count !== null ? `${option.name} (${option.count})` : option.name
        }));
      }).catch((response) => {
        log.error(response);
      }).finally(() => {
        this.loading[filter.key] = false;
      });
    },
    isLoading(filter) {
      return this.loading[filter.key] === true;
    },
    optionsOf(filter) {
      return [...filter.options || [], ...this.remoteOptions[filter.key] || []];
    },
    update(key, value) {
      this.draft = { ...this.draft, [key]: value };
    },
    onDraftChange(values) {
      clearTimeout(this.debounceTimer);
      const changed2 = keysOf(this.filters, this.fixed).filter((key) => JSON.stringify(values[key]) !== JSON.stringify(this.applied[key]));
      if (!changed2.length) {
        this.applyNow = false;
        return;
      }
      const changedFilters = this.ownFilters.filter((filter) => changed2.includes(filter.key));
      if (changedFilters.some((filter) => !filter.hidden)) {
        const stale = this.ownFilters.filter((filter) => filter.hidden && !isDefault(filter, values[filter.key]));
        if (stale.length) {
          this.draft = { ...values, ...Object.fromEntries(stale.map((filter) => [filter.key, defaultValue(filter)])) };
          return;
        }
      }
      if (!this.applyNow && changedFilters.length === changed2.length && changedFilters.every((filter) => filter.type === "text")) {
        this.debounceTimer = setTimeout(() => this.apply(), TEXT_DEBOUNCE_MS);
      } else {
        this.applyNow = false;
        this.apply();
      }
    },
    apply() {
      clearTimeout(this.debounceTimer);
      this.applied = { ...this.draft };
      this.writeUrl();
      this.$emit("update:modelValue", { ...this.applied });
    },
    writeUrl() {
      if (!this.syncUrl) {
        return;
      }
      const { pathname, search, hash } = window.location;
      const path = pathname + writeQuery(this.ownFilters, this.applied, search) + hash;
      window.history.replaceState(this.nextHistoryState(path), "", path);
    },
    // PJAX (jquery.pjax.modified.js) keeps its own state object in `history.state`
    // (`{id, url, title, container, fragment, timeout}`) and compares `state.url` against
    // the current location on `popstate` to detect a same-page navigation - replacing the
    // URL without refreshing that `url` field would leave it pointing at the filter values
    // from before this change. Any other kind of state (none, or a plain object without a
    // `url` string) is passed through unchanged - it is none of this component's business.
    nextHistoryState(path) {
      const state2 = window.history.state;
      if (!state2 || typeof state2 !== "object" || typeof state2.url !== "string") {
        return state2;
      }
      return { ...state2, url: window.location.origin + path };
    },
    toggleElement() {
      const toggle2 = this.$refs.toggle;
      return Array.isArray(toggle2) ? toggle2[0] : toggle2;
    },
    // CSS owns the breakpoint (a container query), so "does the bar collapse right now?" is
    // answered by whether it shows the funnel toggle, not by a width kept in step with the
    // SCSS. A bar with a panel always opens and closes (the "Filters" toggle is always shown).
    collapsesNow() {
      if (this.hasPanel) {
        return true;
      }
      const toggle2 = this.toggleElement();
      return Boolean(toggle2) && window.getComputedStyle(toggle2).display !== "none";
    },
    onToggle() {
      if (this.collapsesNow()) {
        this.setOpen(!this.open);
      }
    },
    onPanelEscape() {
      if (this.open) {
        this.setOpen(false);
        this.toggleElement()?.focus();
      }
    },
    setOpen(open, animate = !reducedMotion()) {
      const bar = this.$refs.bar;
      const from = bar.getBoundingClientRect().height;
      const clear = this.$refs.clear || null;
      const flipping = animate && clear && clear.getClientRects().length > 0;
      const clearFrom = flipping ? clear.getBoundingClientRect() : null;
      const focused = document.activeElement;
      this.collapsing = false;
      this.animating = false;
      this.open = open;
      bar.classList.remove("is-collapsing", "is-animating");
      bar.classList.toggle("is-open", open);
      bar.style.maxHeight = "none";
      const to = bar.getBoundingClientRect().height;
      const clearTo = flipping ? clear.getBoundingClientRect() : null;
      if (!open && focused && bar.contains(focused) && focused.closest(".filter-bar-panel, .filter-bar-item:not([data-filter-bar-keep])")) {
        this.toggleElement()?.focus();
      }
      clearTimeout(this.settleTimer);
      if (!animate) {
        bar.style.maxHeight = open ? "none" : "";
        return;
      }
      this.collapsing = !open;
      this.animating = true;
      bar.classList.toggle("is-collapsing", !open);
      bar.classList.add("is-animating");
      if (flipping) {
        this.flipClear(clear, clearFrom, clearTo, open);
      }
      bar.style.maxHeight = `${from}px`;
      void bar.offsetHeight;
      bar.style.maxHeight = `${to}px`;
      this.settleTimer = setTimeout(() => {
        bar.style.maxHeight = open ? "none" : "";
        this.collapsing = false;
        this.animating = false;
      }, ANIMATION_MS);
    },
    // FLIP the clear X between the row it has when expanded (after the last filter) and the
    // one beside the toggle when collapsed, instead of letting it jump there.
    flipClear(clear, from, to, opening) {
      const dx = from.left - to.left;
      const dy = from.top - to.top;
      if (!dx && !dy) {
        return;
      }
      clear.classList.add("is-flipping");
      clear.style.transform = opening ? `translate(${dx}px, ${dy}px)` : "";
      void clear.offsetHeight;
      clear.style.transform = opening ? "" : `translate(${-dx}px, ${-dy}px)`;
      clearTimeout(this.flipTimer);
      this.flipTimer = setTimeout(() => {
        clear.classList.remove("is-flipping");
        clear.style.transform = "";
      }, ANIMATION_MS);
    },
    // A bar that stops collapsing (grown past the container breakpoint) drops its open state
    // and any inline height, so it cannot be stranded half-open. A bar with a panel keeps
    // it: open means "the panel is shown" at every width.
    sync() {
      if (this.collapsesNow() || !this.open && !this.collapsing) {
        return;
      }
      clearTimeout(this.settleTimer);
      this.setOpen(false, false);
    }
  }
};
const _hoisted_1$t = { class: "filter-bar" };
const _hoisted_2$p = ["id"];
const _hoisted_3$l = ["data-filter-bar-keep"];
const _hoisted_4$j = ["aria-expanded", "aria-controls", "aria-label", "title"];
const _hoisted_5$f = { class: "filter-bar-toggle-label" };
const _hoisted_6$e = {
  key: 0,
  class: "badge badge-accent filter-bar-count",
  "aria-hidden": "true"
};
const _hoisted_7$b = {
  key: 1,
  class: "visually-hidden"
};
const _hoisted_8$a = ["aria-label", "title"];
const _hoisted_9$8 = ["id", "aria-label"];
function _sfc_render$x(_ctx, _cache, $props, $setup, $data, $options) {
  const _component_FilterControl = resolveComponent("FilterControl");
  return openBlock(), createElementBlock("div", _hoisted_1$t, [
    createElementVNode("form", {
      id: $data.barId,
      ref: "bar",
      class: normalizeClass(["filter-bar-body", { "is-open": $data.open, "is-collapsing": $data.collapsing, "is-animating": $data.animating, "has-panel": $options.hasPanel }]),
      role: "search",
      onSubmit: _cache[3] || (_cache[3] = withModifiers(() => {
      }, ["prevent"]))
    }, [
      (openBlock(true), createElementBlock(
        Fragment,
        null,
        renderList($options.rowEntries, (entry) => {
          return openBlock(), createElementBlock(
            Fragment,
            {
              key: entry.key
            },
            [
              entry.filter && $options.hasControl(entry.filter) ? (openBlock(), createElementBlock("div", {
                key: 0,
                class: normalizeClass($options.itemClass(entry.filter)),
                "data-filter-bar-keep": entry.keep ? "" : null
              }, [
                renderSlot(_ctx.$slots, `filter-${entry.filter.key}`, {
                  filter: entry.filter,
                  value: $data.draft[entry.filter.key],
                  update: (value) => $options.update(entry.filter.key, value)
                }, () => [
                  createVNode(_component_FilterControl, {
                    filter: entry.filter,
                    "model-value": $data.draft[entry.filter.key],
                    "input-id": $options.inputId(entry.filter),
                    options: $options.optionsOf(entry.filter),
                    loading: $options.isLoading(entry.filter),
                    component: $options.customType(entry.filter),
                    "reload-key": $data.optionsVersion,
                    "onUpdate:modelValue": ($event) => $options.update(entry.filter.key, $event)
                  }, null, 8, ["filter", "model-value", "input-id", "options", "loading", "component", "reload-key", "onUpdate:modelValue"])
                ])
              ], 10, _hoisted_3$l)) : !entry.filter ? (openBlock(), createElementBlock("button", {
                key: 1,
                ref_for: true,
                ref: "toggle",
                type: "button",
                class: normalizeClass(["btn btn-ghost btn-icon-only filter-bar-toggle", { "is-active": $data.open, "filter-bar-toggle-labeled": $options.hasPanel }]),
                "data-filter-bar-toggle": "",
                "aria-expanded": $data.open ? "true" : "false",
                "aria-controls": $options.hasPanel ? $options.panelId : $data.barId,
                "aria-label": $options.hasPanel ? null : $options.toggleLabel,
                title: $options.toggleLabel,
                onClick: _cache[0] || (_cache[0] = (...args) => $options.onToggle && $options.onToggle(...args))
              }, [
                _cache[4] || (_cache[4] = createElementVNode(
                  "i",
                  {
                    class: "ti ti-filter",
                    "aria-hidden": "true"
                  },
                  null,
                  -1
                  /* CACHED */
                )),
                $options.hasPanel ? (openBlock(), createElementBlock(
                  Fragment,
                  { key: 0 },
                  [
                    createElementVNode(
                      "span",
                      _hoisted_5$f,
                      toDisplayString($options.panelLabel),
                      1
                      /* TEXT */
                    ),
                    $options.activePanelCount ? (openBlock(), createElementBlock(
                      "span",
                      _hoisted_6$e,
                      toDisplayString($options.activePanelCount),
                      1
                      /* TEXT */
                    )) : createCommentVNode("v-if", true),
                    $options.activePanelCount ? (openBlock(), createElementBlock(
                      "span",
                      _hoisted_7$b,
                      toDisplayString($options.activePanelCountLabel),
                      1
                      /* TEXT */
                    )) : createCommentVNode("v-if", true)
                  ],
                  64
                  /* STABLE_FRAGMENT */
                )) : createCommentVNode("v-if", true)
              ], 10, _hoisted_4$j)) : createCommentVNode("v-if", true)
            ],
            64
            /* STABLE_FRAGMENT */
          );
        }),
        128
        /* KEYED_FRAGMENT */
      )),
      createVNode(Transition, { name: "filter-bar-clear" }, {
        default: withCtx(() => [
          $options.resettable ? (openBlock(), createElementBlock("button", {
            key: 0,
            ref: "clear",
            type: "button",
            class: "btn btn-ghost btn-icon-only filter-bar-clear",
            "data-filter-bar-keep": "",
            "data-filter-bar-clear": "",
            "aria-label": $options.resetLabel,
            title: $options.resetLabel,
            onClick: _cache[1] || (_cache[1] = (...args) => $options.reset && $options.reset(...args))
          }, [..._cache[5] || (_cache[5] = [
            createElementVNode(
              "i",
              {
                class: "ti ti-x",
                "aria-hidden": "true"
              },
              null,
              -1
              /* CACHED */
            )
          ])], 8, _hoisted_8$a)) : createCommentVNode("v-if", true)
        ]),
        _: 1
        /* STABLE */
      }),
      $options.hasPanel ? (openBlock(), createElementBlock("div", {
        key: 0,
        id: $options.panelId,
        ref: "panel",
        class: "filter-bar-panel",
        role: "group",
        "aria-label": $options.panelLabel,
        onKeydown: _cache[2] || (_cache[2] = withKeys((...args) => $options.onPanelEscape && $options.onPanelEscape(...args), ["esc"]))
      }, [
        (openBlock(true), createElementBlock(
          Fragment,
          null,
          renderList($options.panelFilters, (filter) => {
            return openBlock(), createElementBlock(
              Fragment,
              {
                key: filter.key
              },
              [
                $options.hasControl(filter) ? (openBlock(), createElementBlock(
                  "div",
                  {
                    key: 0,
                    class: normalizeClass($options.itemClass(filter))
                  },
                  [
                    renderSlot(_ctx.$slots, `filter-${filter.key}`, {
                      filter,
                      value: $data.draft[filter.key],
                      update: (value) => $options.update(filter.key, value)
                    }, () => [
                      createVNode(_component_FilterControl, {
                        filter,
                        "model-value": $data.draft[filter.key],
                        "input-id": $options.inputId(filter),
                        options: $options.optionsOf(filter),
                        loading: $options.isLoading(filter),
                        component: $options.customType(filter),
                        "reload-key": $data.optionsVersion,
                        "onUpdate:modelValue": ($event) => $options.update(filter.key, $event)
                      }, null, 8, ["filter", "model-value", "input-id", "options", "loading", "component", "reload-key", "onUpdate:modelValue"])
                    ])
                  ],
                  2
                  /* CLASS */
                )) : createCommentVNode("v-if", true)
              ],
              64
              /* STABLE_FRAGMENT */
            );
          }),
          128
          /* KEYED_FRAGMENT */
        ))
      ], 40, _hoisted_9$8)) : createCommentVNode("v-if", true)
    ], 42, _hoisted_2$p)
  ]);
}
const __hhComponent$x = /* @__PURE__ */ _export_sfc(_sfc_main$x, [["render", _sfc_render$x]]);
__hhComponent$x.__hhMeta = { "i18n": ["base"], "uses": ["filter-control", "filter-date-range", "filter-picker", "filter-select"] };
const _sfc_main$w = {
  name: "TableCell",
  props: {
    column: { type: Object, required: true },
    cell: { type: [Object, Array], required: true }
  },
  emits: ["filter"],
  computed: {
    badges() {
      return Array.isArray(this.cell) ? this.cell : [this.cell];
    },
    // The icon or the initials on the record's colour: in white or black, whichever is readable (WCAG 1.4.3)
    tileStyle() {
      return this.cell.color ? { backgroundColor: this.cell.color, color: colorContrast(this.cell.color) || void 0 } : null;
    }
  },
  methods: {
    filterLabel(badge) {
      return i18n.t("base", "Filter by {value}", { value: badge.text });
    }
  }
};
const _hoisted_1$s = {
  key: 0,
  class: "data-table-main"
};
const _hoisted_2$o = ["src"];
const _hoisted_3$k = { class: "data-table-main-text" };
const _hoisted_4$i = ["href"];
const _hoisted_5$e = {
  key: 1,
  class: "data-table-main-name"
};
const _hoisted_6$d = {
  key: 2,
  class: "data-table-main-subtitle"
};
const _hoisted_7$a = {
  key: 1,
  class: "data-table-badges"
};
const _hoisted_8$9 = ["data-bs-title", "aria-label", "onClick"];
const _hoisted_9$7 = ["datetime", "title"];
const _hoisted_10$7 = ["title"];
function _sfc_render$w(_ctx, _cache, $props, $setup, $data, $options) {
  return $props.column.type === "main" ? (openBlock(), createElementBlock("div", _hoisted_1$s, [
    $props.cell.image ? (openBlock(), createElementBlock("img", {
      key: 0,
      src: $props.cell.image,
      class: "data-table-main-image",
      alt: "",
      "aria-hidden": "true"
    }, null, 8, _hoisted_2$o)) : $props.cell.icon ? (openBlock(), createElementBlock(
      "span",
      {
        key: 1,
        class: normalizeClass(["data-table-main-image data-table-main-icon", { "has-color": !!$props.cell.color }]),
        style: normalizeStyle($options.tileStyle),
        "aria-hidden": "true"
      },
      [
        createElementVNode(
          "i",
          {
            class: normalizeClass("ti ti-" + $props.cell.icon)
          },
          null,
          2
          /* CLASS */
        )
      ],
      6
      /* CLASS, STYLE */
    )) : $props.cell.initials ? (openBlock(), createElementBlock(
      "span",
      {
        key: 2,
        class: "data-table-main-image data-table-main-initials",
        style: normalizeStyle($options.tileStyle),
        "aria-hidden": "true"
      },
      toDisplayString($props.cell.initials),
      5
      /* TEXT, STYLE */
    )) : createCommentVNode("v-if", true),
    createElementVNode("span", _hoisted_3$k, [
      $props.cell.url ? (openBlock(), createElementBlock("a", {
        key: 0,
        href: $props.cell.url,
        class: "data-table-main-name"
      }, toDisplayString($props.cell.text), 9, _hoisted_4$i)) : (openBlock(), createElementBlock(
        "span",
        _hoisted_5$e,
        toDisplayString($props.cell.text),
        1
        /* TEXT */
      )),
      $props.cell.subtitle ? (openBlock(), createElementBlock(
        "span",
        _hoisted_6$d,
        toDisplayString($props.cell.subtitle),
        1
        /* TEXT */
      )) : createCommentVNode("v-if", true)
    ])
  ])) : $props.column.type === "badge" ? (openBlock(), createElementBlock("span", _hoisted_7$a, [
    (openBlock(true), createElementBlock(
      Fragment,
      null,
      renderList($options.badges, (badge) => {
        return openBlock(), createElementBlock(
          Fragment,
          {
            key: badge.value || badge.text
          },
          [
            $props.column.filter && badge.value !== void 0 ? (openBlock(), createElementBlock("button", {
              key: 0,
              type: "button",
              class: normalizeClass(["badge", badge.tone ? `badge-${badge.tone}` : null]),
              "data-bs-toggle": "tooltip",
              "data-bs-title": $options.filterLabel(badge),
              "aria-label": $options.filterLabel(badge),
              onClick: withModifiers(($event) => _ctx.$emit("filter", $props.column.filter, badge.value), ["stop"])
            }, toDisplayString(badge.text), 11, _hoisted_8$9)) : (openBlock(), createElementBlock(
              "span",
              {
                key: 1,
                class: normalizeClass(["badge", badge.tone ? `badge-${badge.tone}` : null])
              },
              toDisplayString(badge.text),
              3
              /* TEXT, CLASS */
            ))
          ],
          64
          /* STABLE_FRAGMENT */
        );
      }),
      128
      /* KEYED_FRAGMENT */
    ))
  ])) : $props.column.type === "date" && $props.cell.value ? (openBlock(), createElementBlock("time", {
    key: 2,
    datetime: $props.cell.value,
    title: $props.cell.title
  }, toDisplayString($props.cell.text), 9, _hoisted_9$7)) : (openBlock(), createElementBlock("span", {
    key: 3,
    title: $props.cell.title || null
  }, toDisplayString($props.cell.text), 9, _hoisted_10$7));
}
const __hhComponent$w = /* @__PURE__ */ _export_sfc(_sfc_main$w, [["render", _sfc_render$w]]);
__hhComponent$w.__hhMeta = { "i18n": ["base"], "uses": [] };
let uidSeq = 0;
const _sfc_main$v = {
  name: "UiModal",
  props: {
    show: { type: Boolean, default: false },
    title: { type: String, default: null },
    size: {
      type: String,
      default: "normal",
      validator: (value) => ["small", "normal", "large"].includes(value)
    },
    dialogClass: { type: [String, Array, Object], default: null },
    backdropClose: { type: Boolean, default: true },
    keyboard: { type: Boolean, default: true }
  },
  emits: ["update:show", "opened", "closed"],
  data() {
    return {
      visible: false,
      titleId: `ui-modal-title-${++uidSeq}`,
      previouslyFocused: null,
      // Set by `onBackdropMousedown` on every mousedown targeting the `.modal` root,
      // cleared on any mousedown that doesn't - see the "Backdrop" docblock section
      // above and Bootstrap's own `_addEventListeners()` for the mechanism this mirrors.
      mousedownOnBackdrop: false
    };
  },
  computed: {
    sizeClass() {
      return {
        "modal-sm": this.size === "small",
        "modal-lg": this.size === "large"
      };
    }
  },
  watch: {
    show(isOpen) {
      if (isOpen) {
        this.handleOpen();
      } else {
        this.handleClose();
      }
    }
  },
  mounted() {
    if (this.show) {
      this.handleOpen();
    }
  },
  beforeUnmount() {
    document.removeEventListener("keydown", this.onKeydown);
    if (this.show) {
      document.body.classList.remove("modal-open");
      this.restoreFocus();
    }
  },
  methods: {
    handleOpen() {
      this.previouslyFocused = document.activeElement;
      document.body.classList.add("modal-open");
      document.addEventListener("keydown", this.onKeydown);
      this.$nextTick(() => {
        this.visible = true;
        this.$nextTick(() => {
          const dialog = this.$refs.dialog;
          if (dialog) {
            const initial = dialog.querySelector("[autofocus]:not(:disabled)");
            (initial || dialog).focus();
          }
          this.$emit("opened");
        });
      });
    },
    handleClose() {
      this.visible = false;
      document.body.classList.remove("modal-open");
      document.removeEventListener("keydown", this.onKeydown);
      this.restoreFocus();
      this.$emit("closed");
    },
    // Back to the element that had the focus before opening, through `ui.focus` where the legacy
    // runtime is there: it hands a trigger that is gone or hidden on to a sensible element
    restoreFocus() {
      const trigger = this.previouslyFocused;
      this.previouslyFocused = null;
      const ui = window.humhub && window.humhub.modules && window.humhub.modules.ui;
      const focus = ui && ui.focus;
      if (focus && typeof focus.restore === "function") {
        focus.restore(trigger, this.$refs.dialog);
      } else if (trigger && trigger.isConnected && typeof trigger.focus === "function") {
        trigger.focus();
      }
    },
    onKeydown(event) {
      if (event.key === "Escape" && this.keyboard) {
        this.requestClose();
      }
    },
    onBackdropMousedown(event) {
      this.mousedownOnBackdrop = event.target === event.currentTarget;
    },
    onBackdropClick() {
      const mousedownWasOnBackdrop = this.mousedownOnBackdrop;
      this.mousedownOnBackdrop = false;
      if (this.backdropClose && mousedownWasOnBackdrop) {
        this.requestClose();
      }
    },
    requestClose() {
      this.$emit("update:show", false);
    }
  }
};
const _hoisted_1$r = ["aria-labelledby"];
const _hoisted_2$n = { class: "modal-content" };
const _hoisted_3$j = { class: "modal-header" };
const _hoisted_4$h = ["id"];
const _hoisted_5$d = { class: "modal-body" };
const _hoisted_6$c = {
  key: 0,
  class: "modal-footer"
};
function _sfc_render$v(_ctx, _cache, $props, $setup, $data, $options) {
  return openBlock(), createBlock(Teleport, { to: "body" }, [
    $props.show ? (openBlock(), createElementBlock("div", {
      key: 0,
      ref: "dialog",
      class: normalizeClass(["modal fade", { show: $data.visible }]),
      style: { "display": "block" },
      tabindex: "-1",
      role: "dialog",
      "aria-modal": "true",
      "aria-labelledby": $data.titleId,
      onMousedown: _cache[1] || (_cache[1] = (...args) => $options.onBackdropMousedown && $options.onBackdropMousedown(...args)),
      onClick: _cache[2] || (_cache[2] = withModifiers((...args) => $options.onBackdropClick && $options.onBackdropClick(...args), ["self"]))
    }, [
      createElementVNode(
        "div",
        {
          class: normalizeClass(["modal-dialog", [$options.sizeClass, $props.dialogClass]])
        },
        [
          createElementVNode("div", _hoisted_2$n, [
            createElementVNode("div", _hoisted_3$j, [
              renderSlot(_ctx.$slots, "header", { titleId: $data.titleId }, () => [
                createElementVNode("h5", {
                  class: "modal-title",
                  id: $data.titleId
                }, toDisplayString($props.title), 9, _hoisted_4$h),
                createElementVNode("button", {
                  type: "button",
                  class: "btn-close",
                  "aria-label": "Close",
                  onClick: _cache[0] || (_cache[0] = (...args) => $options.requestClose && $options.requestClose(...args))
                })
              ])
            ]),
            createElementVNode("div", _hoisted_5$d, [
              renderSlot(_ctx.$slots, "default")
            ]),
            _ctx.$slots.footer ? (openBlock(), createElementBlock("div", _hoisted_6$c, [
              renderSlot(_ctx.$slots, "footer")
            ])) : createCommentVNode("v-if", true)
          ])
        ],
        2
        /* CLASS */
      )
    ], 42, _hoisted_1$r)) : createCommentVNode("v-if", true),
    $props.show ? (openBlock(), createElementBlock(
      "div",
      {
        key: 1,
        class: normalizeClass(["modal-backdrop fade", { show: $data.visible }])
      },
      null,
      2
      /* CLASS */
    )) : createCommentVNode("v-if", true)
  ]);
}
const __hhComponent$v = /* @__PURE__ */ _export_sfc(_sfc_main$v, [["render", _sfc_render$v]]);
__hhComponent$v.__hhMeta = { "i18n": [], "uses": [] };
const COLUMN_WIDTHS = { main: 240, badge: 160, date: 120, number: 90, text: 150 };
const SIDE_COLUMN_WIDTH = 48;
const REFRESH_EVENT = "humhub:data-table:refresh";
const ROW_ACTION_EVENT = "humhub:data-table:row-action";
const FOLD_HYSTERESIS = 32;
const PAGE_SIZES = [25, 50, 100];
const SELECT_KEY = "_select";
let uid$4 = 0;
const _sfc_main$u = {
  name: "DataTable",
  components: { DropdownMenu: __hhComponent$E, FilterBar: __hhComponent$x, FilterSelect: __hhComponent$z, HeaderActions: __hhComponent$D, TableCell: __hhComponent$w, UiModal: __hhComponent$v },
  props: {
    tableId: { type: String, required: true },
    label: { type: String, required: true },
    title: { type: String, default: "" },
    url: { type: String, required: true },
    columns: { type: Array, required: true },
    actions: { type: Array, default: () => [] },
    filters: { type: Array, default: () => [] },
    headerActions: { type: Array, default: () => [] },
    headerMenu: { type: Array, default: () => [] },
    labels: { type: Object, default: () => ({}) },
    syncUrl: { type: Boolean, default: true },
    skeletonCount: { type: Number, default: 5 },
    /**
     * The keys of the optional columns the user chose (`null`: the columns' defaults), the
     * endpoint saving a new choice (`PUT`, `{columns}`) and the most optional columns shown
     * at once (0: no limit).
     */
    columnChoice: { type: Array, default: null },
    columnsUrl: { type: String, default: "" },
    maxColumns: { type: Number, default: 0 },
    /**
     * Inside another card (e.g. below its tabs): no card of its own, an `h3` title.
     */
    embedded: { type: Boolean, default: false },
    /**
     * The checkboxes of the bulk actions shown until the user chooses otherwise (e.g. lists
     * mostly worked through in bulk, like pending invitations).
     */
    selectByDefault: { type: Boolean, default: false },
    /**
     * The back arrow before the title of a sub-page, and its label ("Back to overview").
     */
    backUrl: { type: String, default: "" },
    backLabel: { type: String, default: "" }
  },
  data() {
    return {
      values: defaultValues(this.filters),
      sortKey: "",
      sortDescending: false,
      page: 1,
      pageSize: this.storedPageSize(),
      rows: [],
      total: 0,
      pages: 0,
      loading: true,
      error: null,
      expanded: {},
      busy: {},
      foldedKeys: [],
      // The table's width, measured with the folding, for the main column's width
      tableWidth: 0,
      pageSizes: PAGE_SIZES,
      chosenKeys: this.initialChoice(),
      chooserOpen: false,
      draftKeys: [],
      // The selected rows by id (their rows, for the actions they offer), or every row of
      // the list's filters (`allSelected`).
      selected: {},
      allSelected: false,
      lastSelectedIndex: null
    };
  },
  computed: {
    titleId() {
      return `${this.tableId}-title`;
    },
    texts() {
      return {
        actions: i18n.t("base", "Actions"),
        details: i18n.t("base", "Details"),
        retry: i18n.t("base", "Retry"),
        empty: i18n.t("base", "No results found!"),
        clearFilters: i18n.t("base", "Clear filters"),
        rowsPerPage: i18n.t("base", "Rows per page"),
        back: i18n.t("base", "Back"),
        pages: i18n.t("base", "Pages"),
        previous: i18n.t("base", "Previous page"),
        next: i18n.t("base", "Next page"),
        columns: i18n.t("base", "Columns"),
        hiddenAtWidth: i18n.t("base", "Hidden at this width"),
        reset: i18n.t("base", "Reset"),
        save: i18n.t("base", "Save"),
        bulkSelect: i18n.t("base", "Bulk select"),
        selectPage: i18n.t("base", "Select all on this page"),
        clearSelection: i18n.t("base", "Clear selection")
      };
    },
    bulkActions() {
      return this.actions.filter((action) => action.bulkUrl);
    },
    hasBulk() {
      return this.bulkActions.length > 0;
    },
    // The checkbox column: for tables with a bulk action, while chosen in the columns chooser.
    showSelect() {
      return this.hasBulk && this.chosenKeys.includes(SELECT_KEY);
    },
    selectedCount() {
      return this.allSelected ? this.total : Object.keys(this.selected).length;
    },
    selectionLabel() {
      return i18n.t("base", "{count} selected", { count: this.selectedCount });
    },
    // `all`, `some` or `none` of the rows on this page selected (the header checkbox).
    pageSelected() {
      const count = this.rows.filter((row) => this.isSelected(row)).length;
      if (count === 0) {
        return "none";
      }
      return count === this.rows.length ? "all" : "some";
    },
    // The selection menu: each bulk action with the selected rows it applies to, then
    // "Select all" (across pages) and "Clear selection".
    bulkEntries() {
      const entries2 = [];
      this.bulkActions.forEach((action, index) => {
        const count = this.allSelected ? null : Object.values(this.selected).filter((row) => (row.actions || []).some((rowAction) => rowAction.id === action.id)).length;
        if (count === 0) {
          return;
        }
        entries2.push({
          id: `bulk-${action.id}`,
          label: count === null ? action.label : `${action.label} (${count})`,
          sortOrder: index * 10,
          htmlOptions: action.destructive ? { class: "dropdown-item-danger" } : {},
          onClick: () => this.runBulk(action, count)
        });
      });
      entries2.push({ id: "bulk-divider", divider: true, sortOrder: 900 });
      if (!this.allSelected && this.total > this.selectedCount) {
        entries2.push({
          id: "bulk-select-all",
          label: i18n.t("base", "Select all {count}", { count: this.total }),
          sortOrder: 910,
          onClick: () => {
            this.allSelected = true;
          }
        });
      }
      entries2.push({
        id: "bulk-clear",
        label: this.texts.clearSelection,
        sortOrder: 920,
        // The selection menu goes with the focus in it
        onClick: () => {
          this.clearSelection();
          this.$nextTick(() => this.handOverFocus());
        }
      });
      return entries2;
    },
    optionalColumns() {
      return this.columns.filter((column) => column.type !== "main");
    },
    defaultKeys() {
      const keys = this.optionalColumns.filter((column) => column.visible !== false).map((column) => column.key);
      return this.selectByDefault && this.hasBulk ? [SELECT_KEY, ...keys] : keys;
    },
    // What the columns chooser offers: "Bulk select" (the checkbox column), then the optional
    // columns.
    choosableColumns() {
      return [
        ...this.hasBulk ? [{ key: SELECT_KEY, label: this.texts.bulkSelect }] : [],
        ...this.optionalColumns
      ];
    },
    // A chooser only with something to choose: "Bulk select", a column hidden by default, or
    // more columns than may be shown at once.
    hasChooser() {
      return this.hasBulk || this.optionalColumns.some((column) => column.visible === false) || this.maxColumns > 0 && this.optionalColumns.length > this.maxColumns;
    },
    // The main column and the chosen optional ones (without a chooser: the defaults), in the
    // columns' order.
    activeColumns() {
      const keys = this.hasChooser ? this.chosenKeys : this.defaultKeys;
      return this.columns.filter((column) => column.type === "main" || keys.includes(column.key));
    },
    atLimit() {
      return this.maxColumns > 0 && this.draftKeys.length >= this.maxColumns;
    },
    draftDiffersFromDefault() {
      return [...this.draftKeys].sort().join() !== [...this.defaultKeys].sort().join();
    },
    limitText() {
      return i18n.t("base", "Choose up to {count} columns.", { count: this.maxColumns });
    },
    // The main column twice as wide as each of the others (`table-layout: fixed`); alone, it
    // takes the table's width.
    // Narrow columns (`narrow`) have a fixed width; with only those, the main column takes the
    // rest.
    mainColumnStyle() {
      const others = this.shownColumns.filter((column) => column.type !== "main" && !column.narrow).length;
      if (others === 0) {
        return null;
      }
      const fixed = this.shownColumns.filter((column) => column.narrow).length * this.cssWidth("--hh-data-table-narrow-column-width") + ((this.showSelect ? 1 : 0) + (this.hasDetails ? 1 : 0)) * this.cssWidth("--hh-data-table-side-column-width") + (this.hasActionsColumn ? this.cssWidth("--hh-data-table-actions-column-width") : 0);
      if (!this.tableWidth || this.tableWidth <= fixed) {
        return { width: `${(200 / (others + 2)).toFixed(4)}%` };
      }
      return { width: `${Math.floor((this.tableWidth - fixed) * 2 / (others + 2))}px` };
    },
    // The row menu's id: modules add entries to it client-side (`registerMenuEntry()`)
    rowMenuId() {
      return `${this.tableId}.row`;
    },
    // A column for the row menus: the table has row actions, or a module registered entries
    hasActionsColumn() {
      return this.actions.length > 0 || getMenuEntries(this.rowMenuId).entries.length > 0;
    },
    pageSizeOptions() {
      return this.pageSizes.map((size) => ({ value: String(size), label: String(size) }));
    },
    // The filters of the chosen columns (a column's `filter`), and those of no column (e.g. the
    // search): a hidden column's filter goes with it.
    shownFilters() {
      const columnFilters = this.columns.map((column) => column.filter).filter(Boolean);
      const chosenFilters = this.activeColumns.map((column) => column.filter).filter(Boolean);
      return this.filters.filter((filter) => !columnFilters.includes(filter.key) || chosenFilters.includes(filter.key));
    },
    actionsById() {
      return Object.fromEntries(this.actions.map((action) => [action.id, action]));
    },
    shownColumns() {
      return this.activeColumns.filter((column) => !this.foldedKeys.includes(column.key));
    },
    foldedColumns() {
      return this.activeColumns.filter((column) => this.foldedKeys.includes(column.key));
    },
    hasDetails() {
      return this.foldedKeys.length > 0;
    },
    colspan() {
      return this.shownColumns.length + (this.showSelect ? 1 : 0) + (this.hasDetails ? 1 : 0) + (this.hasActionsColumn ? 1 : 0);
    },
    filtered() {
      return this.filters.some((filter) => !isDefault(filter, this.values[filter.key]));
    },
    sortParam() {
      if (!this.sortKey) {
        return null;
      }
      return this.sortDescending ? `-${this.sortKey}` : this.sortKey;
    },
    countText() {
      if (this.pages <= 1) {
        const template = this.total === 1 ? this.labels.one : this.labels.other;
        return this.format(template || "{count}", { count: this.total });
      }
      const from = (this.page - 1) * this.pageSize + 1;
      const to = Math.min(this.total, this.page * this.pageSize);
      return this.format(this.labels.range || "{from}–{to} / {total}", { from, to, total: this.total });
    },
    // At most five slots: 1 2 3 4 5, 1 2 3 … 12, 1 … 6 … 12, 1 … 10 11 12 (null = gap).
    pagerSlots() {
      const { page, pages } = this;
      if (pages <= 5) {
        return Array.from({ length: pages }, (_, index) => index + 1);
      }
      if (page <= 3) {
        return [1, 2, 3, null, pages];
      }
      if (page >= pages - 2) {
        return [1, null, pages - 2, pages - 1, pages];
      }
      return [1, null, page, null, pages];
    }
  },
  created() {
    this.requestSeq = 0;
    this.started = false;
    this.uid = ++uid$4;
    this.dialogFocus = null;
  },
  mounted() {
    this.started = true;
    this.fetch();
    if (typeof ResizeObserver !== "undefined" && this.$refs.wrap) {
      this.resizeObserver = new ResizeObserver(() => this.fold());
      this.resizeObserver.observe(this.$refs.wrap);
    }
    this.onRefresh = (evt, data) => {
      if (!data || !data.tableId || data.tableId === this.tableId) {
        const target2 = this.dialogFocus || { ownDialog: false };
        this.dialogFocus = null;
        this.reloadAfterAction(target2);
      }
    };
    events.on(REFRESH_EVENT, this.onRefresh);
  },
  beforeUnmount() {
    this.requestSeq++;
    this.resizeObserver?.disconnect();
    events.off(REFRESH_EVENT, this.onRefresh);
  },
  methods: {
    reload() {
      return this.fetch();
    },
    retry() {
      return this.fetch();
    },
    setFilter(key, value) {
      return this.$refs.filterBar ? this.$refs.filterBar.setFilter(key, value) : false;
    },
    clearFilters() {
      this.$refs.filterBar?.reset();
    },
    onFilterChange(values) {
      this.values = values;
      if (this.started) {
        this.page = 1;
        this.clearSelection();
        this.fetch();
      }
    },
    toggleSort(column) {
      if (this.sortKey !== column.sort) {
        this.sortKey = column.sort;
        this.sortDescending = false;
      } else if (!this.sortDescending) {
        this.sortDescending = true;
      } else {
        this.sortKey = "";
        this.sortDescending = false;
      }
      this.page = 1;
      this.clearSelection();
      this.fetch();
    },
    ariaSort(column) {
      if (!column.sort) {
        return null;
      }
      if (this.sortKey !== column.sort) {
        return "none";
      }
      return this.sortDescending ? "descending" : "ascending";
    },
    sortIcon(column) {
      if (this.sortKey !== column.sort) {
        return "ti-arrows-sort";
      }
      return this.sortDescending ? "ti-arrow-down" : "ti-arrow-up";
    },
    // The label names what a click does next.
    sortLabel(column) {
      if (this.sortKey === column.sort && !this.sortDescending) {
        return i18n.t("base", "{column}, sort descending", { column: column.label });
      }
      if (this.sortKey === column.sort) {
        return i18n.t("base", "{column}, default order", { column: column.label });
      }
      return i18n.t("base", "{column}, sort ascending", { column: column.label });
    },
    goTo(page) {
      if (page < 1 || page > this.pages || page === this.page) {
        return;
      }
      const hiding = page <= 1 && document.activeElement === this.$refs.previous || page >= this.pages && document.activeElement === this.$refs.next;
      this.page = page;
      if (hiding) {
        this.$nextTick(() => focusFirst(this.$el.querySelector('.data-table-pager [aria-current="page"]')));
      }
      this.fetch().then(() => this.$refs.root?.scrollIntoView?.({ block: "start", behavior: "smooth" }));
    },
    setPageSize(size) {
      this.pageSize = PAGE_SIZES.includes(size) ? size : PAGE_SIZES[0];
      try {
        window.localStorage.setItem(this.storageKey(), String(this.pageSize));
      } catch (e) {
      }
      this.page = 1;
      this.fetch();
    },
    storageKey() {
      return `humhub.dataTable.${this.tableId}.pageSize`;
    },
    storedPageSize() {
      try {
        const stored = Number(window.localStorage.getItem(this.storageKey()));
        return PAGE_SIZES.includes(stored) ? stored : PAGE_SIZES[0];
      } catch (e) {
        return PAGE_SIZES[0];
      }
    },
    pageLabel(page) {
      return i18n.t("base", "Page {page}", { page });
    },
    rowName(row) {
      const main = this.columns.find((column) => column.type === "main");
      return main && row.cells[main.key] && row.cells[main.key].text || String(row.id);
    },
    // A label naming the row's record: "Details for Emma Williams".
    rowLabel(message, row) {
      return i18n.t("base", message, { name: this.rowName(row) });
    },
    format(template, params) {
      return String(template).replace(/\{(\w+)\}/g, (match, key) => params[key] !== void 0 ? params[key] : match);
    },
    fetch() {
      const seq = ++this.requestSeq;
      this.loading = true;
      this.error = null;
      const params = {
        ...requestParams(this.shownFilters, this.values),
        page: String(this.page),
        pageSize: String(this.pageSize)
      };
      if (this.sortParam) {
        params.sort = this.sortParam;
      }
      const url2 = this.url + (this.url.includes("?") ? "&" : "?") + new URLSearchParams(params).toString();
      return client.get(url2).then((response) => {
        if (seq !== this.requestSeq) {
          return;
        }
        const results = response.results || [];
        const total = response.total || 0;
        if (!results.length && total > 0 && this.page > 1) {
          this.page = Math.max(1, Math.min(this.page - 1, response.pages || Math.ceil(total / this.pageSize)));
          return this.fetch();
        }
        this.rows = results;
        this.total = total;
        this.pages = response.pages || 0;
        this.page = response.page || this.page;
        this.expanded = {};
        this.loading = false;
        this.$nextTick(() => this.fold());
      }).catch((response) => {
        if (seq !== this.requestSeq) {
          return;
        }
        this.loading = false;
        this.error = response && typeof response.message === "string" && response.message !== "" ? response.message : i18n.t("base", "The list could not be loaded.");
        log.error(response);
      });
    },
    // Folds the columns that no longer fit, the highest priority number first.
    fold() {
      const wrap = this.$refs.wrap;
      if (!wrap || !wrap.clientWidth) {
        return;
      }
      this.tableWidth = wrap.clientWidth;
      const foldable = this.activeColumns.filter((column) => column.type !== "main").sort((a, b) => (b.priority || 1) - (a.priority || 1));
      const width = (columns) => columns.reduce(
        (sum, column) => sum + (COLUMN_WIDTHS[column.type] || 150),
        SIDE_COLUMN_WIDTH * ((this.hasActionsColumn ? 1 : 0) + (this.showSelect ? 1 : 0) + (columns.length < this.activeColumns.length ? 1 : 0))
      );
      const folded = [];
      let shown = [...this.activeColumns];
      for (const column of foldable) {
        if (width(shown) <= wrap.clientWidth) {
          break;
        }
        folded.push(column.key);
        shown = shown.filter((candidate) => candidate !== column);
      }
      const unfolding = this.foldedKeys.filter((key) => !folded.includes(key));
      if (unfolding.length && width(shown) > wrap.clientWidth - FOLD_HYSTERESIS) {
        return;
      }
      if (folded.join() !== this.foldedKeys.join()) {
        this.foldedKeys = folded;
      }
    },
    initialChoice() {
      const keys = this.columns.filter((column) => column.type !== "main").map((column) => column.key);
      if (this.actions.some((action) => action.bulkUrl)) {
        keys.push(SELECT_KEY);
      }
      if (Array.isArray(this.columnChoice)) {
        return this.columnChoice.filter((key) => keys.includes(key));
      }
      const defaults = this.columns.filter((column) => column.type !== "main" && column.visible !== false).map((column) => column.key);
      return this.selectByDefault && keys.includes(SELECT_KEY) ? [SELECT_KEY, ...defaults] : defaults;
    },
    openChooser() {
      this.draftKeys = [...this.chosenKeys];
      this.chooserOpen = true;
    },
    // A switch that can't be turned on: the most columns are chosen.
    isLocked(key) {
      return !this.draftKeys.includes(key) && this.atLimit;
    },
    toggleDraft(key, on) {
      const keys = this.draftKeys.filter((candidate) => candidate !== key);
      this.draftKeys = on ? [...keys, key] : keys;
    },
    resetDraft() {
      this.draftKeys = [...this.defaultKeys];
    },
    // Applies the choice at once and saves it for the user (back to the defaults: `null`).
    saveColumns() {
      const keys = this.choosableColumns.map((column) => column.key).filter((key) => this.draftKeys.includes(key));
      const narrowed = this.columns.filter((column) => column.filter && this.chosenKeys.includes(column.key) && !keys.includes(column.key)).map((column) => this.filters.find((filter) => filter.key === column.filter)).some((filter) => filter && !isDefault(filter, this.values[filter.key]));
      this.chosenKeys = keys;
      if (narrowed) {
        this.page = 1;
        this.fetch();
      }
      this.chooserOpen = false;
      if (!this.showSelect) {
        this.clearSelection();
      }
      this.$nextTick(() => this.fold());
      if (!this.columnsUrl) {
        return Promise.resolve();
      }
      const columns = this.draftDiffersFromDefault ? keys : null;
      return client.put(this.columnsUrl, { data: JSON.stringify({ columns }), contentType: "application/json" }).catch((response) => {
        status("error", this.errorText(response));
        log.error(response);
      });
    },
    isSelected(row) {
      return this.allSelected || this.selected[row.id] !== void 0;
    },
    // A row's checkbox; with Shift every row between the last one clicked and this one.
    onSelect(row, index, event) {
      const on = event.target.checked;
      const rows2 = event.shiftKey && this.lastSelectedIndex !== null ? this.rows.slice(Math.min(this.lastSelectedIndex, index), Math.max(this.lastSelectedIndex, index) + 1) : [row];
      this.setSelected(rows2, on);
      this.lastSelectedIndex = index;
    },
    selectPage(on) {
      this.setSelected(this.rows, on);
    },
    setSelected(rows2, on) {
      const selected = this.allSelected ? Object.fromEntries(this.rows.map((row) => [row.id, row])) : { ...this.selected };
      this.allSelected = false;
      rows2.forEach((row) => {
        if (on) {
          selected[row.id] = row;
        } else {
          delete selected[row.id];
        }
      });
      this.selected = selected;
    },
    clearSelection() {
      this.selected = {};
      this.allSelected = false;
      this.lastSelectedIndex = null;
    },
    // Applies a bulk action to the selection (its ids, or `all` with the list's filters),
    // then reloads the page.
    runBulk(action, count) {
      this.closeMenus();
      if (action.bulkModal) {
        const params = this.allSelected ? new URLSearchParams({ ...requestParams(this.shownFilters, this.values), all: 1 }) : new URLSearchParams(this.bulkIds(action).map((id) => ["ids[]", id]));
        this.rememberDialogFocus({});
        return modal.load(action.bulkUrl + (action.bulkUrl.includes("?") ? "&" : "?") + params.toString());
      }
      const body = count === null ? i18n.t("base", 'Apply "{action}" to all {count} entries?', { action: action.label, count: this.total }) : i18n.t("base", 'Apply "{action}" to {count} selected entries?', { action: action.label, count });
      return modal.confirm({ body, confirmText: action.label }).then((ok) => {
        if (!ok) {
          return null;
        }
        let url2 = action.bulkUrl;
        let data;
        if (this.allSelected) {
          const params = new URLSearchParams(requestParams(this.shownFilters, this.values)).toString();
          url2 += params ? (url2.includes("?") ? "&" : "?") + params : "";
          data = { all: 1 };
        } else {
          data = { ids: this.bulkIds(action) };
        }
        return client.post(url2, { data }).then((response) => {
          if (response && response.message) {
            status("success", response.message);
          }
          return this.reloadAfterAction();
        }).catch((response) => {
          status("error", this.errorText(response));
          log.error(response);
        });
      });
    },
    // A width of `_data-table.scss` (a CSS variable in px or rem) in pixels
    cssWidth(name) {
      if (!this.$el || typeof getComputedStyle === "undefined") {
        return 0;
      }
      const value = getComputedStyle(this.$el).getPropertyValue(name).trim();
      const number = parseFloat(value) || 0;
      return value.endsWith("rem") ? number * (parseFloat(getComputedStyle(document.documentElement).fontSize) || 16) : number;
    },
    // The selected rows offering the bulk action
    bulkIds(action) {
      return Object.values(this.selected).filter((row) => (row.actions || []).some((rowAction) => rowAction.id === action.id)).map((row) => row.id);
    },
    // The first message of a failed answer (`422 {errors: {field: [messages]}}`, also inside
    // the client's error envelope), its `message`, or a general one.
    errorText(response) {
      const errors = response?.errors || response?.error?.errors || response?.response?.errors;
      const first = errors && typeof errors === "object" ? Object.values(errors).flat()[0] : null;
      return first || response?.message || i18n.t("base", "An unexpected error occurred.");
    },
    isExpanded(row) {
      return !!this.expanded[row.id];
    },
    toggleDetails(row) {
      this.expanded = { ...this.expanded, [row.id]: !this.expanded[row.id] };
    },
    detailsId(row) {
      return `${this.tableId}-details-${this.uid}-${row.id}`;
    },
    // The record the row links to: its main cell's URL.
    rowUrl(row) {
      const main = this.columns.find((column) => column.type === "main");
      return main && row.cells[main.key] && row.cells[main.key].url || null;
    },
    // A click on the row opens its record (with Ctrl / Cmd in a new tab); a row without one
    // toggles its details while columns are folded — but never a click on a link or a
    // button inside it. A click beside the checkbox, in its cell, selects the row instead.
    onRowClick(row, event) {
      if (event.target.closest("a, button, input, select, label")) {
        return;
      }
      const selectCell = event.target.closest(".data-table-col-select");
      if (selectCell) {
        selectCell.querySelector("input")?.dispatchEvent(new MouseEvent("click", { bubbles: true, shiftKey: event.shiftKey }));
        return;
      }
      const url2 = this.rowUrl(row);
      if (url2) {
        this.open(url2, event.ctrlKey || event.metaKey);
        return;
      }
      if (this.hasDetails) {
        this.toggleDetails(row);
      }
    },
    open(url2, newTab = false) {
      if (newTab) {
        window.open(url2, "_blank", "noopener");
      } else {
        window.location.assign(url2);
      }
    },
    rowActions(row) {
      return (row.actions || []).map((rowAction) => this.actionsById[rowAction.id] ? { ...this.actionsById[rowAction.id], url: rowAction.url } : null).filter(Boolean);
    },
    // Whether the row's menu has an entry: its actions or a module's entries for it
    hasRowMenu(row) {
      return resolveMenuEntries(this.rowMenuId, this.menuEntries(row), { row }).length > 0;
    },
    menuEntries(row) {
      const entries2 = [];
      const actions = this.rowActions(row);
      actions.forEach((action, index) => {
        if (action.destructive && index > 0 && !actions[index - 1].destructive) {
          entries2.push({ id: `divider-${action.id}`, divider: true, sortOrder: index * 10 - 5 });
        }
        const entry = {
          id: action.id,
          label: action.label,
          icon: action.icon,
          url: action.url,
          sortOrder: index * 10,
          htmlOptions: action.destructive ? { class: "dropdown-item-danger" } : {}
        };
        if (action.kind !== "link" || action.confirm) {
          entry.onClick = () => this.runAction(row, action);
        }
        entries2.push(entry);
      });
      return entries2;
    },
    runAction(row, action, event) {
      if (action.kind === "link" && !action.confirm) {
        return Promise.resolve();
      }
      event?.preventDefault();
      this.closeMenus();
      const confirmed = action.confirm ? modal.confirm({ body: action.confirm, confirmText: action.label }) : Promise.resolve(true);
      return confirmed.then((ok) => {
        if (!ok) {
          return null;
        }
        switch (action.kind) {
          case "modal":
            this.rememberDialogFocus({ rowId: row.id, index: this.rows.findIndex((candidate) => candidate.id === row.id) });
            return modal.load(action.url);
          case "post":
            return this.submitPost(action.url);
          case "request":
            return this.request(row, action);
          default:
            window.location.assign(action.url);
            return null;
        }
      });
    },
    // The ⋮ menu an action was chosen from stays open on its own (its entry handles the click).
    closeMenus() {
      const Dropdown = typeof bootstrap === "undefined" ? null : bootstrap.Dropdown;
      this.$el.querySelectorAll?.('[data-bs-toggle="dropdown"][aria-expanded="true"]').forEach((toggle2) => {
        Dropdown?.getInstance(toggle2)?.hide();
      });
    },
    submitPost(url2) {
      const form = document.createElement("form");
      form.method = "post";
      form.action = url2;
      const param = document.querySelector('meta[name="csrf-param"]')?.getAttribute("content");
      const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute("content");
      if (param && token) {
        const input = document.createElement("input");
        input.type = "hidden";
        input.name = param;
        input.value = token;
        form.appendChild(input);
      }
      document.body.appendChild(form);
      form.submit();
    },
    // Hands the keyboard focus on once an action took the element that held it (docs/ui/keyboard.md,
    // "Moving the focus"). After a row's action: to the ⋮ menu of the row (else its first link or
    // button), else of the row now in its place, else of the last one. After a bulk action (no
    // `rowId`): to the checkbox of the page. Else to the table's title or the table. Only a focus
    // that is lost or still in the closing dialog, not one the user moved on meanwhile. Not
    // `ownDialog`: while a dialog the table did not open is there, it gives the focus back itself.
    handOverFocus({ rowId = null, index = 0, ownDialog = true } = {}) {
      if (!this.$refs.table || !isFocusLost() || !ownDialog && document.body.classList.contains("modal-open")) {
        return;
      }
      const rows2 = rowId === null ? [] : [...this.$refs.table.querySelectorAll("tbody > tr[data-id]")];
      const row = rows2.find((candidate) => candidate.dataset.id === String(rowId)) || rows2[Math.min(index, rows2.length - 1)];
      const targets = row ? [row.querySelector(".data-table-actions-toggle"), ...row.querySelectorAll("a[href], button"), row] : [];
      focusFirst(...targets, this.$refs.pageCheckbox, this.$refs.title, this.$refs.table);
    },
    // Where the focus goes should the form of a dialog this table opened reload it
    // (`humhub:data-table:refresh`), forgotten once the dialog closed without.
    rememberDialogFocus(target2) {
      this.dialogFocus = target2;
      document.getElementById("globalModal")?.addEventListener("hidden.bs.modal", () => {
        if (this.dialogFocus === target2) {
          this.dialogFocus = null;
        }
      }, { once: true });
    },
    // Loads the page again after an action, and clears the selection only then: the selection
    // menu, which may hold the focus or be the trigger of the closing dialog, stays until the
    // focus can be handed on (`target`: see handOverFocus()).
    reloadAfterAction(target2 = {}) {
      return this.fetch().then(() => {
        this.clearSelection();
        return this.$nextTick();
      }).then(() => this.handOverFocus(target2));
    },
    request(row, action) {
      this.busy = { ...this.busy, [row.id]: true };
      return client.post(action.url).then((response) => {
        const index = this.rows.findIndex((candidate) => candidate.id === row.id);
        let changed2 = Promise.resolve();
        if (response && response.removed) {
          this.rows = this.rows.filter((candidate) => candidate.id !== row.id);
          this.total = Math.max(0, this.total - 1);
          if (!this.rows.length && this.total > 0) {
            this.page = Math.max(1, this.page - 1);
            changed2 = this.fetch();
          }
        } else if (response && response.row) {
          if (index !== -1) {
            this.rows.splice(index, 1, response.row);
          }
        } else {
          changed2 = this.fetch();
        }
        changed2.then(() => this.$nextTick(() => this.handOverFocus({ rowId: row.id, index })));
        if (response && response.message) {
          status("success", response.message);
        }
        this.$el.dispatchEvent(new CustomEvent(ROW_ACTION_EVENT, {
          bubbles: true,
          detail: { tableId: this.tableId, actionId: action.id, rowId: row.id, response }
        }));
      }).catch((response) => {
        status("error", this.errorText(response));
        log.error(response);
      }).finally(() => {
        const busy = { ...this.busy };
        delete busy[row.id];
        this.busy = busy;
      });
    }
  }
};
const _hoisted_1$q = ["id", "aria-labelledby"];
const _hoisted_2$m = {
  key: 0,
  class: "card-header"
};
const _hoisted_3$i = ["href", "aria-label", "title"];
const _hoisted_4$g = ["aria-label", "title"];
const _hoisted_5$c = {
  class: "visually-hidden",
  role: "status"
};
const _hoisted_6$b = { class: "card-body" };
const _hoisted_7$9 = {
  ref: "wrap",
  class: "data-table-wrap"
};
const _hoisted_8$8 = ["aria-label", "aria-busy"];
const _hoisted_9$6 = {
  key: 0,
  class: "data-table-col-select"
};
const _hoisted_10$6 = {
  key: 1,
  class: "data-table-col-details"
};
const _hoisted_11$5 = {
  key: 2,
  class: "data-table-col-actions"
};
const _hoisted_12$5 = {
  key: 0,
  class: "data-table-col-select"
};
const _hoisted_13$3 = ["checked", ".indeterminate", "disabled", "aria-label"];
const _hoisted_14$3 = ["aria-sort"];
const _hoisted_15$3 = ["aria-label", "onClick"];
const _hoisted_16$3 = {
  key: 1,
  class: "data-table-col-details"
};
const _hoisted_17$3 = { class: "visually-hidden" };
const _hoisted_18$3 = {
  key: 2,
  class: "data-table-col-actions"
};
const _hoisted_19$3 = { class: "visually-hidden" };
const _hoisted_20$3 = { key: 0 };
const _hoisted_21$3 = {
  key: 0,
  class: "data-table-col-select"
};
const _hoisted_22$2 = {
  key: 0,
  class: "data-table-main"
};
const _hoisted_23$2 = {
  key: 1,
  class: "placeholder col-6"
};
const _hoisted_24$1 = {
  key: 1,
  class: "data-table-col-details"
};
const _hoisted_25$1 = {
  key: 2,
  class: "data-table-col-actions"
};
const _hoisted_26$1 = { key: 1 };
const _hoisted_27$1 = { class: "data-table-message" };
const _hoisted_28$1 = ["colspan"];
const _hoisted_29 = { role: "alert" };
const _hoisted_30 = { role: "status" };
const _hoisted_31 = { key: 2 };
const _hoisted_32 = ["data-id", "onClick"];
const _hoisted_33 = {
  key: 0,
  class: "data-table-col-select"
};
const _hoisted_34 = ["checked", "aria-label", "onClick"];
const _hoisted_35 = {
  key: 1,
  class: "data-table-col-details"
};
const _hoisted_36 = ["aria-expanded", "aria-controls", "aria-label", "onClick"];
const _hoisted_37 = ["id"];
const _hoisted_38 = ["colspan"];
const _hoisted_39 = {
  key: 1,
  class: "alert alert-danger data-table-error",
  role: "alert"
};
const _hoisted_40 = {
  key: 1,
  class: "card-footer data-table-footer"
};
const _hoisted_41 = {
  class: "data-table-count",
  role: "status"
};
const _hoisted_42 = ["aria-label"];
const _hoisted_43 = { class: "pagination" };
const _hoisted_44 = ["aria-label", "disabled"];
const _hoisted_45 = {
  key: 0,
  class: "page-link",
  "aria-hidden": "true"
};
const _hoisted_46 = ["aria-current", "aria-label", "onClick"];
const _hoisted_47 = ["aria-label", "disabled"];
const _hoisted_48 = {
  key: 0,
  class: "data-table-columns-limit"
};
const _hoisted_49 = { class: "list-group data-table-columns-list" };
const _hoisted_50 = { class: "data-table-columns-label" };
const _hoisted_51 = {
  key: 0,
  class: "form-text data-table-columns-folded"
};
const _hoisted_52 = { class: "form-check form-switch" };
const _hoisted_53 = ["id", "checked", "disabled", "onChange"];
const _hoisted_54 = ["disabled"];
function _sfc_render$u(_ctx, _cache, $props, $setup, $data, $options) {
  const _component_DropdownMenu = resolveComponent("DropdownMenu");
  const _component_HeaderActions = resolveComponent("HeaderActions");
  const _component_FilterBar = resolveComponent("FilterBar");
  const _component_TableCell = resolveComponent("TableCell");
  const _component_FilterSelect = resolveComponent("FilterSelect");
  const _component_UiModal = resolveComponent("UiModal");
  return openBlock(), createElementBlock("section", {
    id: $props.tableId,
    ref: "root",
    class: normalizeClass(["content-card data-table", $props.embedded ? "data-table-embedded" : "card"]),
    "aria-labelledby": $props.title ? $options.titleId : null
  }, [
    $props.title || $props.backUrl || $props.headerActions.length || $props.headerMenu.length || $options.hasChooser || $options.hasBulk ? (openBlock(), createElementBlock("div", _hoisted_2$m, [
      $props.backUrl ? (openBlock(), createElementBlock("a", {
        key: 0,
        href: $props.backUrl,
        class: "card-back btn btn-ghost btn-icon-only",
        "aria-label": $props.backLabel || $options.texts.back,
        title: $props.backLabel || $options.texts.back
      }, [..._cache[12] || (_cache[12] = [
        createElementVNode(
          "i",
          {
            class: "ti ti-arrow-left",
            "aria-hidden": "true"
          },
          null,
          -1
          /* CACHED */
        )
      ])], 8, _hoisted_3$i)) : createCommentVNode("v-if", true),
      $props.title ? (openBlock(), createBlock(resolveDynamicComponent($props.embedded ? "h3" : "h2"), {
        key: 1,
        id: $options.titleId,
        ref: "title",
        class: "card-title"
      }, {
        default: withCtx(() => [
          createTextVNode(
            toDisplayString($props.title),
            1
            /* TEXT */
          )
        ]),
        _: 1
        /* STABLE */
      }, 8, ["id"])) : createCommentVNode("v-if", true),
      createVNode(_component_HeaderActions, {
        actions: $props.headerActions,
        menu: $options.selectedCount ? [] : $props.headerMenu,
        "root-class": "card-header-actions",
        "tool-variant": "ghost"
      }, {
        end: withCtx(() => [
          createCommentVNode(" While rows are selected, the ⋮ is the selection menu with the count "),
          $options.selectedCount ? (openBlock(), createBlock(_component_DropdownMenu, {
            key: 0,
            "menu-id": `${$props.tableId}.bulk`,
            entries: $options.bulkEntries,
            "toggle-aria-label": $options.selectionLabel,
            "toggle-title": $options.selectionLabel,
            "toggle-class": "btn btn-secondary data-table-bulk-toggle",
            "root-class": "data-table-bulk list-unstyled m-0"
          }, {
            toggle: withCtx(() => [
              createTextVNode(
                toDisplayString($options.selectedCount),
                1
                /* TEXT */
              ),
              _cache[14] || (_cache[14] = createElementVNode(
                "i",
                {
                  class: "ti ti-dots-vertical",
                  "aria-hidden": "true"
                },
                null,
                -1
                /* CACHED */
              ))
            ]),
            _: 1
            /* STABLE */
          }, 8, ["menu-id", "entries", "toggle-aria-label", "toggle-title"])) : createCommentVNode("v-if", true)
        ]),
        default: withCtx(() => [
          $options.hasChooser ? (openBlock(), createElementBlock("button", {
            key: 0,
            type: "button",
            class: "btn btn-ghost btn-icon-only data-table-columns-toggle",
            "aria-label": $options.texts.columns,
            title: $options.texts.columns,
            onClick: _cache[0] || (_cache[0] = (...args) => $options.openChooser && $options.openChooser(...args))
          }, [..._cache[13] || (_cache[13] = [
            createElementVNode(
              "i",
              {
                class: "ti ti-layout-columns",
                "aria-hidden": "true"
              },
              null,
              -1
              /* CACHED */
            )
          ])], 8, _hoisted_4$g)) : createCommentVNode("v-if", true)
        ]),
        _: 1
        /* STABLE */
      }, 8, ["actions", "menu"]),
      createElementVNode(
        "span",
        _hoisted_5$c,
        toDisplayString($options.selectedCount ? $options.selectionLabel : ""),
        1
        /* TEXT */
      )
    ])) : createCommentVNode("v-if", true),
    createElementVNode("div", _hoisted_6$b, [
      $options.shownFilters.length ? (openBlock(), createBlock(_component_FilterBar, {
        key: 0,
        ref: "filterBar",
        "model-value": $data.values,
        filters: $options.shownFilters,
        "sync-url": $props.syncUrl,
        "id-prefix": `${$props.tableId}-filter`,
        "onUpdate:modelValue": $options.onFilterChange
      }, null, 8, ["model-value", "filters", "sync-url", "id-prefix", "onUpdate:modelValue"])) : createCommentVNode("v-if", true),
      createElementVNode(
        "div",
        _hoisted_7$9,
        [
          createElementVNode("table", {
            ref: "table",
            class: normalizeClass(["table table-hover", { "is-loading": $data.loading && $data.rows.length > 0 }]),
            "aria-label": $props.label,
            "aria-busy": $data.loading ? "true" : "false"
          }, [
            createElementVNode("colgroup", null, [
              $options.showSelect ? (openBlock(), createElementBlock("col", _hoisted_9$6)) : createCommentVNode("v-if", true),
              (openBlock(true), createElementBlock(
                Fragment,
                null,
                renderList($options.shownColumns, (column) => {
                  return openBlock(), createElementBlock(
                    "col",
                    {
                      key: column.key,
                      class: normalizeClass([`data-table-col-${column.type}`, { "data-table-col-narrow": column.narrow }]),
                      style: normalizeStyle(column.type === "main" ? $options.mainColumnStyle : null)
                    },
                    null,
                    6
                    /* CLASS, STYLE */
                  );
                }),
                128
                /* KEYED_FRAGMENT */
              )),
              $options.hasDetails ? (openBlock(), createElementBlock("col", _hoisted_10$6)) : createCommentVNode("v-if", true),
              $options.hasActionsColumn ? (openBlock(), createElementBlock("col", _hoisted_11$5)) : createCommentVNode("v-if", true)
            ]),
            createElementVNode("thead", null, [
              createElementVNode("tr", null, [
                $options.showSelect ? (openBlock(), createElementBlock("th", _hoisted_12$5, [
                  createElementVNode("input", {
                    class: "form-check-input",
                    type: "checkbox",
                    checked: $options.pageSelected === "all",
                    ".indeterminate": $options.pageSelected === "some",
                    ref: "pageCheckbox",
                    disabled: !$data.rows.length,
                    "aria-label": $options.texts.selectPage,
                    onChange: _cache[1] || (_cache[1] = ($event) => $options.selectPage($event.target.checked))
                  }, null, 40, _hoisted_13$3)
                ])) : createCommentVNode("v-if", true),
                (openBlock(true), createElementBlock(
                  Fragment,
                  null,
                  renderList($options.shownColumns, (column) => {
                    return openBlock(), createElementBlock("th", {
                      key: column.key,
                      scope: "col",
                      class: normalizeClass([`data-table-col-${column.type}`, { "data-table-col-narrow": column.narrow }]),
                      "aria-sort": $options.ariaSort(column)
                    }, [
                      column.sort ? (openBlock(), createElementBlock("button", {
                        key: 0,
                        type: "button",
                        class: normalizeClass(["data-table-sort", { active: $data.sortKey === column.sort }]),
                        "aria-label": $options.sortLabel(column),
                        onClick: ($event) => $options.toggleSort(column)
                      }, [
                        createTextVNode(
                          toDisplayString(column.label),
                          1
                          /* TEXT */
                        ),
                        createElementVNode(
                          "i",
                          {
                            class: normalizeClass(["ti", $options.sortIcon(column)]),
                            "aria-hidden": "true"
                          },
                          null,
                          2
                          /* CLASS */
                        )
                      ], 10, _hoisted_15$3)) : (openBlock(), createElementBlock(
                        Fragment,
                        { key: 1 },
                        [
                          createTextVNode(
                            toDisplayString(column.label),
                            1
                            /* TEXT */
                          )
                        ],
                        64
                        /* STABLE_FRAGMENT */
                      ))
                    ], 10, _hoisted_14$3);
                  }),
                  128
                  /* KEYED_FRAGMENT */
                )),
                $options.hasDetails ? (openBlock(), createElementBlock("th", _hoisted_16$3, [
                  createElementVNode(
                    "span",
                    _hoisted_17$3,
                    toDisplayString($options.texts.details),
                    1
                    /* TEXT */
                  )
                ])) : createCommentVNode("v-if", true),
                $options.hasActionsColumn ? (openBlock(), createElementBlock("th", _hoisted_18$3, [
                  createElementVNode(
                    "span",
                    _hoisted_19$3,
                    toDisplayString($options.texts.actions),
                    1
                    /* TEXT */
                  )
                ])) : createCommentVNode("v-if", true)
              ])
            ]),
            $data.loading && !$data.rows.length && !$data.error ? (openBlock(), createElementBlock("tbody", _hoisted_20$3, [
              (openBlock(true), createElementBlock(
                Fragment,
                null,
                renderList($props.skeletonCount, (index) => {
                  return openBlock(), createElementBlock("tr", {
                    key: index,
                    class: "data-table-skeleton placeholder-glow",
                    "aria-hidden": "true"
                  }, [
                    $options.showSelect ? (openBlock(), createElementBlock("td", _hoisted_21$3)) : createCommentVNode("v-if", true),
                    (openBlock(true), createElementBlock(
                      Fragment,
                      null,
                      renderList($options.shownColumns, (column) => {
                        return openBlock(), createElementBlock(
                          "td",
                          {
                            key: column.key,
                            class: normalizeClass(`data-table-col-${column.type}`)
                          },
                          [
                            column.type === "main" ? (openBlock(), createElementBlock("div", _hoisted_22$2, [..._cache[15] || (_cache[15] = [
                              createElementVNode(
                                "span",
                                { class: "placeholder data-table-main-image" },
                                null,
                                -1
                                /* CACHED */
                              ),
                              createElementVNode(
                                "span",
                                { class: "data-table-main-text" },
                                [
                                  createElementVNode("span", { class: "placeholder col-8" }),
                                  createElementVNode("span", { class: "placeholder placeholder-sm col-6" })
                                ],
                                -1
                                /* CACHED */
                              )
                            ])])) : (openBlock(), createElementBlock("span", _hoisted_23$2))
                          ],
                          2
                          /* CLASS */
                        );
                      }),
                      128
                      /* KEYED_FRAGMENT */
                    )),
                    $options.hasDetails ? (openBlock(), createElementBlock("td", _hoisted_24$1)) : createCommentVNode("v-if", true),
                    $options.hasActionsColumn ? (openBlock(), createElementBlock("td", _hoisted_25$1)) : createCommentVNode("v-if", true)
                  ]);
                }),
                128
                /* KEYED_FRAGMENT */
              ))
            ])) : !$data.rows.length ? (openBlock(), createElementBlock("tbody", _hoisted_26$1, [
              createElementVNode("tr", _hoisted_27$1, [
                createElementVNode("td", { colspan: $options.colspan }, [
                  $data.error ? (openBlock(), createElementBlock(
                    Fragment,
                    { key: 0 },
                    [
                      createElementVNode(
                        "span",
                        _hoisted_29,
                        toDisplayString($data.error),
                        1
                        /* TEXT */
                      ),
                      createElementVNode(
                        "button",
                        {
                          type: "button",
                          class: "btn btn-link btn-sm",
                          onClick: _cache[2] || (_cache[2] = (...args) => $options.retry && $options.retry(...args))
                        },
                        toDisplayString($options.texts.retry),
                        1
                        /* TEXT */
                      )
                    ],
                    64
                    /* STABLE_FRAGMENT */
                  )) : (openBlock(), createElementBlock(
                    Fragment,
                    { key: 1 },
                    [
                      createElementVNode(
                        "span",
                        _hoisted_30,
                        toDisplayString($options.texts.empty),
                        1
                        /* TEXT */
                      ),
                      $options.filtered ? (openBlock(), createElementBlock(
                        "button",
                        {
                          key: 0,
                          type: "button",
                          class: "btn btn-link btn-sm",
                          onClick: _cache[3] || (_cache[3] = (...args) => $options.clearFilters && $options.clearFilters(...args))
                        },
                        toDisplayString($options.texts.clearFilters),
                        1
                        /* TEXT */
                      )) : createCommentVNode("v-if", true)
                    ],
                    64
                    /* STABLE_FRAGMENT */
                  ))
                ], 8, _hoisted_28$1)
              ])
            ])) : (openBlock(), createElementBlock("tbody", _hoisted_31, [
              (openBlock(true), createElementBlock(
                Fragment,
                null,
                renderList($data.rows, (row, index) => {
                  return openBlock(), createElementBlock(
                    Fragment,
                    {
                      key: row.id
                    },
                    [
                      createElementVNode("tr", {
                        class: normalizeClass({ "is-expanded": $options.isExpanded(row), "is-busy": $data.busy[row.id], "table-active": $options.isSelected(row), "data-table-row-link": !!$options.rowUrl(row), "data-table-row-toggle": !$options.rowUrl(row) && $options.hasDetails }),
                        "data-id": row.id,
                        onClick: ($event) => $options.onRowClick(row, $event)
                      }, [
                        $options.showSelect ? (openBlock(), createElementBlock("td", _hoisted_33, [
                          createElementVNode("input", {
                            class: "form-check-input",
                            type: "checkbox",
                            checked: $options.isSelected(row),
                            "aria-label": $options.rowLabel("Select {name}", row),
                            onClick: ($event) => $options.onSelect(row, index, $event)
                          }, null, 8, _hoisted_34)
                        ])) : createCommentVNode("v-if", true),
                        (openBlock(true), createElementBlock(
                          Fragment,
                          null,
                          renderList($options.shownColumns, (column) => {
                            return openBlock(), createBlock(resolveDynamicComponent(column.type === "main" ? "th" : "td"), {
                              key: column.key,
                              scope: column.type === "main" ? "row" : null,
                              class: normalizeClass([`data-table-col-${column.type}`, { "data-table-col-narrow": column.narrow }])
                            }, {
                              default: withCtx(() => [
                                row.cells[column.key] !== void 0 ? (openBlock(), createBlock(_component_TableCell, {
                                  key: 0,
                                  column,
                                  cell: row.cells[column.key],
                                  onFilter: $options.setFilter
                                }, null, 8, ["column", "cell", "onFilter"])) : createCommentVNode("v-if", true)
                              ]),
                              _: 2
                              /* DYNAMIC */
                            }, 1032, ["scope", "class"]);
                          }),
                          128
                          /* KEYED_FRAGMENT */
                        )),
                        $options.hasDetails ? (openBlock(), createElementBlock("td", _hoisted_35, [
                          createElementVNode("button", {
                            type: "button",
                            class: "btn btn-ghost btn-icon-only btn-sm data-table-details-toggle",
                            "aria-expanded": $options.isExpanded(row) ? "true" : "false",
                            "aria-controls": $options.detailsId(row),
                            "aria-label": $options.rowLabel("Details for {name}", row),
                            onClick: withModifiers(($event) => $options.toggleDetails(row), ["stop"])
                          }, [
                            createElementVNode(
                              "i",
                              {
                                class: normalizeClass(["ti", $options.isExpanded(row) ? "ti-chevron-up" : "ti-chevron-down"]),
                                "aria-hidden": "true"
                              },
                              null,
                              2
                              /* CLASS */
                            )
                          ], 8, _hoisted_36)
                        ])) : createCommentVNode("v-if", true),
                        $options.hasActionsColumn ? (openBlock(), createElementBlock("td", {
                          key: 2,
                          class: "data-table-col-actions",
                          onClick: _cache[4] || (_cache[4] = withModifiers(() => {
                          }, ["stop"]))
                        }, [
                          $options.hasRowMenu(row) ? (openBlock(), createBlock(_component_DropdownMenu, {
                            key: 0,
                            "menu-id": $options.rowMenuId,
                            entries: $options.menuEntries(row),
                            context: { row },
                            "toggle-aria-label": $options.rowLabel("More actions for {name}", row),
                            "toggle-title": $options.texts.actions,
                            "toggle-class": "btn btn-ghost btn-icon-only data-table-actions-toggle",
                            "root-class": "data-table-actions-menu list-unstyled m-0"
                          }, {
                            toggle: withCtx(() => [..._cache[16] || (_cache[16] = [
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
                          }, 8, ["menu-id", "entries", "context", "toggle-aria-label", "toggle-title"])) : createCommentVNode("v-if", true)
                        ])) : createCommentVNode("v-if", true)
                      ], 10, _hoisted_32),
                      $options.hasDetails && $options.isExpanded(row) ? (openBlock(), createElementBlock("tr", {
                        key: 0,
                        id: $options.detailsId(row),
                        class: "data-table-row-details"
                      }, [
                        createElementVNode("td", { colspan: $options.colspan }, [
                          createElementVNode("dl", null, [
                            (openBlock(true), createElementBlock(
                              Fragment,
                              null,
                              renderList($options.foldedColumns, (column) => {
                                return openBlock(), createElementBlock(
                                  Fragment,
                                  {
                                    key: column.key
                                  },
                                  [
                                    row.cells[column.key] !== void 0 ? (openBlock(), createElementBlock(
                                      Fragment,
                                      { key: 0 },
                                      [
                                        createElementVNode(
                                          "dt",
                                          null,
                                          toDisplayString(column.label),
                                          1
                                          /* TEXT */
                                        ),
                                        createElementVNode("dd", null, [
                                          createVNode(_component_TableCell, {
                                            column,
                                            cell: row.cells[column.key],
                                            onFilter: $options.setFilter
                                          }, null, 8, ["column", "cell", "onFilter"])
                                        ])
                                      ],
                                      64
                                      /* STABLE_FRAGMENT */
                                    )) : createCommentVNode("v-if", true)
                                  ],
                                  64
                                  /* STABLE_FRAGMENT */
                                );
                              }),
                              128
                              /* KEYED_FRAGMENT */
                            ))
                          ])
                        ], 8, _hoisted_38)
                      ], 8, _hoisted_37)) : createCommentVNode("v-if", true)
                    ],
                    64
                    /* STABLE_FRAGMENT */
                  );
                }),
                128
                /* KEYED_FRAGMENT */
              ))
            ]))
          ], 10, _hoisted_8$8)
        ],
        512
        /* NEED_PATCH */
      ),
      $data.error && $data.rows.length ? (openBlock(), createElementBlock("div", _hoisted_39, [
        createTextVNode(
          toDisplayString($data.error) + " ",
          1
          /* TEXT */
        ),
        createElementVNode(
          "button",
          {
            type: "button",
            class: "btn btn-link btn-sm",
            onClick: _cache[5] || (_cache[5] = (...args) => $options.retry && $options.retry(...args))
          },
          toDisplayString($options.texts.retry),
          1
          /* TEXT */
        )
      ])) : createCommentVNode("v-if", true)
    ]),
    $data.total > 0 ? (openBlock(), createElementBlock("div", _hoisted_40, [
      createElementVNode(
        "span",
        _hoisted_41,
        toDisplayString($options.countText),
        1
        /* TEXT */
      ),
      $data.pages > 1 ? (openBlock(), createElementBlock("nav", {
        key: 0,
        class: "data-table-pager",
        "aria-label": $options.texts.pages
      }, [
        createElementVNode("ul", _hoisted_43, [
          createElementVNode(
            "li",
            {
              class: normalizeClass(["page-item", { invisible: $data.page <= 1 }])
            },
            [
              createElementVNode("button", {
                ref: "previous",
                type: "button",
                class: "page-link",
                "aria-label": $options.texts.previous,
                disabled: $data.page <= 1,
                onClick: _cache[6] || (_cache[6] = ($event) => $options.goTo($data.page - 1))
              }, [..._cache[17] || (_cache[17] = [
                createElementVNode(
                  "i",
                  {
                    class: "ti ti-chevron-left",
                    "aria-hidden": "true"
                  },
                  null,
                  -1
                  /* CACHED */
                )
              ])], 8, _hoisted_44)
            ],
            2
            /* CLASS */
          ),
          (openBlock(true), createElementBlock(
            Fragment,
            null,
            renderList($options.pagerSlots, (slot, index) => {
              return openBlock(), createElementBlock(
                "li",
                {
                  key: index,
                  class: normalizeClass(["page-item", { active: slot === $data.page, disabled: slot === null }])
                },
                [
                  slot === null ? (openBlock(), createElementBlock("span", _hoisted_45, "…")) : (openBlock(), createElementBlock("button", {
                    key: 1,
                    type: "button",
                    class: "page-link",
                    "aria-current": slot === $data.page ? "page" : null,
                    "aria-label": $options.pageLabel(slot),
                    onClick: ($event) => $options.goTo(slot)
                  }, toDisplayString(slot), 9, _hoisted_46))
                ],
                2
                /* CLASS */
              );
            }),
            128
            /* KEYED_FRAGMENT */
          )),
          createElementVNode(
            "li",
            {
              class: normalizeClass(["page-item", { invisible: $data.page >= $data.pages }])
            },
            [
              createElementVNode("button", {
                ref: "next",
                type: "button",
                class: "page-link",
                "aria-label": $options.texts.next,
                disabled: $data.page >= $data.pages,
                onClick: _cache[7] || (_cache[7] = ($event) => $options.goTo($data.page + 1))
              }, [..._cache[18] || (_cache[18] = [
                createElementVNode(
                  "i",
                  {
                    class: "ti ti-chevron-right",
                    "aria-hidden": "true"
                  },
                  null,
                  -1
                  /* CACHED */
                )
              ])], 8, _hoisted_47)
            ],
            2
            /* CLASS */
          )
        ])
      ], 8, _hoisted_42)) : createCommentVNode("v-if", true),
      $data.total > $data.pageSizes[0] ? (openBlock(), createBlock(_component_FilterSelect, {
        key: 1,
        class: "data-table-page-size",
        "model-value": String($data.pageSize),
        options: $options.pageSizeOptions,
        label: $options.texts.rowsPerPage,
        title: $options.texts.rowsPerPage,
        clearable: false,
        "drop-up": "",
        "onUpdate:modelValue": _cache[8] || (_cache[8] = ($event) => $options.setPageSize(Number($event)))
      }, null, 8, ["model-value", "options", "label", "title"])) : createCommentVNode("v-if", true)
    ])) : createCommentVNode("v-if", true),
    $options.hasChooser ? (openBlock(), createBlock(_component_UiModal, {
      key: 2,
      show: $data.chooserOpen,
      title: $options.texts.columns,
      "dialog-class": "data-table-columns",
      "onUpdate:show": _cache[11] || (_cache[11] = ($event) => $data.chooserOpen = $event)
    }, {
      footer: withCtx(() => [
        createElementVNode("button", {
          type: "button",
          class: "btn btn-light data-table-columns-reset",
          disabled: !$options.draftDiffersFromDefault,
          onClick: _cache[9] || (_cache[9] = (...args) => $options.resetDraft && $options.resetDraft(...args))
        }, toDisplayString($options.texts.reset), 9, _hoisted_54),
        createElementVNode(
          "button",
          {
            type: "button",
            class: "btn btn-primary data-table-columns-save",
            onClick: _cache[10] || (_cache[10] = (...args) => $options.saveColumns && $options.saveColumns(...args))
          },
          toDisplayString($options.texts.save),
          1
          /* TEXT */
        )
      ]),
      default: withCtx(() => [
        $props.maxColumns ? (openBlock(), createElementBlock(
          "p",
          _hoisted_48,
          toDisplayString($options.limitText),
          1
          /* TEXT */
        )) : createCommentVNode("v-if", true),
        createElementVNode("div", _hoisted_49, [
          (openBlock(true), createElementBlock(
            Fragment,
            null,
            renderList($options.choosableColumns, (column) => {
              return openBlock(), createElementBlock(
                "label",
                {
                  key: column.key,
                  class: normalizeClass(["list-group-item data-table-columns-option", { disabled: $options.isLocked(column.key) }])
                },
                [
                  createElementVNode("span", _hoisted_50, [
                    createTextVNode(
                      toDisplayString(column.label) + " ",
                      1
                      /* TEXT */
                    ),
                    $data.draftKeys.includes(column.key) && $data.foldedKeys.includes(column.key) ? (openBlock(), createElementBlock(
                      "span",
                      _hoisted_51,
                      toDisplayString($options.texts.hiddenAtWidth),
                      1
                      /* TEXT */
                    )) : createCommentVNode("v-if", true)
                  ]),
                  createElementVNode("span", _hoisted_52, [
                    createElementVNode("input", {
                      id: `${$props.tableId}-column-${column.key}`,
                      class: "form-check-input",
                      type: "checkbox",
                      role: "switch",
                      checked: $data.draftKeys.includes(column.key),
                      disabled: $options.isLocked(column.key),
                      onChange: ($event) => $options.toggleDraft(column.key, $event.target.checked)
                    }, null, 40, _hoisted_53)
                  ])
                ],
                2
                /* CLASS */
              );
            }),
            128
            /* KEYED_FRAGMENT */
          ))
        ])
      ]),
      _: 1
      /* STABLE */
    }, 8, ["show", "title"])) : createCommentVNode("v-if", true)
  ], 10, _hoisted_1$q);
}
const __hhComponent$u = /* @__PURE__ */ _export_sfc(_sfc_main$u, [["render", _sfc_render$u]]);
__hhComponent$u.__hhMeta = { "i18n": ["base"], "uses": ["dropdown-menu", "filter-bar", "filter-control", "filter-date-range", "filter-picker", "filter-select", "header-actions", "table-cell", "ui-modal"] };
const carriesFiles = (event) => Array.prototype.includes.call(event.dataTransfer?.types || [], "Files");
const _sfc_main$t = {
  name: "DropZone",
  props: {
    accept: { type: Boolean, default: true },
    label: { type: String, default: null },
    refusedLabel: { type: String, default: null }
  },
  emits: ["drop"],
  data() {
    return { depth: 0 };
  },
  computed: {
    active() {
      return this.depth > 0;
    },
    text() {
      return this.accept ? this.label || i18n.t("base", "Drop files here to upload them") : this.refusedLabel || i18n.t("base", "Files cannot be uploaded here");
    }
  },
  methods: {
    onEnter(event) {
      if (carriesFiles(event)) {
        this.depth++;
      }
    },
    onLeave(event) {
      if (!carriesFiles(event) || this.depth === 0) {
        return;
      }
      const to = event.relatedTarget;
      this.depth = to instanceof Node && !this.$el.contains(to) ? 0 : this.depth - 1;
    },
    onOver(event) {
      if (!carriesFiles(event)) {
        return;
      }
      event.preventDefault();
      if (event.dataTransfer) {
        event.dataTransfer.dropEffect = this.accept ? "copy" : "none";
      }
    },
    reset() {
      this.depth = 0;
    },
    onDrop(event) {
      if (!carriesFiles(event)) {
        return;
      }
      event.preventDefault();
      if (this.accept && event.dataTransfer.files.length) {
        this.$emit("drop", event.dataTransfer.files, event);
      }
    }
  }
};
const _hoisted_1$p = { class: "drop-zone-label" };
function _sfc_render$t(_ctx, _cache, $props, $setup, $data, $options) {
  return openBlock(), createElementBlock(
    "div",
    {
      class: "drop-zone",
      onDragenterCapture: _cache[0] || (_cache[0] = (...args) => $options.onEnter && $options.onEnter(...args)),
      onDragleaveCapture: _cache[1] || (_cache[1] = (...args) => $options.onLeave && $options.onLeave(...args)),
      onDragover: _cache[2] || (_cache[2] = (...args) => $options.onOver && $options.onOver(...args)),
      onDropCapture: _cache[3] || (_cache[3] = (...args) => $options.reset && $options.reset(...args)),
      onDrop: _cache[4] || (_cache[4] = (...args) => $options.onDrop && $options.onDrop(...args))
    },
    [
      renderSlot(_ctx.$slots, "default"),
      createVNode(Transition, { name: "drop-zone-fade" }, {
        default: withCtx(() => [
          $options.active ? (openBlock(), createElementBlock(
            "div",
            {
              key: 0,
              class: normalizeClass(["drop-zone-overlay", { "is-refused": !$props.accept }]),
              "aria-hidden": "true"
            },
            [
              createElementVNode("span", _hoisted_1$p, [
                createElementVNode(
                  "i",
                  {
                    class: normalizeClass(["ti", $props.accept ? "ti-upload" : "ti-ban"])
                  },
                  null,
                  2
                  /* CLASS */
                ),
                createTextVNode(
                  toDisplayString($options.text),
                  1
                  /* TEXT */
                )
              ])
            ],
            2
            /* CLASS */
          )) : createCommentVNode("v-if", true)
        ]),
        _: 1
        /* STABLE */
      })
    ],
    32
    /* NEED_HYDRATION */
  );
}
const __hhComponent$t = /* @__PURE__ */ _export_sfc(_sfc_main$t, [["render", _sfc_render$t]]);
__hhComponent$t.__hhMeta = { "i18n": ["base"], "uses": [] };
const _sfc_main$s = {
  name: "EntityCardSkeleton",
  props: {
    cover: { type: String, default: "banner", validator: (value) => ["banner", "plain", "media", "none"].includes(value) },
    subtitle: { type: Boolean, default: true },
    lines: { type: Number, default: 2 },
    showTags: { type: Boolean, default: false },
    icon: { type: Boolean, default: true }
  }
};
const _hoisted_1$o = {
  class: "card entity-card entity-card-skeleton placeholder-glow",
  "aria-hidden": "true"
};
const _hoisted_2$l = {
  key: 0,
  class: "entity-card-cover entity-card-cover-media placeholder"
};
const _hoisted_3$h = { class: "entity-card-header" };
const _hoisted_4$f = {
  key: 0,
  class: "placeholder entity-card-skeleton-subtitle"
};
const _hoisted_5$b = { class: "entity-card-body" };
const _hoisted_6$a = {
  key: 2,
  class: "entity-card-tags"
};
const _hoisted_7$8 = { class: "entity-card-footer" };
const _hoisted_8$7 = {
  key: 0,
  class: "placeholder entity-card-skeleton-icon"
};
function _sfc_render$s(_ctx, _cache, $props, $setup, $data, $options) {
  return openBlock(), createElementBlock("div", _hoisted_1$o, [
    $props.cover === "media" ? (openBlock(), createElementBlock("div", _hoisted_2$l)) : $props.cover !== "none" ? (openBlock(), createElementBlock(
      "div",
      {
        key: 1,
        class: normalizeClass(["entity-card-cover", { "entity-card-cover-plain": $props.cover === "plain" }])
      },
      [
        createElementVNode(
          "span",
          {
            class: normalizeClass(["placeholder", $props.cover === "plain" ? "entity-card-skeleton-image" : "entity-card-skeleton-avatar"])
          },
          null,
          2
          /* CLASS */
        )
      ],
      2
      /* CLASS */
    )) : createCommentVNode("v-if", true),
    createElementVNode("div", _hoisted_3$h, [
      _cache[0] || (_cache[0] = createElementVNode(
        "span",
        { class: "placeholder entity-card-skeleton-title" },
        null,
        -1
        /* CACHED */
      )),
      $props.subtitle ? (openBlock(), createElementBlock("span", _hoisted_4$f)) : createCommentVNode("v-if", true)
    ]),
    createElementVNode("div", _hoisted_5$b, [
      (openBlock(true), createElementBlock(
        Fragment,
        null,
        renderList($props.lines, (line) => {
          return openBlock(), createElementBlock(
            "span",
            {
              key: line,
              class: normalizeClass(["placeholder entity-card-skeleton-line", { "entity-card-skeleton-line-short": line === $props.lines }])
            },
            null,
            2
            /* CLASS */
          );
        }),
        128
        /* KEYED_FRAGMENT */
      ))
    ]),
    $props.showTags ? (openBlock(), createElementBlock("div", _hoisted_6$a, [
      (openBlock(), createElementBlock(
        Fragment,
        null,
        renderList(3, (tag) => {
          return createElementVNode("span", {
            key: tag,
            class: "placeholder entity-card-skeleton-tag"
          });
        }),
        64
        /* STABLE_FRAGMENT */
      ))
    ])) : createCommentVNode("v-if", true),
    createElementVNode("div", _hoisted_7$8, [
      _cache[1] || (_cache[1] = createElementVNode(
        "span",
        { class: "placeholder entity-card-skeleton-action" },
        null,
        -1
        /* CACHED */
      )),
      $props.icon ? (openBlock(), createElementBlock("span", _hoisted_8$7)) : createCommentVNode("v-if", true)
    ])
  ]);
}
const __hhComponent$s = /* @__PURE__ */ _export_sfc(_sfc_main$s, [["render", _sfc_render$s]]);
__hhComponent$s.__hhMeta = { "i18n": [], "uses": [] };
const _sfc_main$r = {
  name: "EntityGrid",
  components: { EntityCardSkeleton: __hhComponent$s },
  props: {
    items: { type: Array, required: true },
    itemKey: { type: String, default: "id" },
    loading: { type: Boolean, default: false },
    // The running request appends a further page (no dimming, see "States").
    loadingMore: { type: Boolean, default: false },
    error: { type: String, default: null },
    hasMore: { type: Boolean, default: false },
    skeletonCount: { type: Number, default: 12 },
    cardClass: { type: String, default: null },
    pageStarts: { type: Array, default: () => [0] }
  },
  emits: ["load-more", "retry"],
  computed: {
    emptyTitle() {
      return i18n.t("base", "No results found!");
    },
    emptyHint() {
      return i18n.t("base", "Try other keywords or remove filters.");
    },
    retryLabel() {
      return i18n.t("base", "Try again");
    },
    moreLabel() {
      return i18n.t("base", "Show more");
    },
    loadingLabel() {
      return i18n.t("base", "Loading...");
    }
  },
  watch: {
    loading(isLoading, wasLoading) {
      if (wasLoading && !isLoading) {
        this.rearm();
      }
    }
  },
  mounted() {
    this.observe();
  },
  updated() {
    this.observe();
  },
  beforeUnmount() {
    if (this.observer) {
      this.observer.disconnect();
    }
  },
  methods: {
    staggerIndex(index) {
      let start2 = 0;
      for (const offset of this.pageStarts) {
        if (offset <= index && offset > start2) {
          start2 = offset;
        }
      }
      return index - start2;
    },
    observe() {
      if (typeof IntersectionObserver === "undefined") {
        return;
      }
      const sentinel = this.$refs.sentinel || null;
      if (sentinel === this.observed) {
        return;
      }
      if (this.observer) {
        this.observer.disconnect();
      }
      this.observed = sentinel;
      if (!sentinel) {
        return;
      }
      this.observer = this.observer || new IntersectionObserver((entries2) => {
        if (entries2.some((entry) => entry.isIntersecting) && this.hasMore && !this.loading && !this.error) {
          this.$emit("load-more");
        }
      }, { rootMargin: "400px" });
      this.observer.observe(sentinel);
    },
    rearm() {
      const sentinel = this.$refs.sentinel || null;
      if (this.observer && sentinel) {
        this.observer.unobserve(sentinel);
        this.observer.observe(sentinel);
      }
    }
  }
};
const _hoisted_1$n = ["aria-busy"];
const _hoisted_2$k = ["data-id"];
const _hoisted_3$g = {
  key: 1,
  class: "entity-grid-message entity-grid-message-error"
};
const _hoisted_4$e = {
  role: "alert",
  class: "entity-grid-message-text"
};
const _hoisted_5$a = {
  key: 2,
  class: "entity-grid-message entity-grid-message-empty"
};
const _hoisted_6$9 = {
  role: "status",
  class: "entity-grid-message-text"
};
const _hoisted_7$7 = {
  key: 0,
  class: "entity-grid-error cards-error"
};
const _hoisted_8$6 = {
  role: "alert",
  class: "entity-grid-message-text"
};
const _hoisted_9$5 = {
  key: 1,
  ref: "sentinel",
  class: "entity-grid-more cards-more"
};
const _hoisted_10$5 = ["aria-label"];
function _sfc_render$r(_ctx, _cache, $props, $setup, $data, $options) {
  const _component_EntityCardSkeleton = resolveComponent("EntityCardSkeleton");
  return openBlock(), createElementBlock(
    "div",
    {
      class: normalizeClass(["entity-grid", { "is-loading": $props.loading && !$props.loadingMore && $props.items.length > 0 }])
    },
    [
      createElementVNode("div", {
        class: "entity-grid-cells",
        "aria-busy": $props.loading ? "true" : "false"
      }, [
        (openBlock(true), createElementBlock(
          Fragment,
          null,
          renderList($props.items, (item, index) => {
            return openBlock(), createElementBlock("div", {
              key: item[$props.itemKey],
              class: normalizeClass(["entity-grid-cell", $props.cardClass]),
              style: normalizeStyle({ "--card-stagger-index": $options.staggerIndex(index) }),
              "data-id": item[$props.itemKey]
            }, [
              renderSlot(_ctx.$slots, "card", {
                item,
                index: $options.staggerIndex(index)
              })
            ], 14, _hoisted_2$k);
          }),
          128
          /* KEYED_FRAGMENT */
        )),
        !$props.items.length ? (openBlock(), createElementBlock(
          Fragment,
          { key: 0 },
          [
            $props.loading ? (openBlock(true), createElementBlock(
              Fragment,
              { key: 0 },
              renderList($props.skeletonCount, (n) => {
                return openBlock(), createElementBlock(
                  "div",
                  {
                    key: `skeleton-${n}`,
                    class: normalizeClass(["entity-grid-cell entity-grid-cell-skeleton", $props.cardClass]),
                    style: normalizeStyle({ "--card-stagger-index": n - 1 })
                  },
                  [
                    renderSlot(_ctx.$slots, "skeleton", {
                      index: n - 1
                    }, () => [
                      createVNode(_component_EntityCardSkeleton)
                    ])
                  ],
                  6
                  /* CLASS, STYLE */
                );
              }),
              128
              /* KEYED_FRAGMENT */
            )) : $props.error ? (openBlock(), createElementBlock("div", _hoisted_3$g, [
              createElementVNode(
                "p",
                _hoisted_4$e,
                toDisplayString($props.error),
                1
                /* TEXT */
              ),
              createElementVNode(
                "button",
                {
                  type: "button",
                  class: "btn btn-light btn-sm",
                  onClick: _cache[0] || (_cache[0] = ($event) => _ctx.$emit("retry"))
                },
                toDisplayString($options.retryLabel),
                1
                /* TEXT */
              )
            ])) : (openBlock(), createElementBlock("div", _hoisted_5$a, [
              createElementVNode("p", _hoisted_6$9, [
                renderSlot(_ctx.$slots, "empty", {}, () => [
                  createElementVNode(
                    "strong",
                    null,
                    toDisplayString($options.emptyTitle),
                    1
                    /* TEXT */
                  ),
                  _cache[3] || (_cache[3] = createElementVNode(
                    "br",
                    null,
                    null,
                    -1
                    /* CACHED */
                  )),
                  createTextVNode(
                    toDisplayString($options.emptyHint),
                    1
                    /* TEXT */
                  )
                ])
              ])
            ]))
          ],
          64
          /* STABLE_FRAGMENT */
        )) : createCommentVNode("v-if", true)
      ], 8, _hoisted_1$n),
      $props.error && $props.items.length ? (openBlock(), createElementBlock("div", _hoisted_7$7, [
        createElementVNode(
          "p",
          _hoisted_8$6,
          toDisplayString($props.error),
          1
          /* TEXT */
        ),
        createElementVNode(
          "button",
          {
            type: "button",
            class: "btn btn-light btn-sm",
            onClick: _cache[1] || (_cache[1] = ($event) => _ctx.$emit("retry"))
          },
          toDisplayString($options.retryLabel),
          1
          /* TEXT */
        )
      ])) : $props.hasMore ? (openBlock(), createElementBlock(
        "div",
        _hoisted_9$5,
        [
          $props.loading ? (openBlock(), createElementBlock("span", {
            key: 0,
            class: "spinner-border spinner-border-sm",
            role: "status",
            "aria-label": $options.loadingLabel
          }, null, 8, _hoisted_10$5)) : (openBlock(), createElementBlock(
            "button",
            {
              key: 1,
              type: "button",
              class: "btn btn-more",
              onClick: _cache[2] || (_cache[2] = ($event) => _ctx.$emit("load-more"))
            },
            toDisplayString($options.moreLabel),
            1
            /* TEXT */
          ))
        ],
        512
        /* NEED_PATCH */
      )) : createCommentVNode("v-if", true)
    ],
    2
    /* CLASS */
  );
}
const __hhComponent$r = /* @__PURE__ */ _export_sfc(_sfc_main$r, [["render", _sfc_render$r]]);
__hhComponent$r.__hhMeta = { "i18n": ["base"], "uses": ["entity-card-skeleton"] };
let uid$3 = 0;
const _sfc_main$q = {
  name: "PageHeader",
  components: { HeaderActions: __hhComponent$D },
  props: {
    title: { type: String, default: "" },
    titleTag: { type: String, default: "h1" },
    actions: { type: Array, default: () => [] },
    menu: { type: Array, default: () => [] },
    backUrl: { type: String, default: "" }
  },
  data() {
    return {
      titleId: `page-header-title-${++uid$3}`
    };
  },
  computed: {
    backLabel() {
      return i18n.t("base", "Back");
    }
  }
};
const _hoisted_1$m = ["aria-labelledby"];
const _hoisted_2$j = {
  key: 0,
  class: "page-header-bar"
};
const _hoisted_3$f = ["href", "aria-label", "title"];
const _hoisted_4$d = {
  key: 1,
  class: "page-header-body"
};
function _sfc_render$q(_ctx, _cache, $props, $setup, $data, $options) {
  const _component_HeaderActions = resolveComponent("HeaderActions");
  return openBlock(), createElementBlock("section", {
    class: "page-header",
    "aria-labelledby": $props.title ? $data.titleId : null
  }, [
    $props.title || $props.actions.length || $props.menu.length || _ctx.$slots.actions ? (openBlock(), createElementBlock("div", _hoisted_2$j, [
      $props.backUrl ? (openBlock(), createElementBlock("a", {
        key: 0,
        href: $props.backUrl,
        class: "page-header-back btn btn-ghost btn-icon-only",
        "aria-label": $options.backLabel,
        title: $options.backLabel
      }, [..._cache[0] || (_cache[0] = [
        createElementVNode(
          "i",
          {
            class: "ti ti-arrow-left",
            "aria-hidden": "true"
          },
          null,
          -1
          /* CACHED */
        )
      ])], 8, _hoisted_3$f)) : createCommentVNode("v-if", true),
      $props.title ? (openBlock(), createBlock(resolveDynamicComponent($props.titleTag), {
        key: 1,
        id: $data.titleId,
        class: "page-header-title"
      }, {
        default: withCtx(() => [
          createTextVNode(
            toDisplayString($props.title),
            1
            /* TEXT */
          )
        ]),
        _: 1
        /* STABLE */
      }, 8, ["id"])) : createCommentVNode("v-if", true),
      $props.actions.length || $props.menu.length || _ctx.$slots.actions ? (openBlock(), createBlock(_component_HeaderActions, {
        key: 2,
        actions: $props.actions,
        menu: $props.menu,
        "root-class": "page-header-actions"
      }, {
        default: withCtx(() => [
          renderSlot(_ctx.$slots, "actions")
        ]),
        _: 3
        /* FORWARDED */
      }, 8, ["actions", "menu"])) : createCommentVNode("v-if", true)
    ])) : createCommentVNode("v-if", true),
    _ctx.$slots.default ? (openBlock(), createElementBlock("div", _hoisted_4$d, [
      renderSlot(_ctx.$slots, "default")
    ])) : createCommentVNode("v-if", true)
  ], 8, _hoisted_1$m);
}
const __hhComponent$q = /* @__PURE__ */ _export_sfc(_sfc_main$q, [["render", _sfc_render$q]]);
__hhComponent$q.__hhMeta = { "i18n": ["base"], "uses": ["dropdown-menu", "header-actions"] };
const _sfc_main$p = {
  name: "EntityBrowser",
  components: { EntityGrid: __hhComponent$r, FilterBar: __hhComponent$x, PageHeader: __hhComponent$q },
  props: {
    url: { type: String, required: true },
    title: { type: String, default: "" },
    titleTag: { type: String, default: "h1" },
    filters: { type: Array, default: () => [] },
    pageSize: { type: Number, default: 24 },
    skeletonCount: { type: Number, default: 12 },
    cardClass: { type: String, default: void 0 },
    itemKey: { type: String, default: "id" },
    metaKeys: { type: Array, default: () => [] },
    syncUrl: { type: Boolean, default: true },
    idPrefix: { type: String, default: "filter" },
    /**
     * The page header's actions as data, handed to `PageHeader`.
     * @since 1.20
     */
    actions: { type: Array, default: () => [] },
    /**
     * `(ids) => Promise<{ [id]: state }>`, called once per loaded page (see "Item states").
     * @since 1.20
     */
    itemStates: { type: Function, default: null },
    /**
     * Values sent with every request, not rendered, not URL-synced (see `FilterBar`).
     * @since 1.20
     */
    fixed: { type: Object, default: () => ({}) }
  },
  emits: ["loaded"],
  data() {
    return {
      // The applied filter values - the FilterBar's `v-model`, which it sets (from the page
      // URL) while it is created, before this component's first fetch in `mounted()`.
      values: defaultValues(this.filters),
      items: [],
      page: 0,
      pages: 0,
      total: 0,
      meta: {},
      // The first page is requested in `mounted()`; loading from the first render on shows the
      // skeletons at once.
      loading: true,
      // The running request is a further page, appended to the shown cards.
      loadingMore: false,
      error: null,
      failedPage: null,
      pageStarts: [0],
      // The item states by item key (see "Item states"), reset with every page 1.
      states: {}
    };
  },
  computed: {
    hasMore() {
      return this.page < this.pages;
    }
  },
  watch: {
    fixed: {
      deep: true,
      handler(value) {
        const signature = fixedSignature(value);
        if (signature === this.fixedSignature) {
          return;
        }
        this.fixedSignature = signature;
        if (this.started && !this.$refs.filterBar) {
          this.fetch(1);
        }
      }
    }
  },
  created() {
    this.requestSeq = 0;
    this.listSeq = 0;
    this.started = false;
    this.fixedSignature = fixedSignature(this.fixed);
  },
  mounted() {
    this.started = true;
    this.fetch(1);
  },
  beforeUnmount() {
    this.requestSeq++;
    this.listSeq++;
  },
  methods: {
    reload() {
      return this.fetch(1);
    },
    loadMore() {
      if (!this.hasMore || this.loading) {
        return Promise.resolve();
      }
      return this.fetch(this.page + 1);
    },
    retry() {
      return this.fetch(this.failedPage || 1);
    },
    replaceItem(id, item) {
      const index = this.items.findIndex((candidate) => candidate[this.itemKey] === id);
      if (index !== -1) {
        this.items.splice(index, 1, item);
      }
    },
    /**
     * Merges `patch` into the state of the item keyed `id` (shallow).
     * @since 1.20
     */
    replaceState(id, patch) {
      this.states[id] = { ...this.states[id] || {}, ...patch };
    },
    setFilter(key, value, options = {}) {
      return this.$refs.filterBar ? this.$refs.filterBar.setFilter(key, value, options) : false;
    },
    reloadFilterOptions() {
      this.$refs.filterBar?.reloadOptions();
    },
    // `$slots` is a plain object the render function replaces on every render, not a
    // reactive one a computed can track — called from the template instead, so it is
    // re-evaluated with every render instead of caching a value that never invalidates.
    filterSlotNames() {
      return Object.keys(this.$slots).filter((name) => name.startsWith("filter-"));
    },
    onFilterChange(values) {
      this.values = values;
      if (this.started) {
        this.fetch(1);
      }
    },
    fetch(page) {
      const seq = ++this.requestSeq;
      this.loading = true;
      this.loadingMore = page > 1;
      this.error = null;
      const query = new URLSearchParams({
        ...requestParams(this.filters, this.values, this.fixed),
        page: String(page),
        pageSize: String(this.pageSize)
      }).toString();
      const url2 = this.url + (this.url.includes("?") ? "&" : "?") + query;
      return client.get(url2).then((response) => {
        if (seq !== this.requestSeq) {
          return;
        }
        const results = response.results || [];
        if (page === 1) {
          this.listSeq++;
          this.states = {};
        }
        this.pageStarts = page === 1 ? [0] : [...this.pageStarts, this.items.length];
        this.items = page === 1 ? results : [...this.items, ...results];
        this.page = response.page || page;
        this.pages = response.pages || 0;
        this.total = response.total || 0;
        this.meta = Object.fromEntries(this.metaKeys.map((key) => [key, response[key]]));
        this.loading = false;
        this.failedPage = null;
        this.$emit("loaded", { total: this.total, meta: this.meta, values: { ...this.values } });
        this.fetchStates(results.map((item) => item[this.itemKey]));
      }).catch((response) => {
        if (seq !== this.requestSeq) {
          return;
        }
        this.loading = false;
        this.failedPage = page;
        if (page === 1) {
          this.listSeq++;
          this.states = {};
          this.items = [];
          this.pageStarts = [0];
          this.page = 0;
          this.pages = 0;
          this.total = 0;
          this.meta = {};
        }
        this.error = response && typeof response.message === "string" && response.message !== "" ? response.message : i18n.t("base", "The list could not be loaded.");
        log.error(response);
      });
    },
    fetchStates(ids) {
      if (!this.itemStates || !ids.length) {
        return;
      }
      const seq = this.listSeq;
      const apply = (answer) => {
        if (seq !== this.listSeq) {
          return;
        }
        const states = { ...this.states };
        ids.forEach((id) => {
          const answered = answer && answer[id] !== void 0 ? answer[id] : null;
          states[id] = states[id] !== void 0 ? { ...answered || {}, ...states[id] } : answered;
        });
        this.states = states;
      };
      Promise.resolve().then(() => this.itemStates(ids)).then(apply, (error) => {
        if (seq === this.listSeq) {
          log.error(error);
        }
        apply(null);
      });
    }
  }
};
const _hoisted_1$l = { class: "entity-browser" };
const _hoisted_2$i = {
  key: 0,
  class: "entity-browser-notice"
};
function _sfc_render$p(_ctx, _cache, $props, $setup, $data, $options) {
  const _component_FilterBar = resolveComponent("FilterBar");
  const _component_PageHeader = resolveComponent("PageHeader");
  const _component_EntityGrid = resolveComponent("EntityGrid");
  return openBlock(), createElementBlock("div", _hoisted_1$l, [
    createVNode(_component_PageHeader, {
      title: $props.title,
      "title-tag": $props.titleTag,
      actions: $props.actions
    }, createSlots({
      default: withCtx(() => [
        $props.filters.length ? (openBlock(), createBlock(_component_FilterBar, {
          key: 0,
          ref: "filterBar",
          "model-value": $data.values,
          filters: $props.filters,
          "sync-url": $props.syncUrl,
          "id-prefix": $props.idPrefix,
          fixed: $props.fixed,
          "onUpdate:modelValue": $options.onFilterChange
        }, createSlots({
          _: 2
          /* DYNAMIC */
        }, [
          renderList($options.filterSlotNames(), (name) => {
            return {
              name,
              fn: withCtx((scope) => [
                renderSlot(_ctx.$slots, name, normalizeProps(guardReactiveProps(scope)))
              ])
            };
          })
        ]), 1032, ["model-value", "filters", "sync-url", "id-prefix", "fixed", "onUpdate:modelValue"])) : createCommentVNode("v-if", true)
      ]),
      _: 2
      /* DYNAMIC */
    }, [
      _ctx.$slots.actions ? {
        name: "actions",
        fn: withCtx(() => [
          renderSlot(_ctx.$slots, "actions", {
            meta: $data.meta,
            total: $data.total
          })
        ]),
        key: "0"
      } : void 0
    ]), 1032, ["title", "title-tag", "actions"]),
    _ctx.$slots.notice ? (openBlock(), createElementBlock("div", _hoisted_2$i, [
      renderSlot(_ctx.$slots, "notice", {
        meta: $data.meta,
        total: $data.total
      })
    ])) : createCommentVNode("v-if", true),
    createVNode(_component_EntityGrid, {
      items: $data.items,
      "item-key": $props.itemKey,
      loading: $data.loading,
      "loading-more": $data.loadingMore,
      error: $data.error,
      "has-more": $options.hasMore,
      "skeleton-count": $props.skeletonCount,
      "card-class": $props.cardClass,
      "page-starts": $data.pageStarts,
      onLoadMore: $options.loadMore,
      onRetry: $options.retry
    }, createSlots({
      card: withCtx(({ item, index }) => [
        renderSlot(_ctx.$slots, "card", {
          item,
          index,
          state: $data.states[item[$props.itemKey]]
        })
      ]),
      _: 2
      /* DYNAMIC */
    }, [
      _ctx.$slots.skeleton ? {
        name: "skeleton",
        fn: withCtx(({ index }) => [
          renderSlot(_ctx.$slots, "skeleton", { index })
        ]),
        key: "0"
      } : void 0,
      _ctx.$slots.empty ? {
        name: "empty",
        fn: withCtx(() => [
          renderSlot(_ctx.$slots, "empty")
        ]),
        key: "1"
      } : void 0
    ]), 1032, ["items", "item-key", "loading", "loading-more", "error", "has-more", "skeleton-count", "card-class", "page-starts", "onLoadMore", "onRetry"])
  ]);
}
const __hhComponent$p = /* @__PURE__ */ _export_sfc(_sfc_main$p, [["render", _sfc_render$p]]);
__hhComponent$p.__hhMeta = { "i18n": ["base"], "uses": ["dropdown-menu", "entity-card-skeleton", "entity-grid", "filter-bar", "filter-control", "filter-date-range", "filter-picker", "filter-select", "header-actions", "page-header"] };
const _sfc_main$o = {
  name: "EntityCard",
  props: {
    title: { type: String, required: true },
    url: { type: String, default: null },
    external: { type: Boolean, default: false },
    subtitle: { type: String, default: null },
    cover: { type: String, default: "banner", validator: (value) => ["banner", "plain", "media", "none"].includes(value) },
    coverUrl: { type: String, default: null },
    imageUrl: { type: String, default: null },
    stats: { type: Array, default: () => [] },
    badgesClass: { type: [String, Array, Object], default: null },
    text: { type: String, default: null },
    tags: { type: Array, default: () => [] },
    maxTags: { type: Number, default: 5 },
    tagUrl: { type: String, default: null },
    // `@filter-tag="…"` of the host: a function prop (Vue 3 passes a listener as `onFilterTag`),
    // so the card knows whether its tags filter
    onFilterTag: { type: Function, default: null },
    actionsLoading: { type: Boolean, default: false }
  },
  emits: ["stat-click"],
  computed: {
    coverClass() {
      if (this.cover === "plain" || this.cover === "none") {
        return "entity-card-cover-plain";
      }
      return this.cover === "media" ? "entity-card-cover-media" : null;
    },
    coverStyle() {
      return this.coverUrl && (this.cover === "banner" || this.cover === "media") ? { backgroundImage: `url(${JSON.stringify(this.coverUrl)})` } : {};
    },
    linkTarget() {
      return this.external ? { target: "_blank", rel: "noopener" } : {};
    },
    visibleTags() {
      return this.tags.map((tag) => String(tag).trim()).filter((tag) => tag !== "").slice(0, this.maxTags);
    },
    tagMode() {
      if (this.onFilterTag) {
        return "filter";
      }
      return this.tagUrl ? "link" : null;
    }
  },
  methods: {
    tagLabel(tag) {
      return i18n.t("base", "Filter by {value}", { value: tag });
    },
    tagHref(tag) {
      return this.tagUrl.replace("{tag}", encodeURIComponent(tag));
    }
  }
};
const _hoisted_1$k = { class: "card entity-card" };
const _hoisted_2$h = ["href"];
const _hoisted_3$e = ["src"];
const _hoisted_4$c = ["src"];
const _hoisted_5$9 = {
  key: 0,
  class: "badge rounded-pill entity-card-pill"
};
const _hoisted_6$8 = ["data-bs-title", "aria-label", "onClick"];
const _hoisted_7$6 = ["data-bs-title"];
const _hoisted_8$5 = { "aria-hidden": "true" };
const _hoisted_9$4 = { class: "visually-hidden" };
const _hoisted_10$4 = { class: "entity-card-header" };
const _hoisted_11$4 = ["href"];
const _hoisted_12$4 = {
  key: 1,
  class: "entity-card-title"
};
const _hoisted_13$2 = {
  key: 2,
  class: "entity-card-subtitle"
};
const _hoisted_14$2 = { class: "entity-card-body" };
const _hoisted_15$2 = {
  key: 0,
  class: "entity-card-text"
};
const _hoisted_16$2 = {
  key: 0,
  class: "entity-card-tags"
};
const _hoisted_17$2 = ["data-bs-title", "aria-label", "onClick"];
const _hoisted_18$2 = ["href", "data-bs-title", "aria-label"];
const _hoisted_19$2 = {
  key: 2,
  class: "badge entity-card-tag"
};
const _hoisted_20$2 = {
  key: 1,
  class: "entity-card-footer"
};
const _hoisted_21$2 = {
  key: 0,
  type: "button",
  class: "btn btn-light entity-card-action entity-card-placeholder",
  disabled: "",
  "aria-hidden": "true",
  tabindex: "-1"
};
function _sfc_render$o(_ctx, _cache, $props, $setup, $data, $options) {
  return openBlock(), createElementBlock("article", _hoisted_1$k, [
    $props.cover !== "none" || _ctx.$slots.badges ? (openBlock(), createElementBlock(
      "div",
      {
        key: 0,
        class: normalizeClass(["entity-card-cover", $options.coverClass]),
        style: normalizeStyle($options.coverStyle)
      },
      [
        renderSlot(_ctx.$slots, "image", {}, () => [
          $props.imageUrl ? (openBlock(), createElementBlock(
            Fragment,
            { key: 0 },
            [
              $props.url ? (openBlock(), createElementBlock("a", mergeProps({
                key: 0,
                href: $props.url
              }, $options.linkTarget, {
                "aria-hidden": "true",
                tabindex: "-1"
              }), [
                createElementVNode("img", {
                  src: $props.imageUrl,
                  class: "entity-card-image",
                  width: "80",
                  height: "80",
                  alt: ""
                }, null, 8, _hoisted_3$e)
              ], 16, _hoisted_2$h)) : (openBlock(), createElementBlock("img", {
                key: 1,
                src: $props.imageUrl,
                class: "entity-card-image",
                width: "80",
                height: "80",
                alt: ""
              }, null, 8, _hoisted_4$c))
            ],
            64
            /* STABLE_FRAGMENT */
          )) : createCommentVNode("v-if", true)
        ]),
        $props.stats.length ? (openBlock(), createElementBlock("span", _hoisted_5$9, [
          (openBlock(true), createElementBlock(
            Fragment,
            null,
            renderList($props.stats, (stat) => {
              return openBlock(), createElementBlock(
                Fragment,
                {
                  key: stat.kind
                },
                [
                  stat.clickable ? (openBlock(), createElementBlock("button", {
                    key: 0,
                    type: "button",
                    class: normalizeClass(["entity-card-stat", `entity-card-stat-${stat.kind}`]),
                    "data-bs-toggle": "tooltip",
                    "data-bs-title": stat.label,
                    "aria-label": stat.label,
                    onClick: ($event) => _ctx.$emit("stat-click", stat.kind)
                  }, [
                    createElementVNode(
                      "i",
                      {
                        class: normalizeClass(["ti", stat.icon]),
                        "aria-hidden": "true"
                      },
                      null,
                      2
                      /* CLASS */
                    ),
                    createElementVNode(
                      "span",
                      null,
                      toDisplayString(stat.count),
                      1
                      /* TEXT */
                    )
                  ], 10, _hoisted_6$8)) : (openBlock(), createElementBlock("span", {
                    key: 1,
                    class: normalizeClass(["entity-card-stat", `entity-card-stat-${stat.kind}`]),
                    "data-bs-toggle": "tooltip",
                    "data-bs-title": stat.label
                  }, [
                    createElementVNode(
                      "i",
                      {
                        class: normalizeClass(["ti", stat.icon]),
                        "aria-hidden": "true"
                      },
                      null,
                      2
                      /* CLASS */
                    ),
                    createElementVNode(
                      "span",
                      _hoisted_8$5,
                      toDisplayString(stat.count),
                      1
                      /* TEXT */
                    ),
                    createElementVNode(
                      "span",
                      _hoisted_9$4,
                      toDisplayString(stat.label),
                      1
                      /* TEXT */
                    )
                  ], 10, _hoisted_7$6))
                ],
                64
                /* STABLE_FRAGMENT */
              );
            }),
            128
            /* KEYED_FRAGMENT */
          ))
        ])) : createCommentVNode("v-if", true),
        _ctx.$slots.badges ? (openBlock(), createElementBlock(
          "div",
          {
            key: 1,
            class: normalizeClass(["entity-card-badges", $props.badgesClass])
          },
          [
            renderSlot(_ctx.$slots, "badges")
          ],
          2
          /* CLASS */
        )) : createCommentVNode("v-if", true)
      ],
      6
      /* CLASS, STYLE */
    )) : createCommentVNode("v-if", true),
    createElementVNode("div", _hoisted_10$4, [
      $props.url ? (openBlock(), createElementBlock("a", mergeProps({
        key: 0,
        class: "entity-card-title",
        href: $props.url
      }, $options.linkTarget), [
        renderSlot(_ctx.$slots, "title", {}, () => [
          createTextVNode(
            toDisplayString($props.title),
            1
            /* TEXT */
          )
        ])
      ], 16, _hoisted_11$4)) : (openBlock(), createElementBlock("span", _hoisted_12$4, [
        renderSlot(_ctx.$slots, "title", {}, () => [
          createTextVNode(
            toDisplayString($props.title),
            1
            /* TEXT */
          )
        ])
      ])),
      $props.subtitle !== null ? (openBlock(), createElementBlock(
        "p",
        _hoisted_13$2,
        toDisplayString($props.subtitle),
        1
        /* TEXT */
      )) : createCommentVNode("v-if", true),
      renderSlot(_ctx.$slots, "subtitle")
    ]),
    createElementVNode("div", _hoisted_14$2, [
      renderSlot(_ctx.$slots, "default", {}, () => [
        $props.text ? (openBlock(), createElementBlock(
          "p",
          _hoisted_15$2,
          toDisplayString($props.text),
          1
          /* TEXT */
        )) : createCommentVNode("v-if", true)
      ])
    ]),
    renderSlot(_ctx.$slots, "tags", {}, () => [
      $options.visibleTags.length ? (openBlock(), createElementBlock("div", _hoisted_16$2, [
        (openBlock(true), createElementBlock(
          Fragment,
          null,
          renderList($options.visibleTags, (tag) => {
            return openBlock(), createElementBlock(
              Fragment,
              { key: tag },
              [
                $options.tagMode === "filter" ? (openBlock(), createElementBlock("button", {
                  key: 0,
                  type: "button",
                  class: "badge entity-card-tag",
                  "data-bs-toggle": "tooltip",
                  "data-bs-title": $options.tagLabel(tag),
                  "aria-label": $options.tagLabel(tag),
                  onClick: ($event) => $props.onFilterTag(tag)
                }, toDisplayString(tag), 9, _hoisted_17$2)) : $options.tagMode === "link" ? (openBlock(), createElementBlock("a", {
                  key: 1,
                  class: "badge entity-card-tag",
                  href: $options.tagHref(tag),
                  "data-bs-toggle": "tooltip",
                  "data-bs-title": $options.tagLabel(tag),
                  "aria-label": $options.tagLabel(tag)
                }, toDisplayString(tag), 9, _hoisted_18$2)) : (openBlock(), createElementBlock(
                  "span",
                  _hoisted_19$2,
                  toDisplayString(tag),
                  1
                  /* TEXT */
                ))
              ],
              64
              /* STABLE_FRAGMENT */
            );
          }),
          128
          /* KEYED_FRAGMENT */
        ))
      ])) : createCommentVNode("v-if", true)
    ]),
    $props.actionsLoading || _ctx.$slots.actions ? (openBlock(), createElementBlock("div", _hoisted_20$2, [
      $props.actionsLoading ? (openBlock(), createElementBlock("button", _hoisted_21$2, " ")) : renderSlot(_ctx.$slots, "actions", {}, void 0, void 0, 1)
    ])) : createCommentVNode("v-if", true)
  ]);
}
const __hhComponent$o = /* @__PURE__ */ _export_sfc(_sfc_main$o, [["render", _sfc_render$o]]);
__hhComponent$o.__hhMeta = { "i18n": ["base"], "uses": [] };
const _sfc_main$n = {
  name: "ExtensionSlot",
  props: {
    name: { type: String, required: true },
    context: { type: Object, default: () => ({}) }
  },
  computed: {
    readonlyContext() {
      return readonly(this.context);
    },
    visibleEntries() {
      return getSlotComponents(this.name).filter((entry) => isRegistered(entry.component));
    }
  }
};
function _sfc_render$n(_ctx, _cache, $props, $setup, $data, $options) {
  return openBlock(true), createElementBlock(
    Fragment,
    null,
    renderList($options.visibleEntries, (entry) => {
      return openBlock(), createBlock(
        resolveDynamicComponent(entry.component),
        mergeProps({
          key: entry.id
        }, { ref_for: true }, $options.readonlyContext),
        null,
        16
        /* FULL_PROPS */
      );
    }),
    128
    /* KEYED_FRAGMENT */
  );
}
const __hhComponent$n = /* @__PURE__ */ _export_sfc(_sfc_main$n, [["render", _sfc_render$n]]);
__hhComponent$n.__hhMeta = { "i18n": [], "uses": [] };
const _sfc_main$m = {
  name: "ProgressFrame",
  props: {
    value: { type: Number, default: 0 },
    label: { type: String, default: null },
    indeterminate: { type: Boolean, default: false }
  },
  computed: {
    clamped() {
      return Math.min(100, Math.max(0, Math.round(this.value)));
    }
  }
};
const _hoisted_1$j = ["aria-valuenow", "aria-label"];
function _sfc_render$m(_ctx, _cache, $props, $setup, $data, $options) {
  return openBlock(), createElementBlock("svg", {
    class: normalizeClass(["progress-frame", { "is-indeterminate": $props.indeterminate }]),
    role: "progressbar",
    "aria-valuemin": "0",
    "aria-valuemax": "100",
    "aria-valuenow": $props.indeterminate ? null : $options.clamped,
    "aria-label": $props.label
  }, [
    _cache[0] || (_cache[0] = createElementVNode(
      "rect",
      {
        class: "progress-frame-track",
        width: "100%",
        height: "100%",
        rx: "6",
        pathLength: "100"
      },
      null,
      -1
      /* CACHED */
    )),
    createElementVNode(
      "rect",
      {
        class: "progress-frame-bar",
        width: "100%",
        height: "100%",
        rx: "6",
        pathLength: "100",
        style: normalizeStyle($props.indeterminate ? null : { strokeDashoffset: 100 - $options.clamped })
      },
      null,
      4
      /* STYLE */
    )
  ], 10, _hoisted_1$j);
}
const __hhComponent$m = /* @__PURE__ */ _export_sfc(_sfc_main$m, [["render", _sfc_render$m]]);
__hhComponent$m.__hhMeta = { "i18n": [], "uses": [] };
function formatDuration(seconds) {
  const total = Number(seconds);
  if (seconds === null || seconds === void 0 || !Number.isFinite(total) || total < 0) {
    return "";
  }
  const whole = Math.floor(total);
  const hours = Math.floor(whole / 3600);
  const minutes = Math.floor(whole % 3600 / 60);
  const secs = String(whole % 60).padStart(2, "0");
  return hours > 0 ? `${hours}:${String(minutes).padStart(2, "0")}:${secs}` : `${minutes}:${secs}`;
}
const NAME = /^(subtitles|captions)-([a-z]{2,3}(?:-[A-Za-z0-9]{2,8})*)\.vtt$/;
function parseSubtitleName(name) {
  const match = NAME.exec(String(name || ""));
  return match ? { kind: match[1], language: match[2] } : null;
}
function subtitleTracks(variants2) {
  return (Array.isArray(variants2) ? variants2 : []).flatMap((variant) => {
    const parsed = variant && variant.url ? parseSubtitleName(variant.name) : null;
    return parsed ? [{ ...variant, ...parsed }] : [];
  });
}
function languageLabel(language, locale = document.documentElement.lang) {
  try {
    const name = new Intl.DisplayNames([locale || "en"], { type: "language" }).of(language);
    return name ? name.charAt(0).toLocaleUpperCase(locale || "en") + name.slice(1) : language;
  } catch (e) {
    return language;
  }
}
const state = reactive({ guid: null, playing: false, time: 0, duration: null, tracks: [], trackLanguage: null, cue: "" });
const failed = reactive({});
const rows = /* @__PURE__ */ new Map();
let playlist = [];
let audio = null;
let current = null;
let durationKnown = false;
let pendingAnnouncement = null;
const variants = /* @__PURE__ */ new Map();
let trackElements = /* @__PURE__ */ new Map();
const MEDIA_EVENTS = {
  play: syncPlaying,
  pause: syncPlaying,
  playing: onPlaying,
  timeupdate: () => {
    state.time = audio.currentTime;
  },
  durationchange: onDuration,
  loadedmetadata: onDuration,
  ended: playNext,
  error: onError
};
function syncPlaying() {
  state.playing = state.guid !== null && !audio.paused;
}
function onPlaying() {
  syncPlaying();
  if (pendingAnnouncement !== null) {
    announce(i18n.t("FileModule.base", "Now playing {fileName}", { fileName: pendingAnnouncement }));
    pendingAnnouncement = null;
  }
}
function onDuration() {
  if (!durationKnown && Number.isFinite(audio.duration)) {
    state.duration = audio.duration;
  }
}
function onError() {
  if (state.guid === null) {
    return;
  }
  failed[state.guid] = true;
  announce(i18n.t("FileModule.base", "{fileName} can't be played.", { fileName: current.fileName }));
  stop();
}
function onOtherPlay(event) {
  if (audio && event.target !== audio && !audio.paused) {
    audio.pause();
  }
}
function playNext() {
  const index = playlist.findIndex((file) => file.guid === state.guid);
  const next = index === -1 ? null : playlist.slice(index + 1).find((file) => !failed[file.guid]);
  if (!next) {
    stop();
    return;
  }
  play(audio, next);
  pendingAnnouncement = next.fileName;
}
function stop() {
  state.guid = null;
  current = null;
  pendingAnnouncement = null;
  durationKnown = false;
  clearTracks();
  if (audio) {
    audio.pause();
    audio.removeAttribute("src");
    audio.load();
  }
  state.playing = false;
  state.time = 0;
  state.duration = null;
}
function ensureAudio() {
  if (!audio) {
    audio = document.createElement("audio");
    audio.hidden = true;
    audio.preload = "none";
    document.body.appendChild(audio);
    Object.entries(MEDIA_EVENTS).forEach(([name, handler]) => audio.addEventListener(name, handler));
    document.addEventListener("play", onOtherPlay, true);
  }
  return audio;
}
function toggle(file, list = [file]) {
  if (failed[file.guid]) {
    return;
  }
  const element = ensureAudio();
  if (state.guid === file.guid) {
    if (element.paused) {
      start(element);
    } else {
      element.pause();
    }
    return;
  }
  playlist = list;
  play(element, file);
}
function play(element, file) {
  element.pause();
  load(element, file);
  state.guid = file.guid;
  current = file;
  pendingAnnouncement = null;
  state.time = 0;
  state.duration = file.duration || null;
  durationKnown = state.duration !== null;
  start(element);
}
function load(element, file) {
  clearTracks();
  element.src = file.url;
  addTracks(element, file);
}
function fetchVariants(file) {
  if (!variants.has(file.id)) {
    const request = client.get(apiUrl(`file/${file.id}/variants`)).then((response) => subtitleTracks(response && response.results)).catch(() => {
      variants.delete(file.id);
      return [];
    });
    variants.set(file.id, request);
  }
  return variants.get(file.id);
}
document.addEventListener("humhub:file:variants-changed", (event) => {
  const fileId = Number(event.detail?.fileId);
  variants.forEach((request, id) => Number(id) === fileId && variants.delete(id));
  if (audio && current && Number(current.id) === fileId) {
    clearTracks();
    addTracks(audio, current);
  }
});
const primaryLanguage = (language) => String(language || "").toLowerCase().split(/[-_]/)[0];
function preferredLanguage(tracks) {
  const page = primaryLanguage(document.documentElement.lang);
  return (tracks.find((track) => primaryLanguage(track.language) === page) ?? tracks[0])?.language ?? null;
}
function plainText(text) {
  const entities = { "&amp;": "&", "&lt;": "<", "&gt;": ">", "&nbsp;": " ", "&lrm;": "‎", "&rlm;": "‏" };
  return String(text ?? "").replace(/<[^>]*>/g, "").replace(/&(amp|lt|gt|nbsp|lrm|rlm);/g, (entity) => entities[entity]);
}
function updateCue(language, track) {
  if (state.trackLanguage !== language) {
    return;
  }
  state.cue = Array.from(track.activeCues || [], (cue) => plainText(cue.text)).join("\n");
}
function clearTracks() {
  trackElements.forEach((element) => element.remove());
  trackElements = /* @__PURE__ */ new Map();
  state.tracks = [];
  state.trackLanguage = null;
  state.cue = "";
}
function addTracks(element, file) {
  if (!file.id) {
    return;
  }
  fetchVariants(file).then((list) => {
    if (current !== file || trackElements.size > 0 || list.length === 0) {
      return;
    }
    const auto = document.documentElement.getAttribute("data-hh-subtitles") === "auto";
    list.forEach((variant) => {
      const track = document.createElement("track");
      track.kind = variant.kind === "captions" ? "captions" : "subtitles";
      track.srclang = variant.language;
      track.label = languageLabel(variant.language);
      track.src = variant.url;
      element.appendChild(track);
      track.track?.addEventListener("cuechange", () => updateCue(variant.language, track.track));
      trackElements.set(variant.language, track);
    });
    state.tracks = list.map(({ language, kind }) => ({ language, label: languageLabel(language), kind }));
    setTrack(auto ? preferredLanguage(list) : null);
  });
}
function start(element) {
  const promise = element.play();
  if (promise && typeof promise.catch === "function") {
    promise.catch(syncPlaying);
  }
}
function setTrack(language) {
  const shown = language !== null && trackElements.has(language) ? language : null;
  state.trackLanguage = shown;
  state.cue = "";
  trackElements.forEach((element, key) => {
    if (element.track) {
      element.track.mode = key === shown ? "hidden" : "disabled";
    }
  });
  if (shown !== null) {
    updateCue(shown, trackElements.get(shown).track || {});
  }
}
function seek(seconds) {
  if (!audio || state.guid === null) {
    return;
  }
  const max = state.duration ?? Infinity;
  const time = Math.min(Math.max(Number(seconds) || 0, 0), max);
  audio.currentTime = time;
  state.time = time;
}
function register(guid) {
  rows.set(guid, (rows.get(guid) || 0) + 1);
}
function release(guid) {
  const count = (rows.get(guid) || 0) - 1;
  if (count > 0) {
    rows.set(guid, count);
    return;
  }
  rows.delete(guid);
  if (state.guid === guid) {
    stop();
  }
}
function isFailed(guid) {
  return failed[guid] === true;
}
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
const SEEK_STEP = 5;
function escapeHtml(value) {
  return String(value ?? "").replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;");
}
const _sfc_main$l = {
  name: "FileRow",
  components: { ProgressFrame: __hhComponent$m },
  props: {
    file: { type: Object, required: true },
    action: { type: String, default: "download", validator: (value) => ["download", "remove"].includes(value) },
    progress: { type: Number, default: null },
    error: { type: String, default: null },
    busy: { type: Boolean, default: false },
    playable: { type: Boolean, default: false },
    playlist: { type: Array, default: null },
    popoverPlacement: { type: String, default: "right" },
    describable: { type: Boolean, default: false },
    altErrorId: { type: String, default: null }
  },
  emits: ["remove", "current", "describe"],
  watch: {
    current(value) {
      if (value) {
        this.$emit("current");
      } else {
        this.keepFocus();
      }
    },
    failed(value) {
      if (value) {
        this.keepFocus();
      }
    },
    // The tooltip of Bootstrap reads its title once, so a created one is told the new label
    playLabel(label) {
      globalThis.bootstrap?.Tooltip?.getInstance(this.$refs.play)?.setContent({ ".tooltip-inner": label });
    },
    describeLabel(label) {
      globalThis.bootstrap?.Tooltip?.getInstance(this.$refs.describe)?.setContent({ ".tooltip-inner": label });
    },
    playable(value) {
      if (value) {
        register(this.file.guid);
        this.registeredGuid = this.file.guid;
      } else {
        this.unregister();
      }
    }
  },
  data() {
    return { lastLanguage: null };
  },
  mounted() {
    if (this.playable) {
      register(this.file.guid);
      this.registeredGuid = this.file.guid;
    }
  },
  beforeUnmount() {
    this.unregister();
  },
  computed: {
    // The file is the track of the shared player, playing or paused
    current() {
      return this.playable && state.guid === this.file.guid;
    },
    playing() {
      return this.current && state.playing;
    },
    // The subtitles of the current file
    tracks() {
      return this.current ? state.tracks : [];
    },
    hasTracks() {
      return this.tracks.length > 0;
    },
    captionsOn() {
      return state.trackLanguage !== null;
    },
    cue() {
      return state.cue;
    },
    // What the select shows while the captions are off: the one a toggle would turn on
    selectedLanguage() {
      return state.trackLanguage ?? this.lastLanguage ?? preferredLanguage(this.tracks);
    },
    // A fixed name: `aria-pressed` tells whether they are on
    captionsLabel() {
      return i18n.t("FileModule.base", "Subtitles");
    },
    trackLabel() {
      return i18n.t("FileModule.base", "Subtitle language");
    },
    failed() {
      return this.playable && isFailed(this.file.guid);
    },
    canPlay() {
      return this.playable && this.linked && !this.failed;
    },
    time() {
      return state.time;
    },
    // The server's value first: it read the whole file, a browser only estimates the length of an MP3 with a
    // variable bitrate and no header
    duration() {
      return this.file.duration || state.duration || null;
    },
    meta() {
      if (this.current) {
        const duration2 = formatDuration(this.duration);
        return duration2 ? `${formatDuration(this.time)} / ${duration2}` : formatDuration(this.time);
      }
      const duration = formatDuration(this.file.duration);
      return duration ? `${duration} · ${this.size}` : this.size;
    },
    playLabel() {
      return this.playing ? i18n.t("FileModule.base", "Pause {fileName}", { fileName: this.file.fileName }) : i18n.t("FileModule.base", "Play {fileName}", { fileName: this.file.fileName });
    },
    failedLabel() {
      return i18n.t("FileModule.base", "This file can't be played.");
    },
    seekLabel() {
      return i18n.t("FileModule.base", "Position in {fileName}", { fileName: this.file.fileName });
    },
    seekValueText() {
      const time = formatDuration(this.time);
      const duration = formatDuration(this.duration);
      return duration ? i18n.t("FileModule.base", "{time} of {duration}", { time, duration }) : time;
    },
    invalid() {
      return Boolean(this.error);
    },
    uploading() {
      return this.progress !== null && !this.invalid;
    },
    // Sent, the server's answer is outstanding
    processing() {
      return this.uploading && this.progress >= 100;
    },
    // A file being uploaded, refused or not uploaded yet has nothing to link to
    linked() {
      return !this.uploading && !this.invalid && Boolean(this.file.viewUrl || this.file.url);
    },
    // Head and tail, so the head can be cut off and the extension stays
    name() {
      const fileName = String(this.file.fileName || "");
      const dot = fileName.lastIndexOf(".");
      return dot > 0 ? { head: fileName.slice(0, dot), tail: fileName.slice(dot) } : { head: fileName, tail: "" };
    },
    size() {
      return formatFileSize(this.file.size);
    },
    downloadLabel() {
      return i18n.t("FileModule.base", "Download {fileName}", { fileName: this.file.fileName });
    },
    canDescribe() {
      return this.describable && this.linked && Boolean(this.file.id) && String(this.file.mimeType || "").startsWith("image/");
    },
    described() {
      return Boolean(this.file.altText);
    },
    altLabel() {
      return i18n.t("FileModule.base", "ALT");
    },
    describeLabel() {
      return this.described ? i18n.t("FileModule.base", "Edit the image description of {fileName}", { fileName: this.file.fileName }) : i18n.t("FileModule.base", "Add an image description to {fileName}", { fileName: this.file.fileName });
    },
    removeLabel() {
      return i18n.t("base", "Remove {label}", { label: this.file.fileName });
    },
    uploadingLabel() {
      return this.processing ? i18n.t("FileModule.base", "Processing {fileName}", { fileName: this.file.fileName }) : i18n.t("FileModule.base", "Uploading {fileName}", { fileName: this.file.fileName });
    },
    // What the mobile app reads off a download link (FileDownload::getFileDataAttributes())
    downloadAttributes() {
      return {
        "data-pjax-prevent": "",
        "data-file-download": "",
        "data-file-url": this.file.downloadUrl || this.file.url,
        "data-file-name": this.file.fileName,
        "data-file-mime": this.file.mimeType
      };
    },
    // The thumbnail popover, initialized by the core `popover` addition (selector `.po`)
    popoverAttributes() {
      if (!this.file.previewUrl || !this.popoverPlacement) {
        return {};
      }
      return {
        class: "po",
        "data-bs-toggle": "popover",
        "data-bs-trigger": "hover",
        "data-bs-placement": this.popoverPlacement,
        "data-bs-container": "body",
        "data-bs-delay": "100",
        "data-bs-html": "true",
        "data-bs-content": `<img alt="${escapeHtml(this.file.altText || this.file.fileName)}" src="${escapeHtml(this.file.previewUrl)}" />`
      };
    }
  },
  methods: {
    unregister() {
      if (this.registeredGuid) {
        release(this.registeredGuid);
        this.registeredGuid = null;
      }
    },
    // The seek line and the play button go away on their own (the track ends, the file fails): when one holds the
    // focus, it moves on to the play button, or to the name link when the file can't be played. Watchers run before
    // the update of the DOM, so the focus is still where it was.
    keepFocus() {
      const active = document.activeElement;
      const lost = ["seek", "play", "captions", "track"].some((ref) => this.$refs[ref] && active === this.$refs[ref]);
      if (!lost) {
        return;
      }
      this.$nextTick(() => {
        const target2 = this.failed ? "a.file-row-name" : ".file-row-play";
        this.$el.querySelector(target2)?.focus();
      });
    },
    onPlay() {
      toggle(this.file, this.playlist || [this.file]);
    },
    onCaptions() {
      if (this.captionsOn) {
        this.lastLanguage = state.trackLanguage;
        setTrack(null);
      } else {
        setTrack(this.selectedLanguage);
      }
    },
    onTrack(event) {
      this.lastLanguage = event.target.value;
      setTrack(event.target.value);
    },
    onSeek(event) {
      seek(Number(event.target.value));
    },
    // Arrow keys step by seconds instead of the range's tiny native step (left and right swap in right-to-left layouts); Page keys, Home and End stay native
    onSeekKey(event) {
      const rtl = getComputedStyle(event.target).direction === "rtl";
      const direction = { ArrowLeft: rtl ? 1 : -1, ArrowRight: rtl ? -1 : 1, ArrowUp: 1, ArrowDown: -1 }[event.key];
      if (direction && !event.altKey && !event.ctrlKey && !event.metaKey) {
        event.preventDefault();
        seek(this.time + direction * SEEK_STEP);
      }
    },
    onRemove() {
      if (!this.busy) {
        this.$emit("remove");
      }
    }
  }
};
const _hoisted_1$i = ["data-preview-guid"];
const _hoisted_2$g = {
  key: 0,
  class: "file-row-name"
};
const _hoisted_3$d = { class: "file-row-name-head" };
const _hoisted_4$b = { class: "file-row-name-tail" };
const _hoisted_5$8 = ["href"];
const _hoisted_6$7 = { class: "file-row-name-head" };
const _hoisted_7$5 = { class: "file-row-name-tail" };
const _hoisted_8$4 = ["href"];
const _hoisted_9$3 = { class: "file-row-name-head" };
const _hoisted_10$3 = { class: "file-row-name-tail" };
const _hoisted_11$3 = { class: "file-row-meta" };
const _hoisted_12$3 = {
  key: 3,
  class: "invalid-feedback d-block"
};
const _hoisted_13$1 = {
  key: 4,
  class: "file-row-reason"
};
const _hoisted_14$1 = {
  key: 1,
  class: "file-row-subtitles"
};
const _hoisted_15$1 = ["aria-label", "value"];
const _hoisted_16$1 = ["value"];
const _hoisted_17$1 = ["aria-label", "aria-pressed", "data-bs-title"];
const _hoisted_18$1 = ["aria-label", "data-bs-title"];
const _hoisted_19$1 = ["aria-invalid", "aria-describedby", "data-bs-title"];
const _hoisted_20$1 = { class: "file-row-alt-label" };
const _hoisted_21$1 = {
  key: 0,
  class: "ti ti-check",
  "aria-hidden": "true"
};
const _hoisted_22$1 = { class: "visually-hidden" };
const _hoisted_23$1 = ["aria-label", "aria-disabled", "aria-busy", "data-bs-title"];
const _hoisted_24 = {
  key: 0,
  class: "spinner-border spinner-border-sm",
  "aria-hidden": "true"
};
const _hoisted_25 = {
  key: 1,
  class: "ti ti-trash",
  "aria-hidden": "true"
};
const _hoisted_26 = ["href", "aria-label", "data-bs-title"];
const _hoisted_27 = ["max", "value", "aria-label", "aria-valuetext"];
const _hoisted_28 = {
  key: 7,
  class: "file-row-caption"
};
function _sfc_render$l(_ctx, _cache, $props, $setup, $data, $options) {
  const _component_ProgressFrame = resolveComponent("ProgressFrame");
  return openBlock(), createElementBlock("div", {
    class: normalizeClass(["list-group-item file-row", {
      "is-uploading": $options.uploading,
      "is-processing": $options.processing,
      "is-invalid": $options.invalid,
      "is-current": $options.current,
      "is-failed": $options.failed,
      "has-subtitles": $options.hasTracks
    }]),
    role: "listitem",
    "data-preview-guid": $props.file.guid
  }, [
    createElementVNode(
      "i",
      {
        class: normalizeClass(["ti file-row-icon", "ti-" + ($props.file.icon || "file")]),
        "aria-hidden": "true"
      },
      null,
      2
      /* CLASS */
    ),
    createElementVNode(
      "span",
      mergeProps({ class: "file-row-text" }, $options.popoverAttributes),
      [
        !$options.linked ? (openBlock(), createElementBlock("span", _hoisted_2$g, [
          createElementVNode(
            "span",
            _hoisted_3$d,
            toDisplayString($options.name.head),
            1
            /* TEXT */
          ),
          createElementVNode(
            "span",
            _hoisted_4$b,
            toDisplayString($options.name.tail),
            1
            /* TEXT */
          )
        ])) : $props.file.viewUrl ? (openBlock(), createElementBlock("a", {
          key: 1,
          class: normalizeClass(["file-row-name", { highlight: !!$props.file.highlight }]),
          href: $props.file.viewUrl,
          "data-bs-target": "#globalModal"
        }, [
          createElementVNode(
            "span",
            _hoisted_6$7,
            toDisplayString($options.name.head),
            1
            /* TEXT */
          ),
          createElementVNode(
            "span",
            _hoisted_7$5,
            toDisplayString($options.name.tail),
            1
            /* TEXT */
          )
        ], 10, _hoisted_5$8)) : (openBlock(), createElementBlock("a", mergeProps({
          key: 2,
          class: ["file-row-name", { highlight: !!$props.file.highlight }],
          href: $props.file.url,
          target: "_blank",
          rel: "noopener"
        }, $options.downloadAttributes), [
          createElementVNode(
            "span",
            _hoisted_9$3,
            toDisplayString($options.name.head),
            1
            /* TEXT */
          ),
          createElementVNode(
            "span",
            _hoisted_10$3,
            toDisplayString($options.name.tail),
            1
            /* TEXT */
          )
        ], 16, _hoisted_8$4)),
        createElementVNode(
          "span",
          _hoisted_11$3,
          "(" + toDisplayString($options.meta) + ")",
          1
          /* TEXT */
        ),
        $options.invalid ? (openBlock(), createElementBlock(
          "span",
          _hoisted_12$3,
          toDisplayString($props.error),
          1
          /* TEXT */
        )) : createCommentVNode("v-if", true),
        $options.failed ? (openBlock(), createElementBlock(
          "span",
          _hoisted_13$1,
          toDisplayString($options.failedLabel),
          1
          /* TEXT */
        )) : createCommentVNode("v-if", true)
      ],
      16
      /* FULL_PROPS */
    ),
    $options.uploading ? (openBlock(), createBlock(_component_ProgressFrame, {
      key: 0,
      class: "file-row-progress",
      value: $props.progress,
      indeterminate: $options.processing,
      label: $options.uploadingLabel
    }, null, 8, ["value", "indeterminate", "label"])) : createCommentVNode("v-if", true),
    $options.hasTracks ? (openBlock(), createElementBlock("span", _hoisted_14$1, [
      $options.tracks.length > 1 ? (openBlock(), createElementBlock("select", {
        key: 0,
        ref: "track",
        class: "form-select form-select-sm file-row-track",
        "aria-label": $options.trackLabel,
        value: $options.selectedLanguage,
        onChange: _cache[0] || (_cache[0] = (...args) => $options.onTrack && $options.onTrack(...args))
      }, [
        (openBlock(true), createElementBlock(
          Fragment,
          null,
          renderList($options.tracks, (track) => {
            return openBlock(), createElementBlock("option", {
              key: track.language,
              value: track.language
            }, toDisplayString(track.label), 9, _hoisted_16$1);
          }),
          128
          /* KEYED_FRAGMENT */
        ))
      ], 40, _hoisted_15$1)) : createCommentVNode("v-if", true),
      createElementVNode("button", {
        ref: "captions",
        type: "button",
        class: "btn btn-ghost btn-sm btn-icon-only file-row-captions",
        "aria-label": $options.captionsLabel,
        "aria-pressed": $options.captionsOn ? "true" : "false",
        "data-bs-title": $options.captionsLabel,
        "data-bs-toggle": "tooltip",
        onClick: _cache[1] || (_cache[1] = (...args) => $options.onCaptions && $options.onCaptions(...args))
      }, [..._cache[7] || (_cache[7] = [
        createElementVNode(
          "i",
          {
            class: "ti ti-badge-cc",
            "aria-hidden": "true"
          },
          null,
          -1
          /* CACHED */
        )
      ])], 8, _hoisted_17$1)
    ])) : createCommentVNode("v-if", true),
    $options.canPlay ? (openBlock(), createElementBlock("button", {
      key: 2,
      ref: "play",
      type: "button",
      class: "btn btn-ghost btn-sm btn-icon-only file-row-play",
      "aria-label": $options.playLabel,
      "data-bs-title": $options.playLabel,
      "data-bs-toggle": "tooltip",
      onClick: _cache[2] || (_cache[2] = (...args) => $options.onPlay && $options.onPlay(...args))
    }, [
      createElementVNode(
        "i",
        {
          class: normalizeClass(["ti", $options.playing ? "ti-player-pause" : "ti-player-play"]),
          "aria-hidden": "true"
        },
        null,
        2
        /* CLASS */
      )
    ], 8, _hoisted_18$1)) : createCommentVNode("v-if", true),
    $options.canDescribe ? (openBlock(), createElementBlock("button", {
      key: 3,
      ref: "describe",
      type: "button",
      class: normalizeClass(["btn btn-ghost btn-sm file-row-alt", { "is-described": $options.described }]),
      "aria-invalid": $props.altErrorId ? "true" : null,
      "aria-describedby": $props.altErrorId || null,
      "data-bs-title": $options.describeLabel,
      "data-bs-toggle": "tooltip",
      onClick: _cache[3] || (_cache[3] = ($event) => _ctx.$emit("describe"))
    }, [
      createElementVNode(
        "span",
        _hoisted_20$1,
        toDisplayString($options.altLabel),
        1
        /* TEXT */
      ),
      $options.described ? (openBlock(), createElementBlock("i", _hoisted_21$1)) : createCommentVNode("v-if", true),
      _cache[8] || (_cache[8] = createTextVNode()),
      createElementVNode(
        "span",
        _hoisted_22$1,
        toDisplayString($options.describeLabel),
        1
        /* TEXT */
      )
    ], 10, _hoisted_19$1)) : createCommentVNode("v-if", true),
    $props.action === "remove" ? (openBlock(), createElementBlock("button", {
      key: 4,
      type: "button",
      class: "btn btn-ghost btn-ghost-danger btn-sm btn-icon-only file-row-action",
      "aria-label": $options.removeLabel,
      "aria-disabled": $props.busy ? "true" : null,
      "aria-busy": $props.busy ? "true" : null,
      "data-bs-title": $options.removeLabel,
      "data-bs-toggle": "tooltip",
      onClick: _cache[4] || (_cache[4] = (...args) => $options.onRemove && $options.onRemove(...args))
    }, [
      $props.busy ? (openBlock(), createElementBlock("span", _hoisted_24)) : (openBlock(), createElementBlock("i", _hoisted_25))
    ], 8, _hoisted_23$1)) : $options.linked ? (openBlock(), createElementBlock("a", mergeProps({
      key: 5,
      class: "btn btn-ghost btn-sm btn-icon-only file-row-action",
      href: $props.file.downloadUrl || $props.file.url
    }, $options.downloadAttributes, {
      "aria-label": $options.downloadLabel,
      "data-bs-title": $options.downloadLabel,
      "data-bs-toggle": "tooltip"
    }), [..._cache[9] || (_cache[9] = [
      createElementVNode(
        "i",
        {
          class: "ti ti-download",
          "aria-hidden": "true"
        },
        null,
        -1
        /* CACHED */
      )
    ])], 16, _hoisted_26)) : createCommentVNode("v-if", true),
    $options.current ? (openBlock(), createElementBlock("input", {
      key: 6,
      ref: "seek",
      type: "range",
      class: "form-range file-row-seek",
      min: "0",
      max: $options.duration || 0,
      step: "any",
      value: $options.time,
      "aria-label": $options.seekLabel,
      "aria-valuetext": $options.seekValueText,
      onInput: _cache[5] || (_cache[5] = (...args) => $options.onSeek && $options.onSeek(...args)),
      onKeydown: _cache[6] || (_cache[6] = (...args) => $options.onSeekKey && $options.onSeekKey(...args))
    }, null, 40, _hoisted_27)) : createCommentVNode("v-if", true),
    $options.hasTracks && $options.captionsOn ? (openBlock(), createElementBlock(
      "div",
      _hoisted_28,
      toDisplayString($options.cue),
      1
      /* TEXT */
    )) : createCommentVNode("v-if", true)
  ], 10, _hoisted_1$i);
}
const __hhComponent$l = /* @__PURE__ */ _export_sfc(_sfc_main$l, [["render", _sfc_render$l]]);
__hhComponent$l.__hhMeta = { "i18n": ["FileModule.base", "base"], "uses": ["progress-frame"] };
const _sfc_main$k = {
  props: {
    modelName: { type: String, default: "" },
    busy: { type: Boolean, default: false }
  },
  emits: ["submit"],
  data() {
    return {
      // Mutated in place, never reassigned — see the class docblock's
      // "Reactivity note" section.
      errors: {}
    };
  },
  provide() {
    return {
      [FORM_CONTEXT_KEY]: {
        modelName: computed(() => this.modelName),
        busy: computed(() => this.busy),
        errors: computed(() => this.errors),
        clearError: this.clearError,
        registerField: this.registerField,
        unregisterField: this.unregisterField
      }
    };
  },
  created() {
    this._fields = [];
  },
  computed: {
    // Messages for attributes that currently have an error but no registered field to
    // show it on — see the class docblock's "Form-level fallback for unowned errors"
    // section. Excludes every attribute `this._fields` (registerField()/unregisterField(),
    // see `form/fieldMixin.js`) knows about, so a field's own inline `invalid-feedback`
    // never gets a duplicate here.
    unownedErrorMessages() {
      const ownedAttributes = new Set(this._fields.map((field) => field.attribute));
      const messages = [];
      Object.keys(this.errors).forEach((attribute) => {
        if (ownedAttributes.has(attribute)) {
          return;
        }
        const attributeMessages = this.errors[attribute];
        if (Array.isArray(attributeMessages)) {
          messages.push(...attributeMessages);
        }
      });
      return messages;
    }
  },
  methods: {
    onSubmit() {
      this.$emit("submit");
    },
    setErrors(payload) {
      const source = payload || {};
      let unwrapped = source;
      if (source.errors && typeof source.errors === "object") {
        unwrapped = source.errors;
      } else if (source.error && source.error.errors && typeof source.error.errors === "object") {
        unwrapped = source.error.errors;
      }
      this.clearErrors();
      if (!unwrapped || typeof unwrapped !== "object" || Array.isArray(unwrapped)) {
        return;
      }
      Object.assign(this.errors, unwrapped);
    },
    clearErrors() {
      Object.keys(this.errors).forEach((attribute) => {
        delete this.errors[attribute];
      });
    },
    clearError(attribute) {
      if (Object.prototype.hasOwnProperty.call(this.errors, attribute)) {
        delete this.errors[attribute];
      }
    },
    registerField(attribute, instance) {
      this._fields.push({ attribute, instance });
    },
    unregisterField(attribute, instance) {
      const index = this._fields.findIndex((entry) => entry.instance === instance);
      if (index !== -1) {
        this._fields.splice(index, 1);
      }
    },
    /**
     * Focuses this form's first focusable field — what a form opened in a dialog wants on
     * the modal's `opened`, so the user can start typing without reaching for the mouse.
     *
     * Fields register on mount, so "first" is the first one in the template, which is the
     * first one the user sees. A field without a `focus()` method is skipped rather than
     * ending the search.
     */
    focusFirstField() {
      const entry = this._fields.find((field) => typeof field.instance.focus === "function");
      if (entry) {
        entry.instance.focus();
      }
    },
    focusFirstError() {
      const entry = this._fields.find((field) => {
        const messages = this.errors[field.attribute];
        return Array.isArray(messages) && messages.length > 0;
      });
      if (entry && typeof entry.instance.focus === "function") {
        entry.instance.focus();
      }
    }
  }
};
const _hoisted_1$h = {
  key: 0,
  class: "alert alert-danger error-summary"
};
function _sfc_render$k(_ctx, _cache, $props, $setup, $data, $options) {
  return openBlock(), createElementBlock(
    "form",
    {
      onSubmit: _cache[0] || (_cache[0] = withModifiers((...args) => $options.onSubmit && $options.onSubmit(...args), ["prevent"]))
    },
    [
      $options.unownedErrorMessages.length ? (openBlock(), createElementBlock("div", _hoisted_1$h, [
        createElementVNode("ul", null, [
          (openBlock(true), createElementBlock(
            Fragment,
            null,
            renderList($options.unownedErrorMessages, (message, index) => {
              return openBlock(), createElementBlock(
                "li",
                { key: index },
                toDisplayString(message),
                1
                /* TEXT */
              );
            }),
            128
            /* KEYED_FRAGMENT */
          ))
        ])
      ])) : createCommentVNode("v-if", true),
      renderSlot(_ctx.$slots, "default")
    ],
    32
    /* NEED_HYDRATION */
  );
}
const __hhComponent$k = /* @__PURE__ */ _export_sfc(_sfc_main$k, [["render", _sfc_render$k]]);
__hhComponent$k.__hhMeta = { "i18n": [], "uses": [] };
const _sfc_main$j = {
  mixins: [fieldMixin],
  props: {
    modelValue: { type: String, default: "" },
    type: { type: String, default: "text" }
  },
  emits: ["update:modelValue"],
  computed: {
    internalValue: {
      get() {
        return this.modelValue;
      },
      set(value) {
        if (this.refuseWhileDisabled()) {
          return;
        }
        this.$emit("update:modelValue", value);
        this.clearOwnError();
      }
    }
  },
  methods: {
    focus() {
      if (this.$refs.input) {
        this.$refs.input.focus();
      }
    }
  }
};
const _hoisted_1$g = ["for"];
const _hoisted_2$f = ["id", "name", "type", "placeholder", "readonly", "aria-disabled", "aria-required", "aria-invalid", "aria-describedby"];
const _hoisted_3$c = ["id"];
const _hoisted_4$a = ["id"];
function _sfc_render$j(_ctx, _cache, $props, $setup, $data, $options) {
  return openBlock(), createElementBlock(
    "div",
    {
      class: normalizeClass(["mb-3", [`field-${_ctx.fieldId}`, { required: _ctx.required }]])
    },
    [
      _ctx.label ? (openBlock(), createElementBlock("label", {
        key: 0,
        for: _ctx.fieldId,
        class: "form-label"
      }, toDisplayString(_ctx.label), 9, _hoisted_1$g)) : createCommentVNode("v-if", true),
      withDirectives(createElementVNode("input", {
        ref: "input",
        id: _ctx.fieldId,
        name: _ctx.fieldName,
        type: $props.type,
        class: normalizeClass(["form-control", { "is-invalid": _ctx.hasError }]),
        placeholder: _ctx.placeholder,
        readonly: _ctx.isDisabled,
        "aria-disabled": _ctx.isDisabled ? "true" : null,
        "aria-required": _ctx.required ? "true" : null,
        "aria-invalid": _ctx.hasError ? "true" : null,
        "aria-describedby": _ctx.describedBy,
        "onUpdate:modelValue": _cache[0] || (_cache[0] = ($event) => $options.internalValue = $event)
      }, null, 10, _hoisted_2$f), [
        [vModelDynamic, $options.internalValue]
      ]),
      _ctx.hint ? (openBlock(), createElementBlock("div", {
        key: 1,
        id: _ctx.hintId,
        class: "form-text text-muted"
      }, toDisplayString(_ctx.hint), 9, _hoisted_3$c)) : createCommentVNode("v-if", true),
      _ctx.hasError ? (openBlock(), createElementBlock("div", {
        key: 2,
        id: _ctx.errorId,
        class: "invalid-feedback"
      }, [
        (openBlock(true), createElementBlock(
          Fragment,
          null,
          renderList(_ctx.errorMessages, (message, index) => {
            return openBlock(), createElementBlock(
              "div",
              { key: index },
              toDisplayString(message),
              1
              /* TEXT */
            );
          }),
          128
          /* KEYED_FRAGMENT */
        ))
      ], 8, _hoisted_4$a)) : createCommentVNode("v-if", true)
    ],
    2
    /* CLASS */
  );
}
const __hhComponent$j = /* @__PURE__ */ _export_sfc(_sfc_main$j, [["render", _sfc_render$j]]);
__hhComponent$j.__hhMeta = { "i18n": [], "uses": [] };
const _sfc_main$i = {
  name: "ImageAltTextModal",
  components: { UiModal: __hhComponent$v, HumHubForm: __hhComponent$k, TextField: __hhComponent$j },
  props: {
    src: { type: String, default: null },
    required: { type: Boolean, default: false },
    editing: { type: Boolean, default: false },
    value: { type: String, default: "" }
  },
  emits: ["save", "cancel"],
  data() {
    return {
      show: false,
      alt: this.value || "",
      saved: false
    };
  },
  computed: {
    titleLabel() {
      return i18n.t("ContentModule.richtexteditor", "Describe the image");
    },
    altLabel() {
      return i18n.t("ContentModule.richtexteditor", "Alternative text");
    },
    // Only an image being inserted must be described or removed
    dismissible() {
      return this.editing || !this.required;
    },
    dismissLabel() {
      if (this.editing) {
        return i18n.t("base", "Cancel");
      }
      return this.required ? this.removeLabel : this.skipLabel;
    },
    // An attachment is no decoration: without a text it is named by its file name
    hintLabel() {
      return this.required || this.editing ? i18n.t("ContentModule.richtexteditor", "Describe the image for people who cannot see it.") : i18n.t("ContentModule.richtexteditor", "Describe the image for people who cannot see it. Leave it empty if the image is purely decorative.");
    },
    requiredMessage() {
      return i18n.t("ContentModule.richtexteditor", "Please describe the image.");
    },
    skipLabel() {
      return i18n.t("ContentModule.richtexteditor", "Skip");
    },
    removeLabel() {
      return i18n.t("ContentModule.richtexteditor", "Remove image");
    },
    saveLabel() {
      return i18n.t("base", "Save");
    }
  },
  mounted() {
    this.show = true;
  },
  methods: {
    focusInput() {
      this.$refs.field?.$refs.input?.focus();
    },
    save() {
      if (this.required && this.alt.trim() === "") {
        this.$refs.form.setErrors({ alt: [this.requiredMessage] });
        this.focusInput();
        return;
      }
      this.saved = true;
      this.show = false;
    },
    onClosed() {
      const event = this.saved ? new CustomEvent("altText:save", { bubbles: true, detail: { alt: this.alt.trim() } }) : new CustomEvent("altText:cancel", { bubbles: true });
      this.$el.dispatchEvent(event);
      if (this.saved) {
        this.$emit("save", this.alt.trim());
      } else {
        this.$emit("cancel");
      }
    }
  }
};
const _hoisted_1$f = ["id"];
const _hoisted_2$e = ["src"];
function _sfc_render$i(_ctx, _cache, $props, $setup, $data, $options) {
  const _component_TextField = resolveComponent("TextField");
  const _component_HumHubForm = resolveComponent("HumHubForm");
  const _component_UiModal = resolveComponent("UiModal");
  return openBlock(), createBlock(_component_UiModal, {
    show: $data.show,
    "onUpdate:show": _cache[3] || (_cache[3] = ($event) => $data.show = $event),
    title: $options.titleLabel,
    "backdrop-close": $options.dismissible,
    keyboard: $options.dismissible,
    onOpened: $options.focusInput,
    onClosed: $options.onClosed
  }, createSlots({
    footer: withCtx(() => [
      createElementVNode(
        "button",
        {
          type: "button",
          class: "btn btn-light",
          onClick: _cache[1] || (_cache[1] = ($event) => $data.show = false)
        },
        toDisplayString($options.dismissLabel),
        1
        /* TEXT */
      ),
      createElementVNode(
        "button",
        {
          type: "button",
          class: "btn btn-primary",
          onClick: _cache[2] || (_cache[2] = (...args) => $options.save && $options.save(...args))
        },
        toDisplayString($options.saveLabel),
        1
        /* TEXT */
      )
    ]),
    default: withCtx(() => [
      $props.src ? (openBlock(), createElementBlock("img", {
        key: 0,
        src: $props.src,
        alt: "",
        class: "image-alt-text-preview"
      }, null, 8, _hoisted_2$e)) : createCommentVNode("v-if", true),
      createVNode(_component_HumHubForm, {
        ref: "form",
        "model-name": "ImageAltText",
        onSubmit: $options.save
      }, {
        default: withCtx(() => [
          createVNode(_component_TextField, {
            ref: "field",
            attribute: "alt",
            label: $options.altLabel,
            hint: $options.hintLabel,
            required: $props.required,
            modelValue: $data.alt,
            "onUpdate:modelValue": _cache[0] || (_cache[0] = ($event) => $data.alt = $event)
          }, null, 8, ["label", "hint", "required", "modelValue"])
        ]),
        _: 1
        /* STABLE */
      }, 8, ["onSubmit"])
    ]),
    _: 2
    /* DYNAMIC */
  }, [
    !$options.dismissible ? {
      name: "header",
      fn: withCtx(({ titleId }) => [
        createElementVNode("h5", {
          class: "modal-title",
          id: titleId
        }, toDisplayString($options.titleLabel), 9, _hoisted_1$f)
      ]),
      key: "0"
    } : void 0
  ]), 1032, ["show", "title", "backdrop-close", "keyboard", "onOpened", "onClosed"]);
}
const __hhComponent$i = /* @__PURE__ */ _export_sfc(_sfc_main$i, [["render", _sfc_render$i]]);
__hhComponent$i.__hhMeta = { "i18n": ["ContentModule.richtexteditor", "base"], "uses": ["hum-hub-form", "text-field", "ui-modal"] };
const plainClick = (event) => !(event.button > 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey);
const _sfc_main$h = {
  name: "PathBar",
  props: {
    path: { type: Array, default: () => [] },
    rootLabel: { type: String, required: true },
    rootUrl: { type: String, required: true },
    canDrop: { type: Function, default: () => false },
    // No `type`: `dropTargetId` must keep `null` (the root) distinct from `undefined` (no
    // target, the default) - `type: [Number, String, null]` trips Vue's prop validator (it
    // treats `null` as "no type restriction" only when it is the *sole* type, not inside an
    // array) and can warn or coerce `null` back to the default.
    dropTargetId: { default: void 0 }
  },
  emits: ["navigate", "drag-over", "drag-leave", "drop-on"],
  computed: {
    parentId() {
      return this.path.length > 1 ? this.path[this.path.length - 2].id : null;
    },
    backLabel() {
      return i18n.t("base", "Back");
    },
    navLabel() {
      return i18n.t("base", "Breadcrumb");
    }
  },
  methods: {
    focusCurrent() {
      const target2 = this.path.length ? this.$refs.current : this.$refs.root;
      (Array.isArray(target2) ? target2[0] : target2)?.focus();
    },
    follow(id, event) {
      if (!plainClick(event)) {
        return;
      }
      event.preventDefault();
      this.$emit("navigate", id);
    },
    targetClass(id) {
      return { "is-drop-target": this.dropTargetId !== void 0 && this.dropTargetId === id };
    },
    dropHandlers(id) {
      return {
        dragover: (event) => {
          if (this.canDrop(id, event)) {
            event.preventDefault();
            this.$emit("drag-over", id, event);
          }
        },
        dragleave: (event) => {
          if (!event.currentTarget.contains(event.relatedTarget)) {
            this.$emit("drag-leave", id, event);
          }
        },
        drop: (event) => {
          if (!this.canDrop(id, event)) {
            return;
          }
          event.preventDefault();
          event.stopPropagation();
          this.$emit("drop-on", id, event);
        }
      };
    }
  }
};
const _hoisted_1$e = { class: "path-bar" };
const _hoisted_2$d = ["aria-label", "title"];
const _hoisted_3$b = ["aria-label"];
const _hoisted_4$9 = { class: "breadcrumb" };
const _hoisted_5$7 = ["href", "aria-label", "title", "aria-current"];
const _hoisted_6$6 = ["aria-current"];
const _hoisted_7$4 = ["href", "title", "onClick"];
const _hoisted_8$3 = ["title"];
function _sfc_render$h(_ctx, _cache, $props, $setup, $data, $options) {
  return openBlock(), createElementBlock("div", _hoisted_1$e, [
    $props.path.length ? (openBlock(), createElementBlock("button", {
      key: 0,
      type: "button",
      class: "btn btn-ghost btn-icon-only path-bar-back",
      "aria-label": $options.backLabel,
      title: $options.backLabel,
      onClick: _cache[0] || (_cache[0] = ($event) => _ctx.$emit("navigate", $options.parentId))
    }, [..._cache[2] || (_cache[2] = [
      createElementVNode(
        "i",
        {
          class: "ti ti-arrow-left",
          "aria-hidden": "true"
        },
        null,
        -1
        /* CACHED */
      )
    ])], 8, _hoisted_2$d)) : createCommentVNode("v-if", true),
    createElementVNode("nav", {
      class: "path-bar-nav",
      "aria-label": $options.navLabel
    }, [
      createElementVNode("ol", _hoisted_4$9, [
        createElementVNode(
          "li",
          mergeProps({
            class: ["breadcrumb-item", [$options.targetClass(null), { active: !$props.path.length }]]
          }, toHandlers($props.path.length ? $options.dropHandlers(null) : {}, true)),
          [
            createElementVNode("a", {
              ref: "root",
              href: $props.rootUrl,
              class: "path-bar-root",
              "aria-label": $props.rootLabel,
              title: $props.rootLabel,
              "aria-current": $props.path.length ? null : "page",
              onClick: _cache[1] || (_cache[1] = ($event) => $options.follow(null, $event))
            }, [..._cache[3] || (_cache[3] = [
              createElementVNode(
                "i",
                {
                  class: "ti ti-folders",
                  "aria-hidden": "true"
                },
                null,
                -1
                /* CACHED */
              )
            ])], 8, _hoisted_5$7)
          ],
          16
          /* FULL_PROPS */
        ),
        (openBlock(true), createElementBlock(
          Fragment,
          null,
          renderList($props.path, (crumb, index) => {
            return openBlock(), createElementBlock("li", mergeProps({
              key: crumb.id,
              class: ["breadcrumb-item", [$options.targetClass(crumb.id), { active: index === $props.path.length - 1 }]],
              "aria-current": index === $props.path.length - 1 ? "page" : null
            }, toHandlers(index < $props.path.length - 1 ? $options.dropHandlers(crumb.id) : {}, true)), [
              index < $props.path.length - 1 ? (openBlock(), createElementBlock("a", {
                key: 0,
                href: crumb.url,
                title: crumb.title,
                onClick: ($event) => $options.follow(crumb.id, $event)
              }, toDisplayString(crumb.title), 9, _hoisted_7$4)) : (openBlock(), createElementBlock("span", {
                key: 1,
                ref_for: true,
                ref: "current",
                tabindex: "-1",
                title: crumb.title
              }, toDisplayString(crumb.title), 9, _hoisted_8$3))
            ], 16, _hoisted_6$6);
          }),
          128
          /* KEYED_FRAGMENT */
        ))
      ])
    ], 8, _hoisted_3$b),
    renderSlot(_ctx.$slots, "end")
  ]);
}
const __hhComponent$h = /* @__PURE__ */ _export_sfc(_sfc_main$h, [["render", _sfc_render$h]]);
__hhComponent$h.__hhMeta = { "i18n": ["base"], "uses": [] };
const toImage = (value) => {
  if (value === null || value === void 0 || value === "") {
    return null;
  }
  if (typeof value === "object") {
    return typeof value.type === "string" && value.type !== "" ? value : null;
  }
  const text = String(value).trim();
  if (text === "") {
    return null;
  }
  if (text.startsWith("{")) {
    try {
      return toImage(JSON.parse(text));
    } catch (error) {
      return null;
    }
  }
  if (text.includes("<")) {
    log.warn("Picker item image given as HTML is not rendered — give an image description instead", text);
    return null;
  }
  if (text.startsWith("/") || text.startsWith("http")) {
    return { type: "url", url: text };
  }
  if (text.startsWith("#")) {
    return { type: "color", color: text };
  }
  if (text.startsWith("ti-")) {
    return { type: "icon", name: text.slice(3) };
  }
  return { type: "icon", name: text };
};
const NUMBERS = ["maxSelection", "suggested", "minInput", "maxInput", "maxResults", "search"];
const BOOLEANS = ["allowNew", "allowClear", "listed", "required"];
const STRINGS = ["source", "url", "itemKey", "placeholder", "placeholderMore", "label", "newPrefix"];
const camel = (name) => name.replace(/-([a-z])/g, (all, letter) => letter.toUpperCase());
const readBoolean = (value) => value === "" || value === "true" || value === "1";
const readNumber = (value) => {
  if (value === null || value === void 0 || String(value).trim() === "") {
    return void 0;
  }
  const number = Number(value);
  return Number.isNaN(number) ? void 0 : number;
};
const labelOf = (select) => {
  const labels = [...select.labels || []];
  return labels.find((label) => !label.contains(select)) || labels[0] || select.closest("label");
};
const labelText = (label, select) => {
  if (!label.contains(select)) {
    return label.textContent.trim();
  }
  const copy = label.cloneNode(true);
  copy.querySelectorAll("select, .picker-host").forEach((node) => node.remove());
  return copy.textContent.replace(/\s+/g, " ").trim();
};
const readOption = (option) => {
  const image = option.dataset.image ?? (option.dataset.color ? { type: "color", color: option.dataset.color } : null);
  return {
    id: option.value,
    text: option.dataset.text ?? option.textContent.trim(),
    subText: option.dataset.subText ?? null,
    image: typeof image === "string" && image.trim().startsWith("{") ? toImage(image) : image,
    disabled: option.disabled,
    locked: option.hasAttribute("data-locked"),
    group: option.parentElement && option.parentElement.tagName === "OPTGROUP" ? option.parentElement.label : null
  };
};
const readSelection = (select) => [...select.options].filter((option) => option.selected && option.value !== "").map(readOption);
const readConfig = (select) => {
  const config2 = {};
  let json = {};
  try {
    json = select.dataset.pickerConfig ? JSON.parse(select.dataset.pickerConfig) : {};
  } catch (error) {
    json = {};
  }
  Object.assign(config2, json);
  const minimumResultsForSearch = readNumber(select.getAttribute("data-minimum-results-for-search"));
  if (minimumResultsForSearch !== void 0) {
    config2.search = minimumResultsForSearch;
  }
  if (select.hasAttribute("data-ui-select2-allow-new")) {
    config2.allowNew = true;
  }
  Object.keys(select.dataset).forEach((key) => {
    if (!key.startsWith("picker") || key === "pickerConfig" || key === "pickerBound") {
      return;
    }
    const name = camel(key.slice("picker".length).replace(/^./, (letter) => letter.toLowerCase()));
    const value = select.dataset[key];
    if (NUMBERS.includes(name)) {
      const number = readNumber(value);
      if (number !== void 0) {
        config2[name] = number;
      }
    } else if (BOOLEANS.includes(name)) {
      config2[name] = readBoolean(value);
    } else if (STRINGS.includes(name)) {
      config2[name] = value;
    }
  });
  const hasSource = !!(config2.source || config2.url);
  const selection = readSelection(select);
  const label = labelOf(select);
  config2.multiple = select.multiple;
  config2.disabled = select.disabled;
  config2.invalid = select.classList.contains("is-invalid");
  config2.required = config2.required || select.required || select.getAttribute("aria-required") === "true";
  config2.autofocus = select.autofocus;
  config2.label = config2.label || (label ? labelText(label, select) : "") || select.getAttribute("aria-label") || "";
  config2.options = hasSource ? [] : [...select.options].map(readOption);
  config2.initialItems = selection;
  config2.modelValue = select.multiple ? selection.map((item) => item.id) : selection[0]?.id ?? "";
  config2.allowClear = config2.allowClear ?? [...select.options].some((option) => option.value === "");
  config2.name = null;
  return config2;
};
const pruneAfterReset = (select, initialValues) => {
  [...select.options].filter((option) => !option.selected && !option.defaultSelected).forEach((option) => option.remove());
  const position = (option) => {
    const index = initialValues.indexOf(option.value);
    return index < 0 ? initialValues.length : index;
  };
  [...select.options].sort((a, b) => position(a) - position(b)).forEach((option) => select.appendChild(option));
};
const describeImage = (image) => image && typeof image === "object" ? JSON.stringify(image) : null;
const writeSelection = (select, items, { prune }) => {
  const ids = items.map((item) => item.id);
  const before = [...select.selectedOptions].map((option) => option.value).join("\n");
  const byValue = new Map([...select.options].map((option) => [option.value, option]));
  items.forEach((item) => {
    let option = byValue.get(item.id);
    if (!option) {
      option = select.ownerDocument.createElement("option");
      option.value = item.id;
      option.textContent = item.text;
      option.dataset.text = item.text;
      if (item.subText) {
        option.dataset.subText = item.subText;
      }
      const image = describeImage(item.image);
      if (image) {
        option.dataset.image = image;
      }
    }
    if (prune || !option.parentNode) {
      select.appendChild(option);
    }
  });
  [...select.options].forEach((option) => {
    const chosen = ids.includes(option.value);
    if (!chosen && prune && !option.defaultSelected && option.value !== "") {
      option.remove();
      return;
    }
    option.selected = chosen;
  });
  if (!select.multiple && ids.length === 0) {
    let empty = [...select.options].find((option) => option.value === "");
    if (!empty) {
      empty = select.ownerDocument.createElement("option");
      empty.value = "";
      select.prepend(empty);
    }
    empty.selected = true;
  }
  if ([...select.selectedOptions].map((option) => option.value).join("\n") !== before) {
    select.dispatchEvent(new Event("change", { bubbles: true }));
  }
};
const _sfc_main$g = {
  name: "PickerImage",
  props: {
    image: { type: Object, default: null },
    size: { type: Number, default: 24 }
  },
  computed: {
    registered() {
      return this.image ? getPickerImage(this.image.type) : null;
    },
    kind() {
      if (!this.image) {
        return null;
      }
      if (["icon", "color", "url"].includes(this.image.type)) {
        return this.image.type;
      }
      return this.registered ? "registered" : null;
    },
    iconClass() {
      const name = String(this.image.name || "");
      return name.startsWith("fa-") ? ["fa", name] : ["ti", `ti-${name}`];
    }
  }
};
const _hoisted_1$d = ["src", "width", "height"];
function _sfc_render$g(_ctx, _cache, $props, $setup, $data, $options) {
  return $options.kind === "icon" ? (openBlock(), createElementBlock(
    "i",
    {
      key: 0,
      class: normalizeClass($options.iconClass),
      "aria-hidden": "true"
    },
    null,
    2
    /* CLASS */
  )) : $options.kind === "color" ? (openBlock(), createElementBlock(
    "span",
    {
      key: 1,
      class: "picker-color",
      style: normalizeStyle({ backgroundColor: $props.image.color }),
      "aria-hidden": "true"
    },
    null,
    4
    /* STYLE */
  )) : $options.kind === "url" ? (openBlock(), createElementBlock("img", {
    key: 2,
    src: $props.image.url,
    width: $props.size,
    height: $props.size,
    class: "rounded",
    alt: ""
  }, null, 8, _hoisted_1$d)) : $options.kind === "registered" ? (openBlock(), createBlock(
    resolveDynamicComponent($options.registered.component),
    normalizeProps(mergeProps({ key: 3 }, $options.registered.toProps($props.image, $props.size))),
    null,
    16
    /* FULL_PROPS */
  )) : createCommentVNode("v-if", true);
}
const __hhComponent$g = /* @__PURE__ */ _export_sfc(_sfc_main$g, [["render", _sfc_render$g]]);
__hhComponent$g.__hhMeta = { "i18n": [], "uses": [] };
const fold = (text) => String(text).normalize("NFD").replace(/\p{M}/gu, "").toLocaleLowerCase();
const matches = (text, term) => term === "" || fold(text).includes(fold(term));
const normalizeItem = (raw, itemKey = "id") => ({
  id: String(raw[itemKey] ?? raw.id),
  text: String(raw.text ?? raw.title ?? raw.displayName ?? raw.name ?? raw.id),
  subText: raw.subText ?? raw.displayNameSub ?? null,
  image: toImage(raw.image),
  disabled: raw.disabled === true,
  locked: raw.locked === true
});
const hasKey = (raw, itemKey) => !!raw && (raw[itemKey] ?? raw.id) !== void 0 && (raw[itemKey] ?? raw.id) !== null;
const staticSource = (items) => {
  const all = items.map((item) => normalizeItem(item));
  return {
    remote: false,
    newImage: null,
    search: (term) => Promise.resolve(all.filter((item) => matches(item.text, term)))
  };
};
const answerList = (response) => {
  if (Array.isArray(response)) {
    return response;
  }
  if (response && Array.isArray(response.data)) {
    return response.data;
  }
  if (response && Array.isArray(response.results)) {
    return response.results;
  }
  return [];
};
const legacySource = (url2, itemKey = "id") => ({
  remote: true,
  newImage: null,
  search: (term) => client.get(`${url2}${url2.includes("?") ? "&" : "?"}keyword=${encodeURIComponent(term)}`).then((response) => answerList(response).filter((raw) => hasKey(raw, itemKey)).map((raw) => normalizeItem(raw, itemKey)))
});
const createSource = ({ source = null, url: url2 = null, options = [], itemKey = "id", params = {} } = {}) => {
  if (source) {
    const factory = getPickerSource(source);
    if (factory) {
      const named = factory({ itemKey, params });
      return {
        remote: true,
        newImage: named.newImage ?? null,
        search: (term) => Promise.resolve(named.search(term)).then((items) => (Array.isArray(items) ? items : []).filter((item) => hasKey(item, itemKey)).map((item) => normalizeItem(item, itemKey)))
      };
    }
    log.warn(`Picker source "${source}" is not registered — the picker offers its static options only`);
    return staticSource(options);
  }
  return url2 ? legacySource(url2, itemKey) : staticSource(options);
};
const SEARCH_DEBOUNCE_MS$1 = 250;
const DEFAULT_REMOTE_RESULTS = 8;
const RENDER_STEP = 200;
let uid$2 = 0;
const toIds = (value) => (Array.isArray(value) ? value : [value]).filter((id) => id !== null && id !== void 0).map(String).filter((id) => id !== "");
const sameIds = (a, b) => a.length === b.length && a.every((id, index) => id === b[index]);
const format = (text, params) => String(text).replace(/\{(\w+)\}/g, (all, name) => params[name] ?? all);
const DEFAULT_MESSAGES = {
  noResults: () => i18n.t("base", "No results found!"),
  inputTooShort: ({ n }) => i18n.t("base", "Please enter at least {n} characters.", { n }),
  maximumSelected: ({ n }) => i18n.t("base", "You cannot choose more than {n}.", { n }),
  loading: () => i18n.t("base", "Loading..."),
  error: () => i18n.t("base", "The results could not be loaded."),
  locked: () => i18n.t("base", "You are not allowed to remove this item."),
  add: ({ text }) => i18n.t("base", "Add: “{text}”", { text }),
  remove: ({ label }) => i18n.t("base", "Remove {label}", { label }),
  clear: () => i18n.t("base", "Clear selection")
};
const _sfc_main$f = {
  name: "PickerInput",
  components: { PickerImage: __hhComponent$g },
  mixins: [comboboxMixin],
  props: {
    modelValue: { type: [String, Number, Array], default: "" },
    multiple: { type: Boolean, default: false },
    maxSelection: { type: Number, default: 0 },
    source: { type: String, default: null },
    url: { type: String, default: null },
    sourceParams: { type: Object, default: () => ({}) },
    itemKey: { type: String, default: "id" },
    options: { type: Array, default: () => [] },
    initialItems: { type: Array, default: () => [] },
    defaultResults: { type: Array, default: () => [] },
    suggested: { type: Number, default: 0 },
    minInput: { type: Number, default: 0 },
    maxInput: { type: Number, default: 0 },
    maxResults: { type: Number, default: null },
    search: { type: Number, default: 5 },
    allowNew: { type: Boolean, default: false },
    newPrefix: { type: String, default: "" },
    allowClear: { type: Boolean, default: true },
    listed: { type: Boolean, default: false },
    lockedIds: { type: Array, default: () => [] },
    disabledIds: { type: Array, default: () => [] },
    placeholder: { type: String, default: "" },
    placeholderMore: { type: String, default: "" },
    label: { type: String, default: "" },
    describedBy: { type: String, default: null },
    disabled: { type: Boolean, default: false },
    required: { type: Boolean, default: false },
    invalid: { type: Boolean, default: false },
    autofocus: { type: Boolean, default: false },
    messages: { type: Object, default: () => ({}) },
    id: { type: String, default: null },
    name: { type: String, default: null },
    selectId: { type: String, default: null }
  },
  emits: ["update:modelValue"],
  data() {
    const key = ++uid$2;
    return {
      chosen: [],
      renderLimit: RENDER_STEP,
      query: "",
      editing: false,
      results: [],
      // The term the current `results` answer (`null`: none).
      resultsTerm: null,
      loading: false,
      failed: false,
      remote: false,
      // Native mode: the config read from the `<select>`, and its live state.
      nativeConfig: null,
      nativeDisabled: false,
      nativeInvalid: false,
      nativeDescribedBy: null,
      select: null,
      listboxId: `picker-input-${key}-listbox`,
      fallbackId: `picker-input-${key}`
    };
  },
  computed: {
    // The effective settings: the props, overridden by what a native `<select>` says.
    cfg() {
      return this.nativeConfig ? { ...this.$props, ...this.nativeConfig } : this.$props;
    },
    inputId() {
      return this.cfg.id || this.fallbackId;
    },
    hasSource() {
      return !!(this.cfg.source || this.cfg.url);
    },
    mode() {
      if (this.cfg.multiple && this.cfg.maxSelection !== 1) {
        return "multiple";
      }
      return this.hasSource || this.cfg.multiple ? "single" : "select";
    },
    isDisabled() {
      return this.cfg.disabled || this.nativeDisabled;
    },
    isInvalid() {
      return this.cfg.invalid || this.nativeInvalid;
    },
    staticItems() {
      return this.cfg.options.filter((option) => String(option.id) !== "").map((option) => this.withFlags({ ...normalizeItem(option), group: option.group ?? null }));
    },
    // The text of an empty option (`prompt`) of an enhanced select, its placeholder.
    emptyText() {
      const empty = this.cfg.options.find((option) => String(option.id) === "");
      return empty ? String(empty.text ?? "") : "";
    },
    searchable() {
      if (this.mode !== "select") {
        return true;
      }
      if (this.cfg.search < 0) {
        return false;
      }
      return this.staticItems.length >= this.cfg.search;
    },
    term() {
      return this.query.trim();
    },
    chosenIds() {
      return this.chosen.map((item) => item.id);
    },
    limitReached() {
      return this.mode === "multiple" && this.cfg.maxSelection > 0 && this.chosen.length >= this.cfg.maxSelection;
    },
    staticLimit() {
      return this.cfg.maxResults ?? 0;
    },
    offered() {
      if (this.limitReached) {
        return [];
      }
      let list = this.remote ? this.results : this.staticItems.filter((item) => matches(item.text, this.editing ? this.term : ""));
      if (this.mode === "multiple") {
        list = list.filter((item) => !this.chosenIds.includes(item.id));
      }
      const limit = this.remote ? this.remoteLimit(this.resultsTerm) : this.staticLimit;
      return limit > 0 ? list.slice(0, limit) : list;
    },
    newChoice() {
      if (!this.cfg.allowNew || this.limitReached || this.term.length < Math.max(this.cfg.minInput, 1)) {
        return null;
      }
      const text = this.term.toLocaleLowerCase();
      if ([...this.offered, ...this.chosen].some((item) => item.text.toLocaleLowerCase() === text)) {
        return null;
      }
      return {
        id: `${this.cfg.newPrefix}${this.term}`,
        text: this.term,
        subText: null,
        image: { type: "icon", name: "circle-plus" },
        disabled: false,
        locked: false,
        isNew: true
      };
    },
    choices() {
      return this.newChoice ? [...this.offered, this.newChoice] : this.offered;
    },
    comboboxOptions() {
      return this.choices;
    },
    // One size per list: larger once an option has a sub text (two lines).
    optionImageSize() {
      return this.choices.some((item) => item.subText) ? 40 : 32;
    },
    rows() {
      const rows2 = [];
      let group = null;
      this.choices.forEach((item, index) => {
        if (index >= this.renderLimit) {
          return;
        }
        if (item.group && item.group !== group) {
          group = item.group;
          rows2.push({ key: `group:${group}`, header: group });
        }
        rows2.push({ key: `${item.isNew ? "new" : "item"}:${item.id}`, item, index });
      });
      return rows2;
    },
    feedback() {
      if (this.limitReached) {
        return this.msg("maximumSelected", { n: this.cfg.maxSelection });
      }
      if (this.choices.length) {
        return null;
      }
      if (this.loading) {
        return this.msg("loading");
      }
      if (this.failed) {
        return this.msg("error");
      }
      if (this.remote && this.term.length < this.cfg.minInput) {
        return this.msg("inputTooShort", { n: this.cfg.minInput });
      }
      if (this.remote && this.term === "") {
        return null;
      }
      return this.msg("noResults");
    },
    inputText() {
      if (this.mode === "multiple" || this.editing) {
        return this.query;
      }
      return this.chosen.length ? this.chosen[0].text : "";
    },
    inputPlaceholder() {
      if (this.mode === "multiple") {
        return this.chosen.length ? this.cfg.placeholderMore : this.cfg.placeholder || this.emptyText;
      }
      if (this.editing && this.chosen.length) {
        return this.chosen[0].text;
      }
      return this.cfg.placeholder || this.emptyText;
    },
    accessibleName() {
      return this.cfg.label || this.cfg.placeholder || null;
    },
    activeDescendant() {
      return this.open && this.activeIndex >= 0 && this.activeIndex < this.choices.length ? this.optionId(this.activeIndex) : null;
    },
    clearable() {
      if (this.isDisabled || !this.chosen.some((item) => !item.locked)) {
        return false;
      }
      return this.mode !== "select" || this.cfg.allowClear;
    },
    hiddenName() {
      return this.cfg.multiple && this.chosen.length ? `${this.cfg.name}[]` : this.cfg.name;
    },
    hiddenValues() {
      return this.chosen.length ? this.chosenIds : [""];
    },
    rootClass() {
      return {
        "is-open": this.open,
        "has-selection": this.chosen.length > 0,
        "is-disabled": this.isDisabled,
        "is-loading": this.loading,
        "is-multiple": this.mode === "multiple",
        "is-single": this.mode === "single",
        "is-select": this.mode === "select",
        "is-listed": this.cfg.listed,
        "is-required": this.cfg.required,
        "is-drop-up": this.dropUp,
        "is-editing": this.editing
      };
    }
  },
  watch: {
    modelValue(value) {
      if (this.select) {
        return;
      }
      const ids = toIds(value).slice(0, this.mode === "multiple" ? void 0 : 1);
      if (!sameIds(ids, this.chosenIds)) {
        this.chosen = this.lockedFirst(this.itemsFor(ids));
      }
    },
    isDisabled(disabled) {
      if (disabled) {
        this.close();
      }
    },
    activeIndex(index) {
      if (index >= this.renderLimit) {
        this.renderLimit = index + RENDER_STEP;
      }
    },
    term() {
      this.renderLimit = RENDER_STEP;
    },
    choices(choices) {
      if (this.activeIndex >= choices.length) {
        this.activeIndex = choices.length - 1;
      }
      if (this.open && this.editing && this.activeIndex < 0 && choices.length) {
        this.activeIndex = 0;
      }
    },
    comboboxOptions() {
      this.$nextTick(() => this.placeDrawer());
    },
    feedback() {
      this.$nextTick(() => this.placeDrawer());
    }
  },
  created() {
    this.known = /* @__PURE__ */ new Map();
    this.pendingEnter = null;
    this.cache = /* @__PURE__ */ new Map();
    this.seq = 0;
    this.timer = null;
    this.initNative();
    this.sourceImpl = createSource({
      source: this.cfg.source,
      url: this.cfg.url,
      options: this.cfg.options,
      itemKey: this.cfg.itemKey,
      params: this.cfg.sourceParams
    });
    this.remote = this.sourceImpl.remote;
    this.remember(this.staticItems);
    this.remember(this.cfg.initialItems.map((item) => this.withFlags(normalizeItem(item))));
    this.remember(this.cfg.defaultResults.map((item) => this.withFlags(normalizeItem(item))));
    if (!this.select) {
      const ids = toIds(this.modelValue).slice(0, this.mode === "multiple" ? void 0 : 1);
      this.chosen = this.lockedFirst(this.itemsFor(ids));
    }
  },
  mounted() {
    this.mountNative();
    if (this.cfg.autofocus) {
      this.$refs.input?.focus();
    }
  },
  beforeUnmount() {
    clearTimeout(this.timer);
    this.unmountNative();
  },
  methods: {
    // Native mode: binds to the `<select>` of `selectId` (picker/nativeSelect.js). Runs in
    // `created()` before the source is created, so `cfg` holds the select's settings there.
    initNative() {
      if (!this.selectId) {
        return;
      }
      this.select = document.getElementById(this.selectId);
      if (!this.select) {
        log.error(`PickerInput: no <select id="${this.selectId}">`);
        return;
      }
      const { modelValue, initialItems, disabled, invalid, ...config2 } = readConfig(this.select);
      this.nativeConfig = config2;
      this.initialValues = [...this.select.options].map((option) => option.value);
      this.nativeDisabled = this.select.disabled;
      this.nativeInvalid = this.select.classList.contains("is-invalid");
      this.nativeDescribedBy = this.select.getAttribute("aria-describedby");
      this.chosen = this.nativeItems(initialItems);
    },
    // The items read from the `<select>`, their images as descriptions.
    nativeItems(items) {
      return this.lockedFirst(items.map((item) => this.withFlags({ ...item, image: toImage(item.image) })));
    },
    mountNative() {
      const select = this.select;
      if (!select) {
        return;
      }
      this.nativeAttributes = Object.fromEntries(["tabindex", "aria-hidden", "autofocus"].map((name) => [name, select.getAttribute(name)]));
      select.classList.add("visually-hidden");
      select.setAttribute("tabindex", "-1");
      select.setAttribute("aria-hidden", "true");
      select.removeAttribute("autofocus");
      this.onNativeChange = () => {
        if (this.writing) {
          return;
        }
        if (!this.hasSource) {
          this.nativeConfig = { ...this.nativeConfig, options: [...select.options].map(readOption) };
          this.remember(this.staticItems);
        }
        this.chosen = this.nativeItems(readSelection(select));
        this.remember(this.chosen);
      };
      this.onNativeReset = () => {
        this.resetTimer = setTimeout(() => {
          if (this.hasSource) {
            pruneAfterReset(select, this.initialValues);
          }
          this.onNativeChange();
        }, 0);
      };
      if (window.jQuery) {
        window.jQuery(select).on("change.picker", this.onNativeChange);
      } else {
        select.addEventListener("change", this.onNativeChange);
      }
      this.nativeForm = select.form;
      this.nativeForm?.addEventListener("reset", this.onNativeReset);
      this.observer = new MutationObserver((mutations) => {
        this.nativeDisabled = select.disabled;
        this.nativeInvalid = select.classList.contains("is-invalid");
        this.nativeDescribedBy = select.getAttribute("aria-describedby");
        if (mutations.some((mutation) => mutation.type === "childList")) {
          this.followNativeOptions();
        }
      });
      this.observer.observe(select, { attributes: true, attributeFilter: ["disabled", "class", "aria-describedby"], childList: true, subtree: true });
      const label = labelOf(select);
      if (label) {
        this.labelEl = label;
        this.onLabelClick = (event) => {
          event.preventDefault();
          if (!this.$refs.root?.contains(event.target)) {
            this.$refs.input?.focus();
          }
        };
        label.addEventListener("click", this.onLabelClick);
      }
    },
    unmountNative() {
      const select = this.select;
      if (!select) {
        return;
      }
      if (window.jQuery) {
        window.jQuery(select).off("change.picker", this.onNativeChange);
      } else {
        select.removeEventListener("change", this.onNativeChange);
      }
      this.nativeForm?.removeEventListener("reset", this.onNativeReset);
      clearTimeout(this.resetTimer);
      this.observer?.disconnect();
      this.labelEl?.removeEventListener("click", this.onLabelClick);
      if (select.isConnected) {
        select.classList.remove("visually-hidden");
        Object.entries(this.nativeAttributes).forEach(([name, value]) => value === null ? select.removeAttribute(name) : select.setAttribute(name, value));
        delete select.dataset.pickerBound;
      }
    },
    followNativeOptions() {
      if (!this.select || this.writing) {
        return;
      }
      if (!this.hasSource) {
        this.nativeConfig = { ...this.nativeConfig, options: [...this.select.options].map(readOption) };
        this.remember(this.staticItems);
      }
      this.followNativeSelection();
    },
    // Reads the selection of the `<select>` when it differs from the chosen items as a set (an
    // enhanced select keeps its option order, the chips the chosen one).
    followNativeSelection() {
      const items = readSelection(this.select);
      if (items.length !== this.chosenIds.length || items.some((item) => !this.chosenIds.includes(item.id))) {
        this.chosen = this.nativeItems(items);
        this.remember(this.chosen);
      }
    },
    writeNative(items) {
      if (!this.select) {
        return;
      }
      this.writing = true;
      try {
        writeSelection(this.select, items, { prune: this.hasSource });
      } finally {
        this.writing = false;
      }
      this.followNativeSelection();
    },
    msg(key, params = {}) {
      const given = this.cfg.messages[key];
      return typeof given === "string" && given !== "" ? format(given, params) : DEFAULT_MESSAGES[key](params);
    },
    withFlags(item) {
      return {
        ...item,
        locked: item.locked || this.cfg.lockedIds.map(String).includes(item.id),
        disabled: item.disabled || this.cfg.disabledIds.map(String).includes(item.id)
      };
    },
    remember(items) {
      items.forEach((item) => this.known.set(item.id, item));
    },
    itemsFor(ids) {
      return ids.map((id) => this.known.get(id) || this.chosen.find((item) => item.id === id) || this.withFlags(normalizeItem({ id, text: id })));
    },
    lockedFirst(items) {
      return [...items.filter((item) => item.locked), ...items.filter((item) => !item.locked)];
    },
    isChosen(id) {
      return this.chosenIds.includes(id);
    },
    highlight(item) {
      if (item.isNew) {
        return [{ text: this.msg("add", { text: item.text }), match: false }];
      }
      const term = this.editing ? this.term : "";
      const at = term === "" ? -1 : item.text.toLocaleLowerCase().indexOf(term.toLocaleLowerCase());
      if (at < 0) {
        return [{ text: item.text, match: false }];
      }
      return [
        { text: item.text.slice(0, at), match: false },
        { text: item.text.slice(at, at + term.length), match: true },
        { text: item.text.slice(at + term.length), match: false }
      ].filter((part) => part.text !== "");
    },
    commit(items) {
      if (this.isDisabled) {
        return;
      }
      this.chosen = items;
      this.remember(items);
      this.writeNative(items);
      this.$emit("update:modelValue", this.cfg.multiple ? [...this.chosenIds] : this.chosenIds[0] ?? "");
    },
    choose(item) {
      if (!item || item.disabled) {
        return;
      }
      const chosenItem = item.isNew ? { ...item, isNew: false, image: this.sourceImpl?.newImage ?? null } : item;
      if (this.mode === "multiple") {
        if (!this.isChosen(item.id)) {
          this.commit([...this.chosen, chosenItem]);
        }
        this.query = "";
        this.runSearch();
        this.$refs.input?.focus();
        return;
      }
      this.close();
      if (this.chosenIds[0] !== item.id && !this.chosen[0]?.locked) {
        this.commit([chosenItem]);
      }
    },
    remove(id) {
      const item = this.chosen.find((entry) => entry.id === id);
      if (!item || item.locked || this.isDisabled) {
        return;
      }
      this.commit(this.chosen.filter((entry) => entry.id !== id));
      this.$refs.input?.focus();
    },
    clear() {
      this.query = "";
      this.editing = false;
      this.commit(this.chosen.filter((item) => item.locked));
      this.$refs.input?.focus();
    },
    runSearch() {
      if (!this.remote) {
        return;
      }
      clearTimeout(this.timer);
      this.failed = false;
      const term = this.term;
      if (term === "") {
        this.suggest();
        return;
      }
      if (term.length < this.cfg.minInput) {
        this.seq++;
        this.loading = false;
        this.setResults(null, []);
        return;
      }
      if (this.cache.has(term)) {
        this.seq++;
        this.loading = false;
        this.setResults(term, this.cache.get(term));
        return;
      }
      const seq = ++this.seq;
      this.loading = true;
      this.setResults(null, []);
      this.timer = setTimeout(() => this.load(term, seq), SEARCH_DEBOUNCE_MS$1);
    },
    // What the list shows before anything is typed (remote sources).
    suggest() {
      this.seq++;
      this.loading = false;
      if (this.cfg.defaultResults.length) {
        this.setResults("", this.cfg.defaultResults.map((item) => this.withFlags(normalizeItem(item))));
        return;
      }
      if (this.remoteLimit("") === 0) {
        this.setResults("", []);
        return;
      }
      if (this.cache.has("")) {
        this.setResults("", this.cache.get(""));
        return;
      }
      this.load("", ++this.seq);
    },
    // How many items of the answer to `term` are listed: the suggestions for the empty term
    // (`suggested`, else the remote limit when no input is required), `maxResults` (8) else.
    remoteLimit(term) {
      const max = this.cfg.maxResults ?? DEFAULT_REMOTE_RESULTS;
      if (term !== "") {
        return max;
      }
      if (this.cfg.defaultResults.length) {
        return Infinity;
      }
      if (this.cfg.suggested > 0) {
        return this.cfg.suggested;
      }
      return this.cfg.minInput === 0 ? max : 0;
    },
    // Enter pressed on the new item before the answer came: an offered item of the typed
    // name is chosen, else the new item.
    chooseTypedText() {
      this.pendingEnter = null;
      const text = this.term.toLocaleLowerCase();
      this.choose(this.offered.find((item) => item.text.toLocaleLowerCase() === text) ?? this.newChoice);
    },
    setResults(term, list) {
      this.resultsTerm = term;
      this.results = list;
    },
    load(term, seq) {
      this.loading = true;
      new Promise((resolve) => {
        resolve(this.sourceImpl.search(term));
      }).then((items) => {
        if (seq !== this.seq) {
          return;
        }
        const list = items.map((item) => this.withFlags(item));
        this.cache.set(term, list);
        this.remember(list);
        this.setResults(term, list);
        if (this.pendingEnter === term) {
          this.chooseTypedText();
        }
      }).catch((error) => {
        if (seq !== this.seq) {
          return;
        }
        this.failed = true;
        this.setResults(null, []);
        log.error(error);
        if (this.pendingEnter === term) {
          this.chooseTypedText();
        }
      }).finally(() => {
        if (seq === this.seq) {
          this.loading = false;
        }
      });
    },
    // Whether the listed results answer another term than the current one.
    resultsStale() {
      return this.remote && this.resultsTerm !== this.term && !this.loading;
    },
    // Near the end of the rendered rows: the next ones.
    onListScroll(event) {
      const list = event.target;
      if (this.renderLimit < this.choices.length && list.scrollTop + list.clientHeight >= list.scrollHeight - 100) {
        this.renderLimit += RENDER_STEP;
      }
    },
    onFocus() {
      if (!this.isDisabled && this.resultsStale()) {
        this.runSearch();
      }
    },
    // The input of a single picker / searchable select shows the chosen label: typing
    // replaces it instead of being appended to it — the browser inserts into an emptied input.
    onBeforeInput(event) {
      if (this.mode !== "multiple" && this.searchable && !this.editing && event.target.value !== "") {
        event.target.value = "";
      }
    },
    // Leaving the closed control drops typed text (after Escape, say) — the value shows again.
    onBlur() {
      if (!this.open) {
        this.close();
      }
    },
    onFieldClick() {
      if (this.isDisabled) {
        return;
      }
      this.$refs.input?.focus();
      if (this.open && this.mode === "select") {
        this.hide();
        return;
      }
      this.show(-1);
    },
    onInput(event) {
      this.pendingEnter = null;
      this.query = event.target.value;
      this.editing = true;
      this.runSearch();
      this.show(0);
      this.activeIndex = 0;
    },
    show(activeIndex = -1) {
      if (this.isDisabled || this.open) {
        return;
      }
      this.open = true;
      this.activeIndex = activeIndex;
      this.bindOutside();
      if (this.resultsStale()) {
        this.runSearch();
      }
    },
    hide() {
      if (!this.open) {
        return;
      }
      this.open = false;
      this.activeIndex = -1;
      this.unbindOutside();
    },
    close() {
      this.pendingEnter = null;
      clearTimeout(this.timer);
      if (this.loading) {
        this.seq++;
        this.loading = false;
      }
      this.query = "";
      this.editing = false;
      this.hide();
    },
    typeAhead(char) {
      const count = this.choices.length;
      if (!count) {
        return;
      }
      if (!this.open) {
        this.show(-1);
      }
      for (let step = 1; step <= count; step++) {
        const index = (this.activeIndex + step + count) % count;
        if (this.choices[index].text.toLocaleLowerCase().startsWith(char.toLocaleLowerCase())) {
          this.moveTo(index);
          return;
        }
      }
    },
    onKeydown(event) {
      const last = this.choices.length - 1;
      switch (event.key) {
        case "ArrowDown":
          event.preventDefault();
          if (!this.open) {
            this.show(0);
          } else {
            this.moveTo(Math.min(this.activeIndex + 1, last));
          }
          break;
        case "ArrowUp":
          event.preventDefault();
          if (!this.open) {
            this.show(last);
          } else {
            this.moveTo(Math.max(this.activeIndex - 1, 0));
          }
          break;
        case "PageDown":
        case "PageUp":
          if (this.open && this.choices.length) {
            event.preventDefault();
            this.movePage(event.key === "PageDown" ? 1 : -1);
          }
          break;
        case "Home":
        case "End":
          if (this.open && this.choices.length) {
            event.preventDefault();
            this.moveTo(event.key === "Home" ? 0 : last);
          }
          break;
        case "Enter":
          event.preventDefault();
          if (!this.open) {
            this.show(0);
          } else {
            const item = this.choices[this.activeIndex];
            if (item?.isNew && this.remote && !this.failed && this.resultsTerm !== this.term) {
              this.pendingEnter = this.term;
              break;
            }
            this.choose(item);
          }
          break;
        case "Escape":
          if (this.open || this.query !== "") {
            event.preventDefault();
            event.stopPropagation();
            if (this.open) {
              this.hide();
            } else {
              this.close();
            }
          }
          break;
        case "Backspace":
          if (this.mode === "multiple" && this.query === "") {
            const lastRemovable = [...this.chosen].reverse().find((item) => !item.locked);
            if (lastRemovable) {
              event.preventDefault();
              this.remove(lastRemovable.id);
            }
          }
          break;
        case "Tab":
          this.close();
          break;
        default:
          if (!this.searchable && event.key.length === 1 && !event.ctrlKey && !event.metaKey && !event.altKey) {
            this.typeAhead(event.key);
          }
      }
    }
  }
};
const _hoisted_1$c = ["data-value", "title"];
const _hoisted_2$c = { class: "picker-chip-label" };
const _hoisted_3$a = ["aria-label", "title", "onClick"];
const _hoisted_4$8 = ["id", "aria-expanded", "aria-controls", "aria-activedescendant", "aria-label", "aria-describedby", "aria-busy", "aria-invalid", "aria-required", "placeholder", "value", "readonly", "aria-disabled", "autofocus", "maxlength"];
const _hoisted_5$6 = {
  key: 0,
  class: "spinner-border spinner-border-sm select-menu-spinner",
  "aria-hidden": "true"
};
const _hoisted_6$5 = {
  key: 1,
  class: "ti ti-chevron-down select-menu-chevron",
  "aria-hidden": "true"
};
const _hoisted_7$3 = ["aria-label", "title"];
const _hoisted_8$2 = ["id", "aria-label", "aria-multiselectable", "aria-busy"];
const _hoisted_9$2 = {
  key: 0,
  class: "dropdown-header",
  role: "presentation"
};
const _hoisted_10$2 = ["id", "aria-selected", "aria-disabled", "onClick", "onMousemove"];
const _hoisted_11$2 = { class: "picker-option-text" };
const _hoisted_12$2 = { class: "picker-option-label" };
const _hoisted_13 = { key: 0 };
const _hoisted_14 = {
  key: 0,
  class: "picker-option-subtext"
};
const _hoisted_15 = {
  key: 0,
  class: "dropdown-item-text select-menu-feedback",
  role: "presentation"
};
const _hoisted_16 = {
  key: 3,
  class: "list-unstyled picker-list"
};
const _hoisted_17 = ["data-value", "title"];
const _hoisted_18 = { class: "picker-list-item-text" };
const _hoisted_19 = { class: "picker-list-item-label" };
const _hoisted_20 = {
  key: 0,
  class: "picker-list-item-subtext"
};
const _hoisted_21 = ["aria-label", "title", "onClick"];
const _hoisted_22 = ["name", "value"];
const _hoisted_23 = {
  class: "visually-hidden",
  role: "status"
};
function _sfc_render$f(_ctx, _cache, $props, $setup, $data, $options) {
  const _component_PickerImage = resolveComponent("PickerImage");
  return openBlock(), createElementBlock(
    "div",
    {
      ref: "root",
      class: normalizeClass(["select-menu picker", $options.rootClass])
    },
    [
      createElementVNode(
        "div",
        {
          ref: "field",
          class: normalizeClass(["form-control picker-field", { "is-invalid": $options.isInvalid }]),
          onClick: _cache[5] || (_cache[5] = (...args) => $options.onFieldClick && $options.onFieldClick(...args))
        },
        [
          $options.mode === "multiple" && !$options.cfg.listed ? (openBlock(true), createElementBlock(
            Fragment,
            { key: 0 },
            renderList($data.chosen, (item) => {
              return openBlock(), createElementBlock("span", {
                key: item.id,
                class: normalizeClass(["picker-chip", { "is-locked": item.locked }]),
                "data-value": item.id,
                title: item.locked ? $options.msg("locked") : null
              }, [
                item.image ? (openBlock(), createBlock(_component_PickerImage, {
                  key: 0,
                  class: "picker-chip-image",
                  image: item.image,
                  size: 22
                }, null, 8, ["image"])) : createCommentVNode("v-if", true),
                createElementVNode(
                  "span",
                  _hoisted_2$c,
                  toDisplayString(item.text),
                  1
                  /* TEXT */
                ),
                !item.locked && !$options.isDisabled ? (openBlock(), createElementBlock("button", {
                  key: 1,
                  type: "button",
                  class: "picker-chip-remove",
                  "aria-label": $options.msg("remove", { label: item.text }),
                  title: $options.msg("remove", { label: item.text }),
                  onClick: withModifiers(($event) => $options.remove(item.id), ["stop"])
                }, [..._cache[9] || (_cache[9] = [
                  createElementVNode(
                    "i",
                    {
                      class: "ti ti-circle-x",
                      "aria-hidden": "true"
                    },
                    null,
                    -1
                    /* CACHED */
                  )
                ])], 8, _hoisted_3$a)) : createCommentVNode("v-if", true)
              ], 10, _hoisted_1$c);
            }),
            128
            /* KEYED_FRAGMENT */
          )) : createCommentVNode("v-if", true),
          $options.mode !== "multiple" && $data.chosen.length && !$data.editing && $data.chosen[0].image ? (openBlock(), createBlock(_component_PickerImage, {
            key: 1,
            class: "picker-value-image",
            image: $data.chosen[0].image,
            size: 24
          }, null, 8, ["image"])) : createCommentVNode("v-if", true),
          createElementVNode("input", {
            id: $options.inputId,
            ref: "input",
            type: "text",
            class: "picker-input",
            role: "combobox",
            autocomplete: "off",
            spellcheck: "false",
            autocapitalize: "off",
            "aria-autocomplete": "list",
            "aria-expanded": _ctx.open ? "true" : "false",
            "aria-controls": $data.listboxId,
            "aria-activedescendant": $options.activeDescendant,
            "aria-label": $options.accessibleName,
            "aria-describedby": $data.select ? $data.nativeDescribedBy : $props.describedBy,
            "aria-busy": $data.loading ? "true" : null,
            "aria-invalid": $options.isInvalid ? "true" : null,
            "aria-required": $options.cfg.required ? "true" : null,
            placeholder: $options.inputPlaceholder,
            value: $options.inputText,
            readonly: !$options.searchable || $options.isDisabled,
            "aria-disabled": $options.isDisabled ? "true" : null,
            autofocus: $options.cfg.autofocus || null,
            maxlength: $options.cfg.maxInput > 0 ? $options.cfg.maxInput : null,
            onBeforeinput: _cache[0] || (_cache[0] = (...args) => $options.onBeforeInput && $options.onBeforeInput(...args)),
            onInput: _cache[1] || (_cache[1] = (...args) => $options.onInput && $options.onInput(...args)),
            onKeydown: _cache[2] || (_cache[2] = (...args) => $options.onKeydown && $options.onKeydown(...args)),
            onFocus: _cache[3] || (_cache[3] = (...args) => $options.onFocus && $options.onFocus(...args)),
            onBlur: _cache[4] || (_cache[4] = (...args) => $options.onBlur && $options.onBlur(...args))
          }, null, 40, _hoisted_4$8)
        ],
        2
        /* CLASS */
      ),
      $data.loading ? (openBlock(), createElementBlock("span", _hoisted_5$6)) : $options.mode === "select" ? (openBlock(), createElementBlock("i", _hoisted_6$5)) : createCommentVNode("v-if", true),
      $options.clearable ? (openBlock(), createElementBlock("button", {
        key: 2,
        type: "button",
        class: "select-menu-clear",
        "aria-label": $options.msg("clear"),
        title: $options.msg("clear"),
        onClick: _cache[6] || (_cache[6] = withModifiers((...args) => $options.clear && $options.clear(...args), ["stop"]))
      }, [..._cache[10] || (_cache[10] = [
        createElementVNode(
          "i",
          {
            class: "ti ti-x",
            "aria-hidden": "true"
          },
          null,
          -1
          /* CACHED */
        )
      ])], 8, _hoisted_7$3)) : createCommentVNode("v-if", true),
      createElementVNode("ul", {
        id: $data.listboxId,
        ref: "listbox",
        class: normalizeClass(["dropdown-menu select-menu-drawer", { show: _ctx.open }]),
        "data-bs-popper": "static",
        role: "listbox",
        "aria-label": $options.accessibleName,
        "aria-multiselectable": $options.mode === "multiple" ? "true" : null,
        "aria-busy": $data.loading ? "true" : null,
        onScroll: _cache[8] || (_cache[8] = (...args) => $options.onListScroll && $options.onListScroll(...args))
      }, [
        (openBlock(true), createElementBlock(
          Fragment,
          null,
          renderList($options.rows, (row) => {
            return openBlock(), createElementBlock(
              Fragment,
              {
                key: row.key
              },
              [
                row.header ? (openBlock(), createElementBlock(
                  "li",
                  _hoisted_9$2,
                  toDisplayString(row.header),
                  1
                  /* TEXT */
                )) : (openBlock(), createElementBlock("li", {
                  key: 1,
                  id: _ctx.optionId(row.index),
                  class: normalizeClass(["dropdown-item select-menu-option picker-option", { active: $options.isChosen(row.item.id), "is-focused": row.index === _ctx.activeIndex, disabled: row.item.disabled, "is-new": row.item.isNew }]),
                  role: "option",
                  "aria-selected": $options.isChosen(row.item.id) ? "true" : "false",
                  "aria-disabled": row.item.disabled ? "true" : null,
                  onPointerdown: _cache[7] || (_cache[7] = withModifiers(() => {
                  }, ["prevent"])),
                  onClick: ($event) => $options.choose(row.item),
                  onMousemove: ($event) => _ctx.activeIndex = row.index
                }, [
                  row.item.image ? (openBlock(), createBlock(_component_PickerImage, {
                    key: 0,
                    class: "picker-option-image",
                    image: row.item.image,
                    size: $options.optionImageSize
                  }, null, 8, ["image", "size"])) : createCommentVNode("v-if", true),
                  createElementVNode("span", _hoisted_11$2, [
                    createElementVNode("span", _hoisted_12$2, [
                      (openBlock(true), createElementBlock(
                        Fragment,
                        null,
                        renderList($options.highlight(row.item), (part, index) => {
                          return openBlock(), createElementBlock(
                            Fragment,
                            { key: index },
                            [
                              part.match ? (openBlock(), createElementBlock(
                                "mark",
                                _hoisted_13,
                                toDisplayString(part.text),
                                1
                                /* TEXT */
                              )) : (openBlock(), createElementBlock(
                                Fragment,
                                { key: 1 },
                                [
                                  createTextVNode(
                                    toDisplayString(part.text),
                                    1
                                    /* TEXT */
                                  )
                                ],
                                64
                                /* STABLE_FRAGMENT */
                              ))
                            ],
                            64
                            /* STABLE_FRAGMENT */
                          );
                        }),
                        128
                        /* KEYED_FRAGMENT */
                      ))
                    ]),
                    row.item.subText ? (openBlock(), createElementBlock(
                      "span",
                      _hoisted_14,
                      toDisplayString(row.item.subText),
                      1
                      /* TEXT */
                    )) : createCommentVNode("v-if", true)
                  ])
                ], 42, _hoisted_10$2))
              ],
              64
              /* STABLE_FRAGMENT */
            );
          }),
          128
          /* KEYED_FRAGMENT */
        )),
        $options.feedback ? (openBlock(), createElementBlock(
          "li",
          _hoisted_15,
          toDisplayString($options.feedback),
          1
          /* TEXT */
        )) : createCommentVNode("v-if", true)
      ], 42, _hoisted_8$2),
      $options.cfg.listed && $data.chosen.length ? (openBlock(), createElementBlock("ul", _hoisted_16, [
        (openBlock(true), createElementBlock(
          Fragment,
          null,
          renderList($data.chosen, (item) => {
            return openBlock(), createElementBlock("li", {
              key: item.id,
              class: "picker-list-item",
              "data-value": item.id,
              title: item.locked ? $options.msg("locked") : null
            }, [
              item.image ? (openBlock(), createBlock(_component_PickerImage, {
                key: 0,
                class: "picker-list-item-image",
                image: item.image,
                size: 24
              }, null, 8, ["image"])) : createCommentVNode("v-if", true),
              createElementVNode("span", _hoisted_18, [
                createElementVNode(
                  "span",
                  _hoisted_19,
                  toDisplayString(item.text),
                  1
                  /* TEXT */
                ),
                item.subText ? (openBlock(), createElementBlock(
                  "span",
                  _hoisted_20,
                  toDisplayString(item.subText),
                  1
                  /* TEXT */
                )) : createCommentVNode("v-if", true)
              ]),
              !item.locked && !$options.isDisabled ? (openBlock(), createElementBlock("button", {
                key: 1,
                type: "button",
                class: "picker-list-item-remove",
                "aria-label": $options.msg("remove", { label: item.text }),
                title: $options.msg("remove", { label: item.text }),
                onClick: ($event) => $options.remove(item.id)
              }, [..._cache[11] || (_cache[11] = [
                createElementVNode(
                  "i",
                  {
                    class: "ti ti-x",
                    "aria-hidden": "true"
                  },
                  null,
                  -1
                  /* CACHED */
                )
              ])], 8, _hoisted_21)) : createCommentVNode("v-if", true)
            ], 8, _hoisted_17);
          }),
          128
          /* KEYED_FRAGMENT */
        ))
      ])) : createCommentVNode("v-if", true),
      $options.cfg.name && !$data.select ? (openBlock(true), createElementBlock(
        Fragment,
        { key: 4 },
        renderList($options.hiddenValues, (value, index) => {
          return openBlock(), createElementBlock("input", {
            key: index,
            type: "hidden",
            name: $options.hiddenName,
            value
          }, null, 8, _hoisted_22);
        }),
        128
        /* KEYED_FRAGMENT */
      )) : createCommentVNode("v-if", true),
      createElementVNode(
        "span",
        _hoisted_23,
        toDisplayString(_ctx.open ? $options.feedback || "" : ""),
        1
        /* TEXT */
      )
    ],
    2
    /* CLASS */
  );
}
const __hhComponent$f = /* @__PURE__ */ _export_sfc(_sfc_main$f, [["render", _sfc_render$f]]);
__hhComponent$f.__hhMeta = { "i18n": ["base"], "uses": ["picker-image"] };
const _sfc_main$e = {
  name: "PickerField",
  components: { PickerInput: __hhComponent$f },
  mixins: [fieldMixin],
  inheritAttrs: false,
  props: {
    modelValue: { type: [String, Number, Array], default: "" }
  },
  emits: ["update:modelValue"],
  methods: {
    onUpdate(value) {
      this.clearOwnError();
      this.$emit("update:modelValue", value);
    },
    focus() {
      this.$refs.picker?.$refs.input?.focus();
    }
  }
};
const _hoisted_1$b = ["for"];
const _hoisted_2$b = ["id"];
const _hoisted_3$9 = ["id"];
function _sfc_render$e(_ctx, _cache, $props, $setup, $data, $options) {
  const _component_PickerInput = resolveComponent("PickerInput");
  return openBlock(), createElementBlock(
    "div",
    {
      class: normalizeClass(["mb-3", [`field-${_ctx.fieldId}`, { required: _ctx.required }]])
    },
    [
      _ctx.label ? (openBlock(), createElementBlock("label", {
        key: 0,
        for: _ctx.fieldId,
        class: "form-label"
      }, toDisplayString(_ctx.label), 9, _hoisted_1$b)) : createCommentVNode("v-if", true),
      createVNode(_component_PickerInput, mergeProps({ ref: "picker" }, _ctx.$attrs, {
        id: _ctx.fieldId,
        name: _ctx.fieldName,
        label: _ctx.label || "",
        placeholder: _ctx.placeholder || "",
        required: _ctx.required,
        disabled: _ctx.isDisabled,
        invalid: _ctx.hasError,
        "described-by": _ctx.describedBy,
        "model-value": $props.modelValue,
        "onUpdate:modelValue": $options.onUpdate
      }), null, 16, ["id", "name", "label", "placeholder", "required", "disabled", "invalid", "described-by", "model-value", "onUpdate:modelValue"]),
      _ctx.hint ? (openBlock(), createElementBlock("div", {
        key: 1,
        id: _ctx.hintId,
        class: "form-text text-muted"
      }, toDisplayString(_ctx.hint), 9, _hoisted_2$b)) : createCommentVNode("v-if", true),
      _ctx.hasError ? (openBlock(), createElementBlock("div", {
        key: 2,
        id: _ctx.errorId,
        class: "invalid-feedback d-block"
      }, [
        (openBlock(true), createElementBlock(
          Fragment,
          null,
          renderList(_ctx.errorMessages, (message, index) => {
            return openBlock(), createElementBlock(
              "div",
              { key: index },
              toDisplayString(message),
              1
              /* TEXT */
            );
          }),
          128
          /* KEYED_FRAGMENT */
        ))
      ], 8, _hoisted_3$9)) : createCommentVNode("v-if", true)
    ],
    2
    /* CLASS */
  );
}
const __hhComponent$e = /* @__PURE__ */ _export_sfc(_sfc_main$e, [["render", _sfc_render$e]]);
__hhComponent$e.__hhMeta = { "i18n": ["base"], "uses": ["picker-image", "picker-input"] };
const SEARCH_DEBOUNCE_MS = TEXT_DEBOUNCE_MS;
const MAX_SUGGESTIONS = 8;
let uid$1 = 0;
const idOf = (value) => value === null || value === void 0 ? "" : String(value);
const ID_PATTERN = /^[1-9]\d*$/;
const _sfc_main$d = {
  name: "PickerFilterControl",
  mixins: [comboboxMixin],
  props: {
    filter: { type: Object, required: true },
    modelValue: { type: [String, Number, Array], default: "" },
    inputId: { type: String, default: null },
    multiple: { type: Boolean, default: false },
    search: { type: Function, required: true },
    resolve: { type: Function, required: true },
    itemLabel: { type: Function, required: true },
    itemTitle: { type: Function, default: null },
    icon: { type: String, default: null },
    block: { type: String, required: true },
    keepPlaceholder: { type: Boolean, default: false }
  },
  emits: ["update:modelValue"],
  data() {
    return {
      query: "",
      results: [],
      searching: false,
      // The suggestions for an empty field are being loaded
      loadingSuggestions: false,
      resolving: false,
      // Items seen among the suggestions or resolved, by id: a value of them needs no request.
      known: {},
      listboxId: `picker-filter-${++uid$1}-listbox`
    };
  },
  computed: {
    ids() {
      const value = this.modelValue;
      if (Array.isArray(value)) {
        return value.map(idOf).filter((id2) => id2 !== "");
      }
      const id = idOf(value);
      if (id === "") {
        return [];
      }
      return this.multiple ? id.split(",").filter((part) => part !== "") : [id];
    },
    // The comparable form of the value, watched instead of the (new with every change) array.
    valueKey() {
      return this.ids.join(",");
    },
    hasValue() {
      return this.ids.length > 0;
    },
    chips() {
      return this.ids.map((id) => ({ id, item: this.known[id] || null })).filter((chip) => chip.item || !this.resolving).map((chip) => ({ ...chip, label: chip.item ? this.itemLabel(chip.item) : chip.id }));
    },
    term() {
      return this.query.trim();
    },
    // Where the list's suggestions for an empty field load from (see "Suggestions without a text").
    suggestionsUrl() {
      return this.filter.props?.suggestionsUrl || null;
    },
    placeholder() {
      return this.filter.placeholder || this.filter.label || "";
    },
    // With chips the placeholder stays: the field keeps room for it (`.keeps-placeholder`).
    keepsPlaceholder() {
      return this.keepPlaceholder && this.multiple && this.hasValue && this.placeholder !== "";
    },
    accessibleName() {
      return this.filter.label || this.filter.placeholder || null;
    },
    comboboxOptions() {
      return this.results;
    },
    activeDescendant() {
      return this.open && this.activeIndex >= 0 && this.activeIndex < this.results.length ? this.optionId(this.activeIndex) : null;
    },
    feedback() {
      if (this.results.length) {
        return null;
      }
      return this.searching || this.loadingSuggestions ? i18n.t("base", "Loading...") : i18n.t("base", "No results found!");
    }
  },
  watch: {
    comboboxOptions() {
      this.$nextTick(() => this.placeDrawer());
    },
    valueKey() {
      this.show();
      if (this.pendingFocus) {
        this.pendingFocus = false;
        this.$nextTick(() => {
          this.quietFocus = true;
          (this.$refs.input || this.$refs.remove)?.focus();
          this.quietFocus = false;
        });
      }
    }
  },
  created() {
    this.suggested = null;
    this.suggestSeq = 0;
    this.searchSeq = 0;
    this.resolveSeq = 0;
    this.searchTimer = null;
    this.pendingFocus = false;
    this.quietFocus = false;
    this.show();
  },
  beforeUnmount() {
    clearTimeout(this.searchTimer);
    this.searchSeq++;
    this.resolveSeq++;
    this.suggestSeq++;
  },
  methods: {
    idOf,
    chipTitle(chip) {
      return chip.item && this.itemTitle && this.itemTitle(chip.item) || null;
    },
    removeLabel(label) {
      return i18n.t("base", "Remove {label}", { label });
    },
    emitIds(ids) {
      this.$emit("update:modelValue", this.multiple ? ids : ids[0] ?? "");
    },
    // The items a (new) value names: known, resolved, or dropped.
    show() {
      this.resolveSeq++;
      this.resolving = false;
      const ids = this.ids;
      const valid = ids.filter((id) => ID_PATTERN.test(id));
      if (valid.length !== ids.length) {
        this.emitIds(valid);
        return;
      }
      const unknown = ids.filter((id) => !this.known[id]);
      if (unknown.length) {
        this.resolveIds(ids, unknown);
      }
    },
    resolveIds(ids, unknown) {
      const seq = this.resolveSeq;
      this.resolving = true;
      this.resolve(unknown).then((items) => {
        if (seq !== this.resolveSeq) {
          return;
        }
        (items || []).forEach((item) => this.known[idOf(item.id)] = item);
        const missing = unknown.filter((id) => !this.known[id]);
        if (missing.length) {
          this.emitIds(ids.filter((id) => !missing.includes(id)));
        }
      }).catch((response) => {
        if (seq === this.resolveSeq) {
          log.error(response);
        }
      }).finally(() => {
        if (seq === this.resolveSeq) {
          this.resolving = false;
        }
      });
    },
    onFieldClick() {
      if (!this.resolving) {
        this.$refs.input?.focus();
      }
    },
    onInput(event) {
      this.query = event.target.value;
      this.runSearch();
      if (this.term === "") {
        this.suggest();
      }
    },
    onFocus() {
      if (!this.quietFocus && this.term === "") {
        this.suggest();
      }
    },
    // Lists the suggestions for an empty field, the chosen ones left out (loaded first, when
    // that is still to do); none: closed.
    suggest() {
      if (!this.suggestionsUrl) {
        this.close();
        return;
      }
      if (this.suggested === null) {
        this.loadSuggestions();
        return;
      }
      const chosen = this.ids;
      this.results = this.suggested.filter((item) => !chosen.includes(idOf(item.id)));
      if (!this.results.length) {
        this.close();
        return;
      }
      this.activeIndex = -1;
      this.openListbox();
    },
    loadSuggestions() {
      if (this.loadingSuggestions) {
        return;
      }
      const seq = ++this.suggestSeq;
      this.loadingSuggestions = true;
      this.results = [];
      this.openListbox();
      client.get(this.suggestionsUrl).then((response) => {
        if (seq === this.suggestSeq) {
          this.suggested = response.results || [];
          this.suggested.forEach((item) => this.known[idOf(item.id)] = item);
        }
      }).catch((response) => {
        if (seq === this.suggestSeq) {
          log.error(response);
          this.suggested = [];
        }
      }).finally(() => {
        if (seq !== this.suggestSeq) {
          return;
        }
        this.loadingSuggestions = false;
        if (this.open && this.term === "") {
          this.suggest();
        }
      });
    },
    openListbox() {
      if (!this.open) {
        this.open = true;
        this.bindOutside();
      }
    },
    runSearch() {
      clearTimeout(this.searchTimer);
      const seq = ++this.searchSeq;
      const term = this.term;
      if (term === "") {
        this.searching = false;
        this.results = [];
        this.close();
        return;
      }
      this.searching = true;
      this.searchTimer = setTimeout(() => this.load(term, seq), SEARCH_DEBOUNCE_MS);
    },
    load(term, seq) {
      this.search(term, MAX_SUGGESTIONS).then((items) => {
        if (seq !== this.searchSeq) {
          return;
        }
        const chosen = this.multiple ? this.ids : [];
        this.results = (items || []).filter((item) => !chosen.includes(idOf(item.id)));
        this.results.forEach((item) => this.known[idOf(item.id)] = item);
        this.activeIndex = this.results.length ? 0 : -1;
      }).catch((response) => {
        if (seq !== this.searchSeq) {
          return;
        }
        log.error(response);
        this.results = [];
        this.activeIndex = -1;
      }).finally(() => {
        if (seq === this.searchSeq) {
          this.searching = false;
          this.openList();
        }
      });
    },
    openList() {
      if (this.open) {
        return;
      }
      if (this.term === "") {
        this.suggest();
        return;
      }
      this.open = true;
      this.activeIndex = this.results.length ? 0 : -1;
      this.bindOutside();
    },
    close() {
      if (!this.open) {
        return;
      }
      this.open = false;
      this.activeIndex = -1;
      this.unbindOutside();
    },
    choose(item) {
      clearTimeout(this.searchTimer);
      this.searchSeq++;
      this.searching = false;
      const id = idOf(item.id);
      this.known[id] = item;
      this.query = "";
      this.results = [];
      this.close();
      const ids = this.multiple ? this.ids.includes(id) ? this.ids : [...this.ids, id] : [id];
      this.pendingFocus = ids.join(",") !== this.valueKey;
      this.emitIds(ids);
    },
    remove(id) {
      this.pendingFocus = true;
      this.emitIds(this.ids.filter((entry) => entry !== id));
    },
    // Overrides the mixin's: an index below the first clamps to it instead of being ignored.
    moveTo(index) {
      if (!this.results.length) {
        return;
      }
      this.activeIndex = Math.max(0, Math.min(index, this.results.length - 1));
      this.$nextTick(() => this.scrollActiveIntoView());
    },
    onKeydown(event) {
      const last = this.results.length - 1;
      switch (event.key) {
        case "ArrowDown":
        case "ArrowUp":
          event.preventDefault();
          if (!this.open) {
            this.openList();
            if (event.key === "ArrowUp") {
              this.moveTo(last);
            }
          } else {
            this.moveTo(this.activeIndex + (event.key === "ArrowDown" ? 1 : -1));
          }
          break;
        case "PageDown":
        case "PageUp":
          if (this.open && this.results.length) {
            event.preventDefault();
            this.movePage(event.key === "PageDown" ? 1 : -1);
          }
          break;
        case "Home":
        case "End":
          if (this.open && this.results.length) {
            event.preventDefault();
            this.moveTo(event.key === "Home" ? 0 : last);
          }
          break;
        case "Enter":
          if (this.open) {
            event.preventDefault();
            const active = this.results[this.activeIndex];
            if (active) {
              this.choose(active);
            }
          }
          break;
        case "Escape":
          if (this.open || this.query !== "") {
            event.preventDefault();
            event.stopPropagation();
            if (this.open) {
              this.close();
            } else {
              this.query = "";
              this.runSearch();
            }
          }
          break;
        case "Tab":
          this.close();
          break;
      }
    }
  }
};
const _hoisted_1$a = ["data-bs-toggle", "data-bs-title"];
const _hoisted_2$a = { class: "picker-chip-label" };
const _hoisted_3$8 = ["aria-label", "data-bs-title", "onClick"];
const _hoisted_4$7 = ["data-bs-toggle", "data-bs-title", "aria-label"];
const _hoisted_5$5 = { class: "picker-chip-label" };
const _hoisted_6$4 = ["id", "aria-label", "data-bs-title"];
const _hoisted_7$2 = ["id", "aria-expanded", "aria-controls", "aria-activedescendant", "aria-label", "aria-busy", "placeholder", "value", "disabled"];
const _hoisted_8$1 = {
  key: 0,
  class: "spinner-border spinner-border-sm select-menu-spinner",
  "aria-hidden": "true"
};
const _hoisted_9$1 = ["id", "aria-label", "aria-busy"];
const _hoisted_10$1 = ["id", "aria-selected", "onClick", "onMousemove"];
const _hoisted_11$1 = {
  key: 0,
  class: "dropdown-item-text select-menu-feedback",
  role: "presentation"
};
const _hoisted_12$1 = {
  class: "visually-hidden",
  role: "status"
};
function _sfc_render$d(_ctx, _cache, $props, $setup, $data, $options) {
  return openBlock(), createElementBlock(
    "div",
    {
      ref: "root",
      class: normalizeClass(["select-menu picker picker-filter", [$props.block, { "is-open": _ctx.open, "has-selection": $options.hasValue, "is-disabled": $data.resolving, "is-loading": $data.resolving, "is-multiple": $props.multiple, "keeps-placeholder": $options.keepsPlaceholder, "is-drop-up": _ctx.dropUp }]]),
      style: normalizeStyle($options.keepsPlaceholder ? { "--hh-picker-placeholder-chars": $options.placeholder.length } : null)
    },
    [
      createElementVNode(
        "div",
        {
          ref: "field",
          class: "form-control picker-field",
          onClick: _cache[4] || (_cache[4] = (...args) => $options.onFieldClick && $options.onFieldClick(...args))
        },
        [
          $props.multiple ? (openBlock(), createElementBlock(
            Fragment,
            { key: 0 },
            [
              $props.icon ? (openBlock(), createElementBlock(
                "i",
                {
                  key: 0,
                  class: normalizeClass(["ti picker-filter-icon", [$props.icon, `${$props.block}-icon`]]),
                  "aria-hidden": "true"
                },
                null,
                2
                /* CLASS */
              )) : createCommentVNode("v-if", true),
              (openBlock(true), createElementBlock(
                Fragment,
                null,
                renderList($options.chips, (chip) => {
                  return openBlock(), createElementBlock("span", {
                    key: chip.id,
                    class: normalizeClass(["picker-chip picker-filter-chip", `${$props.block}-chip`]),
                    "data-bs-toggle": $options.chipTitle(chip) ? "tooltip" : null,
                    "data-bs-title": $options.chipTitle(chip)
                  }, [
                    createElementVNode(
                      "span",
                      {
                        class: normalizeClass(["picker-filter-avatar", `${$props.block}-avatar`]),
                        "aria-hidden": "true"
                      },
                      [
                        chip.item ? renderSlot(_ctx.$slots, "chip", {
                          item: chip.item
                        }, void 0, void 0, 0) : createCommentVNode("v-if", true)
                      ],
                      2
                      /* CLASS */
                    ),
                    createElementVNode(
                      "span",
                      _hoisted_2$a,
                      toDisplayString(chip.label),
                      1
                      /* TEXT */
                    ),
                    createElementVNode("button", {
                      type: "button",
                      class: "picker-chip-remove",
                      "aria-label": $options.removeLabel(chip.label),
                      "data-bs-toggle": "tooltip",
                      "data-bs-title": $options.removeLabel(chip.label),
                      onClick: withModifiers(($event) => $options.remove(chip.id), ["stop"])
                    }, [..._cache[6] || (_cache[6] = [
                      createElementVNode(
                        "i",
                        {
                          class: "ti ti-circle-x",
                          "aria-hidden": "true"
                        },
                        null,
                        -1
                        /* CACHED */
                      )
                    ])], 8, _hoisted_3$8)
                  ], 10, _hoisted_1$a);
                }),
                128
                /* KEYED_FRAGMENT */
              ))
            ],
            64
            /* STABLE_FRAGMENT */
          )) : $options.hasValue && !$data.resolving ? (openBlock(), createElementBlock("span", {
            key: 1,
            class: normalizeClass(["picker-chip picker-filter-chip", `${$props.block}-chip`]),
            "data-bs-toggle": $options.chipTitle($options.chips[0]) ? "tooltip" : null,
            "data-bs-title": $options.chipTitle($options.chips[0]),
            role: "group",
            "aria-label": $options.accessibleName
          }, [
            createElementVNode(
              "span",
              {
                class: normalizeClass(["picker-filter-avatar", `${$props.block}-avatar`]),
                "aria-hidden": "true"
              },
              [
                $options.chips[0].item ? renderSlot(_ctx.$slots, "chip", {
                  item: $options.chips[0].item
                }, void 0, void 0, 0) : createCommentVNode("v-if", true)
              ],
              2
              /* CLASS */
            ),
            createElementVNode(
              "span",
              _hoisted_5$5,
              toDisplayString($options.chips[0].label),
              1
              /* TEXT */
            ),
            createElementVNode("button", {
              id: $props.inputId,
              ref: "remove",
              type: "button",
              class: "picker-chip-remove",
              "aria-label": $options.removeLabel($options.chips[0].label),
              "data-bs-toggle": "tooltip",
              "data-bs-title": $options.removeLabel($options.chips[0].label),
              onClick: _cache[0] || (_cache[0] = withModifiers(($event) => $options.remove($options.chips[0].id), ["stop"]))
            }, [..._cache[7] || (_cache[7] = [
              createElementVNode(
                "i",
                {
                  class: "ti ti-circle-x",
                  "aria-hidden": "true"
                },
                null,
                -1
                /* CACHED */
              )
            ])], 8, _hoisted_6$4)
          ], 10, _hoisted_4$7)) : createCommentVNode("v-if", true),
          !$props.multiple && !($options.hasValue && !$data.resolving) && $props.icon ? (openBlock(), createElementBlock(
            "i",
            {
              key: 2,
              class: normalizeClass(["ti picker-filter-icon", [$props.icon, `${$props.block}-icon`]]),
              "aria-hidden": "true"
            },
            null,
            2
            /* CLASS */
          )) : createCommentVNode("v-if", true),
          $props.multiple || !($options.hasValue && !$data.resolving) ? (openBlock(), createElementBlock("input", {
            key: 3,
            id: $props.inputId,
            ref: "input",
            type: "text",
            class: "picker-input",
            role: "combobox",
            autocomplete: "off",
            spellcheck: "false",
            autocapitalize: "off",
            "aria-autocomplete": "list",
            "aria-expanded": _ctx.open ? "true" : "false",
            "aria-controls": $data.listboxId,
            "aria-activedescendant": $options.activeDescendant,
            "aria-label": $options.accessibleName,
            "aria-busy": $data.resolving || $data.searching || $data.loadingSuggestions ? "true" : null,
            placeholder: $props.multiple && $options.hasValue && !$props.keepPlaceholder ? "" : $options.placeholder,
            value: $data.query,
            disabled: $data.resolving,
            onInput: _cache[1] || (_cache[1] = (...args) => $options.onInput && $options.onInput(...args)),
            onKeydown: _cache[2] || (_cache[2] = (...args) => $options.onKeydown && $options.onKeydown(...args)),
            onFocus: _cache[3] || (_cache[3] = (...args) => $options.onFocus && $options.onFocus(...args))
          }, null, 40, _hoisted_7$2)) : createCommentVNode("v-if", true)
        ],
        512
        /* NEED_PATCH */
      ),
      $data.resolving ? (openBlock(), createElementBlock("span", _hoisted_8$1)) : createCommentVNode("v-if", true),
      createElementVNode("ul", {
        id: $data.listboxId,
        ref: "listbox",
        class: normalizeClass(["dropdown-menu select-menu-drawer", { show: _ctx.open }]),
        "data-bs-popper": "static",
        role: "listbox",
        "aria-label": $options.accessibleName,
        "aria-busy": $data.searching || $data.loadingSuggestions ? "true" : null
      }, [
        (openBlock(true), createElementBlock(
          Fragment,
          null,
          renderList($data.results, (result, index) => {
            return openBlock(), createElementBlock("li", {
              id: _ctx.optionId(index),
              key: $options.idOf(result.id),
              class: normalizeClass(["dropdown-item select-menu-option picker-filter-option", [`${$props.block}-option`, { "is-focused": index === _ctx.activeIndex }]]),
              role: "option",
              "aria-selected": index === _ctx.activeIndex ? "true" : "false",
              onPointerdown: _cache[5] || (_cache[5] = withModifiers(() => {
              }, ["prevent"])),
              onClick: ($event) => $options.choose(result),
              onMousemove: ($event) => _ctx.activeIndex = index
            }, [
              createElementVNode(
                "span",
                {
                  class: normalizeClass(["picker-filter-avatar", `${$props.block}-avatar`]),
                  "aria-hidden": "true"
                },
                [
                  renderSlot(_ctx.$slots, "option", { item: result })
                ],
                2
                /* CLASS */
              ),
              createElementVNode(
                "span",
                {
                  class: normalizeClass(["picker-filter-name", `${$props.block}-name`])
                },
                toDisplayString($props.itemLabel(result)),
                3
                /* TEXT, CLASS */
              ),
              _ctx.$slots["option-detail"] ? (openBlock(), createElementBlock(
                "span",
                {
                  key: 0,
                  class: normalizeClass(["picker-filter-detail", `${$props.block}-detail`])
                },
                [
                  _cache[8] || (_cache[8] = createElementVNode(
                    "span",
                    { class: "visually-hidden" },
                    ", ",
                    -1
                    /* CACHED */
                  )),
                  renderSlot(_ctx.$slots, "option-detail", { item: result })
                ],
                2
                /* CLASS */
              )) : createCommentVNode("v-if", true)
            ], 42, _hoisted_10$1);
          }),
          128
          /* KEYED_FRAGMENT */
        )),
        $options.feedback ? (openBlock(), createElementBlock(
          "li",
          _hoisted_11$1,
          toDisplayString($options.feedback),
          1
          /* TEXT */
        )) : createCommentVNode("v-if", true)
      ], 10, _hoisted_9$1),
      createElementVNode(
        "span",
        _hoisted_12$1,
        toDisplayString(_ctx.open ? $options.feedback || "" : ""),
        1
        /* TEXT */
      )
    ],
    6
    /* CLASS, STYLE */
  );
}
const __hhComponent$d = /* @__PURE__ */ _export_sfc(_sfc_main$d, [["render", _sfc_render$d]]);
__hhComponent$d.__hhMeta = { "i18n": ["base"], "uses": ["filter-control", "filter-date-range", "filter-picker", "filter-select"] };
const decided = /* @__PURE__ */ new WeakMap();
function uploadHandlerFor(file) {
  if (!decided.has(file)) {
    decided.set(file, getUploadHandlers().find((handler) => {
      try {
        return handler.accepts(file);
      } catch (e) {
        log.error(e);
        return false;
      }
    }) || null);
  }
  return decided.get(file);
}
function uploadByHandler(file, onProgress, target2) {
  const handler = uploadHandlerFor(file);
  if (!handler) {
    return null;
  }
  const controller = new AbortController();
  const promise = Promise.resolve().then(() => handler.upload(file, { onProgress: onProgress || (() => {
  }), signal: controller.signal, target: target2 })).then(
    (uploaded) => ({ results: uploaded && uploaded.guid ? [uploaded] : [], errors: [] }),
    (error) => ({ results: [], errors: [{ fileName: file.name, messages: [error && error.message].filter(Boolean) }] })
  );
  promise.abort = () => controller.abort();
  return promise;
}
function uploadByHandlers(files, target2, post2) {
  const rest = files.filter((file) => !uploadHandlerFor(file));
  if (rest.length === files.length) {
    return null;
  }
  const answers = files.filter((file) => !rest.includes(file)).map((file) => uploadByHandler(file, null, target2));
  return Promise.all(rest.length ? [post2(rest), ...answers] : answers).then((all) => ({
    results: all.flatMap((answer) => answer.results || []),
    errors: all.flatMap((answer) => answer.errors || [])
  }));
}
function uploadFiles(files, onProgress, target2 = "attachment") {
  return uploadByHandlers(files, target2, (rest) => post(rest, onProgress)) || post(files, onProgress);
}
function uploadFile(file, onProgress, target2 = "attachment") {
  return uploadByHandler(file, onProgress, target2) || post([file], onProgress);
}
function post(files, onProgress) {
  const formData = new FormData();
  files.forEach((file) => formData.append("files[]", file));
  return client.post(apiUrl("file"), {
    data: formData,
    // Hand the FormData to the browser untouched: jQuery must neither serialize it nor
    // set a Content-Type, or the multipart boundary is lost.
    processData: false,
    contentType: false,
    dataType: "json",
    // The only reason this goes through a custom xhr factory: upload progress is an
    // XHR-level event jQuery does not surface. Everything else (CSRF header prefilter,
    // Response wrapping, error handling) stays with the platform client.
    xhr: () => {
      const xhr = jQuery.ajaxSettings.xhr();
      if (onProgress && xhr.upload) {
        xhr.upload.addEventListener("progress", (event) => {
          if (event.lengthComputable && event.total > 0) {
            onProgress(Math.round(event.loaded / event.total * 100));
          }
        });
      }
      return xhr;
    }
  });
}
const _sfc_main$c = {
  props: {
    handlers: { type: Array, default: () => [] }
  }
};
function _sfc_render$c(_ctx, _cache, $props, $setup, $data, $options) {
  return openBlock(true), createElementBlock(
    Fragment,
    null,
    renderList($props.handlers, (handler, index) => {
      return openBlock(), createElementBlock("li", { key: index }, [
        createElementVNode(
          "a",
          mergeProps({
            class: "dropdown-item",
            href: "#"
          }, { ref_for: true }, handler.attributes, { "data-action-process": "file-handler" }),
          [
            handler.icon ? (openBlock(), createElementBlock(
              "i",
              {
                key: 0,
                class: normalizeClass("dropdown-item-icon ti ti-" + handler.icon),
                "aria-hidden": "true"
              },
              null,
              2
              /* CLASS */
            )) : createCommentVNode("v-if", true),
            createTextVNode(
              toDisplayString(handler.label),
              1
              /* TEXT */
            )
          ],
          16
          /* FULL_PROPS */
        )
      ]);
    }),
    128
    /* KEYED_FRAGMENT */
  );
}
const __hhComponent$c = /* @__PURE__ */ _export_sfc(_sfc_main$c, [["render", _sfc_render$c]]);
__hhComponent$c.__hhMeta = { "i18n": [], "uses": [] };
const RICHTEXT_COMPONENT_DATA = "humhub-ui-richtexteditor";
let instanceCounter = 0;
const editorOptions = {
  created(el, binding) {
    Object.entries(binding.value).forEach(([key, value]) => {
      if (value !== null) {
        jQuery(el).data(key, value);
      }
    });
  }
};
const _sfc_main$b = {
  components: { FileHandlerItems: __hhComponent$c },
  directives: { editorOptions },
  mixins: [fieldMixin],
  props: {
    instanceKey: { type: String, default: null },
    preset: { type: String, default: null },
    include: { type: Array, default: () => [] },
    exclude: { type: Array, default: () => [] },
    pluginOptions: { type: Object, default: () => ({}) },
    // Names where the text lives (`post`, `comment`, `<module-id>.<field>`), plugins registered
    // with `contexts` are only active in the listed ones
    contextId: { type: String, default: null },
    mentioningUrl: { type: String, default: null },
    layout: { type: String, default: "block" },
    autofocus: { type: Boolean, default: false },
    backupInterval: { type: Number, default: 3 },
    // `true` or `(files) => Promise<file[]>`, see "Files in the text"
    upload: { type: [Boolean, Function], default: false },
    // File handlers (`{label, icon, attributes}`), see "Files in the text"
    handlers: { type: Array, default: () => [] }
  },
  emits: ["scroll-active", "scroll-inactive"],
  data() {
    return {
      // The PHP widget's `AbstractRichTextEditor::BACKUP_COOKIE_KEY`
      backupKey: "RichTextEditor.backup",
      pickerAccept: null,
      editorId: this.instanceKey ? "richtext-" + this.instanceKey.replace(/[^A-Za-z0-9_-]/g, "-") : "richtext-" + ++instanceCounter
    };
  },
  computed: {
    // Of its own: the comment forms of a stream share model and attribute
    errorId() {
      return this.hasError ? `${this.editorId}-error` : null;
    },
    editorExclude() {
      const exclude = [...this.exclude];
      if (this.layout === "block") {
        exclude.push("resizeNav");
      }
      if (!this.upload && !exclude.includes("upload")) {
        exclude.push("upload");
      }
      if (!this.handlers.length && !exclude.includes("file_handler")) {
        exclude.push("file_handler");
      }
      return exclude;
    },
    uploadLabel() {
      return i18n.t("FileModule.base", "Upload files");
    }
  },
  mounted() {
    jQuery(this.$refs.editor).on("scrollActive.richtextField", () => this.$emit("scroll-active")).on("scrollInactive.richtextField", () => this.$emit("scroll-inactive"));
  },
  beforeUnmount() {
    jQuery(this.$refs.editor).off(".richtextField");
    const editor = this.getEditorInstance();
    if (editor && editor.editor && typeof editor.editor.destroy === "function") {
      editor.editor.destroy();
    }
  },
  methods: {
    getEditorInstance() {
      return this.$refs.editor ? jQuery(this.$refs.editor).data(RICHTEXT_COMPONENT_DATA) : null;
    },
    /** @returns {string} the editor's markdown */
    getValue() {
      const editor = this.getEditorInstance();
      return editor ? editor.editor.serialize() : "";
    },
    /**
     * Replaces the editor's content (e.g. to edit an existing text), a draft typed onto it is restored. The
     * editor renders anew: one that had the focus keeps it, with the caret at the end.
     */
    setValue(markdown) {
      const editor = this.getEditorInstance();
      if (editor) {
        const hadFocus = editor.$[0].contains(document.activeElement);
        editor.editor.init(markdown || "");
        editor.$.trigger("restoreBackup");
        if (hadFocus) {
          editor.focus(true);
        }
      }
    },
    /** Empties the editor and drops its draft. */
    clear() {
      const editor = this.getEditorInstance();
      if (editor) {
        editor.$.trigger("clear");
      }
    },
    /** @param {boolean} atEnd with the caret at the end of the text */
    focus(atEnd = false) {
      const editor = this.getEditorInstance();
      if (editor) {
        editor.focus(atEnd);
      }
    },
    /**
     * The editor's `upload` option: the given files (pasted), or the ones the user picks;
     * resolves with none when the picker is cancelled.
     */
    uploadOption(files, { accept = null } = {}) {
      if (files && files.length) {
        return this.uploadFiles(files);
      }
      return new Promise((resolve) => {
        this.resolvePick = resolve;
        this.pickerAccept = accept;
        this.$nextTick(() => {
          this.$refs.picker.value = "";
          this.$refs.picker.click();
        });
      }).then((picked) => picked.length ? this.uploadFiles(picked) : []);
    },
    uploadFiles(files) {
      if (typeof this.upload === "function") {
        return this.upload(files);
      }
      return uploadFiles(files, null, "richtext").then((response) => {
        (response.errors || []).forEach((error) => {
          log.error(error.fileName + ": " + (error.messages || []).join(" "), true);
        });
        return response.results || [];
      });
    },
    onPicked(event) {
      if (this.resolvePick) {
        this.resolvePick(Array.from(event.target.files || []));
        this.resolvePick = null;
      }
    },
    /** @returns {Element} the field's root node */
    getElement() {
      return this.$el;
    }
  }
};
const _hoisted_1$9 = ["id", "data-preset", "data-include", "data-exclude", "data-plugin-options", "data-context-id", "data-mentioning-url", "data-placeholder", "data-focus", "data-backup-interval", "data-backup-cookie-key"];
const _hoisted_2$9 = ["accept", "aria-label"];
const _hoisted_3$7 = {
  key: 1,
  ref: "handlers",
  class: "d-none"
};
const _hoisted_4$6 = ["id", "name", "aria-label", "aria-describedby"];
const _hoisted_5$4 = ["id"];
function _sfc_render$b(_ctx, _cache, $props, $setup, $data, $options) {
  const _component_FileHandlerItems = resolveComponent("FileHandlerItems");
  const _directive_editor_options = resolveDirective("editor-options");
  const _directive_additions = resolveDirective("additions");
  return withDirectives((openBlock(), createElementBlock(
    "div",
    {
      class: "richtext-field",
      onInput: _cache[2] || (_cache[2] = (...args) => _ctx.clearOwnError && _ctx.clearOwnError(...args))
    },
    [
      withDirectives(createElementVNode("div", {
        id: $data.editorId,
        ref: "editor",
        class: normalizeClass(["ProsemirrorEditor", $props.layout === "block" ? "plainMenu" : "focusMenu"]),
        "data-ui-widget": "ui.richtext.prosemirror.RichTextEditor",
        "data-ui-init": "",
        "data-preset": $props.preset,
        "data-include": JSON.stringify($props.include),
        "data-exclude": JSON.stringify($options.editorExclude),
        "data-plugin-options": JSON.stringify($props.pluginOptions),
        "data-context-id": $props.contextId,
        "data-mentioning-url": $props.mentioningUrl,
        "data-placeholder": _ctx.placeholder,
        "data-focus": $props.autofocus ? "true" : null,
        "data-backup-interval": $props.instanceKey ? $props.backupInterval : 0,
        "data-backup-cookie-key": $data.backupKey
      }, null, 10, _hoisted_1$9), [
        [_directive_editor_options, {
          upload: $props.upload ? $options.uploadOption : null,
          fileHandlers: $props.handlers.length ? () => _ctx.$refs.handlers : null
        }]
      ]),
      $props.upload ? (openBlock(), createElementBlock("input", {
        key: 0,
        ref: "picker",
        type: "file",
        class: "d-none",
        multiple: "",
        accept: $data.pickerAccept,
        "aria-label": $options.uploadLabel,
        onChange: _cache[0] || (_cache[0] = (...args) => $options.onPicked && $options.onPicked(...args)),
        onCancel: _cache[1] || (_cache[1] = (...args) => $options.onPicked && $options.onPicked(...args))
      }, null, 40, _hoisted_2$9)) : createCommentVNode("v-if", true),
      createCommentVNode(" The file handlers the editor's menu offers (its `fileHandlers` option) "),
      $props.handlers.length ? (openBlock(), createElementBlock(
        "ul",
        _hoisted_3$7,
        [
          createVNode(_component_FileHandlerItems, { handlers: $props.handlers }, null, 8, ["handlers"])
        ],
        512
        /* NEED_PATCH */
      )) : createCommentVNode("v-if", true),
      createElementVNode("textarea", {
        id: $data.editorId + "_input",
        name: _ctx.fieldName,
        class: "d-none",
        "aria-label": _ctx.placeholder,
        "aria-describedby": _ctx.describedBy
      }, null, 8, _hoisted_4$6),
      _ctx.hasError ? (openBlock(), createElementBlock("div", {
        key: 2,
        id: $options.errorId,
        class: "invalid-feedback d-block"
      }, [
        (openBlock(true), createElementBlock(
          Fragment,
          null,
          renderList(_ctx.errorMessages, (message, index) => {
            return openBlock(), createElementBlock(
              "div",
              { key: index },
              toDisplayString(message),
              1
              /* TEXT */
            );
          }),
          128
          /* KEYED_FRAGMENT */
        ))
      ], 8, _hoisted_5$4)) : createCommentVNode("v-if", true)
    ],
    32
    /* NEED_HYDRATION */
  )), [
    [_directive_additions]
  ]);
}
const __hhComponent$b = /* @__PURE__ */ _export_sfc(_sfc_main$b, [["render", _sfc_render$b]]);
__hhComponent$b.__hhMeta = { "i18n": ["FileModule.base"], "uses": ["file-handler-items"] };
const ENVELOPE_ATTRS = {
  "data-ui-richtext": "",
  "data-ui-widget": "ui.richtext.prosemirror.RichText",
  "data-ui-init": ""
};
const OEMBED_LINK = /\]\(oembed:([^)\s]+)/g;
const MAX_OEMBEDS = 10;
const oembedUrls = (message) => {
  const urls = [];
  for (const match of String(message || "").matchAll(OEMBED_LINK)) {
    if (!urls.includes(match[1])) {
      urls.push(match[1]);
    }
    if (urls.length === MAX_OEMBEDS) {
      break;
    }
  }
  return urls;
};
const _sfc_main$a = {
  props: {
    message: { type: String, default: null },
    // Names where the text lives, as `RichText::output()`'s `contextId`
    contextId: { type: String, default: null }
  },
  data() {
    return {
      ENVELOPE_ATTRS,
      // False while the previews of the current message are being loaded.
      ready: false
    };
  },
  watch: {
    message: { immediate: true, handler: "prepare" }
  },
  methods: {
    prepare(message) {
      const urls = oembedUrls(message);
      if (!urls.length) {
        this.ready = true;
        return;
      }
      this.ready = false;
      const done = () => {
        if (this.message === message) {
          this.ready = true;
        }
      };
      oembed.load(urls, { consent: true, silent: true }).then(done, (error) => {
        log.warn("RichTextOutput: could not load oembed previews, rendering plain links", error);
        done();
      });
    }
  }
};
const _hoisted_1$8 = { key: 0 };
const _hoisted_2$8 = ["data-context-id"];
function _sfc_render$a(_ctx, _cache, $props, $setup, $data, $options) {
  const _directive_additions = resolveDirective("additions");
  return $props.message && $data.ready ? withDirectives((openBlock(), createElementBlock("div", _hoisted_1$8, [
    (openBlock(), createElementBlock("div", mergeProps({ key: $props.message }, $data.ENVELOPE_ATTRS, { "data-context-id": $props.contextId }), toDisplayString($props.message), 17, _hoisted_2$8))
  ])), [
    [_directive_additions]
  ]) : createCommentVNode("v-if", true);
}
const __hhComponent$a = /* @__PURE__ */ _export_sfc(_sfc_main$a, [["render", _sfc_render$a]]);
__hhComponent$a.__hhMeta = { "i18n": [], "uses": [] };
const _sfc_main$9 = {
  mixins: [fieldMixin],
  props: {
    modelValue: { type: [String, Number], default: "" },
    options: { type: Array, default: () => [] },
    prompt: { type: String, default: null }
  },
  emits: ["update:modelValue"],
  computed: {
    internalValue: {
      get() {
        return this.modelValue;
      },
      set(value) {
        if (this.refuseWhileDisabled()) {
          return;
        }
        this.$emit("update:modelValue", value);
        this.clearOwnError();
      }
    }
  },
  methods: {
    // While disabled only the chosen option can be selected: arrows, type-ahead and the list keep the value
    isLockedOption(value) {
      return this.isDisabled && String(value) !== String(this.modelValue ?? "");
    },
    focus() {
      if (this.$refs.input) {
        this.$refs.input.focus();
      }
    }
  }
};
const _hoisted_1$7 = ["for"];
const _hoisted_2$7 = ["id", "name", "aria-disabled", "aria-required", "aria-invalid", "aria-describedby"];
const _hoisted_3$6 = ["disabled"];
const _hoisted_4$5 = ["value", "disabled"];
const _hoisted_5$3 = ["id"];
const _hoisted_6$3 = ["id"];
function _sfc_render$9(_ctx, _cache, $props, $setup, $data, $options) {
  return openBlock(), createElementBlock(
    "div",
    {
      class: normalizeClass(["mb-3", [`field-${_ctx.fieldId}`, { required: _ctx.required }]])
    },
    [
      _ctx.label ? (openBlock(), createElementBlock("label", {
        key: 0,
        for: _ctx.fieldId,
        class: "form-label"
      }, toDisplayString(_ctx.label), 9, _hoisted_1$7)) : createCommentVNode("v-if", true),
      withDirectives(createElementVNode("select", {
        ref: "input",
        id: _ctx.fieldId,
        name: _ctx.fieldName,
        class: normalizeClass(["form-select", { "is-invalid": _ctx.hasError }]),
        "aria-disabled": _ctx.isDisabled ? "true" : null,
        "aria-required": _ctx.required ? "true" : null,
        "aria-invalid": _ctx.hasError ? "true" : null,
        "aria-describedby": _ctx.describedBy,
        "onUpdate:modelValue": _cache[0] || (_cache[0] = ($event) => $options.internalValue = $event)
      }, [
        $props.prompt !== null ? (openBlock(), createElementBlock("option", {
          key: 0,
          value: "",
          disabled: $options.isLockedOption("")
        }, toDisplayString($props.prompt), 9, _hoisted_3$6)) : createCommentVNode("v-if", true),
        (openBlock(true), createElementBlock(
          Fragment,
          null,
          renderList($props.options, (option) => {
            return openBlock(), createElementBlock("option", {
              key: option.value,
              value: option.value,
              disabled: $options.isLockedOption(option.value)
            }, toDisplayString(option.label), 9, _hoisted_4$5);
          }),
          128
          /* KEYED_FRAGMENT */
        ))
      ], 10, _hoisted_2$7), [
        [vModelSelect, $options.internalValue]
      ]),
      _ctx.hint ? (openBlock(), createElementBlock("div", {
        key: 1,
        id: _ctx.hintId,
        class: "form-text text-muted"
      }, toDisplayString(_ctx.hint), 9, _hoisted_5$3)) : createCommentVNode("v-if", true),
      _ctx.hasError ? (openBlock(), createElementBlock("div", {
        key: 2,
        id: _ctx.errorId,
        class: "invalid-feedback"
      }, [
        (openBlock(true), createElementBlock(
          Fragment,
          null,
          renderList(_ctx.errorMessages, (message, index) => {
            return openBlock(), createElementBlock(
              "div",
              { key: index },
              toDisplayString(message),
              1
              /* TEXT */
            );
          }),
          128
          /* KEYED_FRAGMENT */
        ))
      ], 8, _hoisted_6$3)) : createCommentVNode("v-if", true)
    ],
    2
    /* CLASS */
  );
}
const __hhComponent$9 = /* @__PURE__ */ _export_sfc(_sfc_main$9, [["render", _sfc_render$9]]);
__hhComponent$9.__hhMeta = { "i18n": [], "uses": [] };
const _sfc_main$8 = {
  name: "SelectionMenu",
  components: { DropdownMenu: __hhComponent$E },
  props: {
    count: { type: Number, required: true },
    menuId: { type: String, required: true },
    entries: { type: Array, default: () => [] },
    context: { type: Object, default: () => ({}) }
  },
  computed: {
    toggleLabel() {
      return i18n.t("base", "Actions for {count} selected", { count: this.count });
    }
  }
};
function _sfc_render$8(_ctx, _cache, $props, $setup, $data, $options) {
  const _component_DropdownMenu = resolveComponent("DropdownMenu");
  return openBlock(), createBlock(Transition, { name: "selection-menu" }, {
    default: withCtx(() => [
      $props.count > 0 ? (openBlock(), createBlock(_component_DropdownMenu, {
        key: 0,
        "root-class": "nav selection-menu",
        "toggle-class": "btn btn-ghost btn-icon-only selection-menu-toggle",
        "toggle-aria-label": $options.toggleLabel,
        "toggle-title": $options.toggleLabel,
        "menu-id": $props.menuId,
        entries: $props.entries,
        context: $props.context
      }, {
        toggle: withCtx(() => [..._cache[0] || (_cache[0] = [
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
      }, 8, ["toggle-aria-label", "toggle-title", "menu-id", "entries", "context"])) : createCommentVNode("v-if", true)
    ]),
    _: 1
    /* STABLE */
  });
}
const __hhComponent$8 = /* @__PURE__ */ _export_sfc(_sfc_main$8, [["render", _sfc_render$8]]);
__hhComponent$8.__hhMeta = { "i18n": ["base"], "uses": ["dropdown-menu"] };
const TRANSITION_MS = 150;
const AUTOCLOSE = {
  info: 6e3,
  success: 5e3,
  warn: 1e4,
  error: 0
};
const MIN_READING_MS = 5e3;
const READING_MS_PER_CHAR = 60;
const CLEARANCE_PROPERTY = "--hh-toast-clearance";
const ICONS = {
  info: "ti ti-info-circle",
  success: "ti ti-circle-check",
  warn: "ti ti-alert-triangle",
  error: "ti ti-alert-circle"
};
const TONES = {
  info: "toast-info",
  success: "toast-success",
  warn: "toast-warning",
  error: "toast-danger"
};
const normalizeDetails = (details) => {
  if (details === void 0 || details === null || details === "") {
    return null;
  }
  if (typeof details === "string") {
    return details;
  }
  if (details instanceof Error) {
    const text = details.toString();
    if (!details.stack) {
      return text;
    }
    return details.stack.indexOf(text) === 0 ? details.stack : text + "\n" + details.stack;
  }
  try {
    return JSON.stringify(details, null, 4);
  } catch (e) {
    return String(details);
  }
};
const _sfc_main$7 = {
  props: {
    closeLabel: { type: String, default: "Close" },
    detailsLabel: { type: String, default: "Show more" },
    // Account → Appearance & Accessibility → "Keep messages open": none closes by itself
    keepOpen: { type: Boolean, default: false }
  },
  data() {
    return {
      entry: null,
      visible: false,
      detailsOpen: false,
      hovered: false,
      focused: false
    };
  },
  computed: {
    iconClass() {
      return ICONS[this.entry.level] || ICONS.info;
    },
    toneClass() {
      return TONES[this.entry.level] || TONES.info;
    },
    isError() {
      return this.entry.level === "error";
    },
    detailsText() {
      return this.entry ? this.entry.details : null;
    },
    hasDetails() {
      return !!this.detailsText;
    }
  },
  watch: {
    // The container comes and goes with the entry; its size changes with the text and the details.
    entry() {
      this.$nextTick(this.trackClearance);
    }
  },
  mounted() {
    setStatusHandler(this.handle);
  },
  unmounted() {
    setStatusHandler(null);
    this.clearTimers();
    this.untrackClearance();
  },
  methods: {
    /** Publishes the room the shown toast takes at the bottom of the window, as long as one is shown. */
    trackClearance() {
      this.untrackClearance();
      const container = this.$refs.container;
      if (!container) {
        return;
      }
      const update = () => {
        const room = Math.ceil(window.innerHeight - container.getBoundingClientRect().top);
        document.documentElement.style.setProperty(CLEARANCE_PROPERTY, Math.max(room, 0) + "px");
      };
      update();
      if (typeof ResizeObserver === "function") {
        this.clearanceObserver = new ResizeObserver(update);
        this.clearanceObserver.observe(container);
      }
    },
    untrackClearance() {
      if (this.clearanceObserver) {
        this.clearanceObserver.disconnect();
        this.clearanceObserver = null;
      }
      document.documentElement.style.removeProperty(CLEARANCE_PROPERTY);
    },
    /** The handler of `humhub.ui.status` (`setHandler()`). */
    handle(message) {
      const entry = {
        level: AUTOCLOSE[message.level] !== void 0 ? message.level : "info",
        message: message.message,
        details: normalizeDetails(message.details),
        closeAfter: message.closeAfter
      };
      if (this.entry) {
        this.startHide(() => this.present(entry));
      } else {
        this.present(entry);
      }
    },
    present(entry) {
      this.clearTimers();
      this.entry = entry;
      this.detailsOpen = false;
      this.visible = false;
      this.hovered = false;
      this.focused = false;
      this.$nextTick(() => {
        if (this.$el && typeof this.$el.getBoundingClientRect === "function") {
          void this.$el.getBoundingClientRect().height;
        }
        this.visible = true;
      });
      this.scheduleClose(TRANSITION_MS);
    },
    scheduleClose(offset = 0) {
      this.clearCloseTimer();
      const closeAfter = this.autoCloseDelay(this.entry);
      if (closeAfter > 0) {
        this.closeTimer = setTimeout(() => this.startHide(), offset + closeAfter);
      }
    },
    /** Pointer or focus on the toast pauses the auto-close; it starts over once both left. */
    interact(kind, on) {
      this[kind] = on;
      if (!this.entry || !this.visible) {
        return;
      }
      if (on) {
        this.clearCloseTimer();
      } else if (!this.hovered && !this.focused) {
        this.scheduleClose();
      }
    },
    onFocusOut(event) {
      if (this.$refs.toast && this.$refs.toast.contains(event.relatedTarget)) {
        return;
      }
      this.interact("focused", false);
    },
    /**
     * `closeAfter || default` - the legacy expression, quirk included: for
     * info/success/warn a 0 or undefined value means "use the default", and
     * only `error` (whose default is 0) stays until dismissed. Never shorter
     * than the time to read the message.
     */
    autoCloseDelay(entry) {
      const delay = entry.closeAfter || AUTOCLOSE[entry.level] || 0;
      if (this.keepOpen || delay <= 0) {
        return 0;
      }
      const length = String(entry.message || "").length;
      return Math.max(delay, MIN_READING_MS, length * READING_MS_PER_CHAR);
    },
    startHide(after) {
      this.clearTimers();
      this.visible = false;
      this.hideTimer = setTimeout(() => {
        this.entry = null;
        this.detailsOpen = false;
        if (after) {
          after();
        }
      }, TRANSITION_MS);
    },
    close() {
      this.startHide();
    },
    toggleDetails() {
      if (this.hasDetails) {
        this.detailsOpen = !this.detailsOpen;
      }
    },
    clearCloseTimer() {
      if (this.closeTimer) {
        clearTimeout(this.closeTimer);
        this.closeTimer = null;
      }
    },
    clearTimers() {
      this.clearCloseTimer();
      if (this.hideTimer) {
        clearTimeout(this.hideTimer);
        this.hideTimer = null;
      }
    }
  }
};
const _hoisted_1$6 = {
  class: "visually-hidden",
  role: "status",
  "aria-atomic": "true"
};
const _hoisted_2$6 = {
  class: "visually-hidden",
  role: "alert",
  "aria-atomic": "true"
};
const _hoisted_3$5 = {
  key: 0,
  ref: "container",
  class: "toast-container position-fixed bottom-0 start-50 translate-middle-x p-3"
};
const _hoisted_4$4 = { class: "toast-body" };
const _hoisted_5$2 = ["aria-expanded", "aria-label", "title"];
const _hoisted_6$2 = ["aria-label"];
const _hoisted_7$1 = {
  key: 0,
  class: "toast-details"
};
function _sfc_render$7(_ctx, _cache, $props, $setup, $data, $options) {
  return openBlock(), createElementBlock(
    Fragment,
    null,
    [
      createCommentVNode(" What a screen reader reads out (WCAG 4.1.3): live regions that are there before the message, so that only\n         their text changes, an error assertively. The card below is what is seen "),
      createElementVNode(
        "div",
        _hoisted_1$6,
        toDisplayString($data.entry && !$options.isError ? $data.entry.message : ""),
        1
        /* TEXT */
      ),
      createElementVNode(
        "div",
        _hoisted_2$6,
        toDisplayString($data.entry && $options.isError ? $data.entry.message : ""),
        1
        /* TEXT */
      ),
      $data.entry ? (openBlock(), createElementBlock(
        "div",
        _hoisted_3$5,
        [
          createElementVNode(
            "div",
            {
              ref: "toast",
              class: normalizeClass(["toast fade show", [$options.toneClass, { showing: !$data.visible }]]),
              onMouseenter: _cache[3] || (_cache[3] = ($event) => $options.interact("hovered", true)),
              onMouseleave: _cache[4] || (_cache[4] = ($event) => $options.interact("hovered", false)),
              onFocusin: _cache[5] || (_cache[5] = ($event) => $options.interact("focused", true)),
              onFocusout: _cache[6] || (_cache[6] = (...args) => $options.onFocusOut && $options.onFocusOut(...args))
            },
            [
              createElementVNode("div", _hoisted_4$4, [
                createElementVNode(
                  "i",
                  {
                    class: normalizeClass(["toast-icon", $options.iconClass]),
                    "aria-hidden": "true"
                  },
                  null,
                  2
                  /* CLASS */
                ),
                createElementVNode(
                  "span",
                  {
                    class: normalizeClass(["toast-message", { "is-toggle": $options.hasDetails }]),
                    onClick: _cache[0] || (_cache[0] = (...args) => $options.toggleDetails && $options.toggleDetails(...args))
                  },
                  toDisplayString($data.entry.message),
                  3
                  /* TEXT, CLASS */
                ),
                $options.hasDetails ? (openBlock(), createElementBlock("button", {
                  key: 0,
                  type: "button",
                  class: "btn btn-ghost btn-icon-only btn-sm toast-details-toggle",
                  "aria-expanded": $data.detailsOpen ? "true" : "false",
                  "aria-label": $props.detailsLabel,
                  title: $props.detailsLabel,
                  onClick: _cache[1] || (_cache[1] = (...args) => $options.toggleDetails && $options.toggleDetails(...args))
                }, [
                  createElementVNode(
                    "i",
                    {
                      class: normalizeClass(["ti", $data.detailsOpen ? "ti-chevron-down" : "ti-chevron-up"]),
                      "aria-hidden": "true"
                    },
                    null,
                    2
                    /* CLASS */
                  )
                ], 8, _hoisted_5$2)) : createCommentVNode("v-if", true),
                createElementVNode("button", {
                  type: "button",
                  class: "btn-close toast-close",
                  "aria-label": $props.closeLabel,
                  onClick: _cache[2] || (_cache[2] = (...args) => $options.close && $options.close(...args))
                }, null, 8, _hoisted_6$2)
              ]),
              $data.detailsOpen ? (openBlock(), createElementBlock("div", _hoisted_7$1, [
                createElementVNode(
                  "pre",
                  null,
                  toDisplayString($options.detailsText),
                  1
                  /* TEXT */
                )
              ])) : createCommentVNode("v-if", true)
            ],
            34
            /* CLASS, NEED_HYDRATION */
          )
        ],
        512
        /* NEED_PATCH */
      )) : createCommentVNode("v-if", true)
    ],
    64
    /* STABLE_FRAGMENT */
  );
}
const __hhComponent$7 = /* @__PURE__ */ _export_sfc(_sfc_main$7, [["render", _sfc_render$7]]);
__hhComponent$7.__hhMeta = { "i18n": [], "uses": [] };
const _sfc_main$6 = {
  inject: {
    humhubForm: { from: FORM_CONTEXT_KEY, default: null }
  },
  props: {
    disabled: { type: Boolean, default: false },
    loader: { type: Boolean, default: true },
    waiting: { type: String, default: null }
  },
  computed: {
    formBusy() {
      return this.humhubForm ? this.humhubForm.busy.value : false;
    },
    isDisabled() {
      return this.disabled || this.formBusy;
    },
    showLoader() {
      return this.loader && this.formBusy;
    },
    loadingText() {
      return i18n.t("base", "Loading...");
    }
  },
  methods: {
    // Before the caller's own `@click` (merged after this one, which it stops)
    onClick(event) {
      if (this.waiting) {
        event.preventDefault();
        event.stopImmediatePropagation();
        status("info", this.waiting);
      }
    }
  }
};
const _hoisted_1$5 = ["disabled", "aria-disabled"];
const _hoisted_2$5 = {
  key: 0,
  class: "hh-loader text-center"
};
const _hoisted_3$4 = {
  role: "status",
  class: "visually-hidden"
};
function _sfc_render$6(_ctx, _cache, $props, $setup, $data, $options) {
  return openBlock(), createElementBlock("button", {
    type: "submit",
    disabled: $options.isDisabled,
    class: normalizeClass({ disabled: !!$props.waiting }),
    "aria-disabled": $props.waiting ? "true" : null,
    onClick: _cache[0] || (_cache[0] = (...args) => $options.onClick && $options.onClick(...args))
  }, [
    $options.showLoader ? (openBlock(), createElementBlock("span", _hoisted_2$5, [
      _cache[1] || (_cache[1] = createElementVNode(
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
        _hoisted_3$4,
        toDisplayString($options.loadingText),
        1
        /* TEXT */
      )
    ])) : renderSlot(_ctx.$slots, "default", {}, void 0, void 0, 1)
  ], 10, _hoisted_1$5);
}
const __hhComponent$6 = /* @__PURE__ */ _export_sfc(_sfc_main$6, [["render", _sfc_render$6]]);
__hhComponent$6.__hhMeta = { "i18n": ["base"], "uses": [] };
const _sfc_main$5 = {
  mixins: [fieldMixin],
  props: {
    modelValue: { type: String, default: "" },
    rows: { type: Number, default: 4 }
  },
  emits: ["update:modelValue"],
  computed: {
    internalValue: {
      get() {
        return this.modelValue;
      },
      set(value) {
        if (this.refuseWhileDisabled()) {
          return;
        }
        this.$emit("update:modelValue", value);
        this.clearOwnError();
      }
    }
  },
  methods: {
    focus() {
      if (this.$refs.input) {
        this.$refs.input.focus();
      }
    }
  }
};
const _hoisted_1$4 = ["for"];
const _hoisted_2$4 = ["id", "name", "placeholder", "readonly", "aria-disabled", "rows", "aria-required", "aria-invalid", "aria-describedby"];
const _hoisted_3$3 = ["id"];
const _hoisted_4$3 = ["id"];
function _sfc_render$5(_ctx, _cache, $props, $setup, $data, $options) {
  return openBlock(), createElementBlock(
    "div",
    {
      class: normalizeClass(["mb-3", [`field-${_ctx.fieldId}`, { required: _ctx.required }]])
    },
    [
      _ctx.label ? (openBlock(), createElementBlock("label", {
        key: 0,
        for: _ctx.fieldId,
        class: "form-label"
      }, toDisplayString(_ctx.label), 9, _hoisted_1$4)) : createCommentVNode("v-if", true),
      withDirectives(createElementVNode("textarea", {
        ref: "input",
        id: _ctx.fieldId,
        name: _ctx.fieldName,
        class: normalizeClass(["form-control", { "is-invalid": _ctx.hasError }]),
        placeholder: _ctx.placeholder,
        readonly: _ctx.isDisabled,
        "aria-disabled": _ctx.isDisabled ? "true" : null,
        rows: $props.rows,
        "aria-required": _ctx.required ? "true" : null,
        "aria-invalid": _ctx.hasError ? "true" : null,
        "aria-describedby": _ctx.describedBy,
        "onUpdate:modelValue": _cache[0] || (_cache[0] = ($event) => $options.internalValue = $event)
      }, null, 10, _hoisted_2$4), [
        [vModelText, $options.internalValue]
      ]),
      _ctx.hint ? (openBlock(), createElementBlock("div", {
        key: 1,
        id: _ctx.hintId,
        class: "form-text text-muted"
      }, toDisplayString(_ctx.hint), 9, _hoisted_3$3)) : createCommentVNode("v-if", true),
      _ctx.hasError ? (openBlock(), createElementBlock("div", {
        key: 2,
        id: _ctx.errorId,
        class: "invalid-feedback"
      }, [
        (openBlock(true), createElementBlock(
          Fragment,
          null,
          renderList(_ctx.errorMessages, (message, index) => {
            return openBlock(), createElementBlock(
              "div",
              { key: index },
              toDisplayString(message),
              1
              /* TEXT */
            );
          }),
          128
          /* KEYED_FRAGMENT */
        ))
      ], 8, _hoisted_4$3)) : createCommentVNode("v-if", true)
    ],
    2
    /* CLASS */
  );
}
const __hhComponent$5 = /* @__PURE__ */ _export_sfc(_sfc_main$5, [["render", _sfc_render$5]]);
__hhComponent$5.__hhMeta = { "i18n": [], "uses": [] };
const _sfc_main$4 = {
  name: "TileGrid",
  components: { ProgressFrame: __hhComponent$m },
  props: {
    items: { type: Array, required: true },
    itemKey: { type: String, default: "id" },
    selectable: { type: Boolean, default: false },
    selection: { type: Array, default: () => [] },
    draggable: { type: Boolean, default: false },
    canDrop: { type: Function, default: () => false },
    dropTargetKey: { type: [String, Number], default: null },
    loading: { type: Boolean, default: false },
    skeletonCount: { type: Number, default: 12 },
    hasMore: { type: Boolean, default: false },
    loadingMore: { type: Boolean, default: false },
    level: { type: [String, Number], default: 0 },
    direction: { type: String, default: "forward" },
    labelFor: { type: Function, default: (item) => item.title ?? "" }
  },
  emits: ["toggle-select", "context-menu", "drag-start", "drag-end", "drag-over", "drag-leave", "drop-on", "load-more"],
  computed: {
    showSkeleton() {
      return this.loading && !this.items.length;
    },
    swapName() {
      return this.direction === "back" ? "tile-grid-swap-back" : "tile-grid-swap-forward";
    },
    emptyLabel() {
      return i18n.t("base", "No results found!");
    },
    moreLabel() {
      return i18n.t("base", "Show more");
    },
    loadingLabel() {
      return i18n.t("base", "Loading...");
    },
    uploadingLabel() {
      return i18n.t("base", "Uploading...");
    }
  },
  watch: {
    loadingMore(isLoading, wasLoading) {
      if (wasLoading && !isLoading) {
        this.rearm();
      }
    }
  },
  created() {
    this.dragKey = void 0;
  },
  mounted() {
    this.observe();
  },
  updated() {
    this.observe();
  },
  beforeUnmount() {
    if (this.observer) {
      this.observer.disconnect();
    }
  },
  methods: {
    isSelected(item) {
      return this.selection.includes(item[this.itemKey]);
    },
    isDraggable(item) {
      return this.draggable && !item.uploading;
    },
    selectLabel(item) {
      return i18n.t("base", "Select {name}", { name: this.labelFor(item) });
    },
    tileClass(item) {
      return {
        "is-selected": this.isSelected(item),
        "is-drop-target": this.dropTargetKey !== null && this.dropTargetKey === item[this.itemKey],
        "is-uploading": !!item.uploading
      };
    },
    onContextMenu(item, event) {
      if (event.ctrlKey) {
        return;
      }
      event.preventDefault();
      this.$emit("context-menu", item, event);
    },
    onCheck(item, event) {
      this.$emit("toggle-select", item, { range: event.shiftKey });
      this.$nextTick(() => {
        event.target.checked = this.isSelected(item);
      });
    },
    onDragStart(item, event) {
      if (!this.isDraggable(item)) {
        return;
      }
      this.dragKey = item[this.itemKey];
      if (event.target !== event.currentTarget && event.dataTransfer?.setDragImage) {
        const rect = event.currentTarget.getBoundingClientRect();
        event.dataTransfer.setDragImage(event.currentTarget, event.clientX - rect.left, event.clientY - rect.top);
      }
      this.$emit("drag-start", item, event);
    },
    onDragEnd(item, event) {
      if (this.dragKey === void 0 || this.dragKey !== item[this.itemKey]) {
        return;
      }
      this.dragKey = void 0;
      this.$emit("drag-end", item, event);
    },
    onDragOver(item, event) {
      if (this.canDrop(item, event)) {
        event.preventDefault();
        this.$emit("drag-over", item, event);
      }
    },
    onDragLeave(item, event) {
      if (!event.currentTarget.contains(event.relatedTarget)) {
        this.$emit("drag-leave", item, event);
      }
    },
    onDrop(item, event) {
      if (!this.canDrop(item, event)) {
        return;
      }
      event.preventDefault();
      event.stopPropagation();
      this.$emit("drop-on", item, event);
    },
    // Same auto-paging as EntityGrid: observe the "Show more" button, re-arm after a page.
    observe() {
      if (typeof IntersectionObserver === "undefined") {
        return;
      }
      const sentinel = this.$refs.sentinel || null;
      if (sentinel === this.observed) {
        return;
      }
      if (this.observer) {
        this.observer.disconnect();
      }
      this.observed = sentinel;
      if (!sentinel) {
        return;
      }
      this.observer = this.observer || new IntersectionObserver((entries2) => {
        if (entries2.some((entry) => entry.isIntersecting) && this.hasMore && !this.loadingMore) {
          this.$emit("load-more");
        }
      }, { rootMargin: "400px" });
      this.observer.observe(sentinel);
    },
    rearm() {
      const sentinel = this.$refs.sentinel || null;
      if (this.observer && sentinel) {
        this.observer.unobserve(sentinel);
        this.observer.observe(sentinel);
      }
    }
  }
};
const _hoisted_1$3 = ["aria-busy"];
const _hoisted_2$3 = { class: "tile-grid-stage" };
const _hoisted_3$2 = {
  key: 0,
  class: "tile-grid-tiles",
  "aria-hidden": "true"
};
const _hoisted_4$2 = ["data-key", "draggable", "onContextmenu", "onDragstart", "onDragend", "onDragover", "onDragleave", "onDrop"];
const _hoisted_5$1 = {
  class: "tile-thumb",
  "aria-hidden": "true"
};
const _hoisted_6$1 = { class: "tile-name" };
const _hoisted_7 = { class: "tile-meta" };
const _hoisted_8 = ["checked", "aria-label", "onClick"];
const _hoisted_9 = {
  key: 2,
  class: "tile-actions"
};
const _hoisted_10 = {
  key: 2,
  class: "tile-grid-empty"
};
const _hoisted_11 = {
  key: 0,
  class: "tile-grid-more"
};
const _hoisted_12 = ["disabled"];
function _sfc_render$4(_ctx, _cache, $props, $setup, $data, $options) {
  const _component_ProgressFrame = resolveComponent("ProgressFrame");
  return openBlock(), createElementBlock("div", {
    class: normalizeClass(["tile-grid", { "is-selecting": $props.selection.length > 0 }]),
    "aria-busy": $props.loading ? "true" : null
  }, [
    createElementVNode("div", _hoisted_2$3, [
      createVNode(Transition, { name: $options.swapName }, {
        default: withCtx(() => [
          (openBlock(), createElementBlock("div", {
            key: $props.level,
            class: "tile-grid-pane"
          }, [
            $options.showSkeleton ? (openBlock(), createElementBlock("ul", _hoisted_3$2, [
              (openBlock(true), createElementBlock(
                Fragment,
                null,
                renderList($props.skeletonCount, (n) => {
                  return openBlock(), createElementBlock("li", {
                    key: "skeleton-" + n,
                    class: "tile tile-skeleton placeholder-glow"
                  }, [..._cache[1] || (_cache[1] = [
                    createElementVNode(
                      "span",
                      { class: "placeholder tile-skeleton-thumb" },
                      null,
                      -1
                      /* CACHED */
                    ),
                    createElementVNode(
                      "span",
                      { class: "placeholder tile-skeleton-name" },
                      null,
                      -1
                      /* CACHED */
                    )
                  ])]);
                }),
                128
                /* KEYED_FRAGMENT */
              ))
            ])) : $props.items.length ? (openBlock(), createBlock(TransitionGroup, {
              key: 1,
              tag: "ul",
              name: "tile-grid-fade",
              class: "tile-grid-tiles"
            }, {
              default: withCtx(() => [
                (openBlock(true), createElementBlock(
                  Fragment,
                  null,
                  renderList($props.items, (item) => {
                    return openBlock(), createElementBlock("li", {
                      key: item[$props.itemKey],
                      class: normalizeClass(["tile", $options.tileClass(item)]),
                      "data-key": item[$props.itemKey],
                      draggable: $options.isDraggable(item) ? "true" : null,
                      onContextmenu: ($event) => $options.onContextMenu(item, $event),
                      onDragstart: ($event) => $options.onDragStart(item, $event),
                      onDragend: ($event) => $options.onDragEnd(item, $event),
                      onDragover: ($event) => $options.onDragOver(item, $event),
                      onDragleave: ($event) => $options.onDragLeave(item, $event),
                      onDrop: ($event) => $options.onDrop(item, $event)
                    }, [
                      createElementVNode("div", _hoisted_5$1, [
                        renderSlot(_ctx.$slots, "thumb", { item })
                      ]),
                      createElementVNode("div", _hoisted_6$1, [
                        renderSlot(_ctx.$slots, "name", { item })
                      ]),
                      createElementVNode("span", _hoisted_7, [
                        renderSlot(_ctx.$slots, "meta", { item })
                      ]),
                      item.uploading ? (openBlock(), createBlock(_component_ProgressFrame, {
                        key: 0,
                        class: "tile-progress",
                        value: item.progress || 0,
                        label: $options.uploadingLabel
                      }, null, 8, ["value", "label"])) : createCommentVNode("v-if", true),
                      $props.selectable && !item.uploading ? (openBlock(), createElementBlock("input", {
                        key: 1,
                        type: "checkbox",
                        class: "form-check-input tile-check",
                        checked: $options.isSelected(item),
                        "aria-label": $options.selectLabel(item),
                        onClick: ($event) => $options.onCheck(item, $event)
                      }, null, 8, _hoisted_8)) : createCommentVNode("v-if", true),
                      _ctx.$slots.actions && !item.uploading ? (openBlock(), createElementBlock("div", _hoisted_9, [
                        renderSlot(_ctx.$slots, "actions", { item })
                      ])) : createCommentVNode("v-if", true)
                    ], 42, _hoisted_4$2);
                  }),
                  128
                  /* KEYED_FRAGMENT */
                ))
              ]),
              _: 3
              /* FORWARDED */
            })) : (openBlock(), createElementBlock("div", _hoisted_10, [
              renderSlot(_ctx.$slots, "empty", {}, () => [
                createTextVNode(
                  toDisplayString($options.emptyLabel),
                  1
                  /* TEXT */
                )
              ])
            ]))
          ]))
        ]),
        _: 3
        /* FORWARDED */
      }, 8, ["name"])
    ]),
    $props.hasMore ? (openBlock(), createElementBlock("div", _hoisted_11, [
      createElementVNode("button", {
        ref: "sentinel",
        type: "button",
        class: "btn btn-more",
        disabled: $props.loadingMore,
        onClick: _cache[0] || (_cache[0] = ($event) => _ctx.$emit("load-more"))
      }, toDisplayString($props.loadingMore ? $options.loadingLabel : $options.moreLabel), 9, _hoisted_12)
    ])) : createCommentVNode("v-if", true)
  ], 10, _hoisted_1$3);
}
const __hhComponent$4 = /* @__PURE__ */ _export_sfc(_sfc_main$4, [["render", _sfc_render$4]]);
__hhComponent$4.__hhMeta = { "i18n": ["base"], "uses": ["progress-frame"] };
const serverMessage = (response) => {
  const errors = response && response.errors && typeof response.errors === "object" ? response.errors : {};
  const messages = Object.values(errors).flat().filter((message) => typeof message === "string" && message);
  if (messages.length) {
    return messages.join(" ");
  }
  return response && typeof response.message === "string" ? response.message : "";
};
function createUploadQueue({ concurrency = 3, upload = uploadFile } = {}) {
  const waiting = [];
  const running = /* @__PURE__ */ new Map();
  let nextKey = 1;
  const failMessage = (response) => {
    const status2 = response && response.status || 0;
    if (status2 === 429) {
      return i18n.t("FileModule.base", "Too many uploads. Please try again in a moment.");
    }
    if (status2 !== 422) {
      log.error(response);
    }
    const message = serverMessage(response);
    if (message) {
      return message;
    }
    if (status2 === 413) {
      return tooLargeMessage(0);
    }
    if (status2 === 0) {
      return i18n.t("FileModule.base", "The connection was interrupted.");
    }
    if (status2 >= 500) {
      return i18n.t("FileModule.base", "The server could not process the file.");
    }
    return i18n.t("FileModule.base", "The upload failed.");
  };
  const settle = (item, handler, ...args) => {
    running.delete(item.key);
    if (!item.aborted && item.handlers[handler]) {
      item.handlers[handler](...args);
    }
    next();
  };
  const start2 = (item) => {
    running.set(item.key, item);
    const promise = upload(item.file, (percent) => {
      if (!item.aborted && item.handlers.onProgress && percent !== item.percent) {
        item.percent = percent;
        item.handlers.onProgress(percent);
      }
    });
    item.promise = promise;
    promise.then((response) => {
      const file = response && response.results && response.results[0];
      if (file) {
        settle(item, "onDone", file);
        return;
      }
      const messages = (response && response.errors || []).flatMap((error) => error.messages || []);
      settle(item, "onFail", messages.length ? messages.join(" ") : i18n.t("FileModule.base", "The upload failed."));
    }, (response) => {
      if (item.aborted) {
        settle(item, "onFail");
        return;
      }
      settle(item, "onFail", failMessage(response));
    });
  };
  function next() {
    while (running.size < concurrency && waiting.length) {
      start2(waiting.shift());
    }
  }
  return {
    /** Queues a file; returns the key for `abort()`. */
    add(file, handlers2 = {}) {
      const item = { key: nextKey++, file, handlers: handlers2, aborted: false, promise: null, percent: null };
      waiting.push(item);
      next();
      return item.key;
    },
    /** Cancels a waiting or running upload; an abort fires no handler. */
    abort(key) {
      const index = waiting.findIndex((item2) => item2.key === key);
      if (index !== -1) {
        waiting.splice(index, 1);
        return;
      }
      const item = running.get(key);
      if (item) {
        item.aborted = true;
        if (item.promise && item.promise.abort) {
          item.promise.abort();
        }
      }
    }
  };
}
const UPLOAD_EVENTS = Object.freeze({
  ITEMS: "upload:items",
  ADD: "upload:add",
  PROGRESS: "upload:progress",
  DONE: "upload:done",
  FAIL: "upload:fail",
  RESET: "upload:reset",
  READY: "upload:ready",
  REMOVE: "upload:remove",
  DESCRIBE: "upload:describe",
  CHECK: "upload:check"
});
const toItem = (item, progress) => ({
  key: item.key,
  file: item.file || {},
  progress: item.progress === void 0 ? progress : item.progress,
  error: item.error || null,
  busy: Boolean(item.busy)
});
const toRow = (item, progress) => shallowReactive(toItem(item, progress));
function connectUploadBridge(host, items = [], options = {}) {
  const rows2 = shallowReactive(items.map((item) => toRow(item, null)));
  const find = (key) => rows2.find((row) => row.key === key);
  const update = (key, changes, applies = () => true) => {
    const row = find(key);
    if (row && applies(row)) {
      Object.assign(row, changes);
    }
  };
  const handlers2 = {
    [UPLOAD_EVENTS.ITEMS]: (detail) => {
      rows2.splice(0, rows2.length, ...(Array.isArray(detail) ? detail : []).map((item) => toRow(item, null)));
    },
    [UPLOAD_EVENTS.ADD]: (detail) => {
      const row = find(detail.key);
      if (row) {
        Object.assign(row, toItem(detail, 0));
      } else {
        rows2.push(toRow(detail, 0));
      }
    },
    // Whole percents, each once. Only while it uploads: a late progress must not start a finished file again
    [UPLOAD_EVENTS.PROGRESS]: (detail) => {
      const percent = Math.floor(Number(detail.percent) || 0);
      update(detail.key, { progress: percent }, (row) => row.progress !== null && !row.error && row.progress !== percent);
    },
    [UPLOAD_EVENTS.DONE]: (detail) => update(detail.key, {
      ...detail.file ? { file: detail.file } : {},
      progress: null,
      error: null
    }),
    [UPLOAD_EVENTS.FAIL]: (detail) => update(detail.key, {
      progress: null,
      error: detail.message || i18n.t("FileModule.base", "The upload failed.")
    }),
    [UPLOAD_EVENTS.RESET]: () => rows2.splice(0),
    // The host reads the answer from its own detail
    [UPLOAD_EVENTS.CHECK]: (detail) => {
      if (options.check && !options.check()) {
        detail.valid = false;
      }
    }
  };
  const listeners2 = Object.entries(handlers2).map(([type, handler]) => {
    const listener = (event) => handler(event.detail || {});
    host.addEventListener(type, listener);
    return [type, listener];
  });
  host.setAttribute("data-upload-ready", "");
  host.dispatchEvent(new CustomEvent(UPLOAD_EVENTS.READY, { bubbles: true }));
  return {
    items: rows2,
    remove(item) {
      host.dispatchEvent(new CustomEvent(UPLOAD_EVENTS.REMOVE, {
        bubbles: true,
        detail: { key: item.key, file: item.file }
      }));
    },
    describe(item) {
      host.dispatchEvent(new CustomEvent(UPLOAD_EVENTS.DESCRIBE, {
        bubbles: true,
        detail: { key: item.key, file: item.file }
      }));
    },
    disconnect() {
      listeners2.forEach(([type, listener]) => host.removeEventListener(type, listener));
      host.removeAttribute("data-upload-ready");
    }
  };
}
const _sfc_main$3 = {
  name: "UploadRow",
  props: {
    item: { type: Object, required: true },
    action: { type: String, required: true },
    popoverPlacement: { type: String, default: "right" },
    describable: { type: Boolean, default: false },
    altErrorId: { type: String, default: null }
  },
  emits: ["remove", "describe"]
};
function _sfc_render$3(_ctx, _cache, $props, $setup, $data, $options) {
  const _component_FileRow = resolveComponent("FileRow");
  const _directive_additions = resolveDirective("additions");
  return withDirectives((openBlock(), createBlock(_component_FileRow, {
    file: $props.item.file,
    action: $props.action,
    progress: $props.item.progress ?? null,
    error: $props.item.error || null,
    busy: Boolean($props.item.busy),
    "popover-placement": $props.popoverPlacement,
    describable: $props.describable,
    "alt-error-id": $props.altErrorId,
    onRemove: _cache[0] || (_cache[0] = ($event) => _ctx.$emit("remove")),
    onDescribe: _cache[1] || (_cache[1] = ($event) => _ctx.$emit("describe"))
  }, null, 8, ["file", "action", "progress", "error", "busy", "popover-placement", "describable", "alt-error-id"])), [
    [_directive_additions, $props.item.file]
  ]);
}
const __hhComponent$3 = /* @__PURE__ */ _export_sfc(_sfc_main$3, [["render", _sfc_render$3]]);
__hhComponent$3.__hhMeta = { "i18n": [], "uses": ["file-row"] };
const ANNOUNCE_BATCH_MS = 150;
const stateOf = (item) => {
  if (item.error) {
    return "failed";
  }
  return item.progress === null || item.progress === void 0 ? "done" : "uploading";
};
const isDescribable = (item) => stateOf(item) === "done" && Boolean(item.file && item.file.id) && String(item.file.mimeType || "").startsWith("image/");
let listCount = 0;
const setRowHeight = (el) => {
  if (el.offsetHeight) {
    el.style.setProperty("--hh-file-row-height", `${el.offsetHeight}px`);
  }
};
const _sfc_main$2 = {
  name: "UploadList",
  components: { UploadRow: __hhComponent$3, ImageAltTextModal: __hhComponent$i },
  props: {
    items: { type: Array, default: () => [] },
    action: { type: String, default: "remove", validator: (value) => ["remove", "download"].includes(value) },
    popoverPlacement: { type: String, default: "right" },
    // off, optional or required; the core JS config's `file.upload.altText` without it
    altText: { type: String, default: null }
  },
  emits: ["remove", "described"],
  data() {
    return {
      // The bridge's rows, in place of `items` (island on a `data-upload-bridge` tag)
      bridgeItems: null,
      // Rows still collapsing
      leaving: 0,
      // The row whose image is being described
      describing: null,
      // The keys of the images the last check found without a description
      altMissingKeys: [],
      listNumber: ++listCount
    };
  },
  computed: {
    rows() {
      return this.bridgeItems || this.items;
    },
    altTextMode() {
      return this.altText || (getConfig("file").upload || {}).altText || "off";
    },
    describable() {
      return this.action === "remove" && this.altTextMode !== "off";
    },
    // Of the images the last check found, those still without a description
    altMissing() {
      return this.rows.filter((item) => this.altMissingKeys.includes(item.key) && isDescribable(item) && !item.file.altText);
    },
    altErrorId() {
      return `upload-list-${this.listNumber}-alt-error`;
    },
    altErrorMessage() {
      return i18n.t("FileModule.base", "Please add an image description: {fileNames}", {
        fileNames: this.altMissing.map((item) => item.file.fileName).join(", ")
      });
    },
    // The keys and states of the rows, not their progress: what the watcher below follows
    rowStates() {
      return this.rows.map((item) => `${item.key}:${stateOf(item)}`).join("\n");
    }
  },
  watch: {
    // Before the rows are rendered: the row that goes still holds the focus
    rowStates() {
      this.handOverFocus(this.rows);
      this.announceChanges(this.rows);
      this.keys = this.rows.map((item) => item.key);
    }
  },
  created() {
    this.keys = this.items.map((item) => item.key);
    this.states = new Map(this.items.map((item) => [item.key, stateOf(item)]));
    this.announcements = [];
    this.announceTimer = null;
    this.bridge = null;
  },
  mounted() {
    const host = this.$el.parentElement;
    if (!this.$parent && host && host.hasAttribute("data-upload-bridge")) {
      this.bridge = connectUploadBridge(host, this.items, { check: () => this.checkAltTexts() });
      this.bridgeItems = this.bridge.items;
    }
  },
  beforeUnmount() {
    if (this.bridge) {
      this.bridge.disconnect();
    }
    this.flushAnnouncements();
  },
  methods: {
    // The element of a rendered row
    rowElement(key) {
      const row = (this.$refs.row || []).find((component) => component.item.key === key);
      return row ? row.$el : null;
    },
    remove(item) {
      if (this.bridge) {
        this.bridge.remove(item);
      }
      this.$emit("remove", item);
    },
    /**
     * Whether the form may be sent: with the descriptions required, every uploaded image needs one. Else the
     * list says which images lack one, and focuses the "ALT" of the first.
     *
     * @returns {boolean}
     */
    checkAltTexts() {
      if (!this.describable || this.altTextMode !== "required") {
        return true;
      }
      const missing = this.rows.filter((item) => isDescribable(item) && !item.file.altText);
      this.altMissingKeys = missing.map((item) => item.key);
      if (!missing.length) {
        return true;
      }
      this.$nextTick(() => {
        const button = this.rowElement(missing[0].key)?.querySelector(".file-row-alt");
        if (button) {
          button.focus();
        }
      });
      return false;
    },
    saveAltText(altText) {
      const item = this.describing;
      this.describing = null;
      client.patch(apiUrl(`file/${item.file.id}`), { data: { altText } }).then((response) => {
        const saved = response && response.altText !== void 0 ? response.altText : altText || null;
        if (this.bridge) {
          item.file = { ...item.file, altText: saved };
          this.bridge.describe(item);
        }
        this.$emit("described", item, saved);
      }).catch((response) => {
        const message = response && response.status === 422 && response.errors && response.errors.altText ? response.errors.altText[0] : null;
        if (message) {
          status("error", message);
        } else {
          log.error(response, true);
        }
      });
    },
    handOverFocus(rows2) {
      const active = document.activeElement;
      const remaining = new Set(rows2.map((item) => item.key));
      const index = this.keys.findIndex((key) => !remaining.has(key) && this.rowElement(key)?.contains(active));
      if (index === -1) {
        return;
      }
      const removed = this.rowElement(this.keys[index]);
      const neighbour = this.keys.slice(index + 1).find((key) => remaining.has(key)) ?? this.keys.slice(0, index).reverse().find((key) => remaining.has(key));
      if (neighbour === void 0) {
        return;
      }
      this.$nextTick(() => {
        const current2 = document.activeElement;
        if (current2 && current2 !== document.body && current2.isConnected && !removed.contains(current2)) {
          return;
        }
        const row = this.rowElement(neighbour);
        const target2 = row && (row.querySelector(".file-row-action") || row);
        if (!target2) {
          return;
        }
        if (target2 === row) {
          row.setAttribute("tabindex", "-1");
        }
        target2.focus({ preventScroll: true });
      });
    },
    announceChanges(rows2) {
      const states = /* @__PURE__ */ new Map();
      rows2.forEach((item) => {
        const state2 = stateOf(item);
        const previous = this.states.get(item.key);
        const fileName = item.file && item.file.fileName;
        if (state2 === "done" && previous === "uploading") {
          this.queueAnnouncement(i18n.t("FileModule.base", "Uploaded {fileName}", { fileName }));
        } else if (state2 === "failed" && previous !== "failed") {
          this.queueAnnouncement(i18n.t("FileModule.base", "Could not upload {fileName}: {error}", {
            fileName,
            error: item.error
          }));
        }
        states.set(item.key, state2);
      });
      this.states = states;
    },
    queueAnnouncement(message) {
      this.announcements.push(message);
      if (!this.announceTimer) {
        this.announceTimer = setTimeout(() => this.flushAnnouncements(), ANNOUNCE_BATCH_MS);
      }
    },
    flushAnnouncements() {
      clearTimeout(this.announceTimer);
      this.announceTimer = null;
      if (this.announcements.length) {
        announce(this.announcements.join(" "));
        this.announcements = [];
      }
    },
    // Measured without the start state and without a transition, which would otherwise start right here
    onEnter(el) {
      el.style.transition = "none";
      el.classList.remove("file-row-enter-from");
      setRowHeight(el);
      el.classList.add("file-row-enter-from");
      void el.offsetHeight;
      el.style.transition = "";
    },
    onBeforeLeave(el) {
      setRowHeight(el);
      this.leaving++;
    },
    onLeft() {
      this.leaving--;
    }
  }
};
const _hoisted_1$2 = ["hidden"];
const _hoisted_2$2 = ["id"];
function _sfc_render$2(_ctx, _cache, $props, $setup, $data, $options) {
  const _component_UploadRow = resolveComponent("UploadRow");
  const _component_ImageAltTextModal = resolveComponent("ImageAltTextModal");
  return openBlock(), createElementBlock("div", {
    class: "list-group file-list",
    hidden: !$options.rows.length && !$data.leaving
  }, [
    createVNode(TransitionGroup, {
      name: "file-row",
      tag: "div",
      class: "file-list-rows",
      role: "list",
      onEnter: $options.onEnter,
      onBeforeLeave: $options.onBeforeLeave,
      onAfterLeave: $options.onLeft,
      onLeaveCancelled: $options.onLeft
    }, {
      default: withCtx(() => [
        (openBlock(true), createElementBlock(
          Fragment,
          null,
          renderList($options.rows, (item) => {
            return openBlock(), createBlock(_component_UploadRow, {
              ref_for: true,
              ref: "row",
              key: item.key,
              item,
              action: $props.action,
              "popover-placement": $props.popoverPlacement,
              describable: $options.describable,
              "alt-error-id": $options.altMissing.includes(item) ? $options.altErrorId : null,
              onRemove: ($event) => $options.remove(item),
              onDescribe: ($event) => $data.describing = item
            }, null, 8, ["item", "action", "popover-placement", "describable", "alt-error-id", "onRemove", "onDescribe"]);
          }),
          128
          /* KEYED_FRAGMENT */
        ))
      ]),
      _: 1
      /* STABLE */
    }, 8, ["onEnter", "onBeforeLeave", "onAfterLeave", "onLeaveCancelled"]),
    $options.altMissing.length ? (openBlock(), createElementBlock("div", {
      key: 0,
      id: $options.altErrorId,
      class: "invalid-feedback d-block file-list-alt-error"
    }, toDisplayString($options.altErrorMessage), 9, _hoisted_2$2)) : createCommentVNode("v-if", true),
    $data.describing ? (openBlock(), createBlock(_component_ImageAltTextModal, {
      key: $data.describing.key,
      src: $data.describing.file.previewUrl || null,
      value: $data.describing.file.altText || "",
      required: $options.altTextMode === "required",
      editing: "",
      onSave: $options.saveAltText,
      onCancel: _cache[0] || (_cache[0] = ($event) => $data.describing = null)
    }, null, 8, ["src", "value", "required", "onSave"])) : createCommentVNode("v-if", true)
  ], 8, _hoisted_1$2);
}
const __hhComponent$2 = /* @__PURE__ */ _export_sfc(_sfc_main$2, [["render", _sfc_render$2]]);
__hhComponent$2.__hhMeta = { "i18n": ["ContentModule.richtexteditor", "FileModule.base", "base"], "uses": ["file-row", "hum-hub-form", "image-alt-text-modal", "text-field", "ui-modal", "upload-row"] };
const UPLOAD_BY_TYPE_ACTION = "file.uploadByType";
const isUploading = (entry) => entry.progress !== null && !entry.error;
const isUploaded = (entry) => entry.progress === null && !entry.error;
const fileEntry = (file) => ({ key: file.guid, file, progress: null, error: null });
let handlerField = null;
let fieldCount = 0;
document.addEventListener("click", (event) => {
  if (event.target instanceof Element && event.target.closest('a[data-action-process="file-handler"]')) {
    handlerField = null;
  }
}, true);
const _sfc_main$1 = {
  components: { FileHandlerItems: __hhComponent$c, UploadList: __hhComponent$2 },
  mixins: [fieldMixin],
  props: {
    modelValue: { type: Array, default: () => [] },
    max: { type: Number, default: 0 },
    accept: { type: String, default: null },
    multiple: { type: Boolean, default: true },
    title: { type: String, default: null },
    handlers: { type: Array, default: () => [] },
    triggerTarget: { type: [Object, String], default: null },
    removeFile: { type: Function, default: null }
  },
  emits: ["update:modelValue", "busy"],
  data() {
    return {
      // The rows: [{key, file, progress, error}], see "File rows" above
      entries: (this.modelValue || []).map(fileEntry),
      // A client-side refusal of the files added (the maximum)
      requestMessages: [],
      // `accept` of the file input for ONE picker opening (an upload-by-type handler),
      // reset as soon as the picker was opened.
      pickerAccept: null,
      fieldNumber: ++fieldCount
    };
  },
  computed: {
    uploading() {
      return this.entries.some(isUploading);
    },
    // Not while the form is busy with this field's own uploads, see "File rows" above
    isDisabled() {
      return this.disabled || this.formBusy && !this.uploading;
    },
    triggerTitle() {
      return this.title || i18n.t("FileModule.base", "Upload files");
    },
    toggleLabel() {
      return i18n.t("base", "More actions");
    },
    allMessages() {
      return [
        ...this.requestMessages,
        // Errors the surrounding form assigned to this attribute (a 422 of the form's
        // own request, e.g. a guid the server rejected).
        ...this.errorMessages
      ];
    },
    // The messages describe the upload button, also the field's own (the maximum)
    errorId() {
      return this.allMessages.length ? `${this.fieldId}-error-${this.fieldNumber}` : null;
    }
  },
  watch: {
    uploading(uploading) {
      this.$emit("busy", uploading);
    },
    // From the parent: the files it dropped leave the rows, the files it added join them
    modelValue(files) {
      const list = files || [];
      const guids = new Set(list.map((file) => file.guid));
      const known = new Set(this.entries.map((entry) => entry.file.guid));
      const kept = this.entries.filter((entry) => !isUploaded(entry) || guids.has(entry.file.guid));
      const added = list.filter((file) => !known.has(file.guid)).map(fileEntry);
      if (kept.length !== this.entries.length || added.length) {
        this.entries = [...kept, ...added];
      }
    }
  },
  created() {
    this.queue = createUploadQueue();
    this.queueKeys = /* @__PURE__ */ new Map();
    this.lastKey = 0;
  },
  mounted() {
    this.$el.addEventListener("humhub:file:attach", this.onAttachEvent);
    events.on("humhub:file:created", this.onFileCreated);
  },
  beforeUnmount() {
    this.$el.removeEventListener("humhub:file:attach", this.onAttachEvent);
    events.off("humhub:file:created", this.onFileCreated);
    if (handlerField === this) {
      handlerField = null;
    }
    this.cancelUploads();
  },
  methods: {
    /**
     * Whether the form may be sent: with the image descriptions required, every uploaded image has one (see
     * `UploadList.checkAltTexts()`, which otherwise says which and focuses its "ALT").
     *
     * @returns {boolean}
     */
    checkAltTexts() {
      return this.$refs.list ? this.$refs.list.checkAltTexts() : true;
    },
    // The row keeps the description its image was given
    onDescribed(item, altText) {
      item.file = { ...item.file, altText };
    },
    openPicker(accept = null) {
      if (this.isDisabled) {
        return;
      }
      this.pickerAccept = accept;
      this.$nextTick(() => {
        if (this.$refs.input) {
          this.$refs.input.click();
        }
      });
    },
    onInputChange(event) {
      const files = Array.from(event.target.files || []);
      event.target.value = "";
      this.pickerAccept = null;
      this.addFiles(files);
    },
    /**
     * Handles a click inside the handler dropdown. Only core's own "upload with this
     * accept type" entries are taken over (see the class docblock); everything else falls
     * through to `humhub.action.js`'s document-level `data-action-click` delegate.
     */
    onHandlerClick(event) {
      const entry = event.target.closest("[data-action-click]");
      if (!entry) {
        return;
      }
      if (entry.getAttribute("data-action-click") !== UPLOAD_BY_TYPE_ACTION) {
        handlerField = this;
        return;
      }
      event.preventDefault();
      event.stopPropagation();
      let accept = null;
      try {
        accept = JSON.parse(entry.getAttribute("data-action-params") || "{}").type || null;
      } catch (error) {
        log.warn("UploadField: could not read data-action-params of a file handler entry", error);
      }
      this.openPicker(accept);
    },
    onDrop(event) {
      this.addFiles(Array.from(event.dataTransfer && event.dataTransfer.files || []));
    },
    onPaste(event) {
      const files = Array.from(event.clipboardData && event.clipboardData.files || []);
      if (files.length) {
        this.addFiles(files);
      }
    },
    /** A file a module's handler created (see the class docblock, "Legacy file handlers"). */
    onFileCreated(event, ...created) {
      if (handlerField !== this) {
        return;
      }
      handlerField = null;
      const files = created.flat().filter(Boolean).map((file) => ({ ...file, fileName: file.fileName || file.name }));
      this.attachFiles(files);
    },
    onAttachEvent(event) {
      this.attachFiles(event.detail && event.detail.files || []);
    },
    /** Adds files that are uploaded already. */
    attachFiles(files) {
      const known = new Set(this.entries.map((entry) => entry.file.guid));
      const added = files.filter((file) => !known.has(file.guid));
      if (added.length) {
        this.entries.push(...added.map(fileEntry));
        this.emitFiles();
      }
    },
    /**
     * Adds browser `File` objects: each gets its row at once and is uploaded in its own
     * request (see "File rows" above). A file over the size limit of uploads (the core JS
     * config's `file.upload.maxFileSize`) is refused in its row without a request.
     *
     * @param {File[]|FileList} files
     */
    addFiles(files) {
      const list = Array.from(files || []);
      this.clearMessages();
      if (!list.length || this.isDisabled) {
        return;
      }
      const limit = maxFileSize();
      const tooLarge = (file) => limit > 0 && file.size > limit && !uploadHandlerFor(file);
      const taken = new Set(this.withinMax(list.filter((file) => !tooLarge(file))));
      list.forEach((file) => {
        if (tooLarge(file)) {
          this.refuse(file, tooLargeMessage(limit));
        } else if (taken.has(file)) {
          this.upload(file);
        }
      });
    },
    /** A file refused before its upload: its row with the reason. */
    refuse(file, error) {
      this.entries.push({ key: ++this.lastKey, file: { fileName: file.name, size: file.size }, progress: null, error });
    },
    upload(file) {
      const key = ++this.lastKey;
      this.entries.push({ key, file: { fileName: file.name, size: file.size }, progress: 0, error: null });
      this.queueKeys.set(key, this.queue.add(file, {
        onProgress: (progress) => this.updateEntry(key, { progress }),
        onDone: (uploaded) => {
          this.queueKeys.delete(key);
          this.updateEntry(key, { file: uploaded, progress: null });
          this.emitFiles();
        },
        onFail: (error) => {
          this.queueKeys.delete(key);
          this.updateEntry(key, { progress: null, error });
        }
      }));
    },
    updateEntry(key, values) {
      const entry = this.entries.find((candidate) => candidate.key === key);
      if (entry) {
        Object.assign(entry, values);
      }
    },
    /** A row's remove button (see "File rows" above). */
    onRemove(item) {
      const entry = this.entries.find((candidate) => candidate.key === item.key);
      if (!entry || entry.busy || isUploaded(entry) && this.isDisabled) {
        return;
      }
      const pending2 = isUploaded(entry) && this.removeFile ? this.removeFile(entry.file) : null;
      if (!pending2) {
        this.dropEntry(entry);
        return;
      }
      entry.busy = true;
      pending2.then(() => this.dropEntry(entry), () => {
        entry.busy = false;
      });
    },
    /** Takes a row out of the field. */
    dropEntry(entry) {
      const list = this.$refs.list && this.$refs.list.$el;
      const hadFocus = Boolean(list && list.contains(document.activeElement));
      if (this.queueKeys.has(entry.key)) {
        this.queue.abort(this.queueKeys.get(entry.key));
        this.queueKeys.delete(entry.key);
      }
      this.entries = this.entries.filter((candidate) => candidate.key !== entry.key);
      if (isUploaded(entry)) {
        this.clearMessages();
        this.emitFiles();
      }
      if (hadFocus && !this.entries.length) {
        this.$nextTick(() => {
          const current2 = document.activeElement;
          if (!current2 || current2 === document.body || !current2.isConnected || list.contains(current2)) {
            this.focus();
          }
        });
      }
    },
    /** Drops every file and cancels the uploads (e.g. after the surrounding form was submitted). */
    clear() {
      this.cancelUploads();
      this.entries = [];
      this.clearMessages();
      this.emitFiles();
    },
    cancelUploads() {
      this.queueKeys.forEach((queueKey) => this.queue.abort(queueKey));
      this.queueKeys.clear();
    },
    /** Emits the uploaded files, in the order of their rows. */
    emitFiles() {
      this.clearOwnError();
      this.$emit("update:modelValue", this.entries.filter(isUploaded).map((entry) => entry.file));
    },
    /**
     * The files that fit into this field's maximum, counting the uploaded files and those
     * still uploading; the files over it are left out with one message, as in the legacy
     * upload widget. The message reuses the key that widget passes to the browser, so
     * translations exist.
     */
    withinMax(files) {
      if (this.max <= 0) {
        return files;
      }
      const room = Math.max(0, this.max - this.entries.filter((entry) => !entry.error).length);
      if (files.length > room) {
        const message = i18n.t(
          "FileModule.base",
          "This upload field only allows a maximum of {n,plural,=1{# file} other{# files}}.",
          { n: this.max }
        );
        this.requestMessages = [message];
        this.$refs.list.queueAnnouncement(message);
      }
      return files.slice(0, room);
    },
    clearMessages() {
      this.requestMessages = [];
    },
    /** `HumHubForm.focusFirstError()` entry point. */
    focus() {
      if (this.$refs.trigger) {
        this.$refs.trigger.focus();
      }
    }
  }
};
const _hoisted_1$1 = { class: "btn-group btn-group-sm" };
const _hoisted_2$1 = ["aria-disabled", "aria-describedby", "title", "data-bs-title"];
const _hoisted_3$1 = ["multiple", "accept", "aria-label", "disabled"];
const _hoisted_4$1 = {
  type: "button",
  class: "btn btn-light btn-icon-only dropdown-toggle",
  "data-bs-toggle": "dropdown",
  "aria-haspopup": "true",
  "aria-expanded": "false"
};
const _hoisted_5 = { class: "visually-hidden" };
const _hoisted_6 = ["id"];
function _sfc_render$1(_ctx, _cache, $props, $setup, $data, $options) {
  const _component_FileHandlerItems = resolveComponent("FileHandlerItems");
  const _component_UploadList = resolveComponent("UploadList");
  const _directive_additions = resolveDirective("additions");
  return withDirectives((openBlock(), createElementBlock(
    "div",
    {
      class: "vue-upload-field",
      onDrop: _cache[6] || (_cache[6] = withModifiers((...args) => $options.onDrop && $options.onDrop(...args), ["prevent"])),
      onDragover: _cache[7] || (_cache[7] = withModifiers(() => {
      }, ["prevent"])),
      onPaste: _cache[8] || (_cache[8] = (...args) => $options.onPaste && $options.onPaste(...args))
    },
    [
      (openBlock(), createBlock(Teleport, {
        to: $props.triggerTarget,
        disabled: !$props.triggerTarget
      }, [
        createElementVNode("div", _hoisted_1$1, [
          createElementVNode("span", {
            ref: "trigger",
            class: "btn btn-light fileinput-button tt",
            role: "button",
            tabindex: "0",
            "aria-disabled": $options.isDisabled ? "true" : "false",
            "aria-describedby": $options.errorId,
            "data-bs-toggle": "tooltip",
            "data-placement": "bottom",
            title: $options.triggerTitle,
            "data-bs-title": $options.triggerTitle,
            onClick: _cache[2] || (_cache[2] = ($event) => $options.openPicker()),
            onKeydown: [
              _cache[3] || (_cache[3] = withKeys(withModifiers(($event) => $options.openPicker(), ["prevent"]), ["enter"])),
              _cache[4] || (_cache[4] = withKeys(withModifiers(($event) => $options.openPicker(), ["prevent"]), ["space"]))
            ]
          }, [
            _cache[9] || (_cache[9] = createElementVNode(
              "i",
              {
                class: "ti ti-cloud-upload",
                "aria-hidden": "true"
              },
              null,
              -1
              /* CACHED */
            )),
            createElementVNode("input", {
              ref: "input",
              type: "file",
              class: "d-none",
              multiple: $props.multiple,
              accept: $data.pickerAccept || $props.accept || null,
              "aria-label": $options.triggerTitle,
              disabled: $options.isDisabled,
              onChange: _cache[0] || (_cache[0] = (...args) => $options.onInputChange && $options.onInputChange(...args)),
              onClick: _cache[1] || (_cache[1] = withModifiers(() => {
              }, ["stop"]))
            }, null, 40, _hoisted_3$1)
          ], 40, _hoisted_2$1),
          $props.handlers.length ? (openBlock(), createElementBlock(
            Fragment,
            { key: 0 },
            [
              createElementVNode("button", _hoisted_4$1, [
                createElementVNode(
                  "span",
                  _hoisted_5,
                  toDisplayString($options.toggleLabel),
                  1
                  /* TEXT */
                )
              ]),
              createElementVNode("ul", {
                class: "dropdown-menu dropdown-menu-end",
                onClick: _cache[5] || (_cache[5] = (...args) => $options.onHandlerClick && $options.onHandlerClick(...args))
              }, [
                createVNode(_component_FileHandlerItems, { handlers: $props.handlers }, null, 8, ["handlers"])
              ])
            ],
            64
            /* STABLE_FRAGMENT */
          )) : createCommentVNode("v-if", true)
        ])
      ], 8, ["to", "disabled"])),
      createVNode(_component_UploadList, {
        ref: "list",
        items: $data.entries,
        action: "remove",
        onRemove: $options.onRemove,
        onDescribed: $options.onDescribed
      }, null, 8, ["items", "onRemove", "onDescribed"]),
      $options.allMessages.length ? (openBlock(), createElementBlock("div", {
        key: 0,
        id: $options.errorId,
        class: "invalid-feedback d-block"
      }, [
        (openBlock(true), createElementBlock(
          Fragment,
          null,
          renderList($options.allMessages, (message, index) => {
            return openBlock(), createElementBlock(
              "div",
              { key: index },
              toDisplayString(message),
              1
              /* TEXT */
            );
          }),
          128
          /* KEYED_FRAGMENT */
        ))
      ], 8, _hoisted_6)) : createCommentVNode("v-if", true)
    ],
    32
    /* NEED_HYDRATION */
  )), [
    [_directive_additions]
  ]);
}
const __hhComponent$1 = /* @__PURE__ */ _export_sfc(_sfc_main$1, [["render", _sfc_render$1]]);
__hhComponent$1.__hhMeta = { "i18n": ["ContentModule.richtexteditor", "FileModule.base", "base"], "uses": ["file-handler-items", "file-row", "hum-hub-form", "image-alt-text-modal", "text-field", "ui-modal", "upload-list", "upload-row"] };
let uid = 0;
const _sfc_main = {
  name: "ViewSwitch",
  props: {
    modelValue: { type: String, required: true },
    options: { type: Array, required: true },
    label: { type: String, default: null }
  },
  emits: ["update:modelValue"],
  data() {
    return {
      uid: `view-switch-${++uid}`
    };
  },
  methods: {
    choose(value) {
      if (value !== this.modelValue) {
        this.$emit("update:modelValue", value);
      }
    }
  }
};
const _hoisted_1 = ["aria-label"];
const _hoisted_2 = ["id", "name", "value", "checked", "onChange"];
const _hoisted_3 = ["for", "title"];
const _hoisted_4 = { class: "visually-hidden" };
function _sfc_render(_ctx, _cache, $props, $setup, $data, $options) {
  return openBlock(), createElementBlock("div", {
    class: "btn-group view-switch",
    role: "group",
    "aria-label": $props.label
  }, [
    (openBlock(true), createElementBlock(
      Fragment,
      null,
      renderList($props.options, (option) => {
        return openBlock(), createElementBlock(
          Fragment,
          {
            key: option.value
          },
          [
            createElementVNode("input", {
              id: `${$data.uid}-${option.value}`,
              type: "radio",
              class: "btn-check",
              name: $data.uid,
              value: option.value,
              checked: option.value === $props.modelValue,
              autocomplete: "off",
              onChange: ($event) => $options.choose(option.value)
            }, null, 40, _hoisted_2),
            createElementVNode("label", {
              class: "btn btn-ghost btn-icon-only",
              for: `${$data.uid}-${option.value}`,
              title: option.label
            }, [
              createElementVNode(
                "i",
                {
                  class: normalizeClass("ti ti-" + option.icon),
                  "aria-hidden": "true"
                },
                null,
                2
                /* CLASS */
              ),
              createElementVNode(
                "span",
                _hoisted_4,
                toDisplayString(option.label),
                1
                /* TEXT */
              )
            ], 8, _hoisted_3)
          ],
          64
          /* STABLE_FRAGMENT */
        );
      }),
      128
      /* KEYED_FRAGMENT */
    ))
  ], 8, _hoisted_1);
}
const __hhComponent = /* @__PURE__ */ _export_sfc(_sfc_main, [["render", _sfc_render]]);
__hhComponent.__hhMeta = { "i18n": [], "uses": [] };
register$1("CheckboxField", __hhComponent$H, { "module": "core" });
register$1("ColorField", __hhComponent$F, { "module": "core" });
register$1("ColorInput", __hhComponent$G, { "module": "core" });
register$1("ContentCard", __hhComponent$C, { "module": "core" });
register$1("DataTable", __hhComponent$u, { "module": "core" });
register$1("DropZone", __hhComponent$t, { "module": "core" });
register$1("DropdownMenu", __hhComponent$E, { "module": "core" });
register$1("EntityBrowser", __hhComponent$p, { "module": "core" });
register$1("EntityCard", __hhComponent$o, { "module": "core" });
register$1("EntityCardSkeleton", __hhComponent$s, { "module": "core" });
register$1("EntityGrid", __hhComponent$r, { "module": "core" });
register$1("ExtensionSlot", __hhComponent$n, { "module": "core" });
register$1("FileRow", __hhComponent$l, { "module": "core" });
register$1("FilterBar", __hhComponent$x, { "module": "core" });
register$1("FilterPicker", __hhComponent$A, { "module": "core" });
register$1("FilterSelect", __hhComponent$z, { "module": "core" });
register$1("HumHubForm", __hhComponent$k, { "module": "core" });
register$1("ImageAltTextModal", __hhComponent$i, { "module": "core" });
register$1("PageHeader", __hhComponent$q, { "module": "core" });
register$1("PathBar", __hhComponent$h, { "module": "core" });
register$1("PickerField", __hhComponent$e, { "module": "core" });
register$1("PickerFilterControl", __hhComponent$d, { "module": "core" });
register$1("PickerInput", __hhComponent$f, { "module": "core" });
register$1("ProgressFrame", __hhComponent$m, { "module": "core" });
register$1("RichTextField", __hhComponent$b, { "module": "core" });
register$1("RichTextOutput", __hhComponent$a, { "module": "core" });
register$1("SelectField", __hhComponent$9, { "module": "core" });
register$1("SelectionMenu", __hhComponent$8, { "module": "core" });
register$1("StatusBar", __hhComponent$7, { "module": "core" });
register$1("SubmitButton", __hhComponent$6, { "module": "core" });
register$1("TextField", __hhComponent$j, { "module": "core" });
register$1("TextareaField", __hhComponent$5, { "module": "core" });
register$1("TileGrid", __hhComponent$4, { "module": "core" });
register$1("UiModal", __hhComponent$v, { "module": "core" });
register$1("UploadField", __hhComponent$1, { "module": "core" });
register$1("UploadList", __hhComponent$2, { "module": "core" });
register$1("ViewSwitch", __hhComponent, { "module": "core" });
export {
  announce,
  apiUrl,
  client,
  colorContrast,
  createStateStore,
  events,
  getConfig,
  i18n,
  isRegistered,
  log,
  modal,
  mountElement,
  oembed,
  override,
  pageTitle,
  register$1 as register,
  registerFilterType,
  registerMenuEntry,
  registerPickerImage,
  registerPickerSource,
  registerSlotComponent,
  registerUploadHandler,
  removeMenuEntry,
  removeSlotComponent,
  status,
  url
};
//# sourceMappingURL=humhub.core.vue.js.map
