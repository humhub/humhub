# HumHub Developer Documentation

Reference docs for working on the HumHub core and writing modules. The full user-facing site lives at [docs.humhub.org](https://docs.humhub.org); this directory contains the developer subset, versioned with the source.

HumHub is built on the [Yii 2.0 PHP Framework](https://www.yiiframework.com/doc/guide/2.0/en/). Familiarity with Yii is assumed throughout — the docs here cover what HumHub adds on top.

## Getting started

- [Overview](intro-overview.md) — architecture, core modules, application structure
- [Development environment](intro-environment.md) — local setup, debug mode, queues
- [Coding standards](intro-coding-standards.md) — code style, `final`, `@api` and `@internal`
- [Build system](intro-build.md) — assets, grunt, releases
- [Browser support](browser-support.md) — the browser floor and how it is checked
- [Pull requests](intro-pull-requests.md) — contribution workflow
- [Testing](intro-testing.md) — Codeception, unit/functional/acceptance

## Building modules

Everything specific to writing a HumHub module — packaging, lifecycle, persistence.

- [Module development](module-development.md) — the main starting point
- [Module base class](module-base-class.md) — `Module` and `ContentContainerModule`
- [Module lifecycle](module-lifecycle.md) — install, enable, disable, uninstall
- [Module content](module-content.md) — content containers
- [Module event handler](module-event-handler.md) — catalogue of catchable core events
- [Module migration guide](module-migrate.md) — upgrading modules between core versions
- [Module change behavior](module-change-behavior.md) — overriding widgets, menus, controllers
- [Module Git workflow](module-git.md)

## Platform concepts

The systems modules plug into. Read the ones relevant to what your module does.

- [Models & migrations](concept-models.md)
- [Users](concept-users.md) — user, profile, groups
- [Content](concept-content.md) — `ContentActiveRecord`, content containers, visibility
- [Stream](concept-stream.md) — stream entries, filters, suppliers
- [Events](concept-events.md) — registering and firing events
- [Module settings](concept-settings.md) — per-module and per-container settings
- [Permissions](concept-permissions.md) — permission model, guest access
- [Notifications](concept-notifications.md) — notification classes, groups and priorities, dispatching, grouping, the delivery layer, channels
- [Activities](concept-activities.md) — activity classes and their sentences, dispatching, grouping, the summary mail settings
- [Files](concept-files.md) — uploads, attachments
- [File quota](concept-file-quota.md) — storage per group, `file.total_size`
- [Rich text](concept-richtext.md) — the markdown format, editor, post-processing, output and conversion pipelines, PHP extensions and JavaScript plugins
- [Live updates](concept-live.md)
- [Search](concept-search.md)
- [Internationalization](concept-i18n.md)
- [HTTP API framework](concept-api.md) — `/api/v2`, the auth model, endpoint and serializer ownership (the endpoint reference itself lives in [`docs/api/`](../api/) — open `docs/api/index.html` in a browser)
- [OAuth and personal access tokens](concept-oauth.md) — core authorization server (app, admin and user clients), PATs, scopes, WebView sessions for the app
- [WebDAV](concept-webdav.md) — the `/dav/` endpoint, token authentication, mounts of modules, locks and limits

## UI & frontend

Widgets, menus, theming, and the HumHub JavaScript layer.

- [Widgets](ui-widgets.md)
- [Menus](ui-menus.md)
- [Snippets](ui-snippets.md) — sidebar snippets
- [JavaScript overview](ui-js-overview.md) — the `humhub.module` system
- [JavaScript actions](ui-js-actions.md) — `data-action-*` handlers
- [JavaScript components](ui-js-components.md) — `Component` and `Widget`
- [JavaScript UI additions](ui-js-uiadditions.md)
- [JavaScript modals](ui-js-modals.md)
- [Media viewer](ui-js-gallery.md)
- [JavaScript stream](ui-js-stream.md)
- [JavaScript client](ui-js-client.md) — REST/AJAX wrapper
- [Vue.js integration](ui-js-vuejs.md) — island components on server-rendered pages
- [Vue.js components](ui-js-vuejs-components.md) — authoring and using components, registry, mounting
- [Vue.js build tooling](ui-js-vuejs-build.md) — grunt build-vue, committed artifacts, vitest
- [Vue.js extensions](ui-js-vuejs-extensions.md) — extension slots, menu entries, module data, domain events
- [Vue.js legacy interop](ui-js-vuejs-interop.md) — v-additions, RichTextOutput, the rich text editor
- [Vue.js form suite](ui-js-vuejs-forms.md) — HumHubForm, native field components, SubmitButton, error contract
- [Vue.js roadmap](ui-js-vuejs-roadmap.md) — open work of the Vue islands initiative in core

## Accessibility (WCAG)

HumHub aims for WCAG 2.2 AA.

- [Accessibility](accessibility.md) — names (icon-only buttons, icons, fields), announcements, colour modes, the automated and manual checks, the workflow for modules
- [Accessibility in the styleguide](../ui/accessibility.md) — the target, the user's options and the rules in short
- [Keyboard](../ui/keyboard.md) — the keyboard rules of the UI styleguide: reach, landmarks, focus handling, Escape, tooltips, the editor

## Theming

Most appearance changes are handled in *Administration → Appearance* (colours, logo, dark mode, custom SCSS). A dedicated theme is only needed when you want to override view templates or ship a coordinated style as a module.

- [Theming overview](theme-overview.md) — when a theme is needed, lifecycle
- [Theme structure](theme-structure.md) — folder layout, SCSS variables, parent themes
- [View and mail overrides](theme-views.md) — overriding controller, widget and mail views

## User

How user accounts, authentication and provisioning fit together.

- [Authentication](user-auth.md) — AuthClient families, login flow
- [UserSource](user-source.md) — provisioning model, attribute sync, LDAP/SCIM
- [User Gates](user-gates.md) — action interception: 2FA check, terms, wizards

## Advanced topics

- [Console commands](advanced-console.md)
- [Security](advanced-security.md)
- [OEmbed providers](advanced-oembed.md)

## Internals

Deep dives into how parts of the core are wired. Not needed for module development — useful when touching the core machinery itself.

- [Asset building](internals-assets.md) — bundles, AssetManager publishing, the build pipeline
- [Richtext editor](internals-richtext-editor.md) — the editor's sources, build, tests, npm dependencies and configuration
- [Emojis](internals-emoji.md) — Unicode storage, the Noto emoji font, picker and autocomplete, legacy shortcodes, the build
- [Release packages](internals-release-package.md) — how the GitHub workflow builds the zip/tar.gz packages, `exclude.txt`
