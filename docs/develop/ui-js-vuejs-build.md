# Vue.js Build Tooling

> Part of the [Vue.js integration](ui-js-vuejs.md) documentation. This chapter covers the build command that turns a module's `.vue` sources into committed ES modules, the guarantees that artifact must uphold, the dev-mode runtime, and the vitest infrastructure the test suite runs on. For motivation, goals, constraints and the overall architecture, see the [overview](ui-js-vuejs.md).

## Build tooling

Core ships a zero-config build command (`vue.build.mjs`: Vite library mode with the official Vue SFC plugin; versions are pinned through the repo lockfile so output stays deterministic). Module developers never write build configuration.

- `build` compiles a module's `vue/` sources into ES modules in `resources/js/vue/`: the entry `humhub.<module>.vue.js`, a chunk per component in `chunks/` (named by the hash of its content), sourcemaps and `manifest.json`. `vue` and `@humhub/vue` stay bare imports, resolved by the page's import map (see [Components: loading and bundling](ui-js-vuejs-components.md#loading-and-bundling)). The registrations are generated from the filename convention described in [Components: module file layout](ui-js-vuejs-components.md#module-file-layout) unless `vue/index.js` exists, in which case that file is imported instead (the overrides of `vue/overrides/` stay generated). The output is unminified; `--minify` is available. The build empties `resources/js/vue/` first, so a removed component leaves no stale chunk.
- **What the runtime needs before mounting** is recorded per component (`__hhMeta`, and the third argument of `lazy()` for a lazily registered one): the translation categories of the `i18n.t('Category', …)` calls with a literal category and the tags of the components its templates use by name (`resolveComponent()` in the compiled templates), in the component and in every file of the module it imports (see [Components: translations](ui-js-vuejs-components.md#translations)).
- **`manifest.json`** names the version of the build (a hash of its chunks, the `?v=` of the entry URLs), the module's entry and its components with the file each is in: `humhub\components\VueRuntime` reads it for the JS config the runtime loads a module's bundle by, and for the preload of a component's files. Components an `index.js` registers count when it registers them under a literal name (`register('Name', …)`) or registers the top-level files through `import.meta.glob`.
- Every artifact carries a generated header comment (`/*! AUTO-GENERATED FILE — do not edit. … */`), a "legal comment" that survives `--minify`. Deliberately no timestamp — the artifact must stay byte-reproducible. Target is ES2022, what browsers with import maps support anyway.
- `watch` recompiles on save (~tens of milliseconds) — the one extra step for developers actively working on `.vue` files.
- After every successful build (initial or, in `--watch` mode, each rebuild), the module's `resources/`, `resources/js/` and `resources/js/vue/` directories have their mtime bumped to now — Yii's published-asset hash is derived from the source directory's path *and mtime*, not the bytes of the files inside it, so rewriting only the artifacts would otherwise keep serving the previously-published copy in dev.
- SFCs have no `<style>` blocks: styles live in the theme SCSS (themable, cacheable, no CSP `style-src` relaxation).
- **Artifacts are committed.** Installing or running HumHub — and reviewing a module PR — requires no npm. The `JavaScript Tests` workflow (`.github/workflows/js-test.yml`) runs the vitest suite, rebuilds every artifact (`node vue.build.mjs --module all`) and fails when `resources/js/vue/` is no longer clean — a stale or hand-edited artifact is otherwise invisible in review. It also fails for an artifact that was never `git add`ed at all.
- Vue sources live at the module root (`vue/`), outside the published `resources/` tree — they can never end up in the web-accessible assets directory, no publish exclusions needed.
- `--module all` builds core plus every core module that has Vue sources, in one run — what a change to a shared component or to the runtime needs, and what CI rebuilds. Targets are discovered, not listed. Not combinable with `--watch`.
- `--module core` builds the core: the runtime from `protected/humhub/vue/runtime/` (`humhub-vue.js`, its modules in `chunks/runtime-<hash>.js`) and the core component set from `protected/humhub/vue/` (`humhub.core.vue.js`, see [Components: core component set](ui-js-vuejs-components.md#core-component-set)) into `protected/humhub/resources/js/vue/`. Inside the core build `@humhub/vue` is the runtime itself, so the core components can import its internal modules (the registry getters) without a second copy.

## Development mode

With `YII_DEBUG` enabled:

- the import map points `vue` to Vue's development build (full warnings, **Vue Devtools** work out of the box),
- sourcemaps point into the original `.vue` sources,
- the runtime logs through `humhub.log` (module `vue`): invalid names, name collisions, components that cannot be mounted or loaded.

Hot module replacement is out of scope initially — `watch` + browser reload keeps the toolchain simple.

## Vitest test infrastructure

Component and bridge logic is covered by a `vitest` suite — the framework's tests under `protected/humhub/tests/js/`, those of a core module under its `tests/js/` (e.g. `protected/humhub/modules/notification/tests/js/`) — run via:

```bash
npx vitest run
# or
grunt test-js
```

- **Harness** (`protected/humhub/tests/js/support/setup.mjs`, wired in as vitest's global setup): emulates the browser environment the runtime runs in — the `humhub.module()` registration API, `humhub.require()` and stubs of the legacy modules the runtime uses (`ui.additions`, `ui.modal`, `ui.status`, `i18n`, `client`, `event`, …), plus the `jQuery`/`Vue` globals — and loads the runtime, which registers `humhub.modules.vue`. `harness.test.js` exercises the harness itself as a sanity check that the rest of the suite builds on.
- **Shim** (`protected/humhub/tests/js/support/humhubVueShim.mjs`): the test-side stand-in for the `@humhub/vue` import of the Vue sources. It forwards each call to `humhub.modules.vue`, so a test can spy on or replace a function of the API there. `vitest.config.mjs` aliases `@humhub/vue` to this file, and aliases the `vue` import itself to Vue's runtime-only ESM build — mirroring production, where the template compiler is unavailable (see [Constraints](ui-js-vuejs.md#constraints)) — so a template accidentally sneaking into a test component fails in the test run instead of only in the browser. A test of the internals (the registry getters, the resets of the slot and menu registries) imports them from the runtime's files (`vue/runtime/registry/slots.js`, …).
- **Coverage**: one test file per component or concern. `protected/humhub/tests/js/` holds the framework's: the registry, mounter and loader (`vue.test.js`), the API's export list (`vueExports.test.js`), the bridge (`bridge.test.js`, `uiStatus.test.js`), the URL builder (`url.test.js`), the core components (`coreInterop.test.js`, `dropdownMenu.test.js`, `uiModal.test.js`, `statusBar.test.js`, `humhubForm.test.js`, `uploadField.test.js`, `filterBar.test.js`, `entityBrowser.test.js`, …) and the extension APIs (`extensionSlot.test.js`, `slotRegistry.test.js`, `menuEntryRegistry.test.js`), plus the shared `support/`. Every island is tested next to its module, in `protected/humhub/modules/<id>/tests/js/` (`comment/tests/js/commentSection.test.js`, `like/tests/js/likeButton.test.js`, `notification/tests/js/notificationMenu.test.js`, …); `vitest.config.mjs` includes both. A new component brings its own file, in the directory of the code it tests.

## Open questions

- Distribution of the build command to external module developers (npm package vs. invocation from a core checkout).
