/*!
 * AUTO-GENERATED FILE — do not edit.
 * Compiled from protected/humhub/vue/ via `grunt build-vue --module=core`.
 * See docs/develop/ui-js-vuejs-build.md
 */
import { reactive, defineAsyncComponent, createApp } from "vue";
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
const LAZY = Symbol("humhub.vue.lazy");
const lazy = (load2, meta) => ({ [LAZY]: { load: load2, meta: meta || null, promise: null, resolved: null, async: null } });
const lazyOf = (component) => component && typeof component === "object" ? component[LAZY] : void 0;
const load$1 = (entry) => {
  entry.promise ??= entry.load().then((module) => {
    entry.resolved = module && module.default || module;
    return entry.resolved;
  }, (error) => {
    entry.promise = null;
    throw error;
  });
  return entry.promise;
};
const entries = /* @__PURE__ */ new Map();
const tags = /* @__PURE__ */ new Map();
const generation = reactive({ count: 0 });
const listeners = /* @__PURE__ */ new Set();
const current = (name) => {
  const entry = entries.get(name);
  return entry ? entry.theme.at(-1) || entry.module.at(-1) || entry.base : void 0;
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
const register = (name, component) => {
  const entry = entryFor(name);
  if (!entry) {
    return;
  }
  if (!component) {
    log.error('No component given for Vue component "' + name + '"');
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
  if (!layer.includes(component)) {
    layer.push(component);
    changed(name);
  }
};
const isRegistered = (name) => {
  void generation.count;
  return !!current(name);
};
const trackComponents = () => {
  void generation.count;
};
const onRegistered = (listener) => {
  listeners.add(listener);
};
const registeredNames = () => Array.from(entries.keys()).filter((name) => !!current(name));
const nameOfTag = (tag) => tags.get(tag);
const appComponent = (name) => {
  const component = current(name);
  const entry = lazyOf(component);
  if (!entry) {
    return component;
  }
  entry.async ??= defineAsyncComponent(() => load$1(entry));
  return entry.resolved || entry.async;
};
const definitionOf = (name) => {
  const component = current(name);
  const entry = lazyOf(component);
  return entry ? load$1(entry) : Promise.resolve(component);
};
const loadedDefinitionOf = (name) => {
  const component = current(name);
  const entry = lazyOf(component);
  return entry ? entry.resolved || void 0 : component;
};
const metaOf = (name) => {
  const component = current(name);
  const entry = lazyOf(component);
  return (entry ? entry.meta : component && component.__hhMeta) || null;
};
const config = () => window.humhub.config.module("vue");
const loading = /* @__PURE__ */ new Map();
const autoloadNames = () => Object.keys(config().components || {});
const moduleOf = (name) => (config().components || {})[name];
const nameOfUse = (tag) => nameOfTag(tag) || autoloadNames().find((name) => toTagName(name) === tag);
const load = (moduleId) => {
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
  await Promise.all(next.filter((name) => !isRegistered(name) && moduleOf(name)).map((name) => load(moduleOf(name))));
  const used = next.flatMap((name) => ((metaOf(name) || {}).uses || []).map(nameOfUse).filter(Boolean));
  if (used.length) {
    await ensureComponents(used, seen);
  }
};
const legacy = (id) => window.humhub.require(id);
const jQuery = () => window.jQuery;
const categoriesOf = (name, seen = /* @__PURE__ */ new Set()) => {
  if (!name || seen.has(name)) {
    return [];
  }
  seen.add(name);
  const meta = metaOf(name) || {};
  const definition = loadedDefinitionOf(name);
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
const failed = /* @__PURE__ */ new Set();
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
        failed.add(category);
      });
      arrivals.count++;
    });
  }
  return missing.every((category) => failed.has(category));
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
  mounted: (el) => legacy("ui.additions").applyTo(jQuery()(el)),
  updated: (el, binding) => {
    if (binding.value === void 0 || binding.value !== binding.oldValue) {
      legacy("ui.additions").applyTo(jQuery()(el));
    }
  }
};
const createIsland = (name, component, element) => {
  const app = createApp(component, parseProps(element, component));
  registeredNames().forEach((registered) => app.component(registered, appComponent(registered)));
  app.directive("additions", additions);
  app.config.errorHandler = (error, instance, info) => {
    log.error('Vue component error in "' + name + '" (' + info + ")", error);
  };
  app.mount(element);
  return app;
};
const closureOf = (name, seen = /* @__PURE__ */ new Set()) => {
  if (name && !seen.has(name)) {
    seen.add(name);
    ((metaOf(name) || {}).uses || []).forEach((tag) => closureOf(nameOfTag(tag), seen));
  }
  return seen;
};
const prepare = async (name) => {
  const own = isRegistered(name) ? definitionOf(name) : null;
  await ensureComponents([name]);
  const used = Array.from(closureOf(name)).filter((used2) => used2 !== name).map((used2) => definitionOf(used2).catch((error) => {
    log.error('Vue component "' + used2 + '" could not be loaded', error);
  }));
  const [component] = await Promise.all([own || definitionOf(name), ...used]);
  await preloadCategories(categoriesOf(name));
  return component;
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
      app.component(name, appComponent(name));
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
const CORE_TYPES = ["text", "select", "picker", "tags", "checkbox"];
const registerFilterType = (type, componentName) => {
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
  const query = params ? jQuery().param(params) : "";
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
  lazy,
  log,
  modal,
  mountElement,
  oembed,
  override,
  pageTitle,
  register,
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
export {
  registerMenuEntry as A,
  registerPickerImage as B,
  registerPickerSource as C,
  registerSlotComponent as D,
  registerUploadHandler as E,
  removeMenuEntry as F,
  removeSlotComponent as G,
  url as H,
  log as a,
  client as b,
  colorContrast as c,
  getSlotComponents as d,
  events as e,
  isRegistered as f,
  getMenuEntries as g,
  announce as h,
  i18n as i,
  apiUrl as j,
  getFilterType as k,
  lazy as l,
  modal as m,
  getPickerImage as n,
  getPickerSource as o,
  oembed as p,
  setStatusHandler as q,
  register as r,
  status as s,
  getConfig as t,
  getUploadHandlers as u,
  createStateStore as v,
  mountElement as w,
  override as x,
  pageTitle as y,
  registerFilterType as z
};
//# sourceMappingURL=runtime-CIX9x5Lm.js.map
