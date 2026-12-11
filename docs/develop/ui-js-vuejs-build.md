# Vue.js Build Tooling

> Part of the [Vue.js integration](ui-js-vuejs.md) documentation. This chapter covers the build command that turns a module's `.vue` sources into committed ES modules, the guarantees that artifact must uphold, the dev-mode runtime, and the vitest infrastructure the test suite runs on. For motivation, goals, constraints and the overall architecture, see the [overview](ui-js-vuejs.md).

## Build tooling

Core ships a zero-config build command (`vue.build.mjs`: Vite library mode with the official Vue SFC plugin; versions are pinned through the repo lockfile so output stays deterministic). Module developers never write build configuration.

- `build` compiles a module's `vue/` sources into one ES module, `resources/js/humhub.<module>.vue.js`, with its sourcemap and its manifest `humhub.<module>.vue.json`. `vue` and `@humhub/vue` stay bare imports, resolved by the page's import map (see [Components: loading and bundling](ui-js-vuejs-components.md#loading-and-bundling)). The registrations are generated from the filename convention described in [Components: module file layout](ui-js-vuejs-components.md#module-file-layout) unless `vue/index.js` exists, in which case that file is imported instead (the overrides of `vue/overrides/` stay generated). The output is minified, what the browser loads; its sourcemap leads to the sources, and `--no-minify` writes it readable for a look at the output (not to be committed). One file per module: an `import()` in a module's code is bundled in, and a build that would still split one off fails. The build writes these three files only; the module's other scripts in `resources/js/` stay untouched.
- **The registrations name their module** (`register(name, component, { module })`, also `override()`): the runtime follows the order of the JS config with it, of two modules providing the same component and of several overrides.
- **What the runtime needs before mounting** is recorded per component (`__hhMeta`): the translation categories of the `i18n.t('Category', …)` calls and the tags of the components its templates use by name (`resolveComponent()` in the compiled templates), in the component and in every file of the module it imports (see [Components: translations](ui-js-vuejs-components.md#translations)).
- **`i18n.t()` takes a literal category.** Any other use of `i18n.t` in a module's code (a category in a variable, a destructured or passed on `t`) fails the build, comments aside: the build would miss the category, and so would the message extraction.
- **The manifest** (`humhub.<module>.vue.json`) names the version of the build (a hash of the bundle, the `?v=` of its URL), the module's components, the components it overrides (`overrides`, `theme: true` for a theme's; both only when there are overrides) and the filter types, picker sources and picker images it registers under a literal key (`registrations`): `humhub\components\VueRuntime` reads it for the JS config the runtime loads a module's bundle by, and for the preload of the bundle of a component. Components an `index.js` registers count when it registers them under a literal name (`register('Name', …)`) or registers the top-level files through `import.meta.glob`.
- Every artifact carries a generated header comment (`/*! AUTO-GENERATED FILE — do not edit. … */`), a "legal comment" that survives the minification. Deliberately no timestamp — the artifact must stay byte-reproducible. Its target is the browser floor of `package.json` (`browserslist`, see [Browser support](browser-support.md)).
- `watch` recompiles on save (~tens of milliseconds) — the one extra step for developers actively working on `.vue` files.
- After every successful build (initial or, in `--watch` mode, each rebuild), the module's `resources/` and `resources/js/` directories have their mtime bumped to now — Yii's published-asset hash is derived from the source directory's path *and mtime*, not the bytes of the files inside it, so rewriting only the artifacts would otherwise keep serving the previously-published copy in dev.
- **A bundle is published per build.** The asset manager adds a fingerprint of the bundles in `resources/js/` (a hash of the `*.vue.js` files) to what the name of the published directory is hashed from (`AssetManager::hash()`, `VueRuntime::bundleFingerprint()`). A new build is therefore published into a new directory, also when an update or a `git pull` replaces the artifacts without touching the directory: the copy of an older build is never served under the URL of the new one (`?v=<version>`), where browsers and proxies would keep it for as long as assets are cached.
- SFCs have no `<style>` blocks: styles live in the theme SCSS (themable, cacheable, no CSP `style-src` relaxation).
- **Artifacts are committed.** Installing or running HumHub — and reviewing a module PR — requires no npm. The `JavaScript Tests` workflow (`.github/workflows/js-test.yml`) runs the vitest suite, rebuilds every artifact (`node vue.build.mjs --module all`) and fails when a `humhub.*.vue.js`, its sourcemap or its manifest is no longer clean — a stale or hand-edited artifact is otherwise invisible in review. It also fails for an artifact that was never `git add`ed at all.
- Vue sources live at the module root (`vue/`), outside the published `resources/` tree — they can never end up in the web-accessible assets directory, no publish exclusions needed.
- `--module all` builds core plus every core module that has Vue sources, in one run — what a change to a shared component or to the runtime needs, and what CI rebuilds. Targets are discovered, not listed. Not combinable with `--watch`.
- `--module core` builds the core into `protected/humhub/resources/js/humhub.core.vue.js`: the runtime from `protected/humhub/vue/runtime/` and the core component set from `protected/humhub/vue/` (see [Components: core component set](ui-js-vuejs-components.md#core-component-set)) in one file, what `@humhub/vue` points to. Inside the core build `@humhub/vue` is the runtime itself, so the core components can import its internal modules (the registry getters) without a second copy.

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

## Modules outside the core

A module builds its bundle from a checkout of the core branch it targets: `npm ci`, then `grunt build-vue --module=<path of the module>`. There is no separate npm package for the build: the build, the runtime it targets and the versions of Vue and its compiler (the core's lockfile) belong together, per core branch.

The workflow `vue-build` of `humhub/module-coding-standards` checks a module the way `js-test.yml` checks the core: it builds the module with the core branch (`develop` by default) and fails when the committed bundle, its sourcemap or its manifest differ. Its template goes into the module's `.github/workflows/`.
