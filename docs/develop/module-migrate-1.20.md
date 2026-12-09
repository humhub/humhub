# Module Migration — Version 1.20

Breaking changes, new APIs and deprecations of the 1.20 release cycle.

- Added `humhub\libs\BaseSettingsManager::hasLoadError()` (1.20): whether the values could not be loaded, so that
  `get()` returns the default for every setting. `InstallationState` uses it to read the installed state again instead
  of taking an installed instance for a new one; the web installer answers 503 while the configured database is
  unreachable, like all other routes.
- `humhub\components\ModuleManager::getModule()` only accepts module ids made of letters, digits, `_` and `-`, and
  only looks up registered modules (1.20). Since 1.16 an id that was no registered module was also taken as a
  directory, and the `config.php` found there was loaded and registered; 1.19.6 refuses such ids, 1.20 also removes the
  directory lookup. Code that loads a module from a directory (mostly tests) registers it first:
  `$moduleManager->getModule($moduleManager->register($basePath))`.
- JSON responses encode `<` and `>` as `\u003C` and `\u003E` (`JSON_HEX_TAG`); the decoded data is the same. A test
  that searches the raw response body for markup decodes it first.
- **Mails link to the Base URL.** `humhub\components\mail\Mailer` renders the views and the layout of a mail with
  absolute URLs (`Url::to($route, true)`, `$container->createUrl($route, [], true)`, `$image->getUrl($options, true)`)
  that start with the Base URL of the general settings (scheme, host, port and path), as in a mail sent by the queue,
  not with the host of the request that sends it. Host, base URL and script URL of the URL manager are restored
  afterwards. A link built before `compose()`, e.g. passed to the view as a parameter, is not covered: build it with
  `humhub\libs\SafeBaseUrl::to($route, true)`, or wrap code that renders mail content outside the mail views in the new
  `Mailer::runWithBaseUrl(fn() => ...)`. `BaseNotification::beforeMailSend()` runs inside it. A mailer of its own that
  does not extend `Mailer` overrides `render()` with `Mailer::runWithBaseUrl()` as the test mailer does.
- **Usernames starting with `deleted-` are reserved.** A deleted user is renamed to `deleted-<id>`
  (`User::softDelete()`), so `User` now refuses a new or changed username that starts with
  `User::DELETED_USERNAME_PREFIX` in any letter case (new `humhub\modules\user\components\ReservedUsernameValidator`,
  also on the username of `AccountSettings`): *Usernames starting with "deleted-" are reserved.* A user who already
  has such a name keeps it and can save everything else. A module that creates or renames users through the `User`
  model or `Registration` gets this validation error; one that saves without validation checks
  `ReservedUsernameValidator::isReserved()` itself. `UsernameResolver` (user sources) never returns such a name:
  `deleted-anna` becomes `deleted_anna`, and a given one counts as a name in use for `USERNAME_AUTO_OR_ERROR`.
- **Pill tabs that don't fit go into a "more" menu** (see [Pill Tabs](../ui/tabs.md)). With a mouse
  (`(hover: hover) and (pointer: fine)`), the tabs of a `humhub\widgets\menu\PillTabs` strip that don't fit move into
  a menu at its end; the active tab stays in the strip. On a touch screen, and without JS, the strip still scrolls
  sideways. The `<nav class="nav-scroller">` gets `data-ui-tabs`, which the new `humhub.ui.tabs` finds as a UI
  addition (pjax and dialog content too), and its list ends with a hidden item for the menu:
  ```html
  <li class="nav-item nav-pills-more dropdown" hidden>
      <button type="button" class="nav-link" title="More tabs" aria-label="More tabs" aria-haspopup="menu"
              aria-expanded="false" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}'>
          <i class="ti ti-menu-2" aria-hidden="true"></i>
      </button>
      <ul class="dropdown-menu dropdown-menu-end"></ul>
  </li>
  ```
  A theme overriding `@humhub/widgets/menu/views/pill-tabs.php` adds this item to get the menu; without it the strip
  keeps scrolling. Only an entry that is a single link moves. A moved tab is a `li > a.dropdown-item`, so styles or
  scripts that find the tabs by `.nav-item` / `.nav-link` miss it while it is in the menu, and `.nav-pills .nav-link`
  also matches the toggle: a test listing the tabs uses `.nav-pills a.nav-link`. New Sass variable
  `$nav-pills-more-size` (the side of the toggle, Bootstrap's `$nav-link-height`). On a touch screen the strip fades
  out at each edge with tabs behind it (`.has-start-fade` / `.has-end-fade` on the `<nav>`, set by the script; width
  `$nav-overflow-fade-width`).

- **An icon-only button is as high as one with a label** (see [Buttons](../ui/buttons.md)). A `.btn` is a flex
  container since 1.19 and has no line of text, so a button showing only an icon was 3.5px lower than a labelled one
  wherever the square rule does not apply: a dropdown toggle, or a button with a second child (a label hidden at a
  breakpoint, a wrapper around the icon). `.btn-icon-only`, dropdown toggles included, now gets the height of a
  labelled button as `min-height`, as an empty `.btn` already did: the new `--hh-btn-height` of `.btn`, which is also
  the side of the icon-only square. A theme or module with an icon-only button of another size sets `--hh-btn-height`
  on it instead of a `height` of its own. The links in the top bar's `.notifications .btn-group` (the bell, the
  Messenger's envelope) are `inline-flex` and square.
- **Native `array` return type on methods that always return an array**, mostly Yii overrides like `rules()`,
  `attributeLabels()`, `getAccessRules()` and `behaviors()`. Only in `final` classes and classes no module extends; base
  classes like `Module`, `ContentContainerModule`, `ContentActiveRecord`, the base controllers and widgets keep their
  signatures. A module class that still extends one of the typed classes and overrides such a method adds `: array` to
  its override, otherwise PHP stops with a fatal error.
- **The browser floor is declared** ([Browser support](browser-support.md)): Chrome and Edge 111, Firefox 121, Safari
  16.4, the `browserslist` entry of the core's `package.json`. The core builds a module's Vue code for it. A module uses
  ECMAScript up to ES2023 and newer CSS only as an enhancement the page works without.
- **The Vue islands run on native ES modules** ([Vue.js Integration](ui-js-vuejs.md)). A module with Vue sources
  rebuilds its bundle (`grunt build-vue --module=<path>`) and commits it with its new manifest:
  - The build writes one ES module per module, `resources/js/humhub.<id>.vue.js` as before, with its sourcemap
    and the manifest `humhub.<id>.vue.json` (the components, the overrides and the version of the build). `vue` and
    `@humhub/vue` are resolved by the import map of the page; a host serving the assets from another origin has to
    send CORS headers. The Vue files are no part of the compressed bundles (`humhub-app.js`, `humhub-bundle.js`).
    Import maps need Safari/iOS 16.4, Chrome 89 and Firefox 108.
  - The runtime loads the bundle of a module when one of its components is used first, on the page or by name in
    a template, and when a page names a filter type, picker source or picker image it registers: a `*VueAsset` no
    longer has to list the bundles of the components it nests or of the filter types and pickers its page uses. It is
    registered where the module's slot and menu entries are needed (`VueExtensions`). It is published from the
    module's `resources/`: another `sourcePath` is an error.
  - Islands mount on their custom element (`<like-button>`) once it is in the document, and unmount once it left it.
    `data-vue-component`/`data-props` is gone: create the element (`document.createElement('like-button')`, JSON props
    in `props`).
  - The build records the translation categories a component uses (`i18n.t()` in it, its files and the components it
    uses): drop `i18nCategories`, except for categories of legacy code the component calls. Menu entries keep theirs.
    `i18n.t()` takes the category as a string literal; a category in a variable fails the build.
  - `register()` keeps the first component of a name; another one for the name is an error. A module or theme
    replaces a component with `override(name, component, {theme})` or a file in `vue/overrides/`. Of two modules
    providing the same name, the one whose id sorts first provides it; of several overrides, a theme's applies, then
    the one of the module whose id sorts first. Both are warned about in the browser console.
  - Removed from `@humhub/vue`: `getSlotComponents()`, `getMenuEntries()`, `getFilterType()`, `getPickerSource()`,
    `getPickerImage()`, `getUploadHandlers()`, `setStatusHandler()`, `getApp()`, `unmountElement()`,
    `resetSlotRegistry()`, `resetMenuRegistry()`. A module registers; the core components render the registrations.
  - `humhub.modules.vue` (`require('vue')`) is there once the page is parsed: legacy code calls it from `init()` on,
    not when its script runs.
  - Tests: the core's `setup.mjs` loads the runtime, `humhub.vue.js` is no longer imported. Status messages are read
    with `humhub.require('ui.status').setHandler()`.
- **New: a second line in the mention suggestions** ([Rich Text](concept-richtext.md)). An item of the mention search
  may carry a `description`, shown as text under its name in the list only. Users carry their
  `User::getDisplayNameSub()`, Spaces "Space · no notification"; an item a module adds on
  `MentioningController::EVENT_SPACE_MENTIONING` may set its own. In a list with second lines, each image stands in a
  box of the image size (`.mention-image`, 2.5rem) and fills it; a module image that sets its own size in the module's
  CSS keeps it (the core's CSS is in a cascade layer): let it fill the box (`width`/`height: 100%` under
  `.mention-image`):

  ```php
  $event->parameters['results'][] = [
      'guid' => 'example-group-12', 'name' => 'Garden team', 'image' => $iconHtml, 'link' => $url,
      'description' => Yii::t('ExampleModule.base', 'Group · {count} members', ['count' => 8]),
  ];
  ```

- **A mentioned space is resolved for the reader.** A mention shows the current name and URL of a space only to the
  users who can see it (`Space::find()->visible()`), others get the text it was written with. So the processed markdown
  of a rich text (`ProsemirrorRichText::getMarkdown()`, `RichText::outputMarkdown()`) depends on the reader when it
  mentions a space not visible for all. A cache that shares such output between users compares the new
  `humhub\modules\content\widgets\richtext\extensions\mentioning\MentioningExtension::getReaderDependentLookups()`
  before and after rendering and does not keep a result that depends on the reader, as
  `humhub\modules\comment\services\CommentPayloadCache` does.

- **A form answered with validation errors focuses its first invalid field** ([Keyboard](../ui/keyboard.md#moving-the-focus)):
  once a page is loaded (also after pjax) and in a dialog (before its `autofocus` field), the first control of a field
  with `aria-invalid="true"` (set by `ActiveField`) or `.is-invalid` (also input widgets) gets the focus and is
  scrolled into view. A module that moved the focus to an invalid field of such a page or dialog itself can drop that
  code. A module that replaces a form in place calls `humhub.ui.focus.focusFirstError(element)` (returns whether the
  focus moved):

  ```js
  require('ui.focus').focusFirstError($form);
  ```
  - `humhub.ui.focus.focus()` no longer gives a `[contenteditable="true"]` element `tabindex="-1"`: a focused editor
    stays a Tab stop.

- **New: `humhub\helpers\ThemeHelper::flushThemes()`** drops the list of themes `getThemes()` keeps for the
  process. `ModuleManager::flushCache()` calls it, so the themes of a module appear when it is enabled and disappear
  when it is disabled in the same process (also for a test suite's `humhub_modules`). A test that reset
  `ThemeHelper::$_themes` by reflection calls it instead.

- **One badge, pale tones, named by meaning** (see [Badges & Status](../ui/badges.md)). `humhub\widgets\bootstrap\Badge`
  has `neutral()`, `success()`, `info()`, `warning()` and `danger()`: a tone renders the pale `.badge-<tone>` instead
  of Bootstrap's solid `.text-bg-<color>`, `neutral()` the plain `.badge`. `none()` stays, a badge whose look the
  caller sets. Bootstrap's colours are deprecated for badges and render like `neutral()`: `primary()`, `secondary()`,
  `accent()`, `light()` and `dark()` (`DeprecatedBadgeColorsTrait`); use `neutral()` or the tone the badge means.
  `Badge::instance($label, $color)` and `Button::asBadge()` take the tone as a string, `neutral` and any other colour
  give the plain `.badge`. In a data table, a cell's `tone` is `success`, `info`, `warning`, `danger` or `neutral`.
  Core's own badges built in JavaScript follow (stream, post form, topics), only the
  unread counts in the top bar stay solid (`.notifications .btn-group > .badge`, `_topbar.scss`; a theme that replaces
  the top bar styles with `$prev-topbar` gives its counts that fill and text itself). A test, a tour or a
  style that finds a badge by `.text-bg-*` uses `.badge` or the tone instead. A module that writes badge markup itself
  uses `.badge` and `.badge-<tone>`, not `.text-bg-*` or `bg-*`. The Draft badge of a content (`StateBadge`) is
  `warning`, was `danger`.
  - The data table's column type `chip` is called `badge`: `ColumnDefinition::TYPE_BADGE` (was `TYPE_CHIP`, new in
    1.20), the classes `.data-table-col-badge` and `.data-table-badges`.
- **New: the extension slot `comment.addons`** ([Extending Vue.js Islands](ui-js-vuejs-extensions.md#extension-slots))
  below a comment's text and attached files, context `{ comment }`, the counterpart of a wall entry's `WallEntryAddons`.
  A module that appended its own output to the server-rendered comment (e.g. after `ShowFiles`) renders it there from
  its own endpoint, keyed by `comment.id` or `comment.recordId`; the comment payload stays caller-neutral and gets no
  module data.
- **New: `content\widgets\WallEntryIcons`** ([Streams](concept-stream.md#wallentryicons)), the widget stack of the
  status icons in a wall entry's header line (`.wall-entry-icons`); core's updated, visibility, hidden and
  comments-locked icons are its entries. A module that moved an icon of its own there with JavaScript adds it in a
  `WallEntryIcons::EVENT_INIT` handler instead. A theme that overrides `wallStreamEntryHeader.php` replaces its
  `<div class="wall-entry-icons">` block by `WallEntryIcons::widget(['object' => $model, 'renderOptions' => $renderOptions])`
  (the stack renders that `div` itself) to show the icons of modules.
- **`php yii cache/warm`** publishes the `resources` directory and the asset bundles in `assets/` of every enabled
  module and builds the theme CSS ([Asset building](internals-assets.md#runtime-flow)). A bundle that cannot be
  published, e.g. because its `sourcePath` is missing, is reported and fails the command.
  - `#[WithoutModuleAutoload]` takes the actions that load the modules nevertheless:
    `#[WithoutModuleAutoload(except: ['warm'])]`.
- **Removed `humhub.modules.space.guid()`** (`require('space').guid()`). It read a variable that nothing assigned, so
  it returned `null` on every page since 1.2. The guid of the current Space is `content.container.guid()` on a page
  where `space.isSpacePage()` is true (on a profile the content container is the user); after a pjax navigation
  `require('space').options.guid` holds it as well, and `humhub:space:changed` announces a change of Space.
- **Removed the styles of `.form-group-search` and `.form-control.form-search`**, the magnifier in front of a field
  and the room for it; core no longer renders them. A search field with a magnifier is the core's `.search-field`
  ([Filter Bar](../ui/filter-bar.md#markup-and-styles)): `<div class="search-field">` with
  `<i class="ti ti-search search-field-icon" aria-hidden="true"></i>` and
  `<input class="form-control search-field-input">`. The filters of the directories (`form.form-search`) are not
  affected.
- **Removed the unused `humhub\assets\Html5shivAsset` and `humhub\assets\CaretjsAsset`.** Their `@bower` packages
  are not installed, so neither bundle could be published.
- **Removed `humhub\assets\AnimateCssAsset` and the `npm-asset/animate.css` package.** The library was loaded on every
  page, but its version 4 only knows `animate__…` class names: the version 3 names in use (`animated fadeIn`,
  `animated swing`, …) have had no effect since. The core's views, scripts and stylesheets no longer use them, and
  `additions.switchButtons()` has no `animation` option any more. A module or theme that needs animate.css, its
  classes or its keyframes (`fadeIn`, `pulse`, …) ships it itself.
- **File variants and subtitles** (see [File Upload](../ui/file-upload.md)):
  - The file variants are redesigned in 1.21. The writable types and their registration (`FileVariants::getTypes()`,
    `registerType()`), the names of variants that only a module writes (`FileVariants::RECOGNIZED_TEXT`,
    `TRANSCRIPT`) and the persistent variants (`FileVariants::isPersistent()`, `file\Module::$persistentVariants`,
    the field `persistent` of `GET /api/v2/file/{id}/variants`) change then.
  - `StorageManagerInterface` gets `listVariants()` (name => size and time of the last change, one storage listing). A
    storage manager of your own implements it.
  - A file keeps *persistent variants* next to its content: patterns in `file\Module::$persistentVariants` (default
    `old-*` for versions, `subtitles-*`, `captions-*`, `recognized-text.txt` and `transcript.txt`). New content and
    `php yii file/delete-variants` keep them; they go with the file. A module with variants of its own that must
    survive adds its pattern there. A pattern ending in `*` is a prefix, anything else an exact name;
    `StorageManager::delete()` and `getVariants()` match their `$except` the same way (before, any name that contained
    the pattern without its `*` matched).
  - `StorageManager::delete($variant)` deletes that variant only. It used to ignore `$variant` and delete the file's
    whole directory, also through `FileHistory::delete()` (deleting one version deleted the file's content and all its
    versions). `StorageManager::listVariants()` lists the variants with size and time.
  - Variants are neutral and told apart by their name only: previews, the display image, conversions, versions,
    subtitles. `file\libs\FileVariants` lists them from the storage (`getAll()`) and writes the names of a registered
    writable type (`registerType()`; core registers the WebVTT subtitles `subtitles-<language>.vtt` and
    `captions-<language>.vtt`, the kind is in the name; SRT is converted, at most 1 MB, media files only). Nothing is
    kept in `file.metadata` for them.
  - The type `recognizedText` is the variant `recognized-text.txt` of images and PDFs: plain text that a module (e.g.
    one with text recognition) writes with `FileVariants::put()`, at most 1 MB.
  - The type `transcript` is the variant `transcript.txt` of video and audio files: the plain text of what is said,
    written by a module (e.g. one that transcribes) with `FileVariants::put()`, at most 1 MB.
  - `FileVariants::put()` and `delete()` trigger the class event `FileVariants::EVENT_AFTER_CHANGE`
    (`file\events\FileVariantEvent` with `file` and `variant`). The content module updates the search index of the
    content the file belongs to, also through a comment.
  - Search: the index takes the text of all subtitles and captions (`file\libs\WebVtt::toText()`, the cue text only)
    and of `recognized-text.txt` and `transcript.txt`, also of the files of comments (`ContentSearchService::getFileContentAsText()`).
    Existing subtitles enter the index with `php yii content-search/rebuild`. The MySQL driver cuts a column longer
    than 64 KB.
  - `file\libs\FileMetadata::update()` changes `file.metadata` under a lock per file on the current database value;
    `ImageHelper` and `MediaHelper` use it so concurrent writers no longer drop each other's keys. A module that
    writes its own metadata keys should too.
  - HTTP API: `GET /api/v2/file/{id}/variants` lists all variants (`name`, `persistent`, `mimeType`, `size`,
    `updatedAt`, `url`), read-only; the file may also be given by its guid, as a file of a rich text is known.
    `GET /api/v2/file/{id or guid}/handlers` lists the edit handlers of a file (`{label, icon, attributes}`) to
    whoever may edit it, for the editor's dialogs of a video or audio file in the text. The file shape has no new field; clients fetch the variants when they need them.
    Writers are the features that know the content, e.g. the subtitles manager (`file/subtitles/save` and
    `file/subtitles/delete`, POST, `File::canDelete()`). A subtitles or captions variant downloads as `text/vtt`,
    inline, through PHP (no redirect to a temporary storage URL).
  - The core edit file handler `file\handler\SubtitlesFileHandler` ("Subtitles", for video and audio files of users
    who may edit them) opens `/file/subtitles` with the `SubtitleManager` island. With it such files get a `viewUrl`.
  - Media viewer: an element may carry `data-ui-gallery-open-url` (an "Open" button replaces the download and loads
    the URL in the global modal) and `data-ui-gallery-subtitles-url` (the variants API URL, the video gets a `<track>`
    per subtitles variant). `AttachedMedia` sets both. `ui.gallery.addTracks(video, url)` adds the tracks to a video
    outside the viewer; the rich text does so for its uploaded videos.
  - Audio rows show the active subtitle line (`.file-row-caption`) with a toggle (`.file-row-captions`) and, with
    several languages, a select (`.file-row-track`).
  - Comment payloads carry `viewUrl` again, added per caller after the payload cache
    (`comment\services\CommentFileViewUrls`), so file handlers (e.g. office modules) open comment attachments as in
    1.19.
  - `ViewController::redirectToModal()` moved into the trait `file\components\RedirectsToFileModal`.

- File converters (`humhub\modules\file\converter\BaseConverter`): `getFilename()`, and so `getUrl()`, converts a
  missing variant only once a day per stored file content (1.20). A conversion that fails, or ends the request, is not
  repeated for a day, unless a new content is stored or the variants are deleted (`file/delete-variants`); until then
  the variant `<id>-attempted`, which holds the time of the attempt, marks it. `convert()` is called only if the variant
  doesn't exist yet. `DisplayImage::prepare()` and `AudioTrack::prepare()` convert through `getFilename()` as well;
  `DisplayImage` skips an image within the bounds by its dimensions stored on upload, without a marker. The marker is
  listed like any variant, e.g. by `GET /api/v2/file/{id}/variants`.
- Added `humhub\modules\file\libs\ImageHelper::checkMaxDimensionsOfContent($content)` (1.20): the check of
  `checkMaxDimensions()` for an image given by its content, e.g. from `$file->store->getContent()`, to call before
  decoding it. The preview image, the display image and the downscaling of uploaded images use it.

- **Upload rows** (see [File Upload](../ui/file-upload.md)): files of a form show as file rows with progress while
  they upload, each in its own request.
  - `file\widgets\FilePreview` renders an `<upload-list>` island of file rows. Gone: `ul.files > li.file-preview-item`,
    `.file-preview-content`, `.file_upload_remove_link`, `.file-fileInfo` and `data-preview-guid` (the row has it).
    The container keeps `id`, `jsWidget`, `options` and the class `post-file-list` (no `.well` anymore). Its
    `data-ui-init` is `true` in a form (`edit`) and absent otherwise, no longer the list of files: the files come with
    the island's props. Removed: the protected `getFileData()` (`getItems()` builds the rows).
  - The `file.Preview` JsWidget is a facade over the island. Kept: `add`, `reset`, `getFileCount`, `hasFiles`, `delete`,
    `remove`, `show`, `hide`; `remove()` and `delete()` return promises, `reset()` clears the rows (and cancels running
    uploads), `getFileCount()` counts files still uploading. Removed: `Preview.template` and `$list`; a subclass that
    rendered its own rows has to render them elsewhere. New: the event `fileRemoved` (`[file]`), to be used instead of
    listening to clicks on the remove link, and the methods `addPending`, `progress`, `done` and `fail` that
    `file.Upload` feeds it with.
  - `file.Upload` with such a preview sends one request per file (at most 3 in parallel): `uploadEnd` and
    `humhub:file:uploadEnd` fire once per file, so batch-level work belongs on `uploadFinish`; `uploadStart` and
    `uploadFinish` still fire once. Without such a preview (e.g. the richtext's own upload) nothing changes. Of a
    selection over the maximum, the files up to it are taken, with one warning naming the maximum (`UploadField` does
    the same now, instead of refusing the whole selection). New: `Upload.lockWhileUploading(button)` keeps a submit
    button disabled from `uploadStart` until no request of the widget runs or waits, and
    `file.lockFormWhileUploading($container, button)` does so for every upload widget in a form (the post create and
    edit forms use it).
  - Core forms (post create and edit) no longer render `UploadProgress`; the widget itself stays.
  - `FileHelper::getFileInfos()` has the new keys `icon` and `downloadUrl`.
  - Vue: `FileRow` (moved from the file module) and the new `UploadList` are core components. `UploadField` uploads one
    file per request (`upload/uploadQueue.js`), has no batch progress bar and shows rows with progress and error;
    `uploadFiles()` stays for the richtext. `UploadField.addFiles()` no longer returns a promise. New: `v-additions`
    takes an optional value (`v-additions="file"`): an update applies the additions again only when it changed.
  - New: `util.string.decodeEntities()` decodes HTML entities without parsing markup (`ui.status` and the rows use it).
  - The core JS config has `file.upload.maxFileSize`, the size limit in bytes uploads are validated against (the
    file module's `maxFileSize` capped by PHP's limits, `FileValidator::getSizeLimit()`): both upload paths refuse a
    larger file in its row before sending it. A refused request names its reason (the server's message, else by
    status: 413, no answer, 5xx). `UploadAction` reports the validation errors of all attributes when the uploaded
    file itself has none.
  - `ActiveFileUpload` renders its own preview container (a `JsWidget`, no `FilePreview`).
  - Modules: replace DOM access to the old list with the facade methods and `fileRemoved`, and move batch-level work
    from `uploadEnd` to `uploadFinish`.
- **The blueimp jQuery-File-Upload plugin is removed** (unmaintained, its repository is archived). `file.Upload` sends
  the files itself, with XMLHttpRequest and FormData through jQuery's ajax: the same request to the same URL, the same
  drop and paste zones; one request per file with a preview of rows (at most 3 at a time) or from an input without
  `multiple`, else one for the files added at once.
  - Unchanged: the `file.Upload` facade (methods and options), its events `uploadStart`, `uploadEnd` /
    `humhub:file:uploadEnd` (`response.result.files`, `response._response.result.files`) and `uploadFinish`, and the
    callbacks a module passes as options (`start`, `progress`, `progressall`, `done`, `fail`, `stop`). `start` and
    `stop` get the event only; the others the event and the upload's `data`: `files`, `originalFiles`, `loaded` and
    `total`, then `result`, `jqXHR`, `textStatus` and `errorThrown` (`'abort'` when cancelled); `progressall` gets
    `{loaded, total}`.
  - `data` has no plugin internals any more: `submit()` returns nothing, `state()`, `progress()`, `response()`,
    `bitrate` and `delegatedEvent` are gone, and an `add` callback returning `false` no longer stops the rest of a
    selection.
  - The input is no longer replaced by a clone after each selection, it is emptied instead: `Upload.$` stays the same
    element, and the DOM events of the widget fire on the input in the page.
  - New: `Upload.addFiles(files)` uploads files as if they were picked (the richtext editor uses it for dropped and
    pasted files), `Upload.isActive()` tells whether requests run or wait.
  - Removed: `$.fn.fileupload()` and its events on the input (`fileuploadadd`, `fileuploaddone`, …),
    `humhub\assets\BlueimpFileUploadAsset` (also from `CoreBundleAsset`), the Composer package
    `npm-asset/blueimp-file-upload` with `blueimp-canvas-to-blob`, `blueimp-load-image` and `blueimp-tmpl`, and the
    unused legacy scripts `resources/file/fileuploader.js`, `resources/space/spaceHeaderImageUpload.js` and
    `resources/user/profileHeaderImageUpload.js` in `protected/humhub/resources`, and the views
    `file/widgets/views/fileUploadButton.php` / `fileUploadList.php` of widgets removed in 1.19.
    `humhub\assets\JqueryWidgetAsset` stays.
  - A module that calls the plugin directly switches to the facade: `Upload.addFiles()` or `run()`, and the events
    above.
- **Requests address records by `recordId`, not by class name** (as the `/api/v2` endpoints do, see
  `humhub\models\RecordMap`):
  - `/file/file/upload` (`file\actions\UploadAction`) takes `recordId` instead of `objectModel`/`objectId` and attaches
    the uploaded files right away to that record when it is a content or a comment the user may edit; any other model,
    as before, attaches them itself when it is saved (`fileList`). `file\widgets\UploadInput` renders
    `data-upload-record-id` (only for a saved content or comment with `attach`) instead of
    `data-upload-model`/`data-upload-model-id`, and `file.Upload` sends it. A module that reads the old data attributes
    or sends `objectModel` itself sends `recordId` (`RecordMap::getId()`); an upload action of its own resolves it with
    `RecordMap::getById($recordId, ContentProvider::class)`.
  - `content/content/delete` takes the content `id` only; a request with the former `model` parameter (class name and
    id of the record) answers `400`.
  - The profile field form sends the id of the field type (`ProfileField::$fieldTypeId`, see
    `fieldtype\BaseType::getFieldTypeId()` and `getFieldTypeClass()`) instead of its class name. `field_type_class` is no
    longer taken by `load()`; code that creates a profile field sets it directly. `BaseType::getFieldTypeItemOptions()`
    is keyed by the type id and carries the CSS class of the type's settings (`data-settings-class`).
- **Attached files restyled** (`AttachedFiles`, `ShowFiles`): images and videos in left-aligned justified rows (at most
  two, the last tile shows "+N"), the file list as the file row of [File Upload](../ui/file-upload.md) with a download button and
  "Show all" from four files on.
  - Theme CSS for the island's old markup no longer applies: the column buckets (`.col-media`, `col-*`) and the list
    `.well.post-file-list > ul.files > li.file-preview-item` are gone from attachments, and from the upload preview in
    forms (see **Upload rows**).
  - Kept: `.post-files`, `.post-files-images`. Images and videos are tiles (`a.post-files-tile`, plus
    `.post-files-image` or `.post-files-video`) in `.post-files-images-row`, sized by the component; a rule setting
    the height of `.post-files-images img` fights the layout and has to go. A video tile shows its first frame, a play
    symbol (`.post-files-video-play`) and the duration (`.post-files-video-duration`); it plays in the media viewer
    only, which starts the video opened from its tile. A video the browser can't load is `.post-files-video.is-unplayable`
    with the icon `.post-files-video-icon` instead of the frame.
  - Removed: `.post-files-videos` and `.post-files-audio` with their native players. Audio files are rows of the file
    list with play / pause (`FileRow` prop `playable`, `.file-row-play`, `.file-row-seek` and `.is-current` while it
    is the current track, `.is-failed` with `.file-row-reason` for a file the browser can't play, `playlist` for the
    next file); one shared player (`protected/humhub/vue/audio/audioPlayer.js`) serves the page.
  - New: `.list-group.file-list`, `.file-list-rows`, `.file-list-more`, `.file-list-more-inner`, `.file-list-toggle`,
    `.file-row`, `.file-row-icon`, `.file-row-text`, `.file-row-name` (with `-head` / `-tail`), `.file-row-meta`,
    `.file-row-action`, `.post-files-image-more`. The image sizes are the CSS variables `--hh-attached-images-row-height`,
    `--hh-attached-images-single-height` and `--hh-attached-images-gap` (rem or px).
  - `ShowFiles` no longer passes `fluid`.
  - The file shape (`FileSerializer::file()`, API) has `width` and `height` (images and videos, as shown) and
    `duration` (videos and audio, seconds). They are collected into `file.metadata` when a file gets new content
    (`ImageHelper::collectDimensions()` and `MediaHelper::collectMediaInfo()`, on `File::EVENT_AFTER_NEW_STORED_FILE`),
    for older files by the queue job `file\jobs\CollectFileMetadata` (enqueued by migrations; `php yii
    file/collect-metadata` runs the same). On a data mount that isn't local, the media info of an upload is read by the
    queue job `file\jobs\CollectMediaInfo`.
  - Video and audio metadata is read by a `file\media\MediaInfoReaderInterface`: getID3 (new dependency
    `james-heinrich/getid3`, pure PHP) by default, ffprobe when `file` module's `ffprobePath` is set (e.g.
    `HUMHUB_CONFIG__MODULES__FILE__FFPROBE_PATH=/usr/bin/ffprobe`); `mediaInfoReader` takes a reader of your own.
  - `FileContent` stores its content through `setStoredFileContent()`, so files created from a string (imports, copies)
    fire `File::EVENT_AFTER_NEW_STORED_FILE` and get a `hash_sha1` like uploaded ones.
  - `excludeMediaFilesPreview` is switched on by a migration, and an unsaved value counts as on. Read it with
    `file\Module::getExcludeMediaFilesPreview()`.
  - `humhub\libs\StdClassConfig` keeps its configs in a `WeakMap`: a `StdClassConfigurable` (e.g. the file `Metadata`)
    is freed again when it is no longer used.
- **The richtext draft backup is restored only onto the text it was typed on** (see
  [Draft backup](concept-richtext.md#draft-backup)): in the same form (field `id` and input `name`), on the same
  page and for the same user; once the text has been saved, the draft is outdated. `humhub:content:afterSubmit` no longer resets drafts,
  submitting the editor's form (`submit`, or a click on a `[type="submit"]`) does. A deliberate discard drops a draft: an emptied editor (`clear`) and the new `discardBackup` event on the editor's
  element, which inline edit forms (cancel and save) and a confirmed "Unsaved changes" question trigger. A module form
  with its own cancel action triggers it too: `$form.find('.humhub-ui-richtext').trigger('discardBackup')`.
- Richtext HTML converters (`RichTextToHtmlConverter`, `RichTextToEmailHtmlConverter`): the parsed text of an image
  (`LinkParserBlock::getParsedText()`) is now encoded like the one of a link (1.20), by the new
  `BaseRichTextConverter::renderImageText()`. A `RichTextLinkExtension` that passes it to `LinkParserBlock::setBlock()`
  for an image uses `getText()` instead, or the `alt` attribute is encoded twice. The `style` attribute of images is
  validated by HTMLPurifier now, so the e-mail HTML has the form `style="max-width:100%;"`.
- **jQuery NiceScroll is removed** (unmaintained since 2017). Lists scroll natively, with the browser's scrollbar.
  - The results of the header search and the richtext editor at its maximum height scroll natively.
  - Removed: `humhub\assets\JqueryNiceScrollAsset` (also from `CoreBundleAsset`) and
    `protected/humhub/resources/js/jquery.nicescroll.min.js`. `$.fn.niceScroll()` and `$.fn.getNiceScroll()` no
    longer exist, a module calling them fails with a `TypeError`.
  - To migrate, drop the calls and give the container `overflow-y: auto`, and `overscroll-behavior: contain`
    to keep the page behind it from scrolling along. A native scrollbar takes room from the width of the
    container, where NiceScroll drew over the content.
- **Tooltips can be hovered and reached by keyboard** (WCAG 1.4.13). A tooltip stays while the pointer is on it,
  and a focused link or button shows the tooltip of the one element inside it that has one. New
  `humhub\widgets\Icon::focusable()`: an icon with a tooltip that says something becomes a tab stop named by its
  tooltip (`tabindex="0"`, `aria-label`) instead of being hidden with a visually hidden text. Use it only for an
  icon that is not inside a link or button. The state icons of a stream entry (`VisibilityIcon`, `UpdatedIcon`,
  `HiddenIcon`, `LockCommentsIcon`, `ArchivedIcon`, pinned) are focusable. `data-tooltip="overflow"` on an element
  that cuts its text off with an ellipsis shows the full text as tooltip while it is cut off (WCAG 1.4.12).
- **Icon buttons and badges show the core tooltip instead of the native `title`**, in PHP
  and Vue. Dropdown toggles (the ⋮ buttons) keep their `title` ([Tooltip](../ui/tooltip.md#implementation-in-core)).
  A test or script that finds such a button by `[title="…"]` uses its `aria-label` (or `data-bs-title`) instead:
  - `humhub\modules\file\widgets\UploadButton` renders its `tooltip` as `data-bs-title` and, without a visible
    `label`, as `aria-label` too.
  - A rich-text menu item or dropdown with an `icon` gets its `title` option as `aria-label` and core tooltip
    (`data-bs-toggle="tooltip"`, `data-bs-title`); one with a visible label keeps the `title`.
- **`.table-responsive` is `position: relative`**, so the visually hidden texts of its table stay inside the scrolling
  area instead of widening the page (WCAG 1.4.10). An absolutely positioned element in such a table now places itself
  against the scrolling area. The permission grid stacks the state below its permission on screens below `sm`.
- **The name in the profile header wraps** instead of being cut off; the banner grows with it. The banner image and
  `.img-profile-data` share one grid cell of `.profile-banner-image-container`, `.img-profile-data` is no longer
  positioned absolutely.
- **Profile fields say their purpose** (`autocomplete`, WCAG 1.3.5): the fields the installation creates get the
  token of `humhub\modules\user\models\ProfileField::AUTOCOMPLETE` by internal name (`firstname` → `given-name`,
  …), in the own profile and at registration, not when an admin edits someone else.
  `humhub\widgets\form\DatePicker` keeps an `autocomplete` given in its `options`; it was always `off`.
- **`humhub.ui.status.announce(message)`** tells screen readers about a change without showing a toast
  (WCAG 4.1.3): for a result the page already shows away from the focus, like a new entry in a list or a
  changed count. In Vue: `import { announce } from '@humhub/vue'`. The core uses it for comments, likes and
  the visibility of a content.
- **Status messages stay long enough to be read** (WCAG 2.2.1). A message of `humhub.ui.status` (`success()`,
  `info()`, `warn()`) closes after 5 s at the earliest, 60 ms per character for a longer one; a shorter
  `closeAfter` is raised to that, success messages took 2 s before. With the new user setting "Keep messages
  open" (`humhub\components\Appearance::MESSAGES`) no message closes by itself.
- **The media viewer replaces blueimp Gallery** (see [Media viewer](ui-js-gallery.md)). Images and videos marked with
  `data-ui-gallery` open in an accessible dialog built on PhotoSwipe, with zoom, a video player, a caption and a
  download button. The markup stays: `data-ui-gallery`, `href`/`src` and `type="video/…"` work as before; the
  `#.jpeg` / `#.mp4` hash blueimp needed is no longer necessary.
  - New: `data-ui-gallery-src` (what the viewer shows instead of `href`/`src`), `humhub.modules.ui.gallery.open()` and the
    events `humhub:ui:gallery:opened` / `humhub:ui:gallery:closed`. PhotoSwipe itself is internal: a module doesn't
    use it, its options or its `.pswp*` classes.
  - Removed: `humhub\widgets\BlueimpGallery` (and its view), `humhub\assets\BlueimpGalleryAsset`,
    `humhub\assets\BlueimpGalleryStyleAsset`, the global `blueimp.Gallery`, the `#blueimp-gallery` element and the
    Composer package `npm-asset/blueimp-gallery`, as well as the unused copies of its files in
    `protected/humhub/resources` (`js/blueimp-gallery.min.js`, `css/blueimp-gallery.min.css` and its images
    `img/error.*`, `img/loading.gif`, `img/play-pause.*`, `img/video-play.*`). A module that drives `blueimp.Gallery`
    itself (e.g. a carousel) switches to `ui.gallery.open()` or `data-ui-gallery`.
  - New converter `humhub\modules\file\converter\DisplayImage` (variant `display-image`): a JPEG, PNG or WebP image
    larger than `imageDisplayMaxWidth` × `imageDisplayMaxHeight` (new file module options, 2048 px) is scaled down on
    the first request of the variant; otherwise the variant URL serves the original. `getUrl()` doesn't convert.
    HEIC, HEIF and TIFF, which browsers can't show, always get a JPEG variant (Imagick driver only).
    `PreviewImage::renderGalleryLink()`, `AttachedFiles` and rich text images of uploaded files point the viewer to it.
  - The file serializer (`FileSerializer::file()`, also `/api/v2`) has the new key `displayUrl` (`null` for files the
    display version doesn't apply to), `humhub.modules.file.getFileUrl(guid, 'display')` the URL of a guid.
  - `humhub.ui.focus.controls()` counts a `video[controls]` and an `audio[controls]` as a control, so a dialog keeps
    a media player in its Tab cycle.

- **A post no longer attaches files hidden in the stream (`show_in_stream = 0`) submitted with `fileList`.**
  `PostController::actionPost()` and `PostEditForm::save()` attach only files shown in the stream
  (`FileHelper::filterStreamFiles()` is new); files uploaded by the rich text editor belong to the post
  only while its message references them, and one removed from the message is deleted on edit. A module
  that uploads hidden files to render them itself and relied on `fileList` to attach them to a post has to
  reference the file in the message or attach it itself (`$post->fileManager->attach()`), otherwise the daily
  cron deletes it. `WallCreateContentForm::create()` has a new optional `$fileList` argument for this,
  `FileExtension::getFileGuids()` returns the files a message references. A comment deletes a hidden file
  removed from its message on edit as well.

- **Spaces, topics and tags the current user may not see are left out of more results.** A module that relies on
  one of these gets fewer results:
  - `ActiveQuerySpace::visible()` for guests, and without a logged-in user (console, queue), returns only spaces
    visible for all (`Space::VISIBILITY_ALL`), no longer those visible for registered users only. The `NewSpaces`
    widget follows the same rule.
  - `Topic::isAllowedToCreate()` for a profile requires the profile owner or `canManageAllContent()`, as the topic
    management of the profile does; `Topic::attach()` creates new (`_add:`) topics on another user's profile only
    then. Without a logged-in user it is `false` for profiles.
  - `Follow::getFollowedSpacesQuery()` and `SpacePickerField::loadItems()` return only spaces `visible()` to the
    user. A stored space the editor cannot see is not shown in the picker and is dropped when they save the form.
    `NotificationSpaceService::setSpaces()` follows only visible spaces the user is not blocked from.
  - `humhub\widgets\filter\PickerFilterInput` preselects from the request only topics the user may read
    (`ContentTagActiveQuery::readable()`, plus the topics of the viewed profile) and only visible spaces; pickers of
    other item classes are unchanged.
  - `ContainerTagPicker::searchTagsByContainerClass()` suggests only tags used by a space or user visible to the
    current user, so tags no space or user uses any more are no longer suggested.
  - The share intent of the mobile app (`content\controllers\ShareIntendController` and its subclasses) accepts only
    the targets its target search offers: an enabled space where the user is a member, is not blocked and has the
    create permission of the controller, or their own profile when they may post there.

- **`UserSourceInterface::isAttributeSyncAllowed(ClientInterface $authClient): bool` is new.**
  It decides whether an auth client allowed to log in may also write the managed attributes of
  the source's users on login. Sources extending `BaseUserSource` need no change: it returns
  `true` since 1.19.4. Sources implementing the interface directly have to add the method.

- **Menu entry labels are HTML-encoded in the templates of `humhub\widgets\TopMenu` and
  `humhub\widgets\FooterMenu`** (since 1.19.4, see the 1.19 guide), as in all other menus. A module
  that passes HTML as label or encodes it itself sets `'encodeLabel' => false` on its `MenuLink`.
  Themes overriding `widgets/views/topNavigation.php` or `widgets/views/footerNavigation*.php`
  apply the same encoding.

- **The content search uses at most `SearchQuery::MAX_TERMS` (10) different terms of a query**
  (`humhub\libs\SearchQuery`, required and excluded terms together); further and repeated terms are ignored. A search
  driver that builds its query from `SearchQuery::$terms` and `$notTerms` gets the limit without changes. The MySQL
  driver keeps each term one word or phrase of its `MATCH … AGAINST` expression: quotes inside a term become spaces,
  and a term with a `*` before its end is searched as a phrase.

- **Delegated group and user management** (see [Administration permissions](../admin/administration-permissions.md)):
  - A delegated admin administrates only users whose administration permissions they hold: new
    `humhub\modules\user\models\User::holdsAdminPermissionsOf(User $user)`, built on the new
    `Group::grantsAdminPermissionsBeyond(User $user)` (the rule `Group::canManage()` already applied to groups;
    *Create Public/Private Spaces* do not count). Editing, enabling, disabling, deleting and impersonating a user in
    the admin user administration check it, as do the profile images (`ImageController::canEditProfileImage()`)
    and the *Edit* entry of the profile's `HeaderControlsMenu`. A module with its own admin actions on users checks
    it too:
    `Yii::$app->user->getIdentity()->holdsAdminPermissionsOf($user)`.
  - `humhub\modules\user\components\ActiveQueryUser::administrableBy($user)` leaves out the users whose
    administration permissions `$user` does not hold, members of the Administrators group included, unless `$user`
    is a system administrator. The approval page and its API use it; a module listing users with it for an admin
    action no longer offers these users to delegated admins.
  - An impersonation lasts only as long as the impersonator may start it: new
    `humhub\modules\user\components\Impersonation::check()`, called by `User::renewAuthStatus()` whenever the
    identity is restored from the session, switches back to the impersonator or, when the impersonator's login was
    revoked (disabled, new password, new auth key), logs out. The session marker holds a hash of the
    impersonator's auth key, `getImpersonator()` returns `null` once it no longer matches; an impersonation
    started before the update ends with a logout. While private content is hidden (`allowPrivateContentAccess = false`),
    `live\Module::getLegitimateContentContainerIds()` returns all containers of the impersonated current user in the
    public list, so activities and live events of private content are left out, the owner-only events of the
    user's own container (new notifications) included.
  - The actions of *Administration → Information* that change the system (run migrations, rebuild the search index,
    clear the queue, flush the log) require *Manage Settings*; *Access Admin Information* alone is read only.
  - A Space administrator can no longer block users who can manage all Spaces (*Manage Spaces*, system
    administrators) from a Space (`ContentContainerBlockedUsers::validateUser()`), and
    `ContentContainerActiveRecord::isBlockedForUser()` ignores a block stored before for them.
  - `humhub\modules\user\models\forms\EditGroupForm::canManageDefaultSpace()` now applies to every editor below
    system administrator: users with the *Manage Groups* permission, like group managers, may add or remove only
    default spaces they administer (`Space::isAdmin()`, which includes *Manage Spaces*).
  - Added `humhub\modules\admin\jobs\ReassignGroupDefaultSpaces::$spaceIds`: the default spaces to update, `null`
    (default) for all of them. "Update Space memberships" of the group form updates only the default spaces the
    editor may manage.
  - `humhub\modules\user\models\Group::$is_protected` is no longer mass assigned by `load()` or `setAttributes()`;
    a module that protects its group assigns the attribute directly.

- **`/api/v2` controllers are rate limited by their declared scopes.** The filter
  `humhub\components\api\ApiRateLimitFilter` is attached in `BaseController::behaviors()`;
  modules need no change. A module may add policies named `<channel>.<scope>` (`token` or
  `session`, e.g. `token.calendar:write`) to the `rateLimiter` component, see
  `docs/develop/concept-rate-limiting.md`. `ScopeFilter::resolveScope()` is new.

- **File quota per group** (see [File quota](concept-file-quota.md)). `humhub\modules\file\validators\FileValidator`
  refuses a file that does not fit into the quota of the logged-in user. A module that validates uploads with it
  but does not store them as HumHub files (e.g. passes them on to an external storage) sets `checkQuota` to
  `false`. `file.total_size` holds the bytes of a file with all its variants: an implementation of
  `StorageManagerInterface` calls `File::refreshTotalSize()` after each change. `humhub\modules\file\libs\FileQuota`
  is new.

- **WebDAV at `/dav/`** (see [WebDAV](concept-webdav.md)). A module serves a Sabre collection
  there by adding a `humhub\modules\dav\components\Mount` in `dav\Module::EVENT_COLLECT_MOUNTS`,
  with a read and a write scope of its own. Core ships `sabre/dav` ^4.7 with `sabre/vobject`,
  `sabre/xml`, `sabre/uri`, `sabre/http` and `sabre/event`; a module requiring core 1.20 drops
  these from its own `composer.json`. A module's `vendor/autoload.php` registers in front of
  core's, so its copies would replace core's in every request, `/dav/` included.
  A file node implements `humhub\modules\dav\components\LockableFile`: `canLock()` tells whether
  the user may change the file. Without it the file cannot be locked, and Finder and Microsoft
  Office do not write it.
  New: `file\models\File::setStoredFileByPath()` stores a new version from a path on the local
  disk, streamed (`setStoredFile()` with an `UploadedFile` stores only real HTTP uploads).

- **Lists without a query or a conversion per row.** `humhub\models\RecordMap::getIds()` gives the
  record ids of many records at once and answers the later `getId()` calls for them from the
  per-request cache. `file\converter\PreviewImage::getLazyUrl()` is the URL of a preview without
  creating it; the download action creates it on its first request (`variant=preview-image`),
  as for the display version. `FileSerializer::file()` hands out that URL as `previewUrl`.

- **Device connections** (see [OAuth](concept-oauth.md#device-connections)). A module that
  serves a device (a network drive, a calendar app) offers a
  `humhub\modules\oauth\components\DeviceConnection` in
  `DeviceConnectionRegistry::EVENT_COLLECT_CONNECTIONS` and links its dialog
  (`DeviceConnection::getUrl()`): it shows the address and the username and creates a personal
  access token with the connection's scopes, as the device's password. Passwords a module
  handed out before can be kept as such tokens (`PersonalAccessTokenService::import()`,
  `findImported()`). `oauth_grant.issuer` is new; `allowPersonalAccessTokens` is on by
  default. `dav\Module::getMountUrl()` is the address of a mount.

- **One entity card** (see [Entity Card](../ui/entity-card.md)). The core Vue component `EntityCard`
  renders every directory card (cover `banner`, `plain`, `media` for course or product pictures or
  `none` for cards without a cover, image, stat pills, badges, title, subtitle, text, tags, actions
  footer). The image (`imageUrl`) links to the card's `url`; a stat with `clickable` is a button
  emitting `stat-click`; `tagUrl` is a string with `{tag}`; a host's `@filter-tag` listener (the
  function prop `onFilterTag`) makes the tags filter buttons. `EntityCardSkeleton` (formerly
  `CardSkeleton`) has a `banner` cover by default, like the card, and the props `cover`,
  `subtitle`, `lines`, `showTags` (formerly `tags`) and `icon`; the module card's geometry is
  `cover="plain"`. A module shows its own items (a course, a product) as `EntityCard`s from a Vue
  island, usually inside an `EntityBrowser` on its own endpoint; there is no server-rendered card.
  The marketplace's `ModuleCard` is built on it: its badges now also carry `.entity-card-badges`.

- **`UserCard` and `SpaceCard` are registered components** (`user/vue/UserCard.vue`
  `<user-card>`, formerly `PeopleCard`, and `space/vue/SpaceCard.vue`, moved out of
  `vue/components/`, as their skeletons `UserCardSkeleton` and `SpaceCardSkeleton`; the actions
  `UserCardFollowAction` and the friendship module's `UserCardFriendshipAction`). A card always
  loads the viewer's state from the page's store (batched `GET /api/v2/user/states` /
  `space/states`, on the new `createStateStore()` of `@humhub/vue`); a user card reads the
  follow/friendship flags from the JS config `user.card`, built by
  `user\Module::getCardConfig()`. The button classes are the
  design system's and fixed (`PeopleBrowser` and `SpacesBrowser` have no button classes and no
  card config of their own any more); a theme changes the buttons' look through the button
  variables. A card's tags are filter buttons only where the host listens to `filter-tag`;
  elsewhere they link to the directory filtered by the tag (`tagUrl`). To show people or spaces
  on a module's page: an `EntityBrowser` on the module's endpoint (returning `GET /api/v2/user` /
  `space` items) with `<UserCard :user="item" />` or `<SpaceCard :space="item" />` in its item
  slot, and in the PHP widget or view `VueExtensions::register($view,
  VueExtensions::USER_CARD)` (or `SPACE_CARD`). Actions only that page offers for its cards (a
  ⋮ menu to sort or remove them) go into the cards' scoped `actions` slot (the card actions'
  context: `user` / `space`, `state`, …), after the extension slot's — not into
  `user.card-actions` / `space.card-actions`, which every page with the cards shows.

- **New hook `humhub\components\VueExtensions::register(View $view, string $area)`**: a page
  that shows an area of islands calls it; it triggers `VueExtensions::EVENT_REGISTER` (a
  `humhub\events\VueExtensionsEvent` with `view`, `area`, `is()`) once per view and area, and the
  modules extending the area register their bundles and config there. Core areas:
  `VueExtensions::USER_CARD` and `SPACE_CARD` (the directories and every page with these cards)
  and `COMMENT` (the comment section and popup), and `PAGE` (every page, for a module that loads
  its bundle everywhere); a module's own area is `<module-id>.<name>`.
  A module adding a `user.card-actions` or `space.card-actions` entry subscribes to it instead
  of `PeopleBrowser::EVENT_INIT` / `SpacesBrowser::EVENT_INIT`, so its action also shows on the
  other pages with these cards; a module adding to `comment.links`, `comment.addons` or the
  `comment.controls` menu loads its bundle on `VueExtensions::COMMENT` instead of
  `WallEntryControls::EVENT_INIT`, which covers comments outside the stream too (see
  [Loading the bundle](ui-js-vuejs-extensions.md#loading-the-bundle-vueextensions)).

- **`humhub.log` skips the status message for a `client.Response` flagged `statusShown`.** The
  client sets the flag on a `429` after showing the rate limit message itself, so
  `log.error(response, true)` only logs to the console for it.

- **The pages without a session have landmarks and a heading** (sign in, sign up, password recovery,
  registration, maintenance). The auth layout (`user/views/layouts/main.php`) puts the content into
  `<main id="main-content">`, the target of the skip link, and the footer menu into a `<footer>`; a theme
  that overrides the layout should do the same. The panel title is the page's `<h1>`, and the site name
  above the panel without a logo (`#app-title`) is a `div.h1` instead of an `<h1>`; a theme that styles
  `h1#app-title` should select `#app-title`. The fields have a real `<label>` instead of a text above them
  plus `aria-label`, the registration form fills in with `autocomplete` (`username`, `email`,
  `new-password`), and `HForm` knows the element type `email`.
- **An input is described by its hint and its error message:** `humhub\widgets\form\ActiveField` gives the
  error container the id `{input id}-error` (unless `errorOptions['id']` is set) and adds it to the input's
  `aria-describedby`, next to an existing value. It is left out where the field renders no error. A hint gets
  the id `{input id}-hint` (unless `hintOptions['id']` is set) and comes first in `aria-describedby`, as in the
  Vue form fields; since a hint is often set after the input (`->textInput()->hint()`), the field adds it to
  the rendered input in `render()`. The richtext editor takes the description of its field.
- **Markup for screen readers** (WCAG 1.3.1, 4.1.2, 4.1.3). A theme that overrides one of these views or
  styles the old structure should follow:
  - The menu column of the space and profile layouts (`.layout-nav-container`) is a `div` instead of an
    `<aside>` named "Sidebar": the menu in it is the `<nav>`, and the sidebar on the right is the page's one
    "Sidebar" (`space/views/space/_layout.php`, `user/views/profile/_layout.php`).
  - A comment list is a feed of its comments only: its "Show more" links (`.showMore`) are siblings of
    `.comment` inside `.comment-container`, so `.comment-container .showMore` selects them.
  - The header search names its field, the results of a provider are a `role="group"` named by the
    provider's title, and `.dropdown-search-status` (a `role="status"` region) reads out the counts
    (`widgets/views/metaSearch.php`, `metaSearchProvider.php`).
  - The status bar reads its messages out through two regions that are there before a message
    (`role="status"`, `role="alert"`); the toast itself has no live role.
  - The richtext editor is a `role="textbox"` with `aria-multiline`, named by the label of its field or else
    by its placeholder; a disabled one has `aria-disabled`. `options.attributes` of the editor widget
    still wins.
  - The text of a neutral badge is `$badge-color: var(--hh-secondary-fg)`, which reads on its fill.
  - The message of the error page is its `<h1>` (`h1.h2`, `h1.h6` on the login required page), the
    dashboard has a visually hidden `<h1>`, and the subtitle of a profile header is left out when it is
    empty.
  - The heading of a stream entry is an `<h2 class="h4 wall-entry-title">` (was `h4`), the line below it a
    `div.h5.wall-entry-meta` (was `h5`), and the heading of a comment an `<h3 class="h4 comment-heading">`
    (was `h4`). The Bootstrap classes keep the look; style them by these classes.
  - The name in the header of a space or profile (`containerProfileHeader.php`) is the page's `<h1>`
    unless the page has a `humhub\widgets\PageHeader`: its title is the `<h1>` then
    (`PageHeader::VIEW_PARAM_H1`), and the name a `div.h1`. The subtitle is a `div.h2` instead of an `h2`.
    Style them by `.h1` and `.h2`.
  - The notifications are a list (`ul[role="list"] > li > a`); `.hh-list` styles `> ul > li > a` as a row
    like `> a`.
  - The close control of the header search is a `<button id="dropdown-search-close">` named "Close"
    instead of a bare icon.
  - The avatar next to the linked name of its author (stream entry header, comment) is out of the tab
    order (`tabindex="-1"`): one tab stop per author. It stays in the accessibility tree, with its online
    status.
  - The online status on a user image (`.user-online-status`) is a `role="img"`, so its name ("Online",
    "Offline") is read; a bare `span` can't have one.
  - `humhub\widgets\GridView` gives every header cell `scope="col"`, unless the column's `headerOptions` set
    one.
  - The labels inside an `.input-color-group` (a colour field next to a name or title) are visually hidden
    instead of `display: none`, so they name their fields again; the colour field had no other name. A view
    with a visible label above the group for one of the fields drops that field's inner one (`->label(false)`),
    as the space name in `space/widgets/views/spaceNameColorInput.php`.
  - The dialog of the richtext editor (`prompt.openPrompt()`: link, image, table, audio, video) is a modal
    `role="dialog"` named by its title, its labels are linked to the fields, Tab stays inside and Escape returns
    the focus. It takes `translate` (`(text) => context.translate(text)`) for the labels and the buttons, which
    were English. The mention and emoji suggestions are a named `role="listbox"` (on the `<ul>`) of
    `role="option"`s, and the editor points to the current one (`aria-activedescendant`).
  - The initials of a space without an image are decoration (`aria-hidden`, `space\widgets\Image` and
    `SpaceImage.vue`); the link around a space image is named by the space (`aria-label`, unless `linkOptions`
    set one).
  - A picker over a `<select>` without a `<label>` takes the select's `aria-label` as its name.
    `humhub\libs\DropDownGridColumn` takes `ariaLabel` (a string, or a callable with the arguments of
    `renderDataCellContent()`) for each dropdown; the permission grid names them after the permission. Its
    `htmlOptions['class']` is added to `editableCell form-control` instead of being glued to it.
  - `humhub\modules\admin\grid\CheckboxColumn` shows a set flag as a check mark and both states as text for
    screen readers ("Yes", "No"), instead of a disabled checkbox without a name. With `disabled = false` it
    still renders a checkbox, named by the column's label.
  - The icon-only links of `humhub\widgets\bootstrap\LinkPager` (first, previous, next, last page) carry
    their name as visually hidden text. Their icons are `chevron-left-pipe`, `chevron-left`, `chevron-right`
    and `chevron-right-pipe`.
  - A CodeMirror field (`CodeMirrorInputWidget`) takes the label and the description of its textarea.
  - The profile fields on the "About" page are a description list (`<dl>`, the value a `<dd>` instead of
    a `div.field-value`).
  - `.nav-scroller` is `position: relative`, so what is positioned inside it (the visually hidden number of
    a waiting dot) no longer widens the page. A picker in a table cell gives up the default width of its
    input below the `sm` breakpoint.
- **The focus stays where the keyboard user is** (WCAG 2.4.3).
  - Tab and Shift+Tab go round the controls of the topmost open dialog, legacy and Vue (`UiModal`) alike
    (`humhub.ui.focus.trap()`, wired by `humhub.ui.modal`; `ui.focus.controls()` lists what Tab reaches).
    Bootstrap's own trap stays off (`data-bs-focus="false"`). Something a dialog opens outside of itself
    keeps the focus when it is a `role="dialog"` (the editor's dialog, now also the emoji picker, named
    "Emoji picker"). The dead Bootstrap 3 `enforceFocus` override is gone. A focus left in a dialog below
    the topmost one is pulled into the topmost. A radio group is one stop, its checked radio, as for Tab.
  - `UiModal` focuses the enabled `[autofocus]` element in it when it opens, otherwise the dialog, and hands the
    focus back through `humhub.ui.focus.restore()` (a trigger in a closed dropdown goes to the dropdown's
    toggle). The comment's delete dialog focuses "Cancel".
  - The confirmation dialog (`ui.modal.confirm()`) focuses "Cancel" when it opens. A dialog is focused on
    `shown` only when no control in it holds the focus yet.
  - The like button is one `<a role="button">` that changes its class (`like` / `unlike`), icon and text,
    and toggles with Space, instead of two links swapped by `v-if`.
  - `StreamEntry.loader()` moves a focus in the entry's menu to the entry before it hides the menu, so the
    reloaded entry gets it (visibility, lock comments, …).
  - The editor's full screen button is a toggle (`aria-pressed`, title translated); in full screen Tab
    goes round the editor's toolbar and text (a link in the text is no stop of its own), Escape leaves it and
    focuses the button (after a list of suggestions is closed). That Escape no longer reaches a dialog around
    the editor, which stays open.
- **Inputs have a border of 3:1, links in running text are underlined** (WCAG 1.4.11, 1.4.1).
  - `--hh-input-border-color` (`$hh-input-border-color`, `-dark`; `#949494`, dark `#6d6d6d`) is the line
    darkened to 3:1 on the fill of an input. Bootstrap's `$input-border-color` points to it (instead of
    `--bs-secondary-bg`), and so do the border of a checkbox and a radio, `$form-check-input-border` and
    `$form-switch-color` (the knob of a switch that is off). The header search field keeps its grey fill
    and takes that border too. A theme with its own field border should reach 3:1 on the field too.
  - `--hh-border-color-strong` (`$hh-border-color-strong`, new in this cycle) is removed. Its lines and
    fills take `--bs-border-color` (`#ddd` instead of `#d7d7d7`), the border of an input
    `--hh-input-border-color`. The former `$background3` (`--hh-background3`) now stands for `$border-color`.
  - A link in rendered rich text, a `<p>`, a `.form-text` or an `.alert` is underlined, except the controls
    in `$hh-link-underline-exclude` (formerly `$hh-high-contrast-link-exclude`, which high contrast uses as
    well).
- **New: date range filter.** `humhub\components\listing\filters\DateRangeFilter` filters a list
  by a period, one parameter `from..to` (ISO dates of the viewer's days, an open end left empty:
  `period=2026-01-01..`); on a `QueryListBuilder` it applies itself to a datetime `column`, else an
  `apply` callback gets `['from' => ?string, 'to' => ?string]` (`DateRangeFilter::bounds($range,
  $context)` gives it in the system time zone, the days taken in the time zone of the
  `ListContext`'s user, the system's for a guest). Its definition is the new core `FilterBar` type `daterange` (two
  date fields, From and To), so data tables and entity browsers show it like any other filter:
  `new DateRangeFilter('period', column: 'email_log.created_at', definition: ['label' => …])`.

- **Picker filters suggest before anything is typed.** `SpaceFilter`, `UserFilter` and
  `TopicFilter` take `suggest` (`fn(ListContext $context, int $limit): int[]`, the ids worth
  suggesting, the most relevant first; `HasSuggestions`). A list answers them through an endpoint
  of its own (`FilterableList::suggestions()`) and names it in `suggestionsUrl()`, which becomes
  the definition's `props.suggestionsUrl`; `PickerFilterControl` requests it when the empty field
  first gets the focus. The `user` and `space` filter controls no longer lead with an icon, the
  `topic` one shows a star per topic instead of a colour dot.
- **One placeholder colour:** Bootstrap's `$input-placeholder-color` (`var(--hh-input-placeholder-color)`) for
  every `::placeholder`, a select's "nothing chosen" and the richtext editor's placeholder; it was
  `--hh-text-color-soft3` for text fields and the icon colour for selects.
- **Two text colours, every colour derived** (see [Design tokens](concept-design-tokens.md), "Derivation"):
  - Text that has to be read is the body colour (`--bs-body-color`) or the strong colour. Muted text
    (`--bs-secondary-color`, `.text-body-secondary`, `.text-muted`) has the body colour (`#555`, dark `#ddd`) instead
    of `#767676` (`#bbb`): it reads on every surface. `--bs-tertiary-color` (`.text-body-tertiary`) is for a disabled
    item only (`#aaa`, dark `#808080`); a module that sets readable text in it takes `--bs-secondary-color`.
  - The placeholder has its own token `--hh-input-placeholder-color` (`#757575`, dark `#898989`), lighter than a
    value and 4.5:1 on the field. A module styling a placeholder with `--bs-secondary-color` takes it.
  - The text colours are checked against the surfaces, also the ones a theme sets: `$body-color`,
    `$body-emphasis-color`, `$body-secondary-color`, `$hh-input-placeholder-color`, `$code-color` and
    `$hh-{color}-fg` pass `hh-readable()` after the theme's variables. `$hh-{color}-fg` also reads on the colour's own
    subtle fill (accent as text: `#176e7b` instead of `#197684`), and the status text (`--bs-{color}-text-emphasis`)
    on its fill. `hh-readable($color, $background, $min-ratio)` takes a list of backgrounds.
  - The body, strong and muted text read on every surface text is drawn on, `$hh-text-surfaces` (`-dark`): the
    fill of a hovered item, the subtle fills, `$hh-accent-bg-soft` and `$mark-bg`. A theme's light body colour is
    darkened until it reads on an alert too.
  - `--hh-text-color-soft2` and `--hh-text-color-soft3` point to `--bs-secondary-color` instead of the disabled grey
    `--bs-tertiary-color`: modules use them for text that has to be read. `MailStyleHelper::getTextColorSoft2()`
    returns the muted text colour (`#555555` instead of `#aeaeae`).
  - The tinted backgrounds are their colour mixed into the surface, in both modes: the subtle fill and border of
    each theme colour (`$primary-bg-subtle` …, 20 % and 40 %), `$hh-accent-bg-soft` (8 %, `#edf5f6`) and `$mark-bg`
    (20 %). On white the subtle fills are Bootstrap's; in the dark mode they are lighter than a card instead of
    almost black.
  - `--hh-code-bg` and `$hh-code-bg` are removed: inline code takes `--hh-accent-bg-soft`.
  - `ThemeHelper::getAllVariables()` (and `Theme::variable()`) resolve what the core derives also where a theme
    sets it, so a mail gets the checked colours; a core colour comes as `#rrggbb` (`#555555`, not `#555`).
- **A theme colour as text is `--hh-{color}-fg`**, not `var(--bs-{color})`: the colour itself
  where it reaches 4.5:1 (`$hh-fg-contrast-ratio`) on the surfaces, otherwise a darker shade, a
  lighter one in the dark mode. `.text-{color}` and `.link-{color}` (`primary`, `accent`,
  `secondary`, `info`, `success`, `warning`, `danger`) use it; the core's `color: var(--bs-accent)`
  and the like do too. A module that writes a theme colour as text should switch, e.g.
  `color: var(--bs-accent)` → `color: var(--hh-accent-fg)`. The new Sass function
  `hh-readable($color, $background, $min-ratio: 4.5)` works out such a shade into the variables
  `$hh-{color}-fg` and `$hh-{color}-fg-dark`, which a theme can set. `.text-{color}` comes from
  `$utilities-text-colors`, so `.text-opacity-*` no longer applies to it. The outline buttons and
  `.btn-ghost-danger`, `.dropdown-item-danger` take the shade too. A mail link in the primary
  colour is `MailStyleHelper::getLinkColor()` instead of `getColorPrimary()`. The former
  `.link-{color}` fallback to the emphasis colour in `_utilities.scss` (without effect since the
  cascade layers) is removed.
- **The text on a theme colour as a fill reaches 4.5:1:** `$min-contrast-ratio` is `4.5`, Bootstrap's default
  and WCAG AA for normal text, instead of `3`. `color-contrast()`, the `$hh-{color}-contrast` variables
  (`--hh-{color}-contrast`, `.text-bg-{color}`), the buttons and `ScssHelper::getColorContrast()` take white only
  where it reaches that ratio, black otherwise. The default `$secondary`, `$info`, `$success`, `$danger` and
  `$accent` are darkened just enough to keep white text (`#767676`, `#0474e3`, `#438417`, `#d43e54`,
  `#1b8291`), and the muted text `$body-secondary-color` reaches 4.5:1 on `$body-bg` (`#767676`). A theme with
  mid-tone colours of its own gets black text on them; to keep white it darkens the colour, or sets
  `$min-contrast-ratio: 3`, below AA.
- **The theme colours are stored as deviations from the theme only:** a colour of *Administration →
  Appearance → Theme* equal to the theme's own is not stored, so it keeps following the theme, also to
  another theme chosen in the form. The `useDefaultTheme{Color}Color` settings and
  `ThemeSettingsForm::defaultAttribute()` are removed (a migration drops the settings; a colour kept at
  its "Default" is dropped with them). A colour is
  edited with the new `humhub\widgets\form\ColorInput` widget (`ColorInput.vue`, `ColorField.vue`
  in Vue forms): the browser's own colour picker as the swatch beside a hex field. The `light` and
  `dark` colours are no settings any more: `$light` (the neutral button) is derived from `$body-bg`,
  `$dark` is the theme's; `ThemeSettingsForm::COLORS` lists the nine remaining ones.
- **The surfaces are derived from `$body-bg`** (and `$body-bg-dark`), which can be set in
  *Administration → Appearance → Theme*: `$hh-page-bg`, `$body-tertiary-bg`, `$body-secondary-bg`
  and `$border-color` (and their `-dark` variables, plus
  `$hh-topbar-bg-dark`) are mixed from it. The defaults are unchanged, except the dark mode's page: `#161616` instead of black. A theme that sets
  `$body-bg` gets a page that follows it; to keep a fixed one, it sets `$hh-page-bg` too.
  `ThemeVariables::get()` returns such derived variables as the `#rrggbb` they compile to.
  `ThemeSettingsForm::colorAttribute()` names a hyphenated colour in camel case
  (`body-bg-dark` → `themeBodyBgDarkColor`).
- **One keyboard focus ring:** `:focus-visible` draws `outline: var(--bs-focus-ring-width) solid
  var(--bs-focus-ring-color)` with `outline-offset: var(--hh-focus-ring-offset)` on everything the
  keyboard reaches (2px in `--hh-accent-fg`, 2px outside the control; 3px in `--bs-emphasis-color` in
  high contrast), instead of the former `outline: none` and a ring per component. The SCSS mixin
  `hh-focus-ring($inset: false)` draws it; inset for a box that clips or a row that fills its box.
  Bootstrap's box-shadow rings stay off (`$focus-ring-box-shadow: none`, and `.btn` sets
  `--bs-btn-focus-box-shadow` to nothing). A module's own `:focus-visible` rule (`outline: 0` plus
  `box-shadow: 0 0 0 2px var(--bs-accent)` and the like) can go; a surface in another colour
  redefines `--bs-focus-ring-color` (the top bar: `--hh-topbar-color`). A text field shows the ring
  after Tab only: `ui.appearance` keeps `data-hh-input-modality` (`keyboard` after Tab, `pointer`
  after a click; `keyboardModality()`) on `<html>`, and `_form.scss` draws the ring instead of the
  glow unless it is `pointer`. Removed: `$item-browser-focus-ring`, `$item-browser-focus-ring-inset`;
  the mixins `listGroupItemActiveOrFocus` and `mobileListGroupItemActiveOrFocus` are
  `listGroupItemActive` and `mobileListGroupItemActive` (a focused entry no longer looks active).

- **Emojis are Unicode text, rendered by the Noto Color Emoji font** (see [Emojis](internals-emoji.md)).
  The editor stores the emoji character instead of a `:name:` shortcode, and `RichTextEmojiExtension`
  converts shortcodes of older texts on output, conversion and save. Removed without replacement:
  - `humhub\libs\EmojiMap` and `RichTextEmojiExtensionMatch`; `RichTextEmojiExtension` no longer
    extends `RichTextContentExtension`. `RichTextEmojiExtension::convertEmojiToUtf8()` stays.
  - Twemoji: `Yii::$app->params['twemoji']`, the JS config `ui.richtext.prosemirror.emoji.twemoji`
    and `ui.richtext.emoji.url`, the images in `@humhub/resources/img/twemoji/` and
    `@humhub/resources/img/emoji/`.
  - The editor's `emoji` node (`<img class="emoji">`), the `emojiQuery` mark and the chooser's CSS
    classes `.humhub-emoji-chooser`, `.atwho-emoji-entry`, `[data-emoji-category]`, `.emoji-nav`,
    `.emoji-nav-item`.
  - The unused view `widgets/views/richTextEditor.php`.

  To show emojis, output the text; to offer a picker, use `humhub.richtext.openEmojiPicker()` or
  the `<emoji-picker>` element of the editor bundle. A theme that sets its own `$font-family-base`
  should keep `'HumHub Emoji'` after its text font.

- **The richtext editor is part of the core.** Its sources moved from the
  `humhub-prosemirror-richtext` npm package (dropped from `composer.json`) to
  `protected/humhub/resources/js/richtext/`; `humhub\assets\ProsemirrorEditorAsset` publishes the built
  `humhub.richtext.editor.js` instead of `@npm/humhub-prosemirror-richtext/dist/humhub-editor.js`.
  The editor's API (`window.prosemirror`/`humhub.richtext`, the `ui.richtext` module,
  `registerPlugin()`/`registerPreset()`) is unchanged; only code that loads the package's files
  by their path has to depend on `ProsemirrorEditorAsset` (or `ProseMirrorRichTextAsset`)
  instead. See [Richtext editor](internals-richtext-editor.md).

- **Font Awesome 4 replaced by Tabler Icons.** `humhub\widgets\Icon` renders
  `<i class="ti ti-<name>">` through the new `humhub\components\icon\TablerIconProvider`, and Tabler
  names (https://tabler.io/icons) are the canonical icon names from now on — `Icon::get('pencil')`,
  `Icon::get('settings')`, `Icon::get('star-filled')` for a filled variant. `Icon::getNames()` returns
  the names of the installed package. Font Awesome is no longer shipped.

  - **Keeps working unchanged in 1.20 and 1.21:**
    - Raw `<i class="fa fa-<name>">` markup in PHP, JavaScript and views — the compatibility
      stylesheet `css/icon-legacy.css` (loaded by `humhub\assets\IconAsset`, part of `AppAsset`)
      renders every Font Awesome 4 class with the matching Tabler glyph. The size and utility
      classes `fa-fw`, `fa-xs` … `fa-10x`, `fa-spin`, `fa-pull-left/right` are covered as well;
      `fa-stack`, `fa-ul`, `fa-li`, `fa-rotate-*`, `fa-flip-*` and `fa-border` are not.
    - Font Awesome 4 names passed to `Icon::get()`, `->icon()` of the Bootstrap widgets, `'icon' =>`
      of menu entries, `Module::ICON`, `getIcon()` of content types and stored in the database —
      `humhub\components\icon\LegacyIconMap` translates them, `fa-` prefixes are stripped.
    - `FontAwesomeAsset::register()` and `Icon::get('x', ['lib' => 'fa'])`.
  - **Breaks immediately:**
    - Theme SCSS and custom SCSS styling `.fa` on icons rendered by the core — they carry `ti` now,
      style `.ti` instead. Raw markup of your own keeps its `fa` class.
    - Acceptance tests and module JavaScript that select or toggle classes such as `.fa-bell` on
      core-rendered markup, e.g. `AcceptanceTester::seeInNotifications()` now clicks `.ti-bell`.
    - `Icon::getNames()` and the `IconPicker` return and store Tabler names; a validator comparing
      a picker value against a Font Awesome list rejects every new value. A stored Font Awesome
      name is preselected as its Tabler counterpart and saved as such on the next submit.
    - A name both libraries know renders the Tabler icon, and Tabler draws it as outline where Font
      Awesome drew it solid: `star`, `user`, `trash`, `bell`, `calendar`, `caret-*`, `file`,
      `file-text`, `folder`, `folder-open`, `flag`, `heart`, `bookmark`, `circle`, `square`, `send`,
      `star-half`. Write `star-filled` where the solid look matters. A few shared names mean
      something else in Tabler: `share` is the share-nodes symbol (Font Awesome's forward arrow is
      `arrow-forward-up`), `cut` a cutting line (`scissors`), `exchange` a currency exchange
      (`arrows-exchange`), `repeat` a loop (`rotate-clockwise`), `globe` a globe on a stand (`world`),
      `glass` a wine glass, `mars`/`venus` planets (`gender-male`/`gender-female`), `wheelchair` a
      wheelchair (`disabled`), `apple` a fruit (`brand-apple`), `steam` steam (`brand-steam`),
      `id-badge` a badge (`id-badge-2`), `exclamation-circle` an inverted alert (`alert-circle`),
      `reorder` drag handles (`menu-2`), `mail-forward` a mail (`arrow-forward-up`). Raw
      `fa fa-star` markup is unambiguous and keeps the solid glyph.
    - Brand and vendor icons without a Tabler counterpart render nothing: `adn angellist buysellads
      connectdevelop dashcube delicious digg empire forumbee ge gittip gratipay ioxhost joomla jsfiddle
      leanpub linux maxcdn meanpath openid pagelines pied-piper pied-piper-alt qq ra rebel renren
      sellsy shirtsinbulk simplybuilt skyatlas slideshare stack-exchange stumbleupon
      stumbleupon-circle tencent-weibo viacoin vine yelp`.
  - **Deprecated, removed in 1.21:** `humhub\assets\FontAwesomeAsset` (an empty shim depending on
    `IconAsset`), `humhub\components\icon\FontAwesomeIconProvider` (still registered as `fa`),
    `Icon::$names` (the Font Awesome list), `Icon::$listItem`, `Icon::$border`, `Icon::listItem()`,
    `Icon::border()`, `Icon::renderList()`, `IconFactory::renderList()` and
    `IconProvider::renderList()` — none of them rendered by the Tabler provider, none used by any
    known module.
  - **Removed in 1.22:** `css/icon-legacy.css` and `LegacyIconMap`. They stay one release line
    longer than the shims because they carry third-party modules and data stored in databases.
  - The most common renames — the complete table is `LegacyIconMap::MAP`:

    | Font Awesome 4 | Tabler | | Font Awesome 4 | Tabler |
    |---|---|---|---|---|
    | `cog`, `cogs`, `gear` | `settings` | | `times`, `close`, `remove` | `x` |
    | `pencil` | `pencil` | | `trash-o` | `trash` |
    | `edit`, `pencil-square-o` | `edit` | | `check-circle-o` | `circle-check` |
    | `times-circle-o` | `circle-x` | | `plus-circle` | `circle-plus` |
    | `minus-circle` | `circle-minus` | | `info-circle` | `info-circle` |
    | `exclamation-triangle` | `alert-triangle` | | `exclamation-circle` | `alert-circle` |
    | `question-circle-o` | `help-circle` | | `globe` | `world` |
    | `envelope-o` | `mail` | | `comment-o` | `message-circle` |
    | `comments-o` | `messages` | | `bell-o` | `bell` |
    | `bell-slash-o` | `bell-off` | | `eye-slash` | `eye-off` |
    | `unlock`, `unlock-alt` | `lock-open` | | `user-o` | `user` |
    | `group` | `users` | | `clock-o` | `clock` |
    | `calendar-o` | `calendar` | | `tachometer`, `dashboard` | `dashboard` |
    | `bars`, `navicon`, `reorder` | `menu-2` | | `ellipsis-h` / `ellipsis-v` | `dots` / `dots-vertical` |
    | `angle-down` / `-up` / `-left` / `-right` | `chevron-down` / `-up` / `-left` / `-right` | | `angle-double-*` | `chevrons-*` |
    | `caret-down` (solid) | `caret-down-filled` | | `arrow-circle-right` | `circle-arrow-right-filled` |
    | `arrows-h` / `arrows-v` | `arrows-horizontal` / `arrows-vertical` | | `arrows-alt`, `expand` | `arrows-maximize` |
    | `paper-plane`, `send` | `send-filled` | | `paper-plane-o`, `send-o` | `send` |
    | `mail-reply`, `reply`, `undo` | `arrow-back-up` | | `mail-forward`, `share` | `arrow-forward-up` |
    | `share-alt` | `share` | | `external-link` | `external-link` |
    | `floppy-o`, `save` | `device-floppy` | | `print` | `printer` |
    | `file-o` | `file` | | `file-text-o` | `file-text` |
    | `file-pdf-o` | `file-type-pdf` | | `file-word-o` | `file-type-doc` |
    | `file-excel-o` | `file-spreadsheet` | | `file-image-o`, `picture-o`, `image`, `photo` | `photo` |
    | `file-archive-o`, `file-zip-o` | `file-zip` | | `folder-o` / `folder-open-o` | `folder` / `folder-open` |
    | `cloud-upload` / `cloud-download` | `cloud-upload` / `cloud-download` | | `upload` / `download` | `upload` / `download` |
    | `search` | `search` | | `search-plus` / `search-minus` | `zoom-in` / `zoom-out` |
    | `filter` | `filter` | | `sliders` | `adjustments` |
    | `sign-in` / `sign-out` | `login` / `logout` | | `user-plus` / `user-times` | `user-plus` / `user-x` |
    | `map-marker` | `map-pin-filled` | | `thumb-tack` | `pin` |
    | `mobile`, `mobile-phone` | `device-mobile` | | `desktop` / `laptop` / `tablet` | `device-desktop` / `device-laptop` / `device-tablet` |
    | `bar-chart`, `bar-chart-o` | `chart-bar` | | `line-chart` / `pie-chart` / `area-chart` | `chart-line` / `chart-pie` / `chart-area` |
    | `thumbs-up` / `thumbs-o-up` | `thumb-up-filled` / `thumb-up` | | `star` / `star-o` | `star-filled` / `star` |
    | `heart` / `heart-o` | `heart-filled` / `heart` | | `circle-o`, `circle-thin` | `circle` |
    | `dot-circle-o` | `circle-dot` | | `check-square-o` / `square-o` | `square-check` / `square` |
    | `lightbulb-o` | `bulb` | | `wrench` | `tool` |
    | `magic` | `wand` | | `flash`, `bolt` | `bolt` |
    | `github`, `facebook`, `twitter`, `linkedin`, `google`, … | `brand-github`, `brand-facebook`, … | | `usd`, `eur`, `gbp`, … | `currency-dollar`, `currency-euro`, `currency-pound`, … |

  - **Migrating a module** — this is what `/humhub:refactor-modules` does per repository:
    1. Replace raw `<i class="fa fa-<name>">` in PHP with `Icon::get('<tabler name>')`, in
       JavaScript templates with `ti ti-<tabler name>`, and class toggles such as
       `toggleClass('fa-caret-down')` with the Tabler class — `ti-caret-down-filled` here, so the
       look stays.
    2. Replace Font Awesome names in every icon hand-over (`Icon::get()`, `->icon()`, `'icon' =>`,
       `Module::ICON`, `getIcon()`, `$defaultIcon` properties) with Tabler names from the table.
    3. Change `.fa` selectors in the module's SCSS, LESS and CSS to `.ti`, `.fa-<name>` to
       `.ti-<tabler name>`, and `font-family: FontAwesome` glyphs to `tabler-icons` codepoints.
    4. Adjust test selectors.
    5. Replace an own icon list (custom-pages' `PageIconSelect`, devtools' `iconSelect.php`) with
       `Icon::getNames()` or the `IconPicker`.
    6. Tabler names do not exist on a 1.19 core, so the switch is a breaking change for the module:
       `develop` branch, next minor version, `humhub.minVersion` `1.20`, CHANGELOG entry referencing
       the core change. A module that wants to keep supporting 1.19 stays on Font Awesome names —
       they render through the map until 1.22.

- **HumHub now serves from a `public/` directory.** The web server's document root belongs on
  `<installation root>/public`; everything beside it - `protected/`, `uploads/`, `themes/`, the
  Composer and npm metadata, the `.env` file - is meant to stay out of reach of the web server.
  The entry script is `public/index.php`.

  `@webroot` follows the document root, which is what Yii assigns it during bootstrap anyway, and
  the new `@root` alias names the installation root:

  | Before | After |
  |---|---|
  | `@webroot` (installation root) | `@root` |
  | `@webroot/uploads` | `@root/uploads` |
  | `@webroot/themes` | `@themes` (unchanged, now resolving outside the document root) |
  | `@webroot/assets` | unchanged - it resolves into `public/assets` |

  Both `.htaccess` files are now shipped ready to use instead of as `.htaccess.dist` templates -
  there is no renaming step any more, and forgetting it can no longer leave the installation
  directory exposed. The one in the installation directory maps every request into `public/`, so a
  document root that cannot be moved is protected too. Local edits to either file are overwritten
  on update; host-specific configuration belongs in the virtual host.

  Audit every `@webroot` in your module. If it points at something the web server should serve,
  it is still correct; if it points at anything else, it now names a directory below `public/`
  that does not exist.

  - **Themes are unaffected unless they opt out of publishing.** `Theme::$publishResources`
    defaults to `true`, so theme resources are published into the assets mount and reachable as
    before. A theme configured with `publishResources = false` falls back to `@web/themes/...`,
    which no longer resolves to anything the web server serves.

  - **The old entry script keeps working for now.** An `index.php` remains in the installation
    root, marks itself deprecated through the `HUMHUB_LEGACY_ENTRY_SCRIPT` environment variable
    and delegates to `public/index.php` without redirecting. While it is in use, `@web` is
    prefixed with the path from the entry script to `public/`, so assets are loaded from
    `/public/assets/...`. Both the deprecated entry script and an installation root that is
    reachable over HTTP are reported under Administration -> Information -> Prerequisites and
    in the incomplete-setup warning on the admin dashboard. The script will be removed in a
    future version.

    Legacy mode is never inferred from paths - managed hosting runs its own entry scripts and
    path layouts, where such a guess would be wrong. Only the shipped script declares itself.
    For layouts in which `public/` is not below the entry script, `HUMHUB_PUBLIC_URL` sets the
    URL the document root is reachable under.

- **The local configuration directory moved to `<installation root>/config`**, beside the `.env`
  file. `@config` resolves there instead of to `protected/config`, so anything addressed through
  the alias - translation overrides under `@config/messages`, view overrides under `@config/views`,
  a path a module builds from it - follows on its own. A module that spelled out `@app/config` or
  `protected/config` does not, and has to be changed.

  `protected/config/{common,web,console,dynamic}.php` are still loaded when they exist, with the
  new directory merged on top, so installations keep working across the update. None of the local
  configuration files is shipped any more - all four are optional, and the new directory holds only
  `common.example.php`, `web.example.php` and `console.example.php`.

  `params.dynamicConfigFile` names whichever `dynamic.php` is in effect and is an absolute path
  now rather than an alias; `Yii::getAlias()` on it stays correct. A migration moves an existing
  file into the new directory, and until it has been moved the old path stays in effect so that
  nothing writes a second one.

  The new `humhub\services\ConfigDirectoryService` answers where both directories are, what is left
  in the old one and which dynamic configuration is in use. Administration -> Information ->
  Prerequisites reports leftovers.

- **New `@logs` alias** for the directory the application log is written to: `@runtime/logs` by
  default, relocatable through `HUMHUB_ALIASES__LOGS` like the configuration directory through
  `HUMHUB_ALIASES__CONFIG`. A module that writes a log file of its own should put it under `@logs`
  rather than `@runtime/logs`, so it follows the environment as well.

- The `web` module is gone. Its PWA part moved in the change above; the security part - the
  headers and the Content Security Policy - is now applied by `humhub\components\Response`
  itself and configured on that component.

  | Removed | Replacement |
  |---|---|
  | `humhub\modules\web\Module` (module id `web`) | - |
  | `humhub\modules\web\Events` | - |
  | `humhub\modules\web\security\helpers\Security` | `humhub\components\Response::getNonce()`, `humhub\helpers\Html::getNonce()` |
  | `humhub\modules\web\security\helpers\CSPBuilder` | - (the policy is configured as a plain header string) |
  | `humhub\modules\web\security\models\SecuritySettings` | `humhub\components\Response::$defaultHeaders` |
  | `humhub\modules\web\security\controllers\ReportController` | `humhub\controllers\CspReportController` |
  | `humhub\modules\web\security\helpers\CspReport` | `humhub\components\CspReport` |
  | Route `web/security-report` | `csp-report/index` |
  | `Security::CSP_VIOLATION_RELOAD_INTERVAL` | - |
  | i18n category `WebModule.base` | - |

  - **Configuration moved** from the module to the response component, as a flat map of header
    name to value. The `csp` section with its per-directive arrays, the `csp-report-only`
    section and the separate `nonce` switch are all gone:

    ```php
    // config/web.php - before
    'modules' => [
        'web' => [
            'security' => [
                'headers' => ['X-Frame-Options' => 'sameorigin', ...],
                'csp' => ['nonce' => true],
            ],
        ],
    ],

    // config/web.php - after
    'components' => [
        'response' => [
            'defaultHeaders' => [
                'X-Frame-Options' => 'sameorigin',
                'Content-Security-Policy' => "... script-src {{ nonce }} 'self' ...",
            ],
        ],
    ],
    ```

    The map is not limited to security headers - any header can be configured there. Entries are
    applied as **defaults**: a header an action set itself is left alone.

    A header value may contain `{{ nonce }}`, replaced with the nonce of the current session,
    and `{{ reportUri }}`, replaced with the URL of the report endpoint. **A header containing
    `{{ nonce }}` is what turns nonce support on** - there is no separate switch any more, so
    the two can no longer contradict each other. Reports are only logged when a header actually
    points at the endpoint through `{{ reportUri }}`.

    To send a policy in report-only mode, add `Content-Security-Policy-Report-Only` to the same
    map; both header names are treated alike. This replaces `web.enableCspReportOnly` and
    `web.cspReportOnly` of 1.19.2. In that header `{{ reportUri }}` carries `disposition=report`,
    so its violations are logged as warnings, enforced ones as errors. The `{{ reporting }}`
    placeholder of 1.19.2 is gone; use `report-uri {{ reportUri }}`.

  - **The policy now reaches every HTML response.** It used to be applied on
    `Controller::EVENT_BEFORE_ACTION` for non-AJAX requests, with an `instanceof` exclusion list,
    which left error pages without a policy - the error handler clears the response before
    rendering one. Headers are applied in `Response::prepare()` instead, and whether a
    `Content-Security-Policy` is sent is decided by the response `Content-Type`: HTML documents
    get one, JSON and JavaScript responses do not. A module that renders HTML from an AJAX
    action now gets a policy where it previously got none; inline scripts in it need a nonce,
    which `humhub\helpers\Html` applies to every `<script>` tag it renders.

  - **Removed the automatic page reload on CSP violation** (`CSP_VIOLATION_RELOAD_INTERVAL` and
    the `securitypolicyviolation` listener in `humhub.client.js`). It reloaded the page - losing
    unsaved input - on *any* `script-src` violation, not only on the obsolete nonce it was meant
    to paper over. Its original trigger was fixed at the root in #7312. The nonce is no longer
    reset on login either, so it stays valid for the lifetime of a session; this is what made
    already-open tabs break after a re-login elsewhere.

  - `humhub\helpers\Html::nonce()` and `Html::setNonce()` are unchanged. New:
    `Html::getNonce()` returning the raw value, and `null` outside a web request.

- The PWA part of the `web` module moved into the core namespace and was consolidated into a
  single controller and two services. The public URLs `/manifest.json` and `/offline.pwa.html`
  are unchanged, and the service worker keeps answering at `/sw.js` besides its new URL `/sw-js`
  (since 1.19.4) — installed apps keep working — but every class and internal route behind them
  is new.

  | Removed | Replacement |
  |---|---|
  | `humhub\modules\web\pwa\controllers\ManifestController` | `humhub\controllers\PwaController::actionManifest()` |
  | `humhub\modules\web\pwa\controllers\ServiceWorkerController` | `humhub\controllers\PwaController::actionServiceWorker()` |
  | `humhub\modules\web\pwa\controllers\OfflineController` | `humhub\controllers\PwaController::actionOffline()` |
  | `humhub\modules\web\pwa\widgets\LayoutHeader` | `humhub\services\PwaService::registerHeadTags()` |
  | Route `web/pwa-manifest/index` | `pwa/manifest` (`PwaService::ROUTE_MANIFEST`) |
  | Route `web/pwa-service-worker/index` | `pwa/service-worker` (`PwaService::ROUTE_SERVICE_WORKER`) |
  | Route `web/pwa-offline/index` | `pwa/offline` (`PwaService::ROUTE_OFFLINE`) |
  | i18n category `WebModule.pwa` | `base` |

  - **Extending the service worker changed.** `ServiceWorkerController::$baseJs` and
    `$additionalJs` are gone; the controller is no longer an extension point. Modules now handle
    `humhub\services\ServiceWorkerService::EVENT_BUILD_SCRIPT` and append to the
    `humhub\events\ServiceWorkerScriptEvent` they receive:

    ```php
    // config.php — before
    ['humhub\modules\web\pwa\controllers\ServiceWorkerController', Controller::EVENT_INIT, [Events::class, 'onServiceWorkerControllerInit']],

    // config.php — after
    [ServiceWorkerService::class, ServiceWorkerService::EVENT_BUILD_SCRIPT, [Events::class, 'onBuildServiceWorkerScript']],
    ```

    ```php
    // Events.php — before
    public static function onServiceWorkerControllerInit($event): void
    {
        $event->sender->additionalJs .= $js;
    }

    // Events.php — after
    public static function onBuildServiceWorkerScript(ServiceWorkerScriptEvent $event): void
    {
        $event->append($js);
    }
    ```

    **Warning:** an unmigrated module does not fail — its handler is registered on a class that
    no longer exists and is simply never called, so the module's service worker logic silently
    disappears from `/sw.js`. Audit every event handler registered on a `humhub\modules\web\pwa`
    class.

  - The manifest lost its (undocumented) extension point along the way: `ManifestController`
    exposed a public `$manifest` array and fired `Controller::EVENT_INIT`, so a module could
    append members to it. `PwaService::getManifest()` has no equivalent event. No known module
    used it; if you need one, please open an issue.

  - **Removed** `humhub\modules\web\Module::$enableServiceWorker`. The flag never only disabled
    the service worker — it also stripped `display`, `start_url` and the color members from the
    manifest — and is replaced by the application parameter `pwa.enabled`:

    ```php
    // config/common.php — before
    'modules' => ['web' => ['enableServiceWorker' => false]],

    // config/common.php — after
    'params' => ['pwa' => ['enabled' => false]],
    ```

    Read it through `humhub\services\PwaService::isEnabled()`. As an environment variable:
    `HUMHUB_CONFIG__PARAMS__PWA__ENABLED=0`.

  - The `web` module itself still exists and continues to provide the security headers and CSP
    handling; only its PWA part moved.

- **The form part of the `ui` module moved into the core namespace.** 1.19 had already moved
  `ActiveForm`, `ActiveField`, `ContentHiddenCheckbox`, `ContentVisibilitySelect` and
  `SortOrderField` out of `humhub\modules\ui\form\widgets` into `humhub\widgets\form`; the
  remaining widgets follow them now, which also removes the last reason for core classes such as
  `humhub\widgets\form\ActiveField` and `humhub\widgets\bootstrap\FormTabs` to reach back into a
  module.

  | Before | After |
  |---|---|
  | `humhub\modules\ui\form\widgets\BasePicker` | `humhub\widgets\form\BasePicker` |
  | `humhub\modules\ui\form\widgets\JsInputWidget` | `humhub\widgets\form\JsInputWidget` |
  | `humhub\modules\ui\form\widgets\MultiSelect` | `humhub\widgets\form\MultiSelect` |
  | `humhub\modules\ui\form\widgets\DatePicker` | `humhub\widgets\form\DatePicker` |
  | `humhub\modules\ui\form\widgets\TimePicker` | `humhub\widgets\form\TimePicker` |
  | `humhub\modules\ui\form\widgets\DurationPicker` | `humhub\widgets\form\DurationPicker` |
  | `humhub\modules\ui\form\widgets\IconPicker` | `humhub\widgets\form\IconPicker` |
  | `humhub\modules\ui\form\widgets\CodeMirrorInputWidget` | `humhub\widgets\form\CodeMirrorInputWidget` |
  | `humhub\modules\ui\form\assets\CodeMirrorAssetBundle` | `humhub\assets\CodeMirrorAssetBundle` |
  | `humhub\modules\ui\form\interfaces\TabbedFormModel` | `humhub\interfaces\TabbedFormModel` |

  - **Every old name stays available as a deprecated subclass** (and, for `TabbedFormModel`, a
    deprecated interface extending the new one). **The shims are removed in 1.21** — migrate during
    the 1.20 cycle. Checking an object against an old name does not work, see *References to a
    deprecated shim class have to be changed* below.

  - Note for `DatePicker`, `TimePicker` and `DurationPicker`: these were moved *into*
    `humhub\modules\ui\form\widgets` from `humhub\widgets` in 1.19. A module that has not migrated
    yet can go straight from `humhub\widgets\DatePicker` to `humhub\widgets\form\DatePicker`.

  - The deprecated `CodeMirrorAssetBundle` is a subclass, so Yii registers it under its own name.
    A page that registers both the old and the new bundle emits the CodeMirror script tags twice.
    Register only one of them.

  - **Removed** `humhub\modules\ui\form\validators\IconValidator` without replacement. It was
    added in a single commit, never used by the core or any known module, and validated against
    `Icon::$names` — three lines that are easier written inline than kept as public API.
- **Removed the unused `ContainerImageSet` widget** and the asset bundle, JavaScript and CSS that
  belonged to it. The widget was added in 2019 and never rendered anywhere — neither by the core
  nor by any known module — so it is dropped rather than carried along as the `ui` module is taken
  apart.

  | Removed | Replacement |
  |---|---|
  | `humhub\modules\ui\content\widgets\ContainerImageSet` | - |
  | `humhub\modules\ui\content\assets\UiImageSetAsset` | - |
  | JS module `ui.imageset` | - |
  | CSS classes `.ui-imageset-*` | - |

  A module that renders its own markup with those CSS classes has to ship the styles itself; a
  module that extends the widget has to bring its own copy.

- **The icon part of the `ui` module moved into the core namespace.** `Icon` joins the other core
  widgets, and the three provider classes behind it — which no module and no other core class ever
  referenced — become components.

  | Before | After |
  |---|---|
  | `humhub\modules\ui\icon\widgets\Icon` | `humhub\widgets\Icon` |
  | `humhub\modules\ui\icon\components\IconFactory` | `humhub\components\icon\IconFactory` |
  | `humhub\modules\ui\icon\components\IconProvider` | `humhub\components\icon\IconProvider` |
  | `humhub\modules\ui\icon\components\FontAwesomeIconProvider` | `humhub\components\icon\FontAwesomeIconProvider` |
  | i18n category `UiModule.icon` | `base` |

  - **Every old name stays available as a deprecated subclass**, and `IconProvider` as a deprecated
    interface extending the new one. **The shims are removed in 1.21** — `Icon::get()` alone appears
    well over a hundred times across the module ecosystem, so migrate during the 1.20 cycle. In most
    modules it is one `use` line per file. Checking an object against an old name does not work, see
    *References to a deprecated shim class have to be changed* below.

  - **The icon alias map moved out of the module into an application parameter.** It used to live
    on the module as `iconAlias` and was read through `Module::getModuleInstance()->getIconAlias()`
    — the last thing in the core that needed the `ui` module class at all:

    ```php
    // config/common.php - before
    'modules' => ['ui' => ['iconAlias' => ['edit' => 'pen']]],

    // config/common.php - after
    'params' => ['icon' => ['alias' => ['edit' => 'pen']]],
    ```

    As an environment variable: `HUMHUB_CONFIG__PARAMS__ICON__ALIAS__EDIT=pen`. The defaults are
    unchanged and shipped in `protected/humhub/config/common.php`; resolution is now
    `humhub\widgets\Icon::resolveAlias()`, and a name the map does not cover is still used as
    given.

    **`humhub\modules\ui\Module::$iconAlias` and `getIconAlias()` are gone.** An installation that
    configured `modules.ui.iconAlias` has to move the values. Since the `ui` module itself was
    removed further down this page, the old section is not rejected either - nothing reads the
    configuration of a module id that no longer exists, so it is ignored silently and the defaults
    apply again.

  - The one string of the `UiModule.icon` category — a log warning about an unregistered icon
    provider — moved to `base` with its translations in the 27 languages that had one.

- **The menu part of the `ui` module moved into the core namespace**, flattened into a single
  namespace: the entry classes and the menu widgets that carry them now live side by side.

  | Before | After |
  |---|---|
  | `humhub\modules\ui\menu\widgets\Menu` | `humhub\widgets\menu\Menu` |
  | `humhub\modules\ui\menu\widgets\TabMenu` | `humhub\widgets\menu\PillTabs` |
  | `humhub\modules\ui\menu\widgets\SubTabMenu` | `humhub\widgets\menu\PillTabs` (`$variant = PillTabs::VARIANT_SECONDARY`) |
  | `humhub\modules\ui\menu\widgets\LeftNavigation` | `humhub\widgets\menu\LeftNavigation` |
  | `humhub\modules\ui\menu\widgets\DropdownMenu` | `humhub\widgets\menu\DropdownMenu` |
  | `humhub\modules\ui\menu\MenuEntry` | `humhub\widgets\menu\MenuEntry` |
  | `humhub\modules\ui\menu\MenuLink` | `humhub\widgets\menu\MenuLink` |
  | `humhub\modules\ui\menu\DropdownDivider` | `humhub\widgets\menu\DropdownDivider` |
  | `humhub\modules\ui\menu\WidgetMenuEntry` | `humhub\widgets\menu\WidgetMenuEntry` |

  - **Tab menus became `PillTabs`.** `TabMenu` and `SubTabMenu` are not moved but replaced by
    `humhub\widgets\menu\PillTabs` (Bootstrap's `.nav.nav-pills`, see `docs/ui/tabs.md`); a
    `SubTabMenu` is a `PillTabs` with `$variant = PillTabs::VARIANT_SECONDARY`. The markup changes:
    `<nav class="nav-scroller"><ul class="nav nav-pills">` instead of `.tab-menu` / `.nav-tabs`.
    `$renderSingleTab` stays. A handler registered on the generic `TabMenu` class reaches every
    tab menu through the redirect below; a handler on a concrete menu class keeps working. The
    administration's section layouts (`@admin/views/layouts/user`, `space`, `setting`,
    `information`) render the section's title and tabs as a `humhub\widgets\PageHeader` above
    the content card; a view rendered into them still sits inside it, so it needs no change.
  - **Every old name stays available as a deprecated subclass. The shims are removed in 1.21** —
    migrate during the 1.20 cycle. Checking an object against an old name does not work, see
    *References to a deprecated shim class have to be changed* below.

  - **Event handlers are unaffected.** All five menu widgets are abstract and can never be an
    event sender; handlers are always registered on a concrete menu such as
    `humhub\modules\admin\widgets\AdminMenu`, whose name does not change. Where `config.php`
    mentions `Menu` at all it is as a holder of `Menu::EVENT_INIT` or `Menu::EVENT_RUN`, and the
    deprecated subclass inherits both constants, so those registrations keep working untouched.

  - **Theme view overrides have to be moved, and this is the one change here that fails
    silently.** Themed views are resolved by file path, not by class name, so a shim cannot cover
    them: an override left at the old path is simply never applied again — no error, no log entry,
    the core view is rendered instead.

    | Before | After |
    |---|---|
    | `themes/<theme>/views/ui/menu/widgets/views/tab-menu.php` | `themes/<theme>/views/humhub/widgets/menu/views/tab-menu.php` |
    | `themes/<theme>/views/ui/menu/widgets/views/sub-tab-menu.php` | `themes/<theme>/views/humhub/widgets/menu/views/sub-tab-menu.php` |
    | `themes/<theme>/views/ui/menu/widgets/views/left-navigation.php` | `themes/<theme>/views/humhub/widgets/menu/views/left-navigation.php` |
    | `themes/<theme>/views/ui/menu/widgets/views/dropdown-menu.php` | `themes/<theme>/views/humhub/widgets/menu/views/dropdown-menu.php` |

    Check every theme you maintain for a `views/ui/menu/` directory.

  - A menu that points `$template` at the shipped views directly has to follow the alias:
    `@ui/menu/widgets/views/dropdown-menu.php` becomes
    `@humhub/widgets/menu/views/dropdown-menu.php`.
- **Removed the unused `ItemDrop` model** for drag-and-drop reordering.

  | Removed | Replacement |
  |---|---|
  | `humhub\modules\ui\helpers\models\ItemDrop` | - |

  It was added in 1.4 and never used by the core or by any known module, and as shipped it could
  not have worked: `save()` calls `$this->moveItemIndex()`, a method the class does not define —
  the resulting `Error` was caught by its own `catch (Throwable)`, logged, and reported as a
  failed save. Two more leftovers point the same way: `run()` and `loadModel()` read `$this->id`
  while the class declares `$modelId`, and `getSortOrder()` uses variable-variable syntax
  (`$model->${$this->sortOrderField}`) where a property access was meant.

  The class was extracted from the `wiki` and `infoscreen` modules, where the method is called
  `moveItemIndex()`; the rename to `run()` never reached the caller. Both modules — and `tasks`
  and `meeting` — still carry their own reordering models and are unaffected. A module that does
  extend this class needs to bring its own copy; correcting the four defects above first is
  advisable.

- **The remaining widgets of the `ui` module moved into the core namespace.**

  | Before | After |
  |---|---|
  | `humhub\modules\ui\widgets\BaseImage` | `humhub\widgets\BaseImage` |
  | `humhub\modules\ui\widgets\CropImage` | `humhub\widgets\CropImage` |
  | `humhub\modules\ui\widgets\CounterSet` | `humhub\widgets\CounterSet` |
  | `humhub\modules\ui\widgets\CounterSetItem` | `humhub\widgets\CounterSetItem` |
  | `humhub\modules\ui\widgets\DirectoryFilters` | `humhub\widgets\DirectoryFilters` |

  - **Every old name stays available as a deprecated subclass**, `DirectoryFilters` as a deprecated
    abstract one. **The shims are removed in 1.21.** Checking an object against an old name does not
    work, see *References to a deprecated shim class have to be changed* below.

  - The three views move with them, so a widget pointing `$template` or `render()` at them has to
    follow: `@ui/widgets/views/counterSetHeader` and
    `@humhub/modules/ui/widgets/views/directoryFilter[s]` become `@humhub/widgets/views/…`. No
    theme in the ecosystem overrides these views.

  - `DirectoryFilters` stays a top-level widget rather than moving next to the filter widgets of
    `humhub\modules\ui\filter`. The two are unrelated implementations: `DirectoryFilters` extends
    `humhub\components\Widget` directly and drives the directory pages (spaces, people, content
    search, marketplace), while the `filter` widgets build the stream filter panel. The `filter`
    part of the module is untouched for now.

- **The filter part of the `ui` module moved into the core namespace.** The widgets keep their
  own namespace next to the form and menu widgets; the two abstract models join
  `humhub\models`, and the asset joins the other core bundles.

  | Before | After |
  |---|---|
  | `humhub\modules\ui\filter\widgets\FilterInput` | `humhub\widgets\filter\FilterInput` |
  | `humhub\modules\ui\filter\widgets\FilterBlock` | `humhub\widgets\filter\FilterBlock` |
  | `humhub\modules\ui\filter\widgets\FilterPanel` | `humhub\widgets\filter\FilterPanel` |
  | `humhub\modules\ui\filter\widgets\FilterNavigation` | `humhub\widgets\filter\FilterNavigation` |
  | `humhub\modules\ui\filter\widgets\CheckboxFilterInput` | `humhub\widgets\filter\CheckboxFilterInput` |
  | `humhub\modules\ui\filter\widgets\CheckboxListFilterInput` | `humhub\widgets\filter\CheckboxListFilterInput` |
  | `humhub\modules\ui\filter\widgets\RadioFilterInput` | `humhub\widgets\filter\RadioFilterInput` |
  | `humhub\modules\ui\filter\widgets\DropdownFilterInput` | `humhub\widgets\filter\DropdownFilterInput` |
  | `humhub\modules\ui\filter\widgets\TextFilterInput` | `humhub\widgets\filter\TextFilterInput` |
  | `humhub\modules\ui\filter\widgets\DatePickerFilterInput` | `humhub\widgets\filter\DatePickerFilterInput` |
  | `humhub\modules\ui\filter\widgets\PickerFilterInput` | `humhub\widgets\filter\PickerFilterInput` |
  | `humhub\modules\ui\filter\models\Filter` | `humhub\models\filter\Filter` |
  | `humhub\modules\ui\filter\models\QueryFilter` | `humhub\models\filter\QueryFilter` |
  | `humhub\modules\ui\filter\assets\FilterAsset` | `humhub\assets\FilterAsset` |

  - **Every old name stays available as a deprecated subclass. The shims are removed in 1.21** —
    migrate during the 1.20 cycle. Checking an object against an old name does not work, see
    *References to a deprecated shim class have to be changed* below.

  - The filter machinery landed in the core rather than in the `stream` module even though the
    stream filter panel is its only consumer inside the core. It carries no knowledge of streams,
    and two of its outside consumers are not streams at all: the `mail` inbox sidebar builds on
    `QueryFilter`, and the task search page of `tasks` extends four of the input widgets. Filing
    it under `stream` would have made those depend on the stream module.

  - **Removed three views that nothing rendered:** `streamTopicPicker`, `topicFilterBlock` and
    `contentTypeFilterBlock`. They were the only place where the filter code reached into the
    `topic` and `content` modules, and no core class or known module referenced them — neither
    literally nor through the `view` property of a filter widget.
    `WallStreamFilterNavigation` builds its topic and content-type blocks from ordinary
    `PickerFilterInput` instances. A module that set one of the three as its `view` has to bring
    its own copy.

  - `humhub.ui.filter.js` moved to `protected/humhub/resources/js/humhub/` and `FilterAsset`
    follows the core convention (`@humhub/resources`). The JavaScript module id `ui.filter` is
    unchanged, so `require('ui.filter')` keeps working, and a module that registers `FilterAsset`
    needs no change beyond the new class name.

- **The `ui` module is gone.** Its seven folders moved into the core namespace over the changes
  above; what is left of the module itself — `Module`, `Events`, `config.php`, `module.json`, the
  message catalogues and the test suite — is removed with this change.

  | Removed | Replacement |
  |---|---|
  | `humhub\modules\ui\Module` (module id `ui`) | - |
  | `humhub\modules\ui\Events` | - |
  | Alias `@ui` | `@humhub` |
  | i18n category `UiModule.base` | `base` |
  | i18n category `UiModule.form` | `base` |
  | i18n category `UiModule.markdownEditor` | `base` |

  - **The deprecated class names keep working.** `humhub\` is autoloaded from the `@humhub` alias,
    not through a module registration, so the 42 deprecated subclasses under
    `humhub\modules\ui\{filter,form,icon,menu,widgets}` still resolve with the module gone. They
    are removed in 1.21, and the directory disappears with them.

  - **Configuration under `modules.ui` is no longer accepted** and raises an unknown-property
    error. The only setting that ever lived there was `iconAlias`, replaced by the `icon.alias`
    application parameter in the icon change above.

  - `Yii::getAlias('@ui/…')` now throws. No known module used it.

  - **The `UiModule.*` translation categories have no fallback**, unlike the classes. A module
    that still calls `Yii::t('UiModule.base', …)` (or `.form`, `.markdownEditor`, `.icon`) fails
    with `InvalidConfigException: Unable to locate message source for category 'UiModule.base'`
    when the string is rendered, and `message/extract-module` aborts with `Could not find/load
    requested module: ui`. Switch to `base` if the module requires 1.20; a module that still
    supports 1.19 should use its own category instead, because in 1.19 the strings are not yet
    in `base`.

  - The 39 strings of the three categories moved into `base` with their translations. Where a
    string already existed in `base` the existing translation was kept; this affects one string,
    `Collapse`, whose wording now follows the core catalogue in Arabic, French, Italian, Dutch,
    Slovak and Swedish.

  - The module's test suite moved into the core suite, so `grunt test --module=ui` no longer
    exists. `ThemeHelperTest` and `TabbedFormTest` keep their names under
    `humhub\tests\codeception\unit\{helpers,widgets}`; the module's `ThemeTest` became
    `ThemePublishTest` because the core suite already has a `ThemeTest` covering path mapping, and
    its single SCSS test joined the existing `ScssHelperTest`.

- **`humhub\assets\FilterAsset` no longer depends on `humhub\modules\topic\assets\TopicAsset`.**
  The dependency moved to `humhub\modules\content\assets\StreamAsset`, where it belongs:
  `humhub.ui.filter.js` requires only `ui.widget` and `util` and has no relationship to topics,
  while it is `WallStreamFilterNavigation` — in the content module — that configures a
  `PickerFilterInput` with `TopicPicker`.

  Nothing changes about the scripts a page loads: `TopicAsset` is registered by the core bundle
  directly, and the transitive dependency closure of `CoreBundleAsset` is identical before and
  after. Only a module that registers `FilterAsset` on its own *and* renders a topic picker has
  to register `TopicAsset` itself now.

- **References to a deprecated shim class have to be changed — the shims only cover code that
  creates or extends the old class.** Every class moved in this cycle (`ui` and `stream` module)
  stays available under its old name as a deprecated *subclass* of its replacement, while the core
  itself only creates instances of the replacement. So with an old name:

  - **Keeps working:** `new Old()`, `Old::widget()`, other static calls and constants,
    `class MyClass extends Old`, and an event registered on `Old` in `config.php` (redirected, see
    below).
  - **Fails for every object the core creates:** `$object instanceof Old` and
    `is_a($object, Old::class)` are **always `false`, silently**; a parameter or return type `Old`
    throws a `TypeError`.

  The `instanceof` case is the dangerous one, because nothing reports it. An event handler that is
  still reached through the redirect, but checks its sender against the old name, simply does
  nothing any more — e.g. the news module's stream filter:

  ```php
  use humhub\modules\stream\models\StreamQuery; // old name: the check below is never true

  public static function onStreamQueryBeforeFilter($event)
  {
      if ($event->sender instanceof StreamQuery) {
          $event->sender->addFilterHandlers([ReadNewsStreamFilter::class]);
      }
  }
  ```

  **Replace every old name in your module during the 1.20 cycle, not only the ones in
  `config.php`.** Searching the module for `humhub\modules\ui\` and `humhub\modules\stream\`
  finds all of them; in most files it is one `use` line.

- **An event registered on a deprecated shim class is now redirected to its replacement.**
  `Event::trigger()` walks the parents of the sender upwards. A deprecated shim is a *subclass*
  of the class that replaced it, so a handler registered on the shim was never reached once the
  core instantiated the new class — the registration failed silently: no error, no log entry, the
  handler simply stopped running. This affected every `config.php` that named a class moved out of
  the `ui` module in this cycle, and would have affected the stream classes below.

  `ModuleManager` now maps such a class onto its parent before calling `Event::on()` and logs a
  warning naming the module, so those registrations keep working while the shims exist. Only the
  namespaces of dissolved modules are inspected, so no event class of an unrelated module is
  autoloaded for it.

  The redirect only makes sure the handler is called. Checks inside the handler against an old
  class name still fail, see above. The redirect disappears with the shims in 1.21. Migrate the
  event configuration during the 1.20 cycle; the warning in the application log tells you which
  registrations are affected.

- **The `stream` module is gone.** It had no controllers and no routes, and everything in it was
  content-specific — the queries build on `ActiveQueryContent`, the filters filter content, and
  the stream entry widgets already lived in the content module. The dependency even ran backwards:
  `ActiveQueryContent` and `ContentSearchService` read `showDeactivatedUserContent` off the stream
  module. It is dissolved into `content`.

  | Before | After |
  |---|---|
  | `humhub\modules\stream\actions\*` | `humhub\modules\content\actions\*` |
  | `humhub\modules\stream\models\*StreamQuery` | `humhub\modules\content\models\stream\*` |
  | `humhub\modules\stream\models\filters\*` | `humhub\modules\content\models\stream\filters\*` |
  | `humhub\modules\stream\widgets\StreamViewer` | `humhub\modules\content\widgets\stream\StreamViewer` |
  | `humhub\modules\stream\widgets\WallStreamFilterNavigation` | `humhub\modules\content\widgets\stream\WallStreamFilterNavigation` |
  | `humhub\modules\stream\helpers\StreamHelper` | `humhub\modules\content\helpers\StreamHelper` |
  | `humhub\modules\stream\events\StreamResponseEvent` | `humhub\modules\content\events\StreamResponseEvent` |
  | `humhub\modules\stream\assets\StreamAsset` | `humhub\modules\content\assets\StreamAsset` |
  | `humhub\modules\stream\Module` (module id `stream`) | - |
  | i18n category `StreamModule.base` | `ContentModule.base` |
  | i18n category `StreamModule.filter` | `ContentModule.filter` |
  | alias `@stream` | `@content` |

  - **Every old class name stays available as a deprecated subclass. The shims are removed in 1.21**
    — migrate during the 1.20 cycle. Checking an object against an old name does not work, see
    *References to a deprecated shim class have to be changed* below. Stream query filters and
    stream event handlers typically check `$event->sender instanceof StreamQuery`; with the old
    `use` line such a check is never true.

  - **`Yii::$app->getModule('stream')` returns `null` and cannot be shimmed.** The four module
    properties moved to the content module under the same names:

    ```php
    // before
    Yii::$app->getModule('stream')->streamSuppressQueryIgnore[] = News::class;

    // after
    Yii::$app->getModule('content')->streamSuppressQueryIgnore[] = News::class;
    ```

    `streamExcludes`, `streamSuppressQueryIgnore`, `streamSuppressLimit` and
    `showDeactivatedUserContent` are all configured on `content` now. An installation that sets
    them in `config/common.php` has to move them from the `stream` key to the `content`
    key. A module cannot work around this with a proxy module: `$module->streamSuppressQueryIgnore[]`
    is an indirect modification, which is lost through `__get()`.

  - **The database setting moved and was renamed.** `stream.defaultSort` becomes
    `content.defaultStreamSort` — the name the space module already uses for the same thing. A
    migration in the content module carries the existing value over; per-space and space-module
    defaults were never stored under `stream` and are untouched.

  - **`@stream` no longer resolves.** A widget pointing `$view` at
    `@stream/widgets/views/wallStreamFilterNavigation` has to use
    `@content/widgets/stream/views/wallStreamFilterNavigation`. This one throws rather than failing
    silently.

  - **Theme view overrides have to be moved, and this is the one change here that fails silently.**
    Themed views are resolved by file path, so a shim cannot cover them: an override left at the old
    path is simply never applied again — no error, no log entry, the core view is rendered instead.
    Both views of the two moved widgets are affected:

    | Before | After |
    |---|---|
    | `themes/<theme>/views/stream/widgets/views/wallStream.php` | `themes/<theme>/views/content/widgets/stream/views/wallStream.php` |
    | `themes/<theme>/views/stream/widgets/views/wallStreamFilterNavigation.php` | `themes/<theme>/views/content/widgets/stream/views/wallStreamFilterNavigation.php` |

    The stream entry views were already in the content module and do not move.

  - **The deprecated `StreamAsset` is a subclass, so Yii registers it under its own name.** A page
    that registers both the old and the new bundle emits the stream scripts twice. Register only
    one of them.

  - The JavaScript module ids (`stream`, `stream.Stream`, `stream.wall`, …) are unchanged; only
    the files moved, to `@content/resources/js`.

  - The two migrations moved into the content module, where they always belonged — both of them
    alter the `content` table. The migration history records the class name, not the path, so
    nothing runs again on an existing installation.

  - The module's test suite moved into the content suite, so `grunt test --module=stream` no
    longer exists. `StreamQueryTest` joins the content unit tests, `StreamCest` and `TopicCest`
    the content acceptance tests.

- **The theming component stores its state in two settings instead of ~152.**

  | Before | After |
  |---|---|
  | `theme` — absolute base path | `theme` — theme name, e.g. `HumHub` |
  | `themeParents` — JSON array of absolute paths | gone, part of `theme.state` |
  | `theme.var.<Theme>.<key>` — one row per variable | gone, part of `theme.state` |

  A module reading the `theme` setting directly now gets a name; resolve it with
  `ThemeHelper::getThemeByName()`. The new `humhub\services\ActiveThemeService` is the single
  place that resolves the active theme — it keeps the resolved path, the parent chain and the
  SCSS variables in the `theme.state` setting and validates them against the theme name, the
  system revision, the custom SCSS and the modification time of every `scss/variables.scss` in
  the theme tree. Call `ActiveThemeService::flush()` if your module replaces a theme's
  `scss/variables.scss` without advancing its modification time — for example by unpacking an
  archive with stored timestamps.

  An installation that pins `theme` through fixed settings
  (`HUMHUB_FIXED_SETTINGS__BASE__THEME`, or `params['fixed-settings']['base']['theme']`) to an
  absolute path is not migrated, because `SettingsManager::set()` silently does nothing on a
  fixed setting — such a value has to be changed to the theme name by hand.

  Removed: `ThemeVariables::SETTING_PREFIX`, `ThemeVariables::$module`, and the protected
  `ThemeVariables::ensureLoaded()`, `storeVariables()`, `getSettingKey()`, `getSettingPrefix()`,
  together with `Theme::getActiveParents()`. `Theme::variable()`, `ThemeVariables::get()`,
  `ThemeVariables::getCustom()` and `ThemeVariables::flushCache()` keep their signatures;
  `flushCache()` now drops the active theme's whole state regardless of which theme the instance
  wraps.

  `ThemeHelper::getAllVariables()` takes a second parameter `bool $includeCustomScss = true`.

  Two behavioural details that fail silently:

  - `Theme::getParents()` returns an array **keyed by theme name** for the active theme as well.
    It previously returned a numeric list in that one case and a name-keyed array otherwise; both
    paths are consistent now. Code indexing the result numerically has to be adjusted.
  - Theme variables were previously read back through the settings manager, which turned numeric
    strings into integers. They now come back as the string the SCSS file contains. A comparison
    with `===` against an integer has to be adjusted; `==` and casts are unaffected.

- Added a **describable menu entry** API (`humhub\widgets\menu\MenuEntry::describe()`) plus the
  `humhub\modules\content\vue\ContentControls` island and its
  `GET /api/v2/content/<id>/controls` endpoint — the content context menu (`WallEntryControls`)
  rendered by a client instead of the server. Purely additive: `WallEntryControls::EVENT_INIT`
  is unchanged, and it is still the way to contribute an entry.
  - **The control links of the content menu are menu entries, not widgets.** `EditLink`,
    `DeleteLink`, `PermaLink`, `PinLink`, `ArchiveLink`, `VisibilityLink`, `LockCommentsLink`,
    `NotificationSwitchLink`, `PublishDraftLink`, `ScheduleLink`, `MoveContentLink`
    (`humhub\modules\content\widgets`) and `ContentTopicButton` (topic) extend
    `humhub\widgets\menu\MenuLink` now, and describe themselves. Class names and public
    properties are unchanged, and so is how they are contributed: `WallEntryControls`
    instantiates a `MenuEntry` class given as `[Class::class, [...], [...]]` or through
    `addWidget()` directly, so the array definitions of `calendar`, `translation` and `tasks`
    (which looks for `$entry[0] === PermaLink::class`) keep working, and hiding an entry by
    class (`'prevent' => [PinLink::class]` in tasks and meeting,
    `WallStreamEntryOptions::disableControlsEntry()`) as well.
    - **Breaking**: they are no longer widgets, so `EditLink::widget([...])` and friends are
      gone (module-search found no caller), and the views `content/widgets/views/editLink.php`,
      `deleteLink.php`, `permaLink.php`, `pinLink.php`, `archiveLink.php`, `visibilityLink.php`,
      `lockCommentsLink.php` and `notificationSwitchLink.php` are removed — a theme override of
      one of them no longer applies. The rendered anchors keep their classes and
      `data-action-*` attributes; labels are HTML-encoded now.
    - **Breaking**: the `WallEntryControlLink` API these links inherited is gone from them as
      well. Code that instantiates one to read it — as `wiki` did with
      `(new MoveContentLink(['model' => $record]))->preventRender()` — fails with
      `UnknownMethodException`/`UnknownPropertyException`:

      | Before | After |
      |---|---|
      | `preventRender()` | `!isVisible()` |
      | `getActionUrl()`, `$actionUrl` | `getHtmlOptions()['data-action-url']` |
      | `$action` | `getHtmlOptions()['data-action-click']` |
      | `$options` | `getHtmlOptions()` |

      `$icon` and `$label` still read through `getIcon()` and `getLabel()`.

      A module that supports 1.19 as well cannot use either side; build the entry from the
      record directly (for moving: `$content->container` and `$content->checkMovePermission()`).
    - **Deprecated**: `WallEntryControlLink`. Extend `MenuLink` instead. A subclass keeps
      working and stays described through the new `WallEntryControlLink::toMenuLink()`, which
      the controls endpoint uses.
    - **Removed**: the `humhub\widgets\menu\DescribableWidget` interface and
      `WidgetMenuEntry::describe()`, both introduced earlier in this cycle.
      `WidgetMenuEntry::describeIdFor()` moved to `MenuEntry::describeIdFor()` (still
      callable on `WidgetMenuEntry`).
    - The content menu no longer wraps a `DropdownDivider` in a second `<li>`, and skips an
      invisible entry instead of rendering an empty one.
  - **Deprecated**: contributing a menu entry whose widget cannot describe itself. Such an
    entry is still rendered server-side and delivered as raw HTML, so nothing breaks today,
    but it cannot be conditioned, overridden or removed by a client, and every delivery logs
    a warning naming the widget class. A subclass of `WallEntryControlLink` that overrides
    `renderLink()` is deliberately in this group — converting it from the base class'
    properties would produce an empty label or a dead `#` link; making it a `MenuLink` is the
    way out. See `docs/develop/ui-js-vuejs-extensions.md`,
    "Server-described entries and `ContentControls`".
  - The Vue `DropdownMenu` entry descriptor grew `url`, `htmlOptions`, `divider` and `html`.
    Existing entries are unaffected.
  - `DropdownMenu` grew a `rootClass` prop and a `toggle` slot, both defaulting to the previous
    markup. Needed because its root is hard-coded `.nav nav-pills preferences`, which
    `_nav.scss` fills with the primary colour and positions absolutely — correct for a
    content-controls menu, wrong for a labelled dropdown button.
  - `DropdownMenu` grew `ghostToggle` and `ghostToggleClass` props: the ghost ⋮ icon button as the
    toggle. Use `ghost-toggle` instead of `toggle-class="btn btn-ghost btn-icon-only"` with a
    `dots-vertical` icon in the `toggle` slot; extra classes go into `ghost-toggle-class`.
  - **Fixed**: `_list.scss` no longer colours `a.dropdown-item` inside an `.hh-list` row. Its
    rule tied with `_nav.scss`'s menu-item colour (both 0,2,2) and won on import order, so a
    dropdown rendered inside a list was painted with the list's text colour on the menu's own
    background. Only affects anchors carrying `.dropdown-item`; ordinary row links are
    unchanged.

- Added the **Vue.js island layer** (`humhub.vue` client registry/mounter, `humhub\widgets\VueComponent`,
  `grunt build-vue` tooling) — see `docs/develop/ui-js-vuejs.md`. Purely additive; the existing
  `humhub.module` JS system is unaffected.
  - Also added the standalone core JS module `url` (`humhub.url.js`) — the client-side counterpart
    of `yii\helpers\Url::to()` for default-routed endpoints, usable from any `humhub.module()` via
    `require('url').to(route, params)`. Purely additive; `@humhub/vue`'s `url()` now delegates to it.
  - Added `humhub\components\assets\VueAssetBundle`, the base class of a module's `*VueAsset`
    bundle: it derives source path and artifact from the module the class belongs to. The module is found through the new
    `ModuleManager::getModuleIdByClass()`, which answers the id of the registered module whose
    namespace a class lives in — usable wherever a class has to be attributed to its module. Added `humhub\widgets\VueWidget`, the base class of a PHP widget
    rendering an island (`getProps()`/`getOptions()`/`getPlaceholder()` over `VueComponent`).
    Both purely additive; see `docs/develop/ui-js-vuejs-components.md`.
  - **Removed**: the `humhub\widgets\views\statusBar.php` view — `humhub\widgets\StatusBar` renders
    the `StatusBar` island directly. A theme overriding that view overrides the widget or the Vue
    component instead.
  - The publish excludes for `@humhub/resources` bundles (`scss/`, `.gitignore` — introduced
    with #8277) were never applied at runtime due to an alias comparison bug and are now
    active; `build/` is deliberately **not** excluded because the compiled `humhub-app.css`
    references it via relative `url()`.
  - **Removed**: the client-side `like` JS module (`humhub.like.js`, `like.toggleLike`) and
    `humhub\modules\like\assets\LikeAsset` — the like link is now a self-contained Vue island
    (`humhub\modules\like\vue\LikeButton.vue`, `LikeVueAsset`) that builds its own URLs and
    labels client-side. The `humhub:like:liked` DOM event is still fired on like, unchanged.
    The `likeLinkContainer_<id>` wrapper element id no longer exists — the like-user-list modal
    covers the same "who liked this" info the old title tooltip provided. Known affected: a CSS
    selector on `data-action-click="like.toggleLike"` in `cuzy-app/clean-theme` (dead selector,
    cosmetic only — see module-search results in the implementing PR).
  - Added `UserImage` (`<user-image>`) to the user module's Vue component set
    (`protected/humhub/modules/user/vue/`, `humhub\modules\user\assets\UserVueAsset`, see
    `docs/develop/ui-js-vuejs-components.md`) — a user's profile image, the Vue analog of
    `user\widgets\Image`. Purely additive; `CommentEntry.vue`'s hand-rolled avatar markup
    (img + online-status overlay) now uses it (`<UserImage v-bind="comment.author" />`),
    depending on `UserVueAsset` the same way it already depends on `LikeVueAsset` for
    `<LikeButton>`.
  - **Removed**: `humhub\modules\like\services\LikeService::generateLikeTitleText()` — it built the
    old title-tooltip text, which the Vue-island like link no longer renders; no known callers.
  - **Removed**: the `humhub\modules\like\widgets\views\likeLink.php` view file —
    `humhub\modules\like\widgets\LikeLink::run()` now returns the `LikeButton` island directly with
    no PHP view in between. Theme overrides of `like/widgets/views/likeLink.php` no longer apply;
    override the `LikeLink` widget or the `LikeButton` Vue component instead. Guests now see the
    like **count** again (non-interactive, no like/unlike controls) — restoring the pre-Vue
    behavior that an earlier iteration of this island had temporarily dropped; guest state
    (login-modal link vs. count) is driven client-side via the `isGuest`/`loginUrl` keys of the
    `user` `registerJsConfig` section (see `docs/develop/ui-js-vuejs.md`). `/like/like/info` is now
    guest-accessible (`guestAllowedActions`); content visibility is still enforced by
    `Content::canView()` in `LikeController::beforeAction()`.
  - Added core `UiModal` (`<ui-modal>`, `protected/humhub/vue/UiModal.vue`) — the first
    native, Vue-owned modal (reuses the legacy `.modal`/`.modal-dialog`/`.modal-backdrop`
    Bootstrap 5 markup/CSS so it looks identical, but owns open/close/backdrop/keyboard/
    focus/scroll-lock itself instead of wrapping `bootstrap.Modal`); see
    `docs/develop/ui-js-vuejs-components.md`. The legacy `modal.confirm()`/`modal.load()`
    bridge to `#globalModal` is unaffected and stays the mechanism for legacy (non-Vue)
    flows. (The comment island's own delete dialogs no longer use it — see the
    REST-convergence entry below.)
  - Added `UserList` (`<user-list>`) to the user module's Vue component set
    (`protected/humhub/modules/user/vue/`, `UserVueAsset`) — a generic paginated user-list
    island (any endpoint returning `{ total, users, hasMore, nextPage }`), and extracted
    `humhub\modules\user\services\UserJsonService::serialize()` (the exact shape
    `CommentJsonService::serializeAuthor()` used to build; that method now delegates here,
    payload unchanged) so both share one implementation.
  - **Replaced**: the like module's user-list modal is now Vue-native. `LikeController::actionUserList()`
    (route `like/like/user-list`) now returns the JSON `{ total, users, hasMore, nextPage }`
    shape instead of rendering `humhub\modules\user\widgets\UserListBox` into the global
    modal — module-search found no external usage of this route (the `UserListBox` widget
    itself is unaffected and still used directly by several external modules, e.g.
    `humhub/mail`, `humhub/polls`, for their own unrelated user lists). `LikeButton.vue`'s
    like-count link now opens a `<UiModal>` containing `<UserList>` instead of delegating to
    `#globalModal`. Guest access is unchanged (`user-list` was never in
    `guestAllowedActions`, only `info` was). `LikeService::getUserQuery()`'s ordering gained a
    `like.id DESC` tiebreaker after `like.created_at DESC` — the datetime column's
    one-second resolution otherwise made offset/limit pagination over ties non-deterministic
    (a liker could appear twice, or be skipped, across two "Show more" pages).
  - **Comment module rendered as a Vue island** (`<comment-section>`,
    `humhub\modules\comment\assets\CommentVueAsset`) — comments render entirely client-side
    from JSON now, fed by a new `humhub\modules\comment\services\CommentJsonService` and JSON
    actions on `CommentController`: `list` (window/cursor pagination, replaces the HTML `show`
    action), `create`/`update` (replace `post`/`edit`), `info` (single comment, `showBlocked=1`
    reveal). The server now enforces at most one nesting level on `create` (previously
    JS-only). `humhub\modules\comment\widgets\Comments`'s public API is unchanged
    (`Comments::widget(['content' => $content])`, `parentComment`, `renderOptions`,
    `viewMode`) — the legacy `object` param (`Comments::widget(['object' => $x])`, the API
    before #7917 replaced polymorphic `object` relations with `content_id`/
    `parent_comment_id`) keeps working too, restored as a compatibility mapping onto
    `content`/`parentComment` since module-search found 10 external modules still using it
    (`CommentLink::widget(['object' => $x])` likewise - 2 known callers, also kept working).
  - **Removed**: `humhub\modules\comment\widgets\Comment`, `ShowMore`, `Form`, `EditLink`,
    `CommentControls` (+ their view files, `widgets/views/comments.php`,
    `views/comment/edit.php`) and the HTML branches of `CommentController::actionShow()`
    (only the `mode=popup` branch remains, now rendering the island via `Comments::widget()`)
    / `actionPost()` / `actionEdit()` / `actionLoad()`. `humhub.comment.js` shrinks from a
    full jQuery widget module to a ~90-line bridge: `toggleComment` (same
    `data-action-click="comment.toggleComment"` target in `comment/widgets/views/link.php`,
    now dispatching a `humhub:comment:toggle` CustomEvent on the island's mount element) and
    `scrollActive`/`scrollInactive` (still wired into the comment form's `RichTextField`, see
    `CommentFormShell` below) are all that remain callable from markup; a new
    `humhub:comment:countChanged` listener keeps the wall entry's "Comment (n)" badge
    (rendered by `CommentLink`, unchanged) in sync with the island. Every other export
    (`Comment`, `Form`, `showMore`) and their prototypes are gone. `CommentAsset` (the bridge)
    stays part of `CoreBundleAsset`; the new `CommentVueAsset` is registered on demand by the widget. `CommentLink` is
    unchanged/kept (`CommentEntryLinks` and `AdminDeleteModal` are removed later in this
    same cycle, see the REST-convergence entry below) -
    islandizing `CommentLink` itself is a documented follow-up, not part of this change.
  - **Breaking for known external modules**, found via module-search while preparing this
    change (recorded here since they were not caught by an earlier "zero external consumers"
    pass that had gated the removal - module owners should audit before upgrading to 1.20):
    `humhub/reportcontent` and the private `cuzy-app/reaction` module hook
    `CommentControls::EVENT_INIT` / `CommentEntryLinks::EVENT_BEFORE_RUN` respectively to
    inject a menu entry/reaction picker into each comment's controls row. Neither class is
    instantiated anymore (comment entries render from JSON in `CommentEntry.vue`, there is no
    more per-comment PHP widget pass to hook into), so both integrations stop firing. Both
    classes are removed: a `CommentControls::class` reference still resolves to a string, but
    reading `CommentEntryLinks::EVENT_BEFORE_RUN` fatals (class not found) - such a module
    must drop the handler; entries and links of a comment are extended client-side now (the
    `comment.controls` menu, see `docs/develop/ui-js-vuejs-extensions.md`). The private
    `cuzy-app/external-websites` module's `FirstCommentForm` widget `extends Form` directly -
    this **does** fatal (class no longer exists) and needs a follow-up fix before that module
    can run against 1.20. Separately, the `cuzy-app/saas` theme's override of
    `comment/widgets/views/comments.php` (`require`s the core file) breaks since that view is
    removed - override the `Comments` widget or the new `CommentSection.vue` component
    instead.
  - New reusable **`humhub\widgets\VueFormShell`** mechanism for wrapping deep jQuery form
    widgets inside a Vue island without server-rendering per instance (see
    `docs/develop/ui-js-vuejs-interop.md`, "Form-shell pattern"): the widget owns a bare
    `ActiveForm` shell (`action => '#'`, CSRF disabled, `acknowledge => true`) and a `content`
    closure supplies whatever fields the caller needs, with every element id built from the
    literal token `__VUEFORM__` (via the `VueFormShell::id()` helper); the client
    (`LegacyFormWrapper.vue`) clones the shell per form instance (main form, an open reply form
    per comment, an edit form) by replacing the token with a unique id before mounting. The
    comment form's `humhub\modules\comment\widgets\CommentFormShell` is the reference
    composition (`RichTextField`/`UploadButton` markup) on top of this mechanism; its upload
    field now carries the generic `vueform-upload` class (the former comment-only
    `main_comment_upload` class was dropped - no known theme/module CSS targeted it) that
    `LegacyFormWrapper.vue`'s upload lookup queries.
  - `CommentJsonService`'s serialized comment shape (introduced earlier in this same
    Unreleased cycle, never part of a stable release) replaced the `messageOutput` HTML
    envelope string with the processed markdown (`message`, see `RichText::outputMarkdown()`
    and `docs/develop/ui-js-vuejs-interop.md`, "RichTextOutput"). `RichTextOutput.vue` takes a
    `message` prop instead of a single `output` HTML-string prop and fetches the message's
    oembed previews client-side before rendering: `humhub.oembed.js` `load(urls, options)`
    gained a `consent` option (posted as `consent=1`, which `OembedController::actionIndex()`
    honors by returning the confirmation prompt for a domain the viewer has not allowed
    instead of forcing the media as it does for the editor's paste preview) and a `silent`
    option. `OembedExtension` fetches the previews of a server-rendered richtext in
    `onAfterOutput()` now, so `ProsemirrorRichText::getMarkdown()` is free of per-user work.
  - **Breaking**: because that path never builds an HTML string to append anything to,
    `AbstractRichText::EVENT_AFTER_RUN` (inherited from `yii\base\Widget::EVENT_AFTER_RUN`) and
    `AbstractRichText::EVENT_AFTER_OUTPUT` never fire for a comment message serialized via
    `RichText::outputMarkdown()`/`CommentJsonService` (they still fire normally
    for every other `RichText::output()`/`RichText::widget()` call elsewhere in core, and
    `AbstractRichText::EVENT_BEFORE_OUTPUT` still fires on this path too, since
    `getMarkdown()`'s `onBeforeOutput()` extension pipeline still runs — only the two AFTER
    hooks, whose entire purpose is appending markup to an HTML string, are skipped). This is a
    deliberate, accepted consequence of rendering comments client-side from JSON, not a bug to
    be fixed by re-firing them. Known affected modules: `humhub/legal`'s consent wrapper
    (`onAfterRunRichText`, hooking `EVENT_AFTER_RUN`), `humhub/linkpreview`'s `Viewer` widget
    (hooking `EVENT_AFTER_OUTPUT`), `humhub/translator`'s translate button (hooking
    `EVENT_AFTER_RUN`), and comment-related forks in the private `cuzy-app` modules. A module
    that appended markup to richtext output this way must migrate to the Vue extension
    mechanism instead: `registerSlotComponent`/`ExtensionSlot` or `registerMenuEntry` to
    render its UI per comment, fed by the module's own API endpoint where it needs data the
    comment payload does not carry — see `docs/develop/ui-js-vuejs-extensions.md`, "Module
    data", and `docs/develop/ui-js-vuejs-interop.md`.
  - **The comment/like islands consume the platform's HTTP API** (`/api/v2`, shipped by core —
    see the API framework entry below and `docs/develop/concept-api.md`) instead of
    core-internal JSON controllers. Consequences in core:
    - **Removed**: the JSON actions of `comment\controllers\CommentController` (`list`,
      `info`, `create`, `update`, `delete` — all introduced earlier in this same Unreleased
      cycle, never released). Only the HTML routes remain (`show` popup mode,
      `perma`).
    - **Removed**: `like\controllers\LikeController` entirely, including the pre-1.19 routes
      `like/like/like`, `like/like/unlike` and the newer `like/like/info`/`like/like/user-list` —
      use `GET|PUT|DELETE /api/v2/like/<recordId>`,
      `GET /api/v2/like/<recordId>/users` and `GET /api/v2/like/states` instead. The
      legacy `like.toggleLike` client had
      already been removed earlier in this cycle (see above), so no core markup calls the
      removed routes anymore.
    - **Removed**: `comment\services\CommentJsonService`, `comment\components\SerializeCommentsEvent`
      and `user\services\UserJsonService` (all unreleased artifacts of this cycle) — serialization
      lives in the owning module's serializer (`comment\serializers\CommentSerializer`,
      `user\serializers\UserSerializer`, `like\serializers\LikeSerializer`,
      `file\serializers\FileSerializer`). The batch extension point has no successor: a
      payload carries no fields of other modules, a module serves its per-record data from
      its own endpoint (see `docs/develop/ui-js-vuejs-extensions.md`, "Module data").
      Blocked-author masking moved fully client-side (the viewer's own block list
      ships via `CoreJsConfig` `user.blockedUserIds`, also readable at
      `GET /api/v2/account/blocked-users`).
    - Added `comment\services\CommentDeleteService` (delete + optional author notification —
      extracted from the controller, shared with the API endpoint) and a `Comment` model
      validation rule enforcing the one-nesting-level constraint on every write path.
    - **Removed**: `comment\widgets\AdminDeleteModal` (+ its view
      `widgets/views/adminDeleteModal.php`), the `comment\models\AdminDeleteCommentForm`
      model and the `comment/comment/get-admin-delete-modal` route. The comment delete
      dialogs — the plain confirm AND the moderator "delete with reason + notify the
      author" mode — are one native Vue modal now
      (`comment\vue\components\CommentDeleteModal.vue`, built on `UiModal` + the
      `HumHubForm` field components), feeding the REST delete endpoint's
      `notify`/`message` parameters. That also drops the view's inline `<script>` (CSP
      nonce) and the jQuery form-scraping off `#globalModalConfirm`, so the comment island
      no longer touches the legacy modal bridge at all. Module-search found no external
      users of any of the three removed symbols; theme overrides of
      `comment/widgets/views/adminDeleteModal.php` no longer apply — override the
      `CommentDeleteModal` Vue component instead. The unrelated
      `content\widgets\AdminDeleteModal` (stream entries) is untouched.
  - **File uploads in Vue forms are native** (`UploadField`,
    `protected/humhub/vue/UploadField.vue`, see
    `docs/develop/ui-js-vuejs-forms.md`), fed by the new endpoints
    `POST /api/v2/file` and `DELETE /api/v2/file/<id>`
    (`humhub\modules\file\controllers\api\FileController`); `PATCH /api/v2/file/<id>`
    sets the description of an image (`altText`, `File::getAltText()`, also in
    `FileSerializer::file()` and `FileHelper::getFileInfos()`, which has the file's `id` too) and
    triggers `File::EVENT_AFTER_UPDATE` when it changes (`File::setAltText()`, with `metadata` as the changed
    attribute). `GET /api/v2/file?recordId=<id>` lists the attached files of a content or comment by its
    `recordId` (those shown in the stream) to whoever may see them; an edit form starts its `UploadField`
    with them and passes `removeFile` to delete one the user removes at once (the comment edit form). A
    module's own form with a `file.Preview` asks `humhub.modules.file.checkAltTexts($form)` before it
    is sent, a Vue form its `UploadField`'s `checkAltTexts()`, so the required image descriptions apply. The legacy
    `file\widgets\Upload*` widgets and `humhub.file.js` are untouched and stay the
    mechanism for server-rendered forms. Details:
    - `comment\widgets\views\commentFormShell.php` no longer renders `UploadButton`,
      `FileHandlerButtonDropdown`, `UploadProgress` or `FilePreview` — the shell is the
      richtext editor plus the (empty) `.richtext-create-buttons` row the island
      teleports its trigger and submit button into. A theme overriding that view must
      drop the upload half accordingly.
    - **Removed** from `humhub\vue\LegacyFormWrapper`: `getFileGuids()`, the upload
      reset inside `clear()`, and the `.vueform-upload` convention class it queried;
      `RichTextField` lost its `getFileGuids()` proxy with it. A shell now carries only
      widgets that have no native counterpart.
    - `file\widgets\FileHandlerButtonDropdown` gained `$itemsOnly`, which renders just
      the handlers' `<li>` entries (for a client-side upload field that owns its own
      trigger and dropdown).
    - `file\serializers\FileSerializer::file()` gained `mimeIcon` (the same icon class
      `FileHelper::getFileInfos()` ships to the legacy widgets). Purely additive.
    - **Accepted break:** a `FileHandlerCollection::TYPE_CREATE` handler that
      programmatically pushes a file into the legacy upload *widget instance* does
      nothing inside a Vue form. Its entries are still rendered (their
      `data-action-click` handlers still fire), core's own upload-by-type entries are
      handled natively, and the documented replacement for "here is an already-uploaded
      file" is a DOM event on the field:
      `element.dispatchEvent(new CustomEvent('humhub:file:attach', {detail: {files: [fileShape]}}))`.
  - **The notification dropdown and the overview page are Vue islands**
    (`NotificationMenu`, `NotificationOverview` in
    `protected/humhub/modules/notification/vue/`, `NotificationVueAsset`), fed by the new
    endpoints `GET /api/v2/notification` and `POST /api/v2/notification/mark-as-seen`
    (`notification\controllers\api\NotificationController`, shapes in
    `notification\serializers\NotificationSerializer`). A notification class contributes
    only its sentence (`asWeb()`, see "The notification system was rebuilt" below); the
    entry markup around it is rendered client-side. Details:
    - **Removed**: the client-side `notification` JS module (`humhub.notification.js`,
      `notification.NotificationDropDown`, `notification.OverviewWidget`,
      `notification.markAsSeen`) and `notification\assets\NotificationAsset` (with its
      entry in `CoreBundleAsset::STATIC_DEPENDS`). Module-search found no external users
      of any of it.
    - **Removed**: `notification\controllers\ListController` (both
      `/notification/list` and `/notification/list/mark-as-seen`),
      `notification\widgets\OverviewWidget` (+ its view),
      `notification\widgets\NotificationFilterForm` (+ its view),
      and the
      `widgets/views/overview.php` dropdown view. Zero external references to any of
      them; the API endpoints above replace the two routes.
    - `notification\widgets\Overview` (the top-menu widget) now renders the island and
      keeps `#notification_widget.btn-group`; the ids inside it
      (`#icon-notifications`, `#badge-notifications`, `#mark-seen-link`,
      `#dropdown-notifications`, `#notification_overview_list`,
      `#notification_overview_markseen`) are unchanged, so theme CSS and the product tour
      still apply. Theme overrides of the removed views no longer do — override the Vue
      components instead.
    - **Kept as the compatibility surface**: `humhub:notification:updateCount` is still
      triggered on every count change, `humhub:modules:notification:UpdateTitleNotificationCount`
      is still listened to, and the document title still adds
      `humhub.modules.mail.notification.getNewMessageCount()`. `humhub/mail` and its forks
      need no change. New: `humhub:notification:setCount` pushes a count INTO the island —
      that is how `UpdateNotificationCount` (the pjax layout addon) keeps the badge current.
    - **Deliberate UI change**: the overview page pages with a "show more" button instead
      of numbered pages (`LinkPager`), for the same reason the endpoint pages by cursor.
    - Added `space\serializers\SpaceSerializer` and `SpaceImage` (`<space-image>`,
      `SpaceVueAsset`) as the space module's first Vue component, used for the space badge
      of an entry. The Vue bridge gained `pageTitle()`, the platform's own per-page title
      state (`ui.view`), which the island needs to prefix the document title without
      accumulating its own count.
  - **The status bar is a Vue island** (`StatusBar`, `protected/humhub/vue/StatusBar.vue`),
    mounted by `humhub\widgets\StatusBar` as `<status-bar id="status-bar">`. The `ui.status`
    JS module keeps its **public API unchanged** — `success`/`info`/`warn`/`error` with the
    same signatures, plus the `humhub:modules:log:setStatus` listener — and keeps the
    messages triggered before the island mounts until it takes them (`show()`/`setHandler()`). None of the 18 modules calling
    `require('ui.status')` needs a change. Details:
    - **Removed** from `humhub.ui.status.js`: the `StatusBar` class (and its `module.statusBar`
      instance), `module.template` and `module.initState` — all internals of the jQuery
      implementation, no external users found via module-search.
    - **Messages render as text, not HTML.** The jQuery bar injected them with `.html()`.
      Entities produced by `Html::encode()`/`htmlspecialchars(ENT_QUOTES)` are still decoded
      by the façade, so a caller that pre-escapes its message text stays correct; a caller
      that passes deliberate **markup** (`<strong>…</strong>`) now sees it as text.
    - `humhub\components\View::endBody()` ships the flash message as a JSON string literal
      instead of HTML-encoding it into a JS string. Its former `&quot;` strip — needed to
      keep that literal valid — silently deleted every double quote from a flash message.
    - **The bar is a Bootstrap toast now.** Inside `#status-bar` the island renders a
      `.toast-container.position-fixed` at the bottom centre holding one `.toast` with a tone
      class (`toast-info|success|warning|danger`); icon (`.toast-icon`), message
      (`.toast-message`), details toggle (`.toast-details-toggle`) and close (`.btn-close.toast-close`)
      sit in the `.toast-body`, the details block (`.toast-details`) below it. The look is
      Bootstrap's toast (`$toast-*`, in `variables.scss` only font size and a solid background)
      plus the new `_toast.scss` (`$prev-toast`); the status bar rules left `_user-feedback.scss`.
      The full-width dark strip and the `.status-bar-*` classes are gone, and the level classes
      (`info`, `success`, `warning`, `error`) left the icon. It fades in and out with Bootstrap's
      `.fade` / `.show` / `.showing` instead of jQuery's 500 ms slide, and the auto-close pauses
      while the pointer or the focus is on the toast. Errors are announced with `role="alert"`. Acceptance tests address a message as
      `#status-bar .toast-<tone>` and its close button as `.toast-close`
      (`AcceptanceTester::seeSuccess()` and friends do).
  - **The space membership button is a Vue island** (`MembershipButton`,
    `protected/humhub/modules/space/vue/`, `SpaceVueAsset`), fed by the new endpoints
    `GET|PUT|DELETE /api/v2/space/<id>/membership`
    (`space\controllers\api\MembershipController`, shape in
    `space\serializers\MembershipSerializer`). One `PUT` covers joining, applying and
    accepting an invite, one `DELETE` covers leaving, withdrawing and declining — which
    one it is follows from the current state and the space's join policy, decided server
    side. Both answer the new state, and the island renders every state itself, including
    the request-membership dialog (a native `UiModal` + `HumHubForm`). Details:
    - `space\widgets\MembershipButton` keeps its class, `$space` and
      `EVENT_INIT`/`EVENT_CREATE`, and its presentation is now properties instead of a
      per-button option array: `$buttonClass`, `$pendingClass`, `$memberClass`,
      `$togglerClass`, `$groupClass`, `$showMemberState`, `$reloadOnJoin`. **`$options`,
      `setDefaultOptions()` and `getOptions()` are removed** rather than deprecated — the
      array carried titles, urls and `data-action-*` attributes for markup that no longer
      exists. The properties are nullable, so an `EVENT_INIT` handler supplies a default
      without overriding what the call site configured:

      ```php
      // before
      $membershipButton->setDefaultOptions([
          'requestMembership' => ['attrs' => ['class' => 'btn btn-accent btn-sm']],
          'becomeMember' => ['attrs' => ['class' => 'btn btn-accent btn-sm']],
          'acceptInvite' => ['attrs' => ['class' => 'btn btn-accent btn-sm'], 'togglerClass' => 'btn btn-accent btn-sm'],
          'cancelPendingMembership' => ['attrs' => ['class' => 'btn btn-sm btn-outline-accent']],
      ]);

      // after
      $membershipButton->buttonClass ??= 'btn btn-accent btn-sm';
      $membershipButton->togglerClass ??= 'btn btn-accent btn-sm';
      $membershipButton->pendingClass ??= 'btn btn-sm btn-outline-accent';
      ```

      Known affected: `humhub/enterprise-theme` (`Events::onInitSpaceMembershipButton()`) —
      it sets classes only, so the above is the whole migration. `cuzy-app/category-group`
      hooks `EVENT_CREATE` and subclasses the widget for its own `run()`; it touches
      neither `$options` nor the removed methods and needs no change.
    - **Removed**: `MembershipButton::sanitizeRequestOptions()` and the
      `space/widgets/views/membershipButton.php` view; `space\controllers\MembershipController`
      lost `actionRequestMembershipForm()` (`/space/membership/request-membership-form`)
      with the `views/membership/requestMembership.php` and `requestMembershipSave.php`
      views, `RequestMembershipForm::$options`, and the `requestMembershipSend()` function
      of the `space` JS module. Zero external references to any of them (module-search).
      Theme overrides of those views no longer apply — override the Vue component instead.
    - **Removed**: the web actions `space/membership/request-membership`,
      `space/membership/invite-accept` and `space/membership/revoke-membership` (with
      `MembershipController::getActionResult()`), which the island's endpoint duplicates —
      an endpoint is the one way to its transitions. Core had no callers left except the
      "Cancel Membership" entry of `space\widgets\HeaderControlsMenu`, which now calls the
      endpoint through the new `space.leave` client action (`data-action-click="space.leave"`
      with the endpoint as `data-action-url`; it reloads the page afterwards). A module that
      posts to one of these routes calls `PUT`/`DELETE /api/v2/space/<id>/membership` instead;
      module-search found none.
    - The sibling `FollowButton` (an island too, see the spaces browser below) follows a
      membership change through the `space:membership-changed` event of the `events` bridge —
      the server no longer sends `data-show-buttons`/`data-hide-buttons`.
    - **A module restricting who may join a space must guard the API controller too.**
      Membership transitions no longer go only through
      `space\controllers\MembershipController`; a guard hooked onto its
      `EVENT_BEFORE_ACTION` (as `cuzy-app/category-group` has) needs the same handler on
      `space\controllers\api\MembershipController`.
  - **The friendship button is a Vue island** (`FriendshipButton`,
    `protected/humhub/modules/friendship/vue/`, `FriendshipVueAsset`), fed by the new
    endpoints `GET|PUT|DELETE /api/v2/user/<id>/friendship`
    (`friendship\controllers\api\FriendshipController`, shape in
    `friendship\serializers\FriendshipSerializer`) — the membership button's twin, built the
    same way: one `PUT` sends a request or accepts a received one, one `DELETE` withdraws,
    denies or ends, both answer the new state. The endpoints answer `404` while the friendship
    system is disabled, like the web controller. Details:
    - `friendship\widgets\FriendshipButton` keeps its class, `$user`, `EVENT_INIT` and
      `isVisibleForUser()`, and gained the presentation properties `$buttonClass`,
      `$stateClass`, `$togglerClass`, `$groupClass`. **`$options`, `setDefaultOptions()`,
      `getOptions()` and `sanitizeRequestOptions()` are removed** (with the
      `widgets/views/friendshipButton.php` view and the request-options unit test) — the array
      carried titles, urls and `data-action-*` attributes for markup that no longer exists.
      Like the membership button the properties are nullable, so an `EVENT_INIT` handler can
      set a default with `??=` without overriding the call site. The option array allowed a
      separate class per button, the properties give the three state buttons (pending,
      received request, friends) one look — which is what both core call sites always did.
    - **Removed**: `friendship\controllers\RequestController` (the web `friendship/request/add`
      and `friendship/request/delete` actions), which the island's endpoint duplicates. Its only
      callers were the action links of the "manage friends" pages (`views/manage/*.php`), which
      render the `FriendshipButton` island per row now. A module that posts to one of these
      routes calls `PUT`/`DELETE /api/v2/user/<id>/friendship` instead; module-search found
      none.
    - **Removed**: the `relationship` action of the `content.container` JS module
      (`data-action-click="content.container.relationship"`) together with its
      `data-button-options` posting and the `data-show-buttons`/`data-hide-buttons`
      convention. It existed for the membership and friendship buttons only, both of which
      are islands now; module-search found no external users of any of the three attributes.
      `content.container.follow`/`unfollow` are removed too (see the People browser below).
    - Sending or accepting a request makes the caller follow the user; the island dispatches
      `user:friendship-changed` `{userId, state, isFollowing}` on the `events` bridge after
      every transition, and the user's `UserFollowButton` (an island too, see the People
      directory below) follows it.
  - **The activity box is a Vue island** (`ActivityBox`,
    `protected/humhub/modules/activity/vue/`, `ActivityVueAsset`), fed by the new endpoint
    `GET /api/v2/activity` (`activity\controllers\api\ActivityController`, shape in
    `activity\serializers\ActivitySerializer`). Unlike the buttons the island is the whole
    panel, not just its list: `activity\widgets\ActivityBox` renders the mount point with the
    first page inlined, the container it is scoped to and the rendered `PanelMenu` (whose
    entries modules keep contributing server-side). What an activity class contributes is
    unchanged — the payload carries its own `asWeb()` sentence, and the entry markup around it
    is rendered client-side. `#panel-activities`, `#activity-box-content.activities`,
    `div.activity-entry[data-activity-id]` and `.activity-box-entry` are unchanged, so theme
    CSS still applies. Details:
    - **Removed**: the client-side `activity` JS module (`humhub.activity.js`,
      `activity.ActivityBox`) and `activity\assets\ActivityAsset` (with its entry in
      `CoreBundleAsset::STATIC_DEPENDS`). The custom scrollbar it installed (`niceScroll`) is
      gone with it; the box scrolls natively, as its CSS always said.
    - **Removed**: `activity\controllers\ActivityBoxController` (the `/activity/activity-box/load`
      route), `activity\widgets\ActivityBox::renderActivity()`,
      `activity\services\RenderService::getWeb()` and the two view files
      `activity/widgets/views/activity-box.php` and `activity/views/layouts/web.php`. The
      controller's static `getQuery()` moved to `activity\services\ActivityListService::query()`,
      which the API and the widget share. `RenderService`'s mail representations are untouched.
      Module-search found no external users of any of it — a module rendering activities in mail
      or dispatching them through `ActivityManager` is unaffected.
    - New: `activity\live\NewActivity`, sent by `ActivityManager::dispatch()` after the
      grouping ran, for containers only (the live system routes by container and visibility).
      It carries no grouping detail: a consumer reacts by reading the list again.
  - **The space menu is a Vue island** (`SpaceChooser` and the small `SpaceChooserToggle`,
    `protected/humhub/modules/space/vue/`), fed by the new general space endpoints
    `GET /api/v2/space` and `GET /api/v2/space/states`
    (`space\controllers\api\SpaceController`, shapes in `space\serializers\SpaceSerializer`).
    The `<li>`, the button anchor and the ids theme CSS uses (`#space-menu`,
    `#space-menu-dropdown`, `#space-menu-spaces`, `#space-menu-search`) are unchanged, as is the
    markup of an entry (`[data-space-chooser-item]`, `data-space-guid`, the four relation
    attributes). What the menu shows is loaded when it is first opened, as before. Details:
    - **Removed**: the client-side `space.chooser` JS module (`humhub.space.chooser.js`, with the
      `niceScroll` scrollbar it installed) and `space\assets\SpaceChooserAsset` (with its entry
      in `CoreBundleAsset::STATIC_DEPENDS`). A module overriding functions of that JS module —
      `cuzy-app/classified-space` does — has to move to the island or ship its own.
    - **Removed** from `space\widgets\Chooser`: `$lazyLoad`, `$viewName`, `renderItems()`,
      `attachItem()`, `getLazyLoadResult()`, `getMemberships()`, `getFollowSpaces()`,
      `getViewParams()`, `getJsConfigParams()`, `configure()`, `canRun()` and
      `getNoSpaceHtml()`, together with the `widgets/views/spaceChooser.php` view. A theme
      subclassing the widget to render its own menu — `humhub/enterprise-theme` does — no longer
      has those hooks: the markup is the island's. Modules that need their own data on a space
      serve it from their own endpoint, keyed by space id (see
      `docs/develop/ui-js-vuejs-extensions.md`, "Module data").
    - **New**, in place of overriding `getNoSpaceHtml()`: `space\widgets\Chooser::$label` and
      `Chooser::$icon`, the label (also the button's accessible name) and the icon of the button
      outside a space. Defaults are unchanged ("My Spaces", `circle-dot`). A module sets them
      without subclassing, from the widget's `EVENT_CREATE`:
      `$event->config['label'] = Yii::t('MyModule.base', 'My communities'); $event->config['icon'] = 'rocket';`
      The label is plain text and is shown as given: translate it in the module.
    - **Removed**: `space\controllers\BrowseController::actionSearchLazy()` (the route
      `/space/browse/search-lazy`), which existed only to render the menu's list. `search-json`
      is untouched, including its `target=chooser` mode, and so are
      `space\widgets\SpaceChooserItem` and `Chooser::getSpaceResult()` — the space picker and
      modules (`humhub/sharebetween`, `cuzy-app/cloner`, `cuzy-app/group-advanced`) use them.
    - The menu re-reads its list when the caller's relationship to a space changes: on the
      domain events `space:follow-changed` `{spaceId, isFollowing, followerCount, canFollow}`
      (dispatched by the `FollowButton` island) and `space:membership-changed`
      `{spaceId, state}` (dispatched by the `MembershipButton` island) of the `events` bridge,
      and on `humhub:space:archived` / `humhub:space:unarchived`. Anything that keeps its own
      copy of the menu list listens for the same events.
  - **Attached files are a Vue island** (`AttachedFiles`, `protected/humhub/modules/file/vue/`,
    `FileVueAsset`). `file\widgets\ShowFiles` keeps its class, `$object`, `$active` and
    `$preview` and is now only the mount point: it serializes the record's stream files with
    `file\serializers\FileSerializer` and hands them over as props. The six modules calling
    `ShowFiles::widget(['object' => $record])` (`humhub/mail`, `cuzy-app/mail`,
    `cuzy-app/events-manager`, `cuzy-app/post-to-wiki`, `cuzy-app/survey`,
    `cuzy-app/survey-advanced`) need no change. `.hideOnEdit` is unchanged; the
    markup changed later in 1.20, see *Attached files restyled*. The
    comment island renders its attachments with the same component now, which is what the
    change is really for — the two used to be separate implementations of the same visual.
    Details:
    - **Removed**: the view `file/widgets/views/showFiles.php`. A theme overriding it has to
      move to the component (or render its own island); module-search found no override.
    - **Removed**: `humhub\widgets\JPlayerPlaylistWidget` with its `jPlayerAudio.php` view,
      `humhub\assets\JplayerAsset`, `humhub\assets\JplayerModuleAsset`, the `media.Jplayer` JS
      module (with its entry in `CoreExtensionAsset`) and the `npm-asset/jplayer` +
      `xj/yii2-jplayer-widget` composer dependencies. `ShowFiles` was the only user of any of
      it (module-search: no external ones) — **attached audio now plays in native, individually
      labelled `<audio controls>` players instead of a jPlayer playlist**, besides MP3 also for
      WAV, M4A, AAC and FLAC, and the `.jp-*` theme rules in `_file.scss`/`_comment.scss` are
      gone.
    - **Fixed**: the `excludeMediaFilesPreview` setting of the file module ("Exclude media
      files from stream attachment list", on by default for new installations) works again.
      The `file.Preview` JsWidget only added a `hiddenFile` class to those entries, and no rule
      for it has existed since the Bootstrap 5 migration, so media files stayed in the list
      below the preview grid. The files the preview grid renders are now really left out;
      media files it has no preview for (e.g. Ogg audio, AVI video) stay in the list.
    - The `file.Preview` JsWidget itself is untouched and still renders the file list of the
      upload/edit paths (`wallCreateContentFormFooter.php`, `post/edit.php`,
      `file\widgets\Upload`, `file\widgets\ActiveFileUpload`), where it doubles as the live
      preview of an in-progress upload.
    - Smaller deviations: attachment sizes are formatted client-side rather than through
      `Yii::$app->formatter->asShortSize()`, and the preview grid no longer carries a
      `post-files-<uniqueId>` id (nothing referenced it).
    - New in the API's file shape: **`downloadUrl`**, the same file with the response forcing a
      download. Purely additive. The two hints `ShowFiles` resolves per file — `viewUrl` (the
      file has a viewer beyond plain download) and `highlight` (a search hit) — are deliberately
      **not** part of it: both are caller specific, and the comment payload is cached
      caller-neutrally (see `docs/develop/concept-api.md`).
    - New helpers: `file\libs\FileHelper::getViewUrl()` (extracted from `createLink()`, whose
      output is unchanged) and `file\libs\FileHelper::isSearchHighlighted()` (moved from the
      protected `FilePreview::isHighlighed()`, which is removed).
- Added an **OAuth server in core** (new core module `oauth`, see `docs/develop/concept-oauth.md`).
  Purely additive:
  - `humhub\components\api\BaseController` gets `protected array $scopes`, the scope a bearer
    token needs per action (`*` for every other action). An API controller that serves tokens
    should declare it; without it only a `full` token reaches the endpoint.
  - Core's `TokenAuth` now precedes the methods modules contribute via
    `EVENT_COLLECT_AUTH_METHODS`; tokens it does not recognize fall through unchanged.
  - Modules can offer scopes through `humhub\modules\oauth\components\ScopeRegistry::EVENT_COLLECT_SCOPES`.
  - New `humhub\components\psr\` (PSR-7/17 bridge backed by `guzzlehttp/psr7`) for libraries that need PSR-7.
- New marker interface `humhub\components\gates\LoginVerificationGateInterface` for gates that
  verify the login itself (2FA): they are skipped in sessions established from an issued
  credential (`GateManager::SESSION_KEY_ISSUED_CREDENTIAL`, the app's WebView sessions).
  Second-factor modules should implement it.
- Added the **HTTP API framework** in `humhub\components\api\` and the first core endpoints
  under `/api/v2` — see `docs/develop/concept-api.md`. Purely additive for existing modules;
  the `humhub/rest` module and the 13 modules extending its `BaseController` keep working
  unchanged.
  - `humhub\components\api\BaseController` is the base class of a core API controller
    (`humhub\modules\<module>\controllers\api\`), declared as ordinary `urlManagerRules` in the
    module's `config.php` with the `api/v2/` prefix written out, `Format` holds the v2 value conventions
    (ISO-8601 UTC timestamps, camelCase attribute names). Serializers live in
    `humhub\modules\<module>\serializers\`.
  - Core endpoints in this release: comment window/CRUD (`comment`), like state/toggle/users
    (`like`), the caller's account and block list (`user`), file upload/delete (`file`),
    the notification list (`notification`), the caller's space membership (`space`) and the
    caller's friendship with a user (`friendship`).
  - A module may contribute authentication methods to *every* API controller by handling
    `BaseController::EVENT_COLLECT_AUTH_METHODS` (`AuthMethodsEvent`) — how the rest module
    ≥ 0.13 makes token authentication apply to core endpoints. Browser-session authentication
    ships in core (`humhub\components\api\SessionAuth`) and is opt-in **per controller**
    (`BaseController::$allowSessionAuth`, default `false`), so a module's own token-oriented
    endpoints never become reachable from a browser session.
  - Added `humhub\modules\user\components\User::$sessionAuthenticated` (set by `SessionAuth`)
    and `User::isSessionBased()`. `humhub\components\gates\GateFilter` no longer infers
    `RequestClass::Api` from `Yii::$app->user->enableSession` alone, and
    `humhub\modules\user\components\Impersonation::isActive()` no longer short-circuits on
    it: a session-authenticated API request passes the normal user gates (2FA, legal,
    onboarding) and keeps the impersonation restrictions. A module that implements its own
    API-style authentication should set the flag when it authenticates someone by their
    browser session; a module that needs to tell browser from machine clients should call
    `isSessionBased()` instead of reading `enableSession`.
  - **The API payloads are caller-neutral**: nothing in a comment or user shape depends on who
    is asking, so one serialization serves every reader (and can be cached). Consequences for
    a module reading these shapes or attaching to them:
    - `comment\serializers\CommentSerializer` no longer emits `canEdit`, `canDelete` or
      `likes`; `user\serializers\UserSerializer::short()` no longer emits `online` (nor the
      localized `imageAlt`, which `user/vue/UserImage.vue` builds itself). The replacements are
      `GET /api/v2/comment/<id>/permissions` (fetched when an entry's context menu opens) and
      `GET /api/v2/like/states?recordIds=…` (one batched request per window, `{recordId:
      {total, liked, canLike}}`).
    - Payloads carry no module data: a module's per-record data comes from the module's own
      endpoint, batched per window the way `like/states` is, see
      `docs/develop/ui-js-vuejs-extensions.md`, "Module data".
    - Added `like\serializers\LikeSerializer::statesForRecords()`/`statesByRecordId()`,
      `like\services\LikeService::countsForRecords()`/`likedRecordIds()`/`preloadState()`
      and `humhub\models\RecordMap::getByIds()` — batched building blocks for the above,
      reusable wherever many records are serialized at once (stream entries next).
    - `humhub\vue\DropdownMenu` gained an `open` event (fired from Bootstrap's
      `show.bs.dropdown`) and a `loading` prop, so a menu can load its content on demand.
    - Because the payloads are caller-neutral they are now **cached server-side**:
      `comment\services\CommentPayloadCache` wraps the serializer and is what the comment
      widget and the API read. A comment create/edit/delete retires its content's entries
      immediately (`Comment::afterSave()`/`afterDelete()`), and so does a file of a comment that is
      deleted or saved on its own (`File::EVENT_AFTER_DELETE`/`EVENT_AFTER_UPDATE`); the new `comment` module property
      `payloadCacheTtl` (default `3600`, `0` disables) only bounds how long a payload may lag
      behind data it embeds without owning — the author's display name and profile image.

- **Marketplace page rebuilt as a Vue island.** `/marketplace/browse` renders
  `humhub\modules\marketplace\widgets\MarketplaceBrowser` and does everything through
  `/api/v2/marketplace` and `POST /api/v2/module/<id>/enable` (see
  `docs/api/src/marketplace.yaml` and `module.yaml`). The page itself no longer contacts
  humhub.com; modules, categories and the version notice load after mounting.
  - **Removed:** the widgets `ModuleFilters`, `ModuleGroups`, `ModuleCard`, `ModuleStatus`,
    `ModuleControls`, `ModuleActionButtons`, `ModuleInstalledActionButtons`,
    `ModuleUpdateActionButtons` and `Settings` of `humhub\modules\marketplace\widgets` with their
    views; `services\FilterService`, `models\Module::getFilterService()`,
    `models\forms\GeneralModuleSettingsForm`, `assets\Assets` and the `marketplace` JavaScript module (`humhub.marketplace.js`);
    `OnlineModuleManager::getCategories()` (use `getCategoryList()`, which also counts the listed
    modules per category and answers `null` while humhub.com cannot be reached);
    `Events::onMarketplaceAfterFilterModules()`; the routes
    `marketplace/browse/install|enable|module-settings|toggle-community|thirdparty-disclaimer`,
    `marketplace/update/install` and `marketplace/purchase/list`.
  - **Replaced:** a module adding marketplace filters on `ModuleFilters::EVENT_INIT` registers on
    `humhub\modules\marketplace\components\ModuleList::EVENT_INIT` instead and adds one filter
    object (`$event->list->addFilter(new EnumFilter('key', values: […], apply: …, definition:
    ['label' => …]))`, see `humhub\components\listing\FilterableList` and the ready filters in
    `humhub\components\listing\filters`) instead of HTML. The filter is the parameter, its
    validation, how it narrows the list (an `ArrayListBuilder` of the modules) and the page's
    definition in one; the key is the query parameter the value travels in — on the page URL and
    to `GET /api/v2/marketplace/module`, which refuses parameters no filter claims (`422`). A
    plain restriction goes to `ModuleList::EVENT_BUILD`.
  - **Changed:** the page's URL parameters follow the API: `q` instead of `keyword`, `tag`
    instead of `tags`, plus `status`; `categoryId` and `id` keep their names. A link carrying
    `keyword` (the meta search's "all results") keeps working — `BrowseController::actionIndex()`
    redirects it to the same page with `q`, other parameters kept, an explicit `q` winning; a
    link carrying `tags` is not translated and loses its tags. The marketplace no
    longer filters `ModuleManager::filterModules()` results by the request's `categoryId`/`tags`
    (the `EVENT_AFTER_FILTER_MODULES` handler is gone); the event itself still fires, with the
    keyword search of the list. The groups (available updates, installed, not installed) are one
    grid ordered by that status. `ModuleService::update()` throws an
    `UnprocessableEntityHttpException` instead of a `ServerErrorHttpException` when humhub.com
    refuses the download of a paid module (licence expired). The checkout of a paid module
    returns to `/marketplace/browse?tag=purchased`.
  - **Deprecated**: `models\Module::marketplaceLink()`, `marketplaceImage()`,
    `marketplaceName()`. Unused now that the marketplace cards are rendered by the Vue island;
    kept as public API.
  - **New:** the list model `humhub\components\listing` (`FilterableList`, `ListFilter`,
    `ListContext`, `FilterDefinition`, the builders and the ready filters `SearchFilter`,
    `EnumFilter`, `BoolFilter`, `IdsFilter`, see "Lists" in `docs/develop/concept-api.md`),
    `marketplace\components\ModuleList`, and the core Vue components
    `PageHeader`, `FilterBar`, `FilterSelect` (a page's upper box: title, actions, filter bar)
    and `EntityBrowser`, `EntityGrid`, `EntityCardSkeleton` for entity browser pages (see
    `docs/develop/ui-js-vuejs-components.md`); `marketplace\services\MarketplaceListService`
    and `marketplace\serializers\MarketplaceModuleSerializer`; `models\Module::getBadge()`,
    `getAvailability()`, `findInstalledVersion()`, `isUpdateAvailable()`, `getUseCaseList()`
    (humhub.com's `useCases` field, listed with their module counts by the new use-case
    filter); `MarketplaceService::getPublicSettings()`/`updateSettings()`.

- **Spaces browser rebuilt as a Vue island.** `/spaces` renders
  `humhub\modules\space\widgets\SpacesBrowser` (`vue/SpacesBrowser.vue` on the core
  `EntityBrowser`) and reads everything from `GET /api/v2/space?purpose=directory`,
  `GET /api/v2/space/states` and `GET|PUT|DELETE /api/v2/space/<id>/follow` (see
  `docs/api/src/space.yaml`).
  - **Removed:** the widgets `SpaceDirectoryCard`, `SpaceDirectoryActionButtons`,
    `SpaceDirectoryIcons`, `SpaceDirectoryStatus`, `SpaceDirectoryTagList` and
    `SpaceDirectoryFilters` of `humhub\modules\space\widgets` with the views
    `spaceDirectoryCard.php`, `spaceDirectoryIcons.php` and `spaceDirectoryStatus.php`;
    `humhub\modules\space\components\SpaceDirectoryQuery`; the route `space/spaces/load-more`
    (the page no longer uses `humhub.cards.js`, which stays for the content search); the web
    actions `space/space/follow` and `space/space/unfollow` (`SpaceController::actionFollow()`/
    `actionUnfollow()`) — follow through `PUT`/`DELETE /api/v2/space/<id>/follow` instead. A theme
    overriding one of the removed views, or a module rendering one of the removed widgets, has to
    move to the island.
  - **Replaced:** a module restricting the directory's list on `SpaceDirectoryQuery::EVENT_INIT`
    registers on `humhub\modules\space\components\SpaceList::EVENT_BUILD` instead. `SpaceList`
    is the space search behind `GET /api/v2/space` — the directory, the space chooser, the meta
    search and pickers all read it — and the event (`humhub\components\listing\ListEvent`)
    carries the `builder` (a `QueryListBuilder` whose `query()` is the `ActiveQuerySpace`,
    already filtered and ordered, visibility and blocked spaces applied), the `context` (`user`
    and `purpose`: `directory`, `picker`, `chooser` or `null`) and the parsed `values` of the
    filters (`$event->value('category')`). A handler that only concerns the directory checks
    `$event->context->purpose === SpaceList::PURPOSE_DIRECTORY`; the list no longer reads the
    request itself.
  - **Replaced:** a module adding directory filters on `SpaceDirectoryFilters::EVENT_INIT` (or
    touching them on `EVENT_BEFORE_RUN`) registers on `SpaceList::EVENT_INIT` instead and adds
    one filter object (`$event->list->addFilter(new EnumFilter('category', values: […], apply:
    …, definition: ['label' => …, 'sortOrder' => 250]))`, see
    `humhub\components\listing\FilterableList`) instead of HTML: its parameter, validation,
    how it narrows the query and the directory's definition in one. The key is the query
    parameter the value travels in — on the page URL and to `GET /api/v2/space`, which refuses
    parameters no filter claims (`422`).
  - **Changed:** the directory's URL parameters follow the API: `q` instead of `keyword`,
    `scope=member|following|none|archived` instead of `connection=member|follow|none|archived`, and `sort=name|newest|oldest` (the default order needs no
    parameter) instead of `sort=name|newer|older|sortOrder`. Old links keep working —
    `SpacesController::actionIndex()` redirects them (`301`) to the new parameters, other
    parameters kept. The space's tag links (`widgets/views/spaceTags.php`) carry `q`.
  - **Changed:** the meta search's space provider (`space\search\SpaceSearchProvider`) builds its
    results with `SpaceList` and `purpose=directory`, so restrictions a module applies to the
    directory apply to it too, as they did through `SpaceDirectoryQuery`.
  - **Changed:** `space\widgets\FollowButton` (space header) renders the `FollowButton` Vue
    island (`vue/FollowButton.vue`) on `space/<id>/follow`; `$space` is unchanged. Of
    `followOptions`/`unfollowOptions` only `class` is used (the classes of the "Follow" and
    "Following" states; defaults now `btn btn-secondary btn-sm` and
    `btn btn-secondary btn-sm active`), every other option is ignored, as are `followLabel` and
    `unfollowLabel` — the island renders its own labels ("Following" reads "Unfollow" on
    hover/focus). The rendered markup no longer has the `.followButton`/`.unfollowButton` links
    with `data-action-click="content.container.follow|unfollow"`; the `MembershipButton` and the
    follow button of a space keep each other in sync through the `space:membership-changed` and
    `space:follow-changed` events of the `events` bridge. `content.container.follow|unfollow`
    is removed (see the People browser below).
  - **Replaced:** `space\widgets\SpaceDirectoryHeadingButtons` by `space\widgets\SpacesHeaderActions`
    (a `humhub\widgets\menu\PageHeaderActions`, menu id `spaces-header-actions`), without a
    compatibility class; its view `spaceDirectoryHeadingButtons.php` is removed. A module adding
    entries on the `EVENT_INIT` of the old class registers on the new one. The entries are handed
    to the island as data (`humhub\widgets\menu\Menu::getEntriesData()`) and rendered by
    `PageHeader` as icon buttons: the entry's `icon`, its `label` as tooltip and accessible name.
    Only `MenuLink` entries are shown: secondary tools, and last the entry with
    `MenuLink::$isPrimary` as the accent action ("Create Space"). The look no longer comes from a
    button class: `btn-*` classes in the entry's `htmlOptions` are dropped. An entry with `data-action-click="ui.modal.load"` (or
    `data-bs-target="#globalModal"`) opens its URL in the global modal, other `htmlOptions` are
    passed on as link attributes.
  - **New:** `space\components\SpaceList`;
    `space\serializers\FollowSerializer`, `SpaceSerializer::counts()`,
    `MembershipSerializer::states()`, `space\models\Membership::preloadForUser()`;
    `humhub\widgets\menu\Menu::getEntriesData()`, `humhub\widgets\menu\PageHeaderActions`,
    `humhub\widgets\menu\MenuLink::$isPrimary`, the PHP widgets `humhub\widgets\ContentCard`
    (with `humhub\widgets\menu\CardHeaderActions`, see `docs/ui/card.md`) and `humhub\widgets\PageHeader` (see
    `docs/ui/page-header.md`); the `SpaceCard` extension slot
    `space.card-subtitle` (`registerSlotComponent`, receives the `space`), where a module shows
    its own line under the space name (e.g. a category) from its own endpoint, and
    `space.card-actions`, the card's footer: the core registers its `membership` (sortOrder
    100) and `follow` (200) actions into it like a module would, so a module adds, replaces
    or removes (`removeSlotComponent`) actions by id — see "Card actions" in
    `docs/develop/ui-js-vuejs-extensions.md`.

- **People browser rebuilt as a Vue island.** `/people` renders
  `humhub\modules\user\widgets\PeopleBrowser` (`vue/PeopleBrowser.vue` on the core
  `EntityBrowser`) and reads everything from `GET /api/v2/user?purpose=directory`,
  `GET /api/v2/user/states`, `GET /api/v2/user/field-values`, `GET /api/v2/user/tags` and
  `GET|PUT|DELETE /api/v2/user/<id>/follow` (see `docs/api/src/user.yaml`). The user list, the
  states, the field values and the tags require the permission to access People
  (`PeopleAccess`), whatever the `purpose`; a user picker reads `GET /api/v2/user/picker` (see
  "A person filter for lists" below).
  - **Removed:** the route `user/people/load-more` (`PeopleController::actionLoadMore()`).
    `views/people/index.php` renders only the island (the page no longer uses
    `humhub.cards.js`), and the wrapper of `views/people/_layout.php` lost its `container-cards`
    class (`container-people` stays). A theme overriding the view has to move to the island.
  - **Removed:** `humhub\modules\user\components\PeopleQuery` (the list is
    `humhub\modules\user\components\UserList`, see below) and the widgets `PeopleCard`,
    `PeopleIcons`, `PeopleDetails`, `PeopleTagList`, `PeopleActionButtons`, `PeopleFilters` and
    `PeopleFilterPicker` of `humhub\modules\user\widgets` with the views `peopleCard.php` and
    `peopleIcons.php` — the directory is the `PeopleBrowser` island, its cards
    `vue/UserCard.vue` (`<user-card>`), which a module extends through the slots
    `user.card-subtitle` (a line under the user's name) and `user.card-actions` (the card's
    footer) instead of the card widgets; the route `user/people/filter-people-json`
    (`PeopleController::actionFilterPeopleJson()`, `PeopleFilterPicker`'s suggestions) — the
    profile field filters search `GET /api/v2/user/field-values` instead. A theme overriding one
    of the removed views, or a module rendering one of the removed widgets or building a page of
    its own on `PeopleQuery` (`humhub/matchmaking` does), has to move to `UserList` and the
    island.
  - **Replaced:** a module restricting the directory's list through `PeopleQuery` registers on
    `humhub\modules\user\components\UserList::EVENT_BUILD` instead. `UserList` is the user
    search behind `GET /api/v2/user` — the directory and the meta search read it, user pickers
    and mentioning can read it too — and the event (`humhub\components\listing\ListEvent`)
    carries the `builder` (a `QueryListBuilder` whose `query()` is the `ActiveQueryUser`,
    already filtered and ordered, availability, blocked and hidden users applied), the `context`
    (`user` and `purpose`: `directory`, `picker`, `mentioning` or `null`) and the parsed `values`
    of the filters (`$event->value('interest')`). A handler that only concerns the directory
    checks `$event->context->purpose === UserList::PURPOSE_DIRECTORY`; the list no longer reads
    the request itself. Such a restriction also holds for the directory's picker suggestions
    (`user/tags`, `user/field-values`: taken from the list built for the directory without a
    filter) and for whether it offers the tag picker at all.
  - **Replaced:** a module adding directory filters on `PeopleFilters::EVENT_INIT` (or touching
    them on `EVENT_BEFORE_RUN`) registers on `UserList::EVENT_INIT` instead and adds one filter
    object (`$event->list->addFilter(new EnumFilter('interest', values: […], apply: …,
    definition: ['label' => …, 'sortOrder' => 250]))`, see
    `humhub\components\listing\FilterableList`) instead of HTML: its parameter, validation,
    how it narrows the query and the directory's definition in one. The key is the query
    parameter the value travels in — on the page URL and to `GET /api/v2/user`, which refuses
    parameters no filter claims (`422`). The profile field filters keep their
    `fields[<internal name>]` keys (one `user\components\listing\ProfileFieldFilter` per field);
    a dropdown or checkbox list with a few items is a select over them, any other field (text,
    country, a checkbox list with "Other:") a picker searching `GET /api/v2/user/field-values`
    (`q`) as the user types, the most frequent values first — as `PeopleFilterPicker` searched
    what users entered; the picker of a text field also applies the typed text itself
    (`FilterDefinition::$custom`), which matches a part of the field as the old filter did. A
    `tag` filter (repeated or comma-separated, at most 20, the users having all the tags) is
    new, its picker fed by `GET /api/v2/user/tags`.
    Filters are offered for visible text, dropdown (and country) and checkbox list fields only
    (`UserList::FILTER_FIELD_INPUT_TYPES`); a field of another type marked as directory filter
    is refused by the list like an unknown parameter.
  - **Changed:** the directory's URL parameters follow the API: `q` instead of `keyword`, and
    `scope=followers|following|friends|pendingFriends` instead of
    `connection=followers|following|friends|pending_friends`; `groupId`, `fields[…]` and `sort`
    are unchanged. Old links keep working — `PeopleController::actionIndex()` redirects them
    (`301`) to the new parameters, other parameters kept.
  - **Changed:** `user\widgets\UserFollowButton` (profile header) renders the
    `UserFollowButton` Vue island (`vue/UserFollowButton.vue`) on `user/<id>/follow`; `$user`
    is unchanged. Of `followOptions`/`unfollowOptions` only `class` is used (the classes of the
    "Follow" and "Following" states, defaults unchanged), every other option is ignored, as are
    `followLabel` and `unfollowLabel` — the island renders its own labels ("Following" reads
    "Unfollow" on hover/focus). As before nothing is rendered for guests and on one's own
    profile, and only "Following" while following is disabled. The rendered markup no longer
    has the `.followButton`/`.unfollowButton` links with
    `data-action-click="content.container.follow|unfollow"`: the follow buttons of a user and
    their `FriendshipButton` keep each other in sync through the `user:follow-changed` and
    `user:friendship-changed` events of the `events` bridge, which is also what a script that
    toggled those links listens for. New: `$followIcon`, an icon of the "Follow" state. The
    followers counter of the profile header (`user\widgets\ProfileHeaderCounterSet`) carries
    `data-user-follower-count="<user id>"` on its link and follows `user:follow-changed` of
    that user (`humhub.user.js`); a theme overriding `counterSetHeader.php` keeps the `.count`
    element inside the link for it.
  - **Changed:** the follow entry of the profile header's controls menu
    (`user\widgets\HeaderControlsMenu`, shown while friendship is enabled) is the
    `UserFollowButton` island (a `WidgetMenuEntry` with the id `follow`), following and
    unfollowing through `user/<id>/follow` without a page reload, instead of a `MenuLink`
    posting to `user/profile/follow|unfollow`. It is left out where there is nothing to offer
    (following disabled and not following).
  - **Removed:** the web actions `user/profile/follow` and `user/profile/unfollow`
    (`ProfileController::actionFollow()`/`actionUnfollow()`). A module posting to them calls
    `PUT`/`DELETE /api/v2/user/<id>/follow` instead, or renders `UserFollowButton`;
    module-search found none.
  - **Removed:** the `follow` and `unfollow` actions of the `content.container` JS module
    (`data-action-click="content.container.follow|unfollow"`, switching between the
    `.followButton`/`.unfollowButton` links). No core markup used them any more once the user
    and space follow buttons became islands; module-search found no external users. A script
    reacting to a follow listens to `user:follow-changed`/`space:follow-changed` instead.
  - **Replaced:** `user\widgets\PeopleHeadingButtons` by `user\widgets\PeopleHeaderActions` (a
    `humhub\widgets\menu\PageHeaderActions`, menu id `people-header-actions`), without a
    compatibility class; its view `peopleHeadingButtonsTemplate.php` is removed. A module adding
    entries on the `EVENT_INIT` of the old class registers on the new one (module search:
    custom-pages, matchmaking, members-map). The entries are handed to the island as data and
    rendered by `PageHeader`, as the spaces browser's `SpacesHeaderActions` are (see
    there). "Invite new people" is the primary action, with the id `invite-people-button`.
  - **Changed:** the meta search's people provider (`user\search\UserSearchProvider`) builds its
    results with `UserList` and `purpose=directory`, so restrictions a module applies to the
    directory apply to it too, as they did through `PeopleQuery`.
  - **New:** `user\components\UserList` with the filters `user\components\listing\SpaceMembersFilter`
    (`spaceId`) and `ProfileFieldFilter` (`fields[<internal name>]`); `user\serializers\FollowSerializer`, `UserSerializer::list()`,
    `batch()`, `counts()`, `cardFields()`, `friendship\serializers\FriendshipSerializer::states()`;
    `user\services\IsOnlineService::getStatuses()` (the online status of many users at once,
    answered by `user/states` as `isOnline`); the `UserCard.vue` extension slots
    `user.card-subtitle` (`registerSlotComponent`, receives the `user`), where a module shows
    its own line under the user's name, and `user.card-actions`, the card's footer: the
    friendship module registers its `friendship` action (sortOrder 100) and the user module its
    `follow` action (200) into it like any module, so a module adds one (e.g. a "Send
    message", `registerSlotComponent('user.card-actions', 'MailCardAction', {id: 'mail',
    sortOrder: 300})`), replaces or removes (`removeSlotComponent`) actions by id — see "Card
    actions" in `docs/develop/ui-js-vuejs-extensions.md`; the domain events
    `user:follow-changed` `{userId, isFollowing, followerCount, canFollow}` (dispatched by the
    `UserFollowButton` island) and `user:friendship-changed` `{userId, state, isFollowing}`
    (dispatched by the `FriendshipButton` island) of the `events` bridge.

- **Administration › Users is a data table island.** `/admin/user/list` renders
  `humhub\modules\admin\widgets\UserTable` (the core `DataTable` component, see
  `docs/ui/data-table.md`) and reads its rows from `GET /api/v2/admin/user`; a user is enabled or
  disabled in place through `POST /api/v2/admin/user/<id>/enable|disable` (see
  `docs/api/src/admin.yaml`).
  - **New:** `humhub\components\table\DataTable` (with `ColumnDefinition` and `RowAction`), the
    server side of a table — its list (a `FilterableList`), columns, row actions and rows. The
    user table is `humhub\modules\admin\components\UserTable` on the new list
    `humhub\modules\admin\components\AdminUserList` (filters `q`, `status`, `group`; sort
    keys `name`, `email`, `lastLogin`, `createdAt`, descending with `-`).
  - **Deprecated:** `humhub\modules\admin\grid\UserActionColumn` (to be removed in 1.21) — the
    list no longer renders it, so its `EVENT_AFTER_INIT_ACTIONS` no longer fires. A module still
    registering on it for older versions does so by class name and event name as strings
    (`['humhub\modules\admin\grid\UserActionColumn', 'afterInitActions', …]`): the constant
    `UserActionColumn::EVENT_AFTER_INIT_ACTIONS` loads the class and fails once it is gone. A module adding, changing or removing
    row actions (twofa, limited-user-admin) does so on `UserTable::EVENT_INIT`:
    `$event->sender->addAction(new RowAction(…))` / `removeAction('disable')`. A `RowAction`
    decides per row whether it is offered (`visible`) and has a kind: `link`, `modal`, `post` (a
    form POST to a web route, e.g. one answering with a redirect) or `request` (an API call
    answering the new row); with a `bulkUrl` it is also offered for the selected rows. After a
    `request` action, the table dispatches the DOM event `humhub:data-table:row-action` (`detail:
    {tableId, actionId, rowId, response}`), on which a page refreshes its other blocks.
  - **Changed:** the list page no longer uses `humhub\modules\admin\models\UserSearch` (the
    export still does). A module restricting the users an administrator sees narrows
    `AdminUserList` on `FilterableList::EVENT_BUILD` instead of replacing `UserSearch`; the
    page's filter parameters are those of the list (`?q=…&status=…&group=…`), not
    `UserSearch[freeText]`. The page and its endpoint create the table through the DI
    container, so a module restricting the whole user administration (limited-user-admin)
    replaces `UserTable` with a subclass: `canAccess()` (who sees the table and may call its
    endpoint — the endpoint has no `AccessControl` rules to extend), `canManage($user)` (on whom
    edit, enable / disable and delete are offered), `createList()` and `actions()`.
  - **Changed:** "Add new user" is the primary action of the card's header menu
    `humhub\modules\admin\widgets\AdminUserCardActions` (entry id `add-user`), the exports and
    "List pending registrations" are entries of the ⋮ menu `AdminUserCardMenu`. A module hiding
    the button removes the entry on the menu's `EVENT_INIT` (the `Button::EVENT_BEFORE_RUN`
    check on its URL no longer applies). The export does not follow the table's filters.

- **Administration › Groups, Spaces and Modules are data table islands** like the users (see
  above and `docs/ui/data-table.md`), with their rows from `GET /api/v2/admin/group`,
  `/admin/space` and `/admin/module` (see `docs/api/src/admin.yaml`).
  - **New:** `humhub\widgets\DataTableWidget` and `humhub\components\api\DataTableController`,
    the page and the endpoint of a table (`admin\widgets\UserTable` and the user endpoint now
    build on them); `DataTable::canAccess()`; `QueryListBuilder::sortBy()`. The tables
    `admin\components\GroupTable`, `SpaceTable`, `ModuleTable` on the lists `AdminGroupList`
    (filters `q`, `type`), `AdminSpaceList` (`q`, `visibility`, `status`) and `AdminModuleList`
    (`q`, `status`), each created through the DI container and changed on
    `EVENT_INIT` (columns, actions) and `FilterableList::EVENT_INIT` / `EVENT_BUILD` (filters,
    restrictions). A module adding a space column and filter (e.g. a category) registers on
    `SpaceTable::EVENT_INIT` and `AdminSpaceList::EVENT_INIT`.
  - **Changed:** `admin/group/index` and `admin/space/index` no longer use
    `admin\models\GroupSearch` / `SpaceSearch`; their filter parameters are those of the lists
    (`?q=…&type=…`), not `GroupSearch[…]` / `SpaceSearch[…]`. A row action of the request kind
    answering neither `row` nor `removed` (e.g. the marketplace's module update) reloads the
    table's page.
  - **Deprecated** (to be removed in 1.21): `admin\models\SpaceSearch`,
    `admin\widgets\SpaceGridView`, `admin\grid\SpaceBaseColumn`, `SpaceImageColumn`,
    `SpaceTitleColumn` — no core page uses them any more (module search: classified-space).
  - **Removed:** `admin\widgets\InstalledModuleList`, `InstalledModuleControls`,
    `InstalledModuleActionButtons` and their views,
    `admin\widgets\GroupMenu`, `admin\grid\SpaceActionColumn` — module search found no users.
    A module adding an entry to a module's controls adds a `RowAction` on
    `ModuleTable::EVENT_INIT`.

- **The members of a group and of a space are data table islands** (a group's embedded in its
  card, `DataTableWidget::$embedded`), with their rows from `GET /api/v2/admin/group/<id>/member` and
  `GET /api/v2/space/<id>/member` (see `docs/api/src/admin.yaml`, `space.yaml`).
  - **New:** `admin\components\GroupMemberTable` / `GroupMemberList` and
    `space\modules\manage\components\SpaceMemberTable` / `SpaceMemberList` (a row is a `GroupUser`
    or a `Membership`, its id the user's), created through the DI container with the group or
    space; `POST /api/v2/admin/group/<id>/member/<userId>/manager|member|remove`,
    `POST /api/v2/space/<id>/member/<userId>/role/<role>|remove` and both `…/member/bulk/remove`.
    A module adds row actions on the tables' `EVENT_INIT`.
  - **Changed:** the role is no longer a select in the row but a badge, changed through the row's
    actions; the group manager select likewise. `admin/group/add-members` answers a `GET` with
    the "Add members" dialog and an AJAX `POST` with an HTML redirect to the member page (a
    plain `POST` still redirects). The views `@admin/views/group/members.php` and
    `@space/modules/manage/views/member/index.php` get only the group / space; a theme
    overriding them renders the table widget. `space/manage/member/index` still accepts the
    former role change (`POST dropDownColumnSubmit`).
  - **Removed:** `admin/group/edit-manager-role`, `admin/group/remove-group-user`,
    `admin\assets\AdminGroupAsset` with `humhub.admin.group.js` (`setManagerRole`,
    `removeMember`), "Remove all members" of a space (`space/manage/member/remove-all`,
    `manage\widgets\MemberHeaderControlsMenu`, `manage\jobs\RemoveAllMembersFromSpaceJob`; the
    table removes members in bulk) — module search found no users.
- **The pending lists are data table islands**: the pending registrations
  (`/admin/pending-registrations`), the registrations awaiting approval (`/admin/approval`) and a
  space's pending invitations and approvals, with their rows from `GET /api/v2/admin/invite`,
  `/admin/approval`, `/space/<id>/invitation` and `/space/<id>/applicant` (see `admin.yaml`,
  `space.yaml`); their actions, also in bulk, are `POST` endpoints there.
  - **New:** `admin\components\PendingRegistrationTable` / `PendingRegistrationList`,
    `ApprovalTable` / `AdminApprovalList`, `space\modules\manage\components\SpaceInvitationTable`,
    `SpaceApplicantTable` (`SpaceMemberList` takes a `status`),
    `space\controllers\api\MembershipTableController`; `DataTableController::bulkAction()`;
    `DataTableWidget::$selectByDefault`, `$backUrl`, `$backLabel`.
  - **Changed:** the approval page's own column choice (profile fields as columns, a user
    setting) is the table's columns chooser; a single registration is approved, declined or
    messaged in a dialog (`admin/approval/approve|decline|send-message` answer an AJAX request
    with it and redirect any other to the table); their pages and views (`approve.php`,
    `decline.php`, `send-message.php`) are removed — module search found no links to them. "Re-send to all" and "Delete All" of the pending registrations are
    the bulk actions with "Select all". The views get no `dataProvider` / `searchModel` any more.
  - **Changed:** "Send a message" to several registrations opens a dialog with the subject and
    text (`admin/approval/bulk-message`, `{displayName}` and `{AdminName}` replaced for each
    user); `POST /api/v2/admin/approval/bulk/` takes `approve` and `decline` only.
  - **Changed:** the counts in the tabs "Pending approvals" (`admin\widgets\UserMenu`) and
    "Pending Invites" / "Pending Approvals" (`space\modules\manage\widgets\MemberMenu`) are the
    waiting dot of the new `MenuLink::$count` instead of a `Badge` in the label.
  - **Removed:** `admin/pending-registrations/resend|delete|resend-all|delete-all|resend-all-selected|delete-all-selected`,
    `admin/approval/bulk-actions` and `ApprovalController::ACTION_*` / `USER_SETTINGS_SCREEN_KEY`,
    `admin\widgets\PendingRegistrations` with its view, `AdminPendingRegistrationsAsset` and
    `humhub.admin.PendingRegistrations.js` — module search found no users.

- **The OAuth clients and grants of the administration are data table islands**
  (`oauth\widgets\AdminClientTable`, `AdminGrantTable`, rows from `GET /api/v2/admin/oauth-client`
  and `/admin/oauth-grant`; a grant is revoked with `POST /api/v2/admin/oauth-grant/<id>/revoke`
  or `…/bulk/revoke`, all of a filter only with a filter set).
  - **Removed:** `oauth/admin/revoke-grant`, `oauth/admin/revoke-grants` and
    `oauth\models\GrantSearch` (the grant filter is `oauth\components\table\AdminGrantList`:
    `q`, `client`, `scope`, `type`).

- **The topic lists are a data table island** (`topic\widgets\TopicTable`, embedded): the global
  topics (Administration › Settings › Topics), a space's and the account's, with their rows from
  `GET /api/v2/admin/topic`, `/space/<id>/topic` and `/user/<id>/topic`.
  - **New:** `topic\components\TopicTable` / `TopicTableList`, created through the DI container
    with the container (`null` for the global topics).
  - **Changed:** the edit, filter and delete buttons of a row are entries of its ⋮ menu. The
    topic delete routes (`admin/setting/delete-topic`, `topic/manage/delete`) also answer
    `removed: true`. The global topic page no longer uses Pjax. The views
    `@admin/views/setting/topics.php` and `@topic/views/manage/overview.php` no longer get a
    `dataProvider`.
  - **Removed:** `admin\assets\AdminTopicAsset` with `humhub.admin.topic.js` and
    `topic.removeOverviewTopic` of `humhub.topic.js` — module search found no users.

- **Every core page that is not a space or profile page starts with a page header**
  (`humhub\widgets\PageHeader`, see `docs/ui/page-header.md`): Administration › Modules, the
  account section, the notification overview, search and the licence page. The former
  `.panel-heading` titles of these pages are gone.
  - The account layouts `@user/views/account/_userProfileLayout.php`, `_userSettingsLayout.php`
    and `@user/views/security/_layout.php` render the page header (title = the account menu
    entry, the section's tabs in its body) and a content card around `$content`.
    Module views rendered into them need no change.
  - A tab or ⋮ menu handed to `PageHeader` or `ContentCard` as an object (`->tabs(new AccountSettingsMenu())`: the
    account, security, appearance, notification, friendship, Administration › Information, user edit
    (`/admin/user/edit`), group and space-settings layouts) is created with `new` and rendered with `run()`, as is
    every menu of a `SidebarCard`: it triggers `EVENT_INIT`, but not `Widget::EVENT_CREATE`, `EVENT_BEFORE_RUN` or
    `EVENT_AFTER_RUN`. A module adds, changes or removes the entries of such a menu on `EVENT_INIT`; replacing its
    class on `EVENT_CREATE` (`$event->config['class']`) no longer has an effect. For a `SidebarCard` given entries,
    `EVENT_INIT` fires before they are added, so there it can only add entries.
  - A module page rendered directly into the account layout (`@user/views/account/_layout.php`)
    still works with its own `.panel-heading`. To match core, it renders `PageHeader::title(…)`
    and a `ContentCard` itself; the layout then drops its panel.
  - New: `admin\widgets\ModulesHeaderActions` (menu id `admin-modules-header-actions`). The
    "Add more modules" button of the modules page is its primary entry (`add-modules`).

- **A space's settings start with a page header** (Settings, Security, Members, Modules, with the
  section's tabs) and show their content in content cards, the active tab naming the card.
  - **New:** the section layout `@space/modules/manage/views/layouts/section.php` (`title`,
    `tabs`), used by every view of the space's settings.
  - **Changed:** the views of `space/manage` no longer render a `.panel` with
    `DefaultMenu` / `MemberMenu` / `SecurityTabMenu`; their texts "**Space** settings", "**Manage**
    members", "**Security** settings" are gone. A module adding a tab to one of these menus
    (module search: enterprise-theme, spaces-map) still works with its own panel; to match core,
    its view renders the section layout and a `ContentCard`:
    ```php
    <?php $this->beginContent('@space/modules/manage/views/layouts/section.php', [
        'title' => Yii::t('SpaceModule.manage', 'Settings'),
        'tabs' => new DefaultMenu(['space' => $space]),
    ]) ?>
    <?php ContentCard::begin(['title' => Yii::t('MyModule.base', 'My tab')]) ?> … <?php ContentCard::end() ?>
    <?php $this->endContent() ?>
    ```

- **The pages below a page header are content cards** (`humhub\widgets\ContentCard`, see
  `docs/ui/card.md`): administration, account, search, licence. Their `h4` titles inside a
  `.panel-body` became the card's `h2` title, with a description below it only where it adds
  something; sections are a plain `<h3>` (and the security sections `h2.h5` → `h3`).
  - New on `ContentCard`: `description`, `buttons` (HTML in the header, e.g. "Back to
    overview"), `tabs` (secondary pill tabs below the header), `ContentCard::isRendered()` and
    `ContentCard::markRendered()`; `PillTabs::getActiveLabel()`.
  - The section layouts (`@admin/views/layouts/user|space|setting|information`,
    `@user/views/account/_layout.php`) only wrap a view in their `.panel` when it rendered no
    content card. A module view without card keeps working as before. To match core, it renders
    `ContentCard::begin([...])` / `ContentCard::end()` instead of `.panel-body` + `h4`.
  - `@admin/views/authentication/_authenticationLayout.php`, `@admin/views/setting/_advancedLayout.php`,
    `@admin/views/group/_manageLayout.php` and the account layouts (`_userProfileLayout`,
    `_userSettingsLayout`, `@user/views/security/_layout.php`) render the card (title,
    description, tabs) themselves. A module view rendered into them only brings its content; a
    `.panel-body` it still wraps the content in adds no padding inside the card (used by
    email-whitelist, advanced-ldap, asb, softwareallianz-partner).
  - `_userProfileLayout.php` takes an optional `description` (`beginContent(…, ['description' => …])`).
  - New: `admin\widgets\AdminGroupCardActions` ("Create new group") and
    `admin\widgets\AdminSpaceCardActions` ("Add new space").

- **`ActiveForm::beginCollapsibleFields()` renders a Bootstrap accordion** (see
  `docs/ui/accordion.md`). Signature and behaviour are unchanged, and so are the classes
  `.form-collapsible-fields`, `.form-collapsible-fields-label` (now also `.accordion-button`, in an
  `h3.accordion-header`) and its `<label>`, so tests clicking them keep working. The plus/minus
  icons are gone (the accordion's chevron), the fields sit in `fieldset.accordion-collapse` >
  `.accordion-body`, consecutive groups join into one accordion with one group open at a time, and a
  group with unsaved changes shows an accent dot (`.accordion-dot.badge-dot-unsaved`).

- **Context menus have one look everywhere** (see `docs/ui/context-menu.md`). `.dropdown-menu`
  no longer changes with where it sits: the accent bar on hover (in panels, modals and tabs) and
  the dark menu of `.nav-pills` / `.nav-tabs` / `.account` are gone, as is the unused
  `ul.contextMenu` style. The ⋮ toggle of `.nav-pills.preferences` is a ghost icon button with
  vertical dots. New: `.dropdown-item-icon` (the icon column; a leading `<i>` of a row gets it
  too) and `.dropdown-item-danger` for a destructive row — a `MenuLink` sets it through
  `htmlOptions['class']`, a `DropdownMenu.vue` entry through `htmlOptions: { class: … }`. A
  theme that styled menus through the removed selectors restyles them through the
  `$dropdown-*` variables.

- **The ⋮ of posts and comments is a ghost icon button** (see `docs/ui/context-menu.md`). The toggle
  in `WallEntryControls`, the comment menu and `ContentControls.vue` is now
  `a.btn.btn-ghost.btn-icon-only` with an `<i class="ti ti-dots-vertical">` in it, no longer an empty
  `a.nav-link.dropdown-toggle` with the dots as `::after`. The wrapper
  `ul.nav.nav-pills.preferences > li.nav-item.dropdown`, its position and the size (28px) are
  unchanged; its colour is the ghost button's (`--bs-body-color`, was `--bs-secondary-color`).
  - Scripts and tests that select the toggle by `.dropdown-toggle` (`.preferences .dropdown-toggle`,
    `.wall-entry .dropdown-toggle`) use `.preferences .btn`, or
    `.preferences [data-bs-toggle="dropdown"]`, which matches the markup of 1.19 too.
  - Themes and modules that style the toggle through `.preferences .dropdown-toggle` or its `::after`
    style `.preferences .btn-icon-only` (its `--bs-btn-*` variables, `--hh-btn-height`) and the `.ti`
    in it. A rule for every `.ti` around the menu now reaches the dots as well.
  - `ContentControls.vue`: the defaults of `toggleClass` and of the `toggle` slot changed accordingly;
    a host that passes both is unaffected, one that passes only one of them now gets the other's new
    default. The defaults of `DropdownMenu.vue` are unchanged.
  - **Deprecated**: `.nav-link.dropdown-toggle` as the ⋮ in `.nav-pills.preferences`. Its CSS stays
    until 1.21 for `PanelMenu` and modules that render this markup; render the button above instead.

- **The legacy list group look applies inside `.left-navigation` and a module's `.panel` only** (the space and
  profile menus and other menus in a panel: rows as the section menu's, the accent bar, horizontal scrolling on small
  screens). A
  `.list-group` elsewhere — in a `.card`, a dialog — is plain Bootstrap. The selectors keep their
  specificity (`:where(.panel)`), so theme overrides of `.list-group-item` still apply.

- **An icon beside a button's label is `$btn-icon-size`** (`$font-size-lg`, like an icon-only
  button's), not the label's size; `.btn-sm` keeps `1em`. An explicit size class (`.icon-lg`, …)
  still wins.

- **The action row below a content has icons and no separators.** `.wall-entry-controls` is a
  flex row whose `column-gap` spaces its links, so `WallEntryLinks::$seperator` is now empty, and
  the Comment, Reply and Like links have a leading icon (`message-circle`, `thumb-up`). A view
  that builds its own `.wall-entry-controls` row drops its glue text — a literal `·` or the
  `seperator` of a `ContentObjectLinks` inside it (`'seperator' => ''`); otherwise the
  separator stands between two gaps.

- **A person filter for lists.** New: `user\components\listing\UserFilter`, a ready filter
  (`new UserFilter('authorId', column: 'content.created_by', definition: ['label' => …])`;
  parameter `userId` by default, an `apply` callback instead of `column`): the id of a user the
  user search (`UserList`, purpose `picker`) shows the caller, anything else `422` "User not
  found.". Its definition is the new `FilterBar` type `user`, rendered by the user module's
  `UserFilterControl` (search with avatars over the new `GET /api/v2/user/picker`, the chosen
  user a chip) — a page using it adds `user\assets\UserVueAsset` to its asset bundle's
  `$depends`. The filter is not available to guests. `GET /api/v2/user/picker`
  (`UserController::actionPicker()`) is for every logged-in user, also without `PeopleAccess`:
  the user list for the picker purpose (the restrictions modules add on `UserList::EVENT_BUILD`
  for `UserList::PURPOSE_PICKER` apply), taking exactly `q`, `ids`, `exclude`, `spaceId`,
  `page`, `pageSize` (`UserController::PICKER_PARAMS`; any other — the directory's filters,
  `sort`, a module's filter, `purpose` — is `422` "Unknown parameter."), requiring a non-empty
  `q`, `ids` or `spaceId` (else `422` under `q`), at most 20 per page and 20 `ids`
  (`PICKER_PAGE_SIZE`), answered with the short user shape (`UserSerializer::short()`).
  `GET /api/v2/user` keeps requiring `PeopleAccess` for every purpose. Additive, nothing to
  migrate.

- **Space and topic filters for lists.** New: `space\components\listing\SpaceFilter`
  (`new SpaceFilter('spaceId', column: 'contentcontainer.pk', definition: ['props' => ['scope' => 'member']])`;
  one or several ids of spaces the space list shows the caller as a picker, anything else `422`
  "Space not found."), the `FilterBar` type `space` rendered by the space module's
  `SpaceFilterControl` over `GET /api/v2/space?purpose=picker` — a page using it adds
  `space\assets\SpaceVueAsset` to its `$depends`. And `topic\components\listing\TopicFilter`
  (`new TopicFilter('topicId', containerId: $space->contentcontainer_id)`; up to 20 ids of topics
  the caller may see — with a container (`containerId`, else the list context's) only its
  topics and the global ones —, anything else
  `422` "Topic not found."; content with any of them matches), the type `topic` rendered by
  the topic module's `TopicFilterControl` — the topic module's first Vue bundle, a page using it
  adds `topic\assets\TopicVueAsset` to its `$depends`. Neither is available to guests. The
  topic suggestions come from the new `GET /api/v2/topic/picker`
  (`topic\controllers\api\TopicController::actionPicker()`, built on the new
  `topic\components\TopicList`): exactly `q`, `ids`, `containerId`, `page`, `pageSize`, a
  non-empty `q`, `ids` or `containerId` required (else `422` under `q`), at most 20 per page and
  20 `ids`, answered with the short topic shape (`TopicSerializer::short()`: `id`, `name`,
  `color`, `container`). `FilterDefinition` gained `props`, a registered type's control
  settings passed verbatim as `filter.props` (the space filter's `scope`, the topic filter's
  `containerId`). All three person, space and topic controls are built on the new core
  `PickerFilterControl`, the base for a module's own filter type over record ids (see
  `docs/develop/ui-js-vuejs-components.md`). Additive, nothing to migrate.

- **The notification system was rebuilt.** A notification class is now bound to its
  `Notification` record and renders one sentence through `getMessage(array $params)` for the web
  list, the mail and push — no view files, no `html()`/`text()`; its own message parameters are
  declared once (`getMessageParams()`, plain strings or `MessageParam`) and rendered per channel.
  It is sent with its static `send()` (named arguments), a queued job per call that filters the
  recipients and writes one row each, instead of the `instance()->from()->about()->send()`
  builder. Grouping is declared (`grouping(): ?Grouping`) and happens when a notification is
  written, not when the list is read. The notification category classes are replaced by one
  value object, `NotificationCategory`: five core categories (`direct`, `social`, `followers`,
  `content`, `admin`) and, by default, one per module (`category()` needs no override). Users
  switch every category on or off per channel, the web list included. The `notification` table references the originator, the content, the
  container and any other source record by foreign keys (`originator_id`, `content_id`,
  `contentcontainer_id`, `source_record_id` → `record_map`) instead of the polymorphic
  `source_class`/`source_pk`, so notifications are deleted with what they are about. The full
  API is in [Notifications](concept-notifications.md).

  - **Upgrade note:** the migration `m261006_100000_new_structure` is irreversible and deletes
    notifications whose source no longer exists or whose source class is unavailable (e.g. of
    an uninstalled module) — take a database backup before upgrading. Stored rows of the renamed
    core classes are renamed by it; rows of module classes keep their class name.
    `m261006_100100_settings` converts the settings (see below).
  - **Breaks immediately:** every notification class of a module — it extends a
    `BaseNotification` with an abstract `getMessage()`, typed hooks and none of the builder
    methods; every call of the builder (`X::instance()`, `->send()`, `->sendBulk()`,
    `->delete()`); every `NotificationCategory` subclass (`NotificationCategory` is now a final
    value object of the same name); a module target or push provider
    (`BaseTarget`, `MobileTargetProvider`); and every module class, view or test that reads the
    dropped columns. There is no compatibility layer: a module with notifications needs a new
    release for 1.20.
  - **Keeps working:** `NotificationManager::getTarget()` with a class name (deprecated, logs a
    warning — use the id); the space methods of `NotificationManager` (deprecated forwarders, see
    below); `NotificationManager::IS_TOUCHED_SETTINGS` (deprecated, use
    `NotificationSpaceService::IS_TOUCHED_SETTINGS`); the `targets` of an installation's
    `config/common.php` keyed by class name (merged into the entry of the target's id) — a
    `renderer` or `defaultSetting` set there is dropped with a deprecation warning, as the
    properties are gone; `HumHubHelperTrait::assertHasNotification()`,
    `assertHasNoNotification()` and `assertEqualsNotificationCount()` with their signatures.

  - **Renamed core notification classes** (old → new; stored rows are renamed by the migration):

    | Old | New |
    |---|---|
    | `admin\notifications\NewVersionAvailable` | `admin\notifications\NewVersionAvailableNotification` |
    | `comment\notifications\NewComment` | `comment\notifications\NewCommentNotification` |
    | `comment\notifications\CommentDeleted` | `comment\notifications\CommentDeletedNotification` |
    | `content\notifications\ContentCreated` | `content\notifications\ContentCreatedNotification` |
    | `content\notifications\ContentDeleted` | `content\notifications\ContentDeletedNotification` |
    | `friendship\notifications\Request` | `friendship\notifications\FriendshipRequestNotification` |
    | `friendship\notifications\RequestApproved` | `friendship\notifications\FriendshipApprovedNotification` |
    | `friendship\notifications\RequestDeclined` | `friendship\notifications\FriendshipDeclinedNotification` |
    | `like\notifications\NewLike` | `like\notifications\NewLikeNotification` |
    | `space\notifications\Invite` | `space\notifications\SpaceInviteNotification` |
    | `space\notifications\InviteAccepted` | `space\notifications\SpaceInviteAcceptedNotification` |
    | `space\notifications\InviteDeclined` | `space\notifications\SpaceInviteDeclinedNotification` |
    | `space\notifications\InviteRevoked` | `space\notifications\SpaceInviteRevokedNotification` |
    | `space\notifications\ApprovalRequest` | `space\notifications\SpaceApprovalRequestNotification` |
    | `space\notifications\ApprovalRequestAccepted` | `space\notifications\SpaceApprovalAcceptedNotification` |
    | `space\notifications\ApprovalRequestDeclined` | `space\notifications\SpaceApprovalDeclinedNotification` |
    | `space\notifications\ChangedRolesMembership` | `space\notifications\SpaceRolesChangedNotification` |
    | `space\notifications\SpaceCreated` | `space\notifications\SpaceCreatedNotification` |
    | `user\notifications\Followed` | `user\notifications\FollowedNotification` |
    | `user\notifications\Mentioned` | `user\notifications\MentionedNotification` |

    All under `humhub\modules\`. `admin\notifications\IncludeGroupNotification`,
    `ExcludeGroupNotification` and `space\notifications\UserAddedNotification` keep their names.
    The table is `m261006_100000_new_structure::RENAMED_CLASSES`.

  - **A notification class, before and after:**

    ```php
    // 1.19
    class SomethingHappened extends BaseNotification
    {
        public $moduleId = 'example';
        public $viewName = 'somethingHappened';   // notifications/views/somethingHappened.php

        protected function category()
        {
            return new ExampleNotificationCategory();
        }

        public function getGroupKey()
        {
            return $this->source::class . '-' . $this->source->id;
        }

        public function html()
        {
            return Yii::t('ExampleModule.notifications', '{displayName} did something cool.', [
                'displayName' => Html::tag('strong', Html::encode($this->originator->displayName)),
            ]);
        }
    }
    ```

    ```php
    // 1.20
    final class SomethingHappenedNotification extends BaseNotification
    {
        public static function category(): NotificationCategory
        {
            return NotificationCategory::social(); // leave out for the module's own category
        }

        public static function grouping(): ?Grouping
        {
            return Grouping::byContent();
        }

        protected function getMessage(array $params): string
        {
            return Yii::t('ExampleModule.notifications', '{groupCount, plural, =1{{displayName}} other{{displayNames}}} did something cool.', $params);
        }
    }
    ```

    Delete the view files under `notifications/views/` (also `mails/` and `mails/plaintext/`) and
    the category class; what a mail view showed below the sentence becomes `getBlocks()`. The `Notification` suffix is the convention, not a requirement; a
    module that renames a class adds a migration calling `$this->renameClass($old, $new)` for
    the stored rows.

  - **A send site, before and after:**

    ```php
    // 1.19
    SomethingHappened::instance()->from($user)->about($post)->payload(['count' => 3])->sendBulk($users);
    SomethingHappened::instance()->about($post)->delete($user);
    ```

    ```php
    // 1.20
    SomethingHappenedNotification::send($users, source: $post, originator: $user, payload: ['count' => 3]);
    SomethingHappenedNotification::revoke(source: $post, user: $user);
    ```

    `$recipients` is a `User`, an id, an array of users or ids, or a self-contained
    `ActiveQueryUser` (it is serialized into the queue). The source must be saved. Inside a
    transaction the job is queued after the commit and dropped on a rollback
    (`humhub\components\db\AfterCommit`, which also serves other side effects that must wait
    for the commit). Send from `afterSave()` of the source, once per state transition: a recipient
    who already has a notification of the class, source and originator is skipped (`dedupe: false`
    for events that legitimately repeat).
    Several classes for one event, each recipient getting only the best-matching one (e.g. a
    mention rather than a comment notification), go out together as a ranked
    `humhub\modules\notification\components\NotificationSet` instead of excluding users from
    each other's recipients or in `canReceive()`; `Mentioning::withoutNotification()` leaves the
    mentions found by `RichText::postProcess()` to such a set. A new comment notifies the
    mentioned users (`MentionedNotification`), then the author of the replied-to comment (new
    `comment\notifications\CommentReplyNotification`), then the content's followers
    (`NewCommentNotification`).
    To prioritize module-specific notifications at first publication, override
    `ContentActiveRecord::addNewContentNotifications(NotificationSet $set): void` and add
    role entries in priority order. They rank before mentions and generic new-content entries.
    Leave sending to the set so disabled channels or recipient filters can fall back to later
    entries: on insert, store the roles in `afterSave()` without sending their notifications.
    The hook also runs with `silentContentCreation`. Edits do not call it, and neither does a
    restore, even of a content that was never published (a restored content is not announced).

  - **The old hooks and their replacements:**

    | 1.19 | 1.20 |
    |---|---|
    | `html()`, `text()`, `$viewName` + view files, `getViewParams()` | `getMessage(array $params)` with the parameters `displayName`, `displayNames`, `namedCount`, `groupCount`, `content`, `contentTitle`; own parameters from `getMessageParams(): array` (plain strings or `MessageParam::text()`/`emphasis()`/`user()`/`content()`) |
    | `category()`, `getCategory()`, `NotificationCategory` subclasses | static `category(): NotificationCategory` — the module's own category by default (`NotificationCategory::ofModule(static::class)`); `direct()`, `social()`, `followers()`, `content()`, `admin()`, `ofModule(self::class, $icon)` or `new NotificationCategory(...)` |
    | `NotificationCategory::isVisible()` override | the `permissions` of `new NotificationCategory(...)`: global permission classes, any of which makes the category visible |
    | `$priority` | static `priority(): NotificationPriority` (defaults to the category's) |
    | `getGroupKey()` | static `grouping(): ?Grouping` (`humhub\modules\notification\components\Grouping`, shared with activities) — `Grouping::byContent()`, `bySource()`, `byContainer()`, `byClass()` with `andContent()`, `andSource()`, `andContainer()`, `andOriginator()`, `andContentType()`, `andContentVisibility()`, `unseenOnly()`, `withThreshold()`, `withTimeBucket()` |
    | `isBlockedForUser()` override, `send()` override as a filter | `canReceive(User $user): bool` |
    | `$suppressSendToOriginator = false` | `send(notifyOriginator: true)` |
    | `payload($data)`, `$payload` | `send(payload: $data)`; read `$this->payload` (readonly array) |
    | `instance()->from($u)->about($s)->send($r)` / `sendBulk($q)` | `X::send($recipients, source: $s, originator: $u)` |
    | `delete($user)` | `X::revoke(source: $s, user: $user, originator: $u)` |
    | `markAsSeen()` | `X::markSeen($source, $user)` |
    | `$source`, `getContent()`, `hasContent()`, `getContentContainer()`, `getSpaceId()` | readonly `$content`, `$contentContainer`, `$sourceRecord`; `getSpace()` stays |
    | `$record`, `$originator`, `$groupCount` | the same names, readonly and typed; `$recipient` is new |
    | `getContentInfo()`, `getContentPreview()`, `getContentName()` | the parameters `content`/`contentTitle` (of `getSubjectRecord()`), or `ContentHelper::getContentInfo()` |
    | `getGroupUserDisplayNames()`, `getGroupLastUsers()` | the parameter `displayNames` |
    | `beforeMailSend()`, `getMailSubject()` | `getMailSubject(array $params): string` (the plain-text parameters); a `beforeMailSend()` returning `false` because the module sends its own mail: the new static `excludedChannels(): array` returning `[MailTarget::ID]` — the module reads the user's mail switch with `isEnabled()` (below), see [Category, priority, listing](concept-notifications.md#category-priority-listing); a `beforeMailSend()` adjusting the mail (e.g. its sender): `beforeMailSend(MessageInterface $message, NotificationContext $context): void`, called only for a `standalone()` class, see [Mail](concept-notifications.md#mail) |
    | per-notification mail views (`notifications/views/mails/*.php` and `mails/plaintext/*.php`): the text, the content preview, quoted messages, the buttons | `getBlocks(NotificationContext $context): NotificationBlock[]` — `NotificationBlock::heading()`, `text()`, `richText()`, `quote($text, $author, $date)`, `contentPreview($record)`, `button($label, $url)`, `html($html, $text)`; the default is the preview of the subject record and a "View online" button, which the core also appends when the blocks hold no button. Blocks appear in a mail about the notification alone; a notification whose content is the point of the mail (e.g. a news article) returns `true` from the new static `standalone(): bool` so it is never collected with others. See [Content blocks](concept-notifications.md#content-blocks) |
    | `getUrl()` | `getUrl(bool $scheme = false): ?string` |
    | `$markAsSeenOnClick = false` | none: opening a notification always marks its group seen; take it back with `revoke()` when the request is answered |
    | `$requireSource`, `$requireOriginator`, `validate()` | none: a notification without source or originator is simply sent without one |
    | `Yii::$app->notification->getTarget(MailTarget::class)->isCategoryEnabled($category, $user)` | `Yii::$app->notification->getTarget(MailTarget::ID)->isEnabled(SomethingHappenedNotification::class, $user)` |
    | `Module::getNotifications()` override listing the classes of `notifications/` | not needed: every class there extending `BaseNotification` is found; keep an override only to leave classes out |

    The overridable methods are typed now; an override with an old untyped signature
    (`getUrl()`, `getMailSubject()`, `getSpace()`, `beforeMailSend()`) is a fatal error. The
    module-facing methods and classes are marked `@api`; the manager's static methods
    (`dispatch()`, `delete()`, `markSeen()`, `load()`, …), the services and the jobs are internal.

  - **Users' switches of 1.19** (`notification.<category id>_<target>`) are carried over under
    the same id (`<target>.category.<category id>`): to the module's own `ofModule()` category
    when the old id was the module id, else to a category the module defines with its old id
    (Tasks keeps `task` and `task_reminder`). A category with a new id starts from the 1.20
    defaults; mention that in the module's changelog. New categories of a module that needs
    several are prefixed with the module id (e.g. `tasks-reminders`).

  - **Removed:**

    | Removed | Replacement |
    |---|---|
    | `humhub\components\SocialActivity` | `BaseNotification` extends `yii\base\BaseObject`; activities have their own base classes since #7933 |
    | `humhub\components\rendering\Renderer`, `ViewPathRenderer`, `DefaultViewPathRenderer`, `LayoutRenderer`, `MailRenderer`, `MailLayoutRenderer`, `Viewable` | none; `getMessage()`. `MailContentEntry` no longer renders a `Viewable` |
    | `BaseNotification::instance()`, `from()`, `about()`, `send()`, `sendBulk()`, `payload()`, `saveRecord()`, `delete()`, `markAsSeen()`, `html()`, `text()`, `json()`, `asArray()`, `render()`, `getViewName()`, `getViewParams()`, `getGroupKey()`, `getCategory()`, `category()`, `isValid()`, `isOriginator()`, `isBlockedForUser()`, `isBlockedFromUser()` | see the table above; the serialized shape is `NotificationSerializer` |
    | `BaseNotification::$viewName`, `$moduleId`, `$recordClass`, `$markAsSeenOnClick`, `$suppressSendToOriginator`, `$requireSource`, `$requireOriginator`, `$priority`, `$source` | see the table above |
    | `notification\components\NotificationCategory` and `admin\notifications\AdminNotificationCategory`, `comment\notifications\CommentNotificationCategory`, `content\notifications\ContentCreatedNotificationCategory`, `friendship\notifications\FriendshipNotificationCategory`, `like\notifications\LikeNotificationCategory`, `space\notifications\SpaceCreatedNotificationCategory`, `space\notifications\SpaceMemberNotificationCategory`, `user\notifications\FollowedNotificationCategory`, `user\notifications\MentionedNotificationCategory` | the final value object `notification\components\NotificationCategory` (same name, constructed or from its factories); `isVisible()` follows its `permissions`, `getFixedSettings()`: a category that cannot be switched off (`switchable: false`, e.g. `direct`), single channels always on while the others stay switchable (`fixedChannels`, e.g. `[WebTarget::ID, MobileTarget::ID]`), or, for a channel the module serves itself, `BaseNotification::excludedChannels()` |
    | `BaseTarget::handle()`, `send()`, `sendBulk()`, `acknowledge()`, `isAcknowledged()`, `getRenderer()`, `getSettingKey()`, `isEditable()`, `isCategoryEnabled()`, static `getId()`; `$renderer`, `$defaultSetting`, `$acknowledgeFlag`, `$title` | `deliver(DeliveryBatch $batch)`, `isEnabled(string $notificationClass, ?User $user)`, `appliesTo(NotificationCategory $category)`, `$id`, `getTitle()`; the core ids are `WebTarget::ID`, `MailTarget::ID`, `MobileTarget::ID` |
    | `MobileTargetProvider::handle(BaseNotification $notification, User $user)` | `deliver(DeliveryBatch $batch)` — one push per batch: `getPushBody()`, `getUrl()`, `getCollapseKey()`, `isHighPriority()`, `getUnreadCount()` |
    | `NotificationManager::send()`, `sendBulk()`, `getNotificationCategories()` | `BaseNotification::send()`, `NotificationManager::getCategories(?User $user)` |
    | `notification\models\Notification::findGrouped()`, `findUnseen()`, `loadMore()`, `getBaseModel()`, `getSourceObject()`, `getModuleNotifications()`, `getNotificationClasses()` | `Notification::find()->forUser($user)->listed()->unseen()->grouped()`, `NotificationListService`, `NotificationManager::getNotifications()` (the record → object step is internal) |
    | the columns `source_class`, `source_pk`, `space_id`, `module`, `emailed`, `seen`, `send_web_notifications`, `group_key`, `originator_user_id` | `content_id`, `contentcontainer_id`, `source_record_id`, `seen_at`, `listed`, `grouping_key`, `originator_id`; new: `priority` |
    | `notification\models\forms\FilterForm`, `notification\models\forms\NotificationSettings`, `notification\widgets\NotificationSettingsForm` (+ view) | `NotificationSettingsService`, the `NotificationSettings` island (`notification\widgets\SettingsPage`), `GET`/`PATCH /api/v2/notification/settings` |
    | `notification\jobs\SendNotification`, `SendBulkNotification` | `notification\jobs\DispatchJob` (internal) |
    | `notification\renderer\WebRenderer`, `MailRenderer`; the views `views/default.php`, `views/layouts/{web,mail,mail_plaintext}.php`, `views/mails/{default,wrapper}.php` and their plain-text twins | `asWeb()`/`asMailHtml()`/`asMailText()`/`asPush()`; the mail views `@notification/views/mails/notification` and `mails/plaintext/notification` |

  - **Changed signatures and return values:**
    - `NotificationManager::getTarget(string $id)` takes the target id (`WebTarget::ID`,
      `MailTarget::ID`, `MobileTarget::ID`).
    - `NotificationManager::getNotifications()` returns class names, no instances; a handler of
      `EVENT_SEARCH_MODULE_NOTIFICATIONS` adds class names to `$event->result`.
    - `BaseTarget::isEnabled()` takes the class name, not a notification object.
    - The space-related methods of `NotificationManager` moved to
      `notification\services\NotificationSpaceService` — `isFollowingSpace()`, `getFollowers()`,
      `getContainerFollowers()`, `getDefaultNotificationSpaces()`, `getSpaces()`,
      `isTouchedSettings()`, `getNonNotificationSpaces()`, `setSpaces()`, `resetSpaces()`,
      `setSpaceSetting()`, `hasSpace()`. The old methods forward to it and are deprecated.
    - `BaseNotification` is constructed from its record by the core; `new X()` fails.

  - **Channels (targets).** `BaseTarget` declares `public string $id` and `public bool $active`.
    A module target that redeclares one of them untyped (`public $id = 'chat';`) is a fatal error; redeclare with the type. Targets are
    configured by id in `components.notification.targets` (`'web'`, `'email'`, `'mobile'`); an
    entry keyed by class name is merged into the entry of the id the class declares. Mail, push
    and module channels no longer deliver synchronously at dispatch: a delivery layer schedules
    one `notification_delivery` row per notification and channel and a queued `DeliverJob` sends
    the pending notifications of a recipient as one `DeliveryBatch` — one or several
    notifications, a group once — or skips them (seen meanwhile, category switched off for the
    channel, recipient online for `skipWhenOnline`, beyond the `rateLimit`). The new properties
    `$delays`, `$delayWindow`, `$highPriorityDelay`, `$lowPriorityDelay`, `$skipWhenOnline`,
    `$rateLimit` and `$rateLimitWindow` control when; see
    [Delivery](concept-notifications.md#delivery). A target's `deliver()` has to handle batches
    of more than one notification. A target that cannot carry some categories overrides
    `appliesTo(NotificationCategory $category)`; those categories get no switch for it. The web
    list is a switchable channel too: a notification whose category the user switched off for the web is
    stored with `listed = 0` when another channel delivers it, and not at all when no channel
    does.

  - **Settings.** The keys `notification.<category>_<target>` (e.g. `notification.like_email`)
    are converted to `<target>.category.<category>` (`1`/`0`) for `web`, `email` and `mobile` in
    the global and every user's settings — the nine core categories of 1.19 merge into the five
    of 1.20: a category whose every former core category was off is switched off, a category
    none of whose former categories was stored keeps the 1.20 default
    (`NotificationCategory::isEnabledByDefault()`, e.g. `followers` is off for `email` and
    `mobile`), and a value is stored only where it differs from the default. Categories of
    modules are not converted, and all old keys are deleted. Read them through `NotificationSettingsService` or
    `BaseTarget::isEnabled()`.

  - **Tests.** `HumHubHelperTrait::assertHasNotification()`, `assertHasNoNotification()` and
    `assertEqualsNotificationCount()` keep their signatures. The source argument is the record
    the notification is about, matched like `revoke()` matches it: a content
    or content record by its content, a container by its container, a content addon or any other
    record by its record map id. For a like notification that is the liked post or comment, no
    longer the `Like`. Fixtures writing `notification` rows with the dropped columns have to be
    rewritten.

  - **`Migration::renameClass()`** also renames `record_map.model`, so notifications (and
    anything else) referring to a renamed record class through the record map keep resolving. A
    collision with an existing `(model, pk)` of the new class aborts the migration. It renames
    `notification.source_class` only while that column exists.

  - **Behaviour changes users notice:**
    - Mail and push follow the channel settings per category. The *Directly addressed to you* category
      — mentions, friendship requests and answers, space invitations and requests, group
      membership changes, content or comments an administrator deleted — cannot be switched off;
      only the whole channel can.
    - New followers are a low-priority, grouped notification ("Anna, Bob and 2 more are now
      following you").
    - Notifications about content or comments an administrator deleted now reach mail and push.
    - Soft-deleting content removes every notification about it, including those about its
      comments and likes; un-liking removes the like notification.
    - Opening a notification marks its whole group seen; invitations and requests no longer stay
      unseen until they are answered. They are still removed once answered.
    - The notification list is ordered newest group first, no longer unseen first.
    - Mails and pushes are delayed adaptively and collected: the first in a quiet hour goes out
      at once, further ones wait up to 30 minutes and carry everything pending as one message;
      nothing is mailed for what the user has already seen or while they are on the site.
    - The activity summary mail mentions the number of unread notifications, with a link to the
      notification overview.
    - Administrators choose how much mails and push show (*Administration → Settings →
      Notifications*, or `privacyMode` of the `notification` module in the configuration):
      *Full details* (as before, the default), *Hide content* or *Minimal*. The core renders it
      for every notification; a class only offers its sentence without content,
      `getRedactedMessage()`, see below.

  - **Migrating a module** — what `/humhub:refactor-modules` does per repository:
    1. Base the work on `develop` (create it from `master` if missing) and open the PR against it.
    2. Port every class in `notifications/`: `category()` only when the module's own category
       does not fit, `getMessage()` (and `getMessageParams()`) instead of `html()` and the views,
       `grouping()` instead of `getGroupKey()`, `canReceive()` instead of a
       `send()`/`isBlockedForUser()` override; add the `Notification` suffix if it is missing.
       Pass every value through `getMessageParams()` (records the sentence names as
       `MessageParam::content()`), so the privacy mode *Hide content* can show the sentence with
       their types alone. Add `getRedactedMessage()` — a whole sentence without content (e.g.
       "{displayName} assigned you to a task.") — when the sentence names a title, a Space or
       other text; without it mails and push show "{displayName}: {category}". Delete the views
       and the category classes.
    3. Replace every `instance()…send()`/`sendBulk()` with `X::send()`, every `delete()` with
       `X::revoke()` and every `markAsSeen()` with `X::markSeen()`.
    4. Add a migration renaming stored rows of renamed classes (`$this->renameClass()`).
    5. Update targets and push providers (`deliver(DeliveryBatch)`, typed properties) and calls
       of `getTarget()`, `isCategoryEnabled()` and the space methods.
    6. Update tests: the source argument of the notification assertions.
    7. Open a new `<next minor> (Unreleased)` section in `docs/CHANGELOG.md`, set the same version
       in `module.json` and `humhub.minVersion` to `1.20`.

- Added `humhub\modules\activity\components\ActiveQueryActivity::excludeBlockedUsers(User $user)` (1.20): excludes
  the activities of the users the given user has blocked. `defaultScopes()` applies it, so the activity box and the
  mail summary no longer list them. A module that builds its own activity list from `visible()` and `excludeUser()`
  should call it as well.

- **Activities declare their message parameters once.** Like a notification, an activity class
  now adds its own parameters through `BaseActivity::getMessageParams(): array` — plain strings
  or `humhub\modules\notification\components\MessageParam` (`text()`, `emphasis()`, `user()`, `content()`) —, which the
  core renders per output: HTML-encoded for the activity box and the HTML summary mail
  (`emphasis()` and `user()` in `<strong>`), as they are for the plain text mail (`emphasis()` in
  “quotes”, `content()` as type and preview of a record). `BaseActivity::getPreviewLength()`
  gives the preview length of the output being rendered (`$webContentLength` or
  `$mailContentLength` of a `BaseContentActivity`) for a preview of your own. The
  built-in parameters (`displayName`, `displayNames`, `groupCount`, `content`, `contentTitle`,
  `spaceName`) and the rendered output of the core activities are unchanged. See
  [Activities](concept-activities.md).

  ```php
  protected function getMessageParams(): array
  {
      return ['task' => MessageParam::emphasis($this->contentActiveRecord->title)];
  }
  ```

  - **Deprecated** (and marked `@internal`): the per-output parameter methods of
    `BaseActivity` — `getMessageParamsWeb()`, `getMessageParamsMailHtml()`,
    `getMessageParamsMailText()` — and `formatDisplayNames()`; use `getMessageParams()`. Nothing
    breaks: they keep their signatures, are still called and their result still wins, so an
    activity overriding them renders as in 1.19 (including a parameter added to
    `getMessageParamsMailText()` alone reaching the web, and the HTML mail building on
    `getMessageParamsWeb()`). They are no longer overridden by `BaseContentActivity`,
    `BaseSpaceActivity` and the core activities — an override calling `parent::` gets the same
    parameters as before. No runtime warnings.
  - **New, optional**: `BaseActivity::getRedactedMessage(array $params): ?string`, the sentence
    the summary mail shows when the administrator hides content (the notification privacy mode
    *Hide content*); its parameters carry no content (`displayName`, `displayNames`,
    `groupCount`, `contentType` and the `MessageParam::user()` values of `getMessageParams()`).
    Without it the line is `getMessage()` itself when it names nothing but people and the types
    of `MessageParam::content()` values, else "{displayName}: {title}" (the `ConfigurableActivityInterface` title,
    else "New activity"). The core activities implement it. Under *Minimal* the summary mail
    lists no activities but their number: a theme overriding
    `@activity/views/mails/mailSummary` (or its plaintext twin) gets the new view parameters
    `activityCount` and `privacy` (a `NotificationPrivacy`; `$activities` is empty under
    *Minimal*) and should show the count, as the core view does.
  - The activity API is marked: `@api` are `BaseActivity`, `BaseContentActivity` and their
    extension points (`getMessage()`, `getMessageParams()`, `getUrl()`, `getSpace()`,
    `getGroupingQuery()`, the record properties, `$groupingThreshold`,
    `$groupingTimeBucketSeconds`, `$webContentLength`, `$mailContentLength`, `inSpaceContext()`),
    `ConfigurableActivityInterface` and `ActivityManager::dispatch()`/`EVENT_BEFORE_DISPATCH`;
    `GroupingService`, `RenderService`, `ActivityManager::load()`/`afterContentChange()` and
    `BaseActivity::getGroupingService()` are `@internal`. Docblocks only — no visibility or
    `final` changed.
  - **Deprecated**: `humhub\modules\space\components\BaseSpaceActivity` and its `$space`.
    Every activity of a space now has the parameter `spaceName`, `BaseActivity::getSpace(): ?Space`
    and `inSpaceContext()`, so an activity about a space extends `BaseActivity`, as the core
    activities do; a content activity in a space (`BaseContentActivity`) gets `spaceName` as
    well. `BaseSpaceActivity` keeps working. A subclass of `BaseActivity` declaring a
    `getSpace()` of its own must match the new signature.

- **Activities are grouped declaratively and sent by their class**, like notifications. An
  activity class declares its grouping with `BaseActivity::grouping(): ?Grouping` — the
  `humhub\modules\notification\components\Grouping` value object of notifications (`byContent()`,
  `bySource()`, `byContainer()`, `byClass()`, `andContent()`, `andSource()`, `andContainer()`,
  `andOriginator()`, `andContentType()`, `andContentVisibility()`, the activity-only
  `andSourceParent()`, `withThreshold()`, `withTimeBucket()`; `unseenOnly()` fails with an
  `InvalidConfigException`) — and is written with the static `BaseActivity::send($target, $user)`.
  `ActivityManager::EVENT_BEFORE_DISPATCH` now carries a
  `humhub\modules\activity\events\BeforeDispatchEvent` with the typed properties `class`,
  `target` and `user`. The core activities declare `grouping()` with unchanged groups. See
  [Activities](concept-activities.md).

  ```php
  public static function grouping(): ?Grouping
  {
      return Grouping::byContainer();
  }

  TaskCreatedActivity::send($task, $user);
  ```

  - **Deprecated** (no runtime warnings, everything keeps working):
    - `BaseActivity::getGroupingQuery()` — declare `grouping()`. An override is still used and
      wins over `grouping()`, also in a subclass of a core activity.
    - `BaseActivity::$groupingThreshold` and `$groupingTimeBucketSeconds` — use
      `Grouping::withThreshold()` and `withTimeBucket()`. They only apply together with an
      override of `getGroupingQuery()`; setting them for a class declaring `grouping()` (e.g.
      `ContentCreatedActivity`) has no effect any more.
    - `ActivityManager::dispatch($class, $target, $user)` — use `MyActivity::send($target, $user)`.
  - `BeforeDispatchEvent` extends `ModelEvent`, and `$event->data` is filled with the same array
    as before. As before, only `isValid` is taken back from the handlers. Note that
    `Event::trigger()` replaces `$data` with the data a handler was attached with, so read the
    new properties.
  - `BaseActivity::getUrl()` returns a relative URL by default (`$scheme = false`), like
    `BaseContentActivity::getUrl()` and notifications; the core activities overriding it
    (`MemberAddedActivity`, `MemberRemovedActivity`) follow. The summary mail already asks for
    `getUrl(true)`. An override keeping `$scheme = true` still works.
  - The plain text summary mail shows the `content` and `contentTitle` parameters (and the liked
    content of `LikeActivity`) decoded instead of HTML-encoded (`&quot;`, `&lt;b&gt;`), as
    notifications do.
- **Account settings: new "Security & Privacy" page (`user/security`).** Change password, connected
  accounts, profile permissions, the privacy settings of the "General" tab and account deletion
  moved from the "Profile" and "General" tabs and the "Permissions" entry of the left navigation to
  tabs of the new page. The old routes `user/account/change-password`, `connected-accounts`,
  `permissions` and `delete` redirect (301); their views in `@user/views/account/` are removed or
  moved to `@user/views/security/`. The profile permissions are now at `user/security/privacy`.
  - New tab menu `humhub\modules\user\widgets\SecuritySettingsMenu` (`EVENT_INIT`). Sort orders of
    the core tabs: Login 100, Devices & Access 300, Privacy 400, My Data 900 — a two-factor module
    should use 200. Module pages render inside `@user/views/security/_layout.php`.
  - New section stacks `humhub\modules\user\widgets\security\SecurityLoginSections`,
    `SecuritySessionSections` (browser sessions and other access, e.g. app devices and tokens),
    `SecurityPrivacySections` and `SecurityDataSections` (`EVENT_INIT`, `addWidget()`); a section
    extends `humhub\modules\user\widgets\security\SecuritySection`. A tab without visible sections is hidden.
    `SecuritySection::getActions()` puts small buttons next to the section's title (e.g. "Create
    token", "Log out all other sessions"); a row's single action is a ghost icon button with its
    label as tooltip and `aria-label`, as in the core sections.
  - Modules that add security or privacy related entries to `AccountSettingsMenu`, e.g. two-factor
    authentication or a personal data export, should move them to `SecuritySettingsMenu` or
    `SecurityDataSections`.
  - `user_http_session` records `logged_in_at` and `user_agent`;
    `humhub\modules\user\services\UserSessionService` lists and terminates the sessions of a user,
    and `humhub\modules\user\components\User::rotateAuthKey()` invalidates the remember-me cookies of
    other devices.
  - The protected method `AccountSettingsMenu::getSecondaryAuthProviders()` was removed.
  - Profile visibility, hide online status, allowed external content sources and blocked users moved
    from `humhub\modules\user\models\forms\AccountSettings` to the new form
    `humhub\modules\user\models\forms\PrivacySettings` (Privacy tab). Removed from `AccountSettings`:
    the properties `$visibility`, `$hideOnlineStatus`, `$allowedExternalSources`, `$blockedUsers` and
    the methods `getAllowedExternalSources()`, `isHiddenUser()`, `isVisibilityViewable()`,
    `isVisibilityEditable()`, `getVisibilityOptions()`. The view `@user/views/account/editSettings.php`
    no longer receives `$isEnabledOnlineStatus` and `$allowedExternalSources`.
  - A module page rendered inside `@user/views/security/_layout.php` should be served by a controller
    extending `humhub\modules\user\components\BaseAccountController` (account sub-layout and left
    navigation).
  - User gates whose `getAllowedRoutes()` allow `user/account/delete` (or another moved route) must
    allow the new `user/security/*` routes, since the old routes only redirect.

- **Form fields are 38px high with a 1px border.** `%form-control-base` (`_form.scss`) no longer
  sets a 2px border, `min-height: 35px` or the focus border; they come from Bootstrap's `$input-*`
  variables (`$input-padding-y` 7.5px, `$input-border-color`, `$input-focus-border-color`,
  `$input-focus-box-shadow` — an accent ring; on hover the edge takes HumHub's
  `$input-hover-border-color`; `$input-box-shadow` is a transparent no-op). Themes
  that styled fields against the 2px border adjust these variables instead; code that fixed a
  field's height (36px) uses Bootstrap's `$input-height`. Buttons match the field height
  (`$btn-padding-y` 7.5px → 38px); checkboxes and radios are 20px (`$form-choice-size`,
  `$form-choice-border-radius` in `_form.scss`; before: 18px via `padding: 7px`).

- **Select2 is replaced by an own Vue picker (`PickerInput`).** The `<select>` stays the value
  carrier; see `docs/develop/ui-js-vuejs-picker.md`. Removed:
  - The Select2 JS API (`$.fn.select2`, `.select2(…)`), its events (`select2:select`,
    `select2:unselect`, `select2:open`, …) and `afterInitSelect2`. Listen to `change` on the
    `<select>` and use `humhub.modules.ui.picker` (`getItems()`, `setItems()`, `addItem()`,
    `removeItem()`) instead.
  - The JS widgets `humhub.ui.picker.Picker` and `user.picker.UserPicker`
    (`humhub.user.picker.js`). The `<select>` is no action component any more: an action on it
    resolves to the surrounding component, so `PickerFilterInput::$changeAction` is `inputChange`
    (was `parent.inputChange`).
  - `humhub\assets\Select2Asset`, `Select2StyleAsset`, `Select2SearchInputPlaceholderAsset` and
    `humhub\modules\user\assets\UserPickerAsset`; a bundle depending on them has to drop the
    dependency (`PickerInput` is part of the core Vue bundle, the bridge of
    `CoreExtensionAsset`; `humhub-contrib/devtools`' `GiiAsset` depended on `Select2Asset`).
  - `npm-asset/select2` and `kartik\select2`: `IconPicker` no longer extends it, and
    `kartik-v/yii2-widget-select2` stays installed only as an indirect dependency of
    `kartik-v/yii2-widgets`, which core no longer uses.
  - HTML as the image of a picker item (`image` of a search answer, `BasePicker::getItemImage()`):
    give a URL, a `#colour`, an icon name or an image description
    (`['type' => 'user'|'space'|'icon'|'color'|'url', …]`).
- **Deprecated: `data-ui-select2`** is read as `data-ui-picker` until 1.21; `data-ui-select2-allow-new`
  becomes `data-picker-allow-new` (`data-ui-select2-new-sign` is ignored). `data-ui-select2 => false`
  on `Html::dropDownList()` keeps the native `<select>`. `Html::getDropDownListOptions()` now sets
  `data-ui-picker` and `data-picker-search`.
- **Refactored: `BasePicker` renders a native `<select>`** (always `multiple`; with `maxSelection`
  1 the picker shows a single record, the value stays an array) with `data-picker-*` attributes
  and `data-picker-config`, that `PickerInput` mounts on.
  - Subclasses keep their `getData()` keys: the final `getPickerData()` translates them. A
    customized picker (`$url` set, `$defaultRoute` changed or `getUrl()` overridden) stays on its
    legacy endpoint.
  - New: `getSource()` (named source), `getItemSubText()`, `$listed`, `$suggested`, `$maxResults`;
    `getItemImage()` may return an image description array. A picker that allows new items renders
    `data-picker-new-prefix="_add:"`.
  - Styles live in `_picker.scss` behind `$prev-picker` (moved from `_filter-bar.scss`);
    `_select2.scss` is gone. New Sass variables: `$select-menu-field-height`,
    `$select-menu-icon-size`, `$select-menu-icon-color`, `$select-menu-icon-space`,
    `$picker-chip-*`, `$picker-color-size`, `$picker-list-item-bg`.
  - `UserPickerField` searches all users and uses `GET /api/v2/user/picker`, which now also answers
    `displayNameSub` (`UserSerializer::short()` is unchanged); `UserPickerField::selfSelect()`
    targets the action `ui.picker.selectSelf`.
  - `space\widgets\Chooser::getSpaceResult()` gives `image` as a space image description (no HTML)
    and `text` next to `title`; callers that rendered the image as HTML (`humhub/sharebetween`,
    `cuzy-app/cloner`) have to use the description.
  - Acceptance tests: `selectFromPicker()` and `selectUserFromPicker()` are unchanged.

- **A comment section mounts by `contentId` alone; the comments popup has no server route.**
  `<CommentSection :content-id="…">` without `initial` loads its thread through the HTTP API,
  whose `GET content/<id>/comments` also answers `canComment` (the caller's, beside the
  caller-neutral window). Everything else the form needs is the page's, in the core JS config:
  `file.handlers` (the user's import and create file handlers as data,
  `file\serializers\FileHandlerSerializer`), `file.upload.maxAttachedFiles` and
  `file.excludeMediaFilesPreview`. The `Comments` widget embeds the first window, the like
  states and `canComment` - no `uploadOptions`, `submitIconHtml` or `excludeMediaFiles` anymore.
  - Removed: `CommentController::actionShow()` (`comment/comment/show?mode=popup`) and its view
    `showPopup.php`. `CommentLink::MODE_POPUP` keeps working: the link opens the global modal
    client-side (`data-action-click="comment.showComments"`, `data-content-id`). A module that
    linked to the route itself uses that action instead.
  - Removed: `Comments::$parentComment` and `CommentLink::$parentComment`. A section always
    shows a content's whole thread and renders the replies itself. A comment passed as the
    deprecated `object` of either widget now stands for its content.
  - Removed: the unused `comment\widgets\CommentEntryLinks` (see the comment section entry above).

- **The Vue `RichTextField` renders the editor client-side; the form shell is gone.**
  `RichTextField` (see `docs/develop/ui-js-vuejs-forms.md`, "Rich text") renders the editor's
  mount element and boots `ui.richtext.prosemirror.RichTextEditor` on it, with the PHP widget's
  options as props (`preset`, `include`, `exclude`, `pluginOptions`, `mentioningUrl`,
  `placeholder`, `layout`, `autofocus`) and `instanceKey` for the draft backup. Editor plugins
  and presets a module registers keep applying. The PHP `RichTextField` widget is unchanged.
  - Removed (all introduced earlier in this cycle): `humhub\widgets\VueFormShell`,
    `LegacyFormWrapper.vue`, `comment\widgets\CommentFormShell` and its view, the
    `shellHtml` prop of `RichTextField`/`CommentForm` and `getShellElement()` (now
    `getElement()`), the `formShellHtml`, `submitIconHtml`, `uploadOptions` and
    `excludeMediaFiles` props of the comment components, the `comment/comment/form` route
    (`comment\controllers\CommentController`) with `Comments::formProps()`, and the
    `comment.scrollActive`/`comment.scrollInactive` actions.
  - `UploadField`'s and `RichTextField`'s `handlersHtml` prop is `handlers` (the data of the
    core JS config's `file.handlers`).
  - `upload` (`true`, or an own `(files) => Promise<file[]>`) puts files into the text through
    the editor's new `upload` option; `handlers` adds
    the file handlers to the editor's upload menu (its new `fileHandlers` option).
  - The editor's menu shows Tabler icons; a theme that
    styled `.ProseMirror-icon svg` styles `.ProseMirror-icon .ti` too. Its dropdowns are
    Bootstrap's `.dropdown-menu` with `.dropdown-item` rows and take the `$dropdown-*`
    variables like every context menu.
  - The editor is one frame around its menu and text, with an input's focus look - the
    block editor (`.plainMenu`, e.g. a post) shows its menu always, the inline one
    (`.focusMenu`, e.g. a comment) is an input until it is focused, then its menu joins it at
    the top. The frame is `.ProseMirror-menubar-wrapper`; the inline menu no longer floats
    above the input (`margin-top: -27px` is gone), and the menu is one row high in both.
  - `UploadField` takes the file a module's handler announces on `humhub:file:created` after
    its dropdown entry was clicked (drawio, collabora, text-editor and the like).

- **Unused styles removed from the core SCSS.** None of the classes, CSS variables and Sass
  symbols below is used by the core or by a module in the `humhub`, `humhub-contrib` and
  `cuzy-app` organisations. A module or theme that still renders one of the classes has to
  style it itself.
  - BS3 compatibility (`_bootstrap3.scss`): `.label-light`, `.wall-entry-topics`,
    `.heading-link`, `.usersearch-statuses`, `.panel-success`, `.well-small`, `.modal.in`,
    `.modal-dialog-{extra-small,small,normal,medium,large}` (`humhub\widgets\modal\Modal`
    maps these size names to Bootstrap's), the SpinKit loader (`.sk-adjust-huener*`,
    `.loader-modal`, `.loader-postform`), and the helper classes `.colorDefault`,
    `.backgroundDefault`, `.borderDefault`, `.background{Primary,Success,Warning,Danger}`,
    `.border{Primary,Info,Success,Warning,Danger}` and `.colorFont1` … `.colorFont5`.
  - Old directory and marketplace cards: `.directory-filters-footer*`, `.cards-no-results`,
    `.card-archived`, `.card-icons`, `.card-status*`, `.card-image-wrapper`, `.card-details`,
    `.card-tags`, `.form-search-filter-tags` (in `.container-cards`), `.modules-type`,
    `.card-module`, `.container-content-modules*`, `.container-module-updates`, and in the
    space styles `.space-owner`, `.space-member-sign`, `.card-space-link`.
  - Others: `.popover-title`, `.popover-content`, `.popover-navigation` (BS3 names, Bootstrap 5
    uses `.popover-header`/`.popover-body`), `.tabs-small`, `.table-middle`,
    `td.notification-type`, `.wall-stream-footer`, `.md-editor`, `div.PendingRegistrations`,
    `a.input-field-addon` (`a.input-field-addon-sm` stays), `.radio-inline`, `.checkbox-inline`,
    `.bootstrap-timepicker-widget`, and the ids `#content-topic-bar`, `#postFormFiles_list`,
    `#choose-language-form`, `#notification_overview_filter`.
  - Deprecated (1.18) CSS variables: `--background4`, `--background-color-highlight-soft`,
    `--background-color-success`, `--text-color-success`, `--border-color-success`,
    `--text-color-warning`, `--border-color-warning`, `--background-color-danger`,
    `--text-color-danger`, `--border-color-danger` and `--mail-font-family`. Their `--hh-*`
    counterparts stay.
  - Sass: the mixin `button-variant-dark-active()` and the variables `$input-bg-dark` and
    `$input-border-color-dark`.

- **Rarely used Bootstrap 3 classes removed.** `_bootstrap3.scss` keeps only `.panel*`
  (with `.panel-danger`), `.well`, `.loader` and `.img-responsive`; the profile header
  (`.panel-profile*`), `.topic-label-list` and the floated Markdown images moved to their own
  partials. A module still rendering one of these classes has to switch to the Bootstrap 5
  equivalent:

  | Removed | Replacement |
  |---|---|
  | `.label`, `.label-{default,info,success,warning,danger}` | `Badge` widget / `.badge` (neutral), `.badge-{accent,info,success,warning,danger}` |
  | `.panel-info`, `.panel-primary`, `.panel-warning` | `.panel` (or `ContentCard`), a border utility if needed |
  | `.panel.profile .controls` | - |
  | `.media-list`, `.media-left`, `.media-body`, `.media > .pull-left`, `.activities li.activity-entry` | `.d-flex` / `.flex-grow-1`, `.hh-list` |
  | `.help-block` | `.form-text` |
  | `.btn-default` | `.btn-light` (or `Button::light()`) |
  | `.btn-xs` | `.btn-sm` |
  | `.colorPrimary`, `.colorInfo`, `.colorSuccess`, `.colorWarning`, `.colorDanger` | `.text-primary`, `.text-accent`, `.text-success`, `.text-warning`, `.text-danger` |
  | `.colorLink` | - (a link has the link colour anyway) |
  | `.backgroundInfo` | `.bg-accent` |

- **`$isFluid`, `$link-hover-color` and the `$text-color-*-contrast` variables carry `!default`.**
  A theme's `variables.scss` is imported before the core one, so a value a theme set for one of
  them was overwritten until now. Check the look of a theme that sets one of them (e.g. the
  Enterprise Theme's `enterprise-white`, whose `$link-hover-color` applies now).

- **The `theme.css` uses cascade layers** (`@layer core, theme`, see
  [Theme Structure](theme-structure.md#cascade-layers)). Bootstrap and the core are in the `core`
  layer, a theme's `build.scss` in the `theme` layer; the Bootstrap utilities, the custom SCSS of
  the Appearance settings, and the CSS of modules and third-party libraries are not in a layer.
  - A theme rule wins against the core whatever the specificity of its selector, a module rule
    too. A rule of a module or theme that so far lost against a more specific core rule applies
    now - check unscoped module CSS such as `.modal-dialog .modal-header { … }`.
  - A theme overrides a module rule only with `!important`. A module whose look a theme may
    change exposes `--hh-{module-id}-*` variables: it reads them with its value as the fallback
    and never sets them, the theme sets them ([Theme Structure](theme-structure.md#modules)).
  - An `!important` of the core wins against an `!important` of a theme or module. A theme or
    module that overrode one of them (e.g. the Enterprise Theme's upload buttons and mobile
    dropdowns) no longer needs to: those core declarations are without `!important` now.
  - A theme's `build.scss` can no longer read the variables declared in a core partial (e.g.
    `$data-table-gap`), only those of `variables.scss`. Setting them in the theme's
    `variables.scss` works as before.
  - The core styles for third-party libraries moved to `_vendor.scss`, the core's changes to the
    Bootstrap utilities (`.bg-light`, `.link-*`, `.badge.text-bg-*`, `.d-revert`) to
    `_utilities.scss`, both outside of the layers.

- **Design tokens: the colours are Bootstrap's semantic CSS variables** (see
  [Colours](../ui/colours.md) and [Design tokens](concept-design-tokens.md)), so the dark mode
  (`data-bs-theme="dark"`) applies to more of the core: form fields, selects, the editor, inline code and marks.
  - **The colour Sass variables have the names of their tokens**, Bootstrap's where Bootstrap has the role, `$hh-*`
    otherwise: `$text-color-main` → `$body-color`, `$text-color-highlight` → `$body-emphasis-color`,
    `$text-color-secondary` → `$body-secondary-color`, `$text-color-soft2` → `$body-tertiary-color`,
    `$background-color-main` → `$body-bg`, `$background-color-secondary` → `$body-tertiary-bg`,
    `$background-color-page` → `$hh-page-bg`, `$background-color-highlight-soft` → `$hh-accent-bg-soft`,
    `$background3` → `$border-color`, `$text-color-{color}-contrast` → `$hh-{color}-contrast`, each with its
    `-dark` variable. The former names are deprecated: a theme setting one sets the new one
    (`variables-deprecated.scss`), and `Theme::variable()` with a former name returns the new one and logs a
    warning. Removed without a successor: `$text-color-default`, `$text-color-soft`, `$text-color-soft3`,
    `$background4`, `$background-color-highlight`, the alert colours `${background,text,border}-color-{success,warning,danger}`
    and `$default`, `$link`, `$text-color-contrast` (deprecated since 1.18).
  - `--bs-secondary-color` and `--bs-tertiary-color` (`.text-body-secondary`, `.text-body-tertiary`, help texts)
    are HumHub greys, no longer a translucent body colour (see "Two text colours" above); `--bs-border-color`,
    `--bs-secondary-bg` and `--bs-tertiary-bg` are the neutral HumHub greys (`#ddd`, `#ededed`, `#f9f9f9`), no
    longer Bootstrap's bluish ones.
  - **`--bs-body-bg` is the surface** (`$body-bg`, white), as Bootstrap's components expect, no longer the page
    grey. The page is the new `--hh-page-bg` (`$hh-page-bg`). Module CSS that used `var(--bs-body-bg)` for the page
    grey uses `--hh-page-bg` or `--bs-secondary-bg`.
  - The core no longer sets `$input-bg`, `$dropdown-bg`, `$list-group-bg`, `$table-bg`, `$accordion-bg` and
    `$nav-tabs-link-active-bg`: Bootstrap's default, the surface, is right now.
  - The alerts (`.alert-success`, `.alert-warning`, `.alert-danger`) use Bootstrap's colours (`--bs-{color}-bg-subtle`,
    `-text-emphasis`, `-border-subtle`): their text is readable now (contrast 7:1 instead of 2:1).
  - New: `--hh-page-bg`, `--hh-accent-bg-soft` (a light selection, inline code).
  - **Deprecated:** the colour tokens `--hh-text-color-*`, `--hh-background-color-*`, `--hh-background3`,
    `--hh-background4` and `--hh-{background,text,border}-color-{success,warning,danger}`. They keep working as aliases
    of their replacements, so a few take the core's colour: `--hh-text-color-default` `#4b4b4b` → `#555`,
    `--hh-text-color-soft3` and `--hh-background4` → `#aeaeae`, the alert colours → Bootstrap's;
    [Colours](../ui/colours.md#replaced-tokens-and-variables) lists the replacements. A theme that writes one of them (e.g.
    `--hh-background-color-page: #f1f4f5` in `:root`) no longer changes the core: set the Sass variable instead
    (`$hh-page-bg`).
  - Stylelint rejects hex colours and `darken()`/`lighten()` in the core partials (outside `variables.scss`,
    `variables-deprecated.scss` and `_root.scss`).
  - The *Read more* fade of a long content (`ui.showMore`) is a `mask-image` of the collapsed content
    (`.show-more-collapsed`), no longer a gradient coloured by JS: it shows whatever lies behind, in any
    colour mode.
  - Removed: the unused `.form-control.form-search-filter` and `.field-filterform-allfilter` styles.

- **Image sizes and the editor's height limit as CSS variables.** `user\widgets\Image`, `space\widgets\Image`
  (and `UserImage.vue`, `SpaceImage.vue`) write their size as `width: var(--hh-content-container-image-width, 32px); height:
  var(--hh-content-container-image-height, 32px)` (`BaseImage::getSizeStyle()`), so a stylesheet can change it by the variables
  without `!important`. The richtext editor's `maxHeight` plugin option sets `--hh-richtext-max-height` instead of
  an inline `max-height`. Code reading the inline `style.width` of such an image or the editor's inline
  `max-height` gets the variable now; the computed size (`getComputedStyle()`, jQuery `.width()`) is unchanged.

- **Administration → Appearance** is a menu item of its own (`AdminMenu` id `appearance`, controller
  `admin/AppearanceController`, tabs `admin\widgets\AppearanceMenu`), and users get **Account → Appearance &
  Accessibility** (`user/AppearanceController`, tabs `user\widgets\AppearanceSettingsMenu`), see
  `docs/develop/concept-appearance.md`.
  - Removed: `admin\models\forms\DesignSettingsForm` and the view `admin/views/setting/design.php`. Their fields are in
    `AppearanceGeneralForm`, `AppearanceImagesForm`, `ThemeSettingsForm`, `CustomScssForm` and `BasicSettingsForm`
    (pagination, display name, "My Spaces" sorting, stream order, post title). The setting keys are unchanged.
    `/admin/setting/design` redirects to `/admin/appearance/theme`.
  - Removed: `SettingController::actionDeleteLogoImage()`, `actionDeleteIconImage()`,
    `actionDeleteLoginBackgroundImage()` and `actionDeleteMailHeaderImage()`; use
    `/admin/appearance/delete-image?image=logo|logo-dark|icon|login-background|mail-header`.
  - `BasicSettingsForm` no longer has `name`, `defaultLanguage` and `defaultTimeZone` (now `AppearanceGeneralForm`).
    `user\models\forms\AccountSettings` no longer has `language`, `timeZone`, `markdownEditorMode` and
    `getEditorModeList()` (now `AppearanceSettings`).
  - New component `Yii::$app->appearance` (`humhub\components\Appearance`): colour mode and accessibility options of
    the current user. An inline script in the head sets `data-bs-theme`, `data-hh-contrast`, `data-hh-motion` and
    `data-hh-font` on `<html>`. JS: `humhub.require('ui.appearance')` (`colorMode()`, `reducedMotion()`,
    `highContrast()`); jQuery animations are off (`$.fx.off`) while motion is reduced.
  - SCSS: the mixins `hh-reduced-motion` and `hh-high-contrast` (include them on `:root`) replace
    `@media (prefers-reduced-motion: reduce)` and `(prefers-contrast: more)`, so the user's choice wins over the
    system setting. The core sets all animation and transition durations to `0.01ms` while motion is reduced, so
    module styles need no own rule. Bootstrap's `$enable-reduced-motion` is `false` for the same reason: its
    `prefers-reduced-motion` media queries would ignore a user who turned the option off.
  - New image `Yii::$app->img->logoDark`: `SiteLogo` renders it next to the logo (`.hh-logo-light`, `.hh-logo-dark`)
    while the dark mode is allowed. A theme that overrides `widgets/views/logo.php` shows only its own logo.
- **The page frame uses landmark elements.** In `views/layouts/main.php` the first top bar is a
  `<header>` and the second a `<nav aria-label="…">` instead of two `<div>`s; ids and classes are
  unchanged. A theme with its own `main.php` should follow, so assistive technology can list the
  landmarks (`docs/ui/keyboard.md`). `MenuLink` renders `aria-current="page"` on its active link.
  JavaScript that moves the `active` class between menu links has to move `aria-current` with it (see
  `humhub.ui.navigation`). A menu whose active entry is not the current page passes `'aria-current' => null` in
  the render options.
- **Tooltips moved to `humhub.ui.tooltip`.** The delegated tooltip binding left `humhub.ui.additions`.
  Tooltips on `.tt` and `[data-bs-toggle="tooltip"]` are created with `trigger: 'hover'` and appear
  on focus only when the focus came from the keyboard (`docs/ui/keyboard.md`). A click hides them
  through Bootstrap (`humhub.ui.tooltip.hideAll()`) and removes tooltip elements whose trigger left
  the document, instead of `$('.tooltip').remove()`. A module that creates its own
  `bootstrap.Tooltip` should not set `focus` as a trigger.
- **Stream entries are articles in a feed.** `StreamEntryWidget::getAttributes()` renders
  `role="article"`, `tabindex="0"` and `aria-labelledby` (the id of `getTitleId()`, set on the `<h4>` of
  `wallStreamEntryHeader.php`) on the root element; an entry widget that overrides `getAttributes()` merges
  `parent::getAttributes()`, one with its own header view gives its heading that id. The stream content
  (`[data-stream-content]`) is `role="feed"` while it has entries and `aria-busy` while loading. The new `humhub.ui.feed` moves
  the focus with PageDown/PageUp and Ctrl+End/Home in every `role="feed"` and asks for more at the end
  (`humhub:feed:more`, bubbling: a listener acts only when `evt.target` is its own feed); a module's own
  list gets the keys by rendering the roles (`docs/ui/keyboard.md`, "Feeds"). The skip links at the top of the page lead to `#layout-content-column` (the content column beside a space,
  profile, account or admin menu; `#main-content` when the page has none), `#topbar-second` and
  `#layout-sidebar` (the `<aside class="layout-sidebar-container">` of the core layouts); a theme with its
  own layout keeps these ids, a link without a target on the page is hidden by `_base.scss`.
- **Enter and Space trigger `data-action-click`.** On an element that is neither a link nor a button,
  `humhub.action` runs the click action on Enter and Space when the element itself has the focus. A
  module that handles these keys itself calls `preventDefault()` in a handler bound to the element
  (a handler delegated from `document` runs too late and the action fires twice). The element still
  needs `tabindex="0"` and `role="button"`.
- **The account section is regrouped** (`docs/ui/page-header.md`, "Account section"). The left menu
  `humhub\modules\user\widgets\AccountMenu` is titled "My Settings" (also the dropdown entry and the page title)
  and has the entries Profile 100, Account 200 (id `account-settings-settings`), Notifications & E-Mails 300,
  Appearance & Accessibility 400 and Security & Privacy 500; the friendship module adds Friends at 600. A module
  entry should use a sort order of 1000 or more, so it comes after the core entries.
  - "Profile" (`/user/account/edit`) shows one category of the profile fields per page (`?category=<id>`, the
    first one by default) and saves it alone (`HForm::$attributeNames` limits `validate()` and `save()` to the
    fields of the category, `Profile::getFormCategories()` lists the categories with fields by id). The tags have a page of their own (`/user/account/edit-tags`, `User[tagsField]`, scenario
    `User::SCENARIO_EDIT_PROFILE`). The tabs `AccountProfileMenu` are the categories (100, 200, …) and the tags
    after them; the username and e-mail forms are no longer tabs of the profile page. The form no longer uses the
    `ui.form.TabbedForm` widget.
  - "Account" (`/user/account/edit-settings`, tabs `AccountSettingsMenu`: General 100, Modules 200, Topics 300 of
    the topic module) replaces the "General" entry and the "Modules" entry. Its "General" tab is one form
    (`user\models\forms\AccountSettings`, saved by `save()`): username and e-mail address, filled with the current
    values, and the introduction tour. A changed username is saved at once, a changed e-mail address once confirmed
    by the link sent to it. `AccountSettings` has no `language`, `timeZone` etc. any more (see above).
  - Removed: the views `@user/views/account/_userModulesLayout.php`, `changeUsername.php`,
    `changeUsername_success.php`, `changeEmail.php`, `changeEmail_success.php` and `changeEmailValidate.php`,
    the actions `/user/account/change-username` and `change-email` (the "General" form posts to `edit-settings`)
    and the form models `user\models\forms\AccountChangeUsername` and `AccountChangeEmail` (now part of
    `AccountSettings`). `/user/account/change-email-validate` returns to the "Account" page with a status message.
  - "Notifications & E-Mails" (`/notification/user`, tabs `notification\widgets\NotificationSettingsMenu`,
    module pages render inside `@notification/views/user/_layout.php`): the "E-Mail Summaries" page of the
    activity module is its second tab (sort order 200) instead of an entry of the account menu;
    `activity\Events::onAccountMenuInit()` became `onNotificationSettingsMenuInit()`.
  - `user\widgets\SettingsSection` and `SettingsSectionStack` are the base classes of the sections of a
    settings tab, with the view `@user/widgets/views/settingsSection.php` (`.settings-section` instead of
    `.security-section`). `security\SecuritySection`
    extends `SettingsSection`; `SecuritySectionStack` was removed, the security stacks extend `SettingsSectionStack`.
    `getFirstUrl()` moved from `SecuritySettingsMenu` to `PillTabs`. A stack with `$accordion = true` renders its
    sections as the groups of an accordion (`SettingsSection::renderAccordionItem()`, the view
    `settingsSectionAccordionItem.php`), as the "My Data" tab (`SecurityDataSections`) does.

- **Editing a user in the administration** (`/admin/user/edit`) has the pills `admin\widgets\UserEditMenu` in its
  card instead of the `ui.form.TabbedForm` tabs: "Account" (100, the accordion groups General, Access & Visibility
  and Password) and "Profile" (200, `?tab=profile`, one accordion group per profile category). Both are pages of the
  one action `actionEdit()`, and each validates and saves only its own part of the `HForm` (`User` and `Password`, or
  `Profile`). While the form is loaded, validated and saved, the definition keeps its structure
  (`['User']['elements']['status']`, `['Password']`, `['Profile']`, the `delete` button on Account only); the
  account fields are grouped only for the output. So handlers of `HForm::EVENT_AFTER_INIT` keep working. A module
  adds a pill on `UserEditMenu::EVENT_INIT` with a sort order of 1000 or more. After saving, the page stays on its
  pill instead of returning to the list. Adding a user (`/admin/user/add`) is one form without tabs, with the open
  accordion groups Account (with the group and the password) and Profile (the fields of all categories), which leads
  to the pills of the new user. Modules adjust it on `Registration::EVENT_AFTER_SET_FORM` as before; it is grouped
  only for the output.
  - `HForm` renders a sub form (`'type' => 'form'`) with `'collapsible' => true` as a group of an accordion
    (`ActiveForm::beginCollapsibleFields()`), closed unless `'open' => true`. A hidden field has no field container
    any more (`.mb-3.field-<id>`).
  - `HForm` no longer writes the selection of a `checkboxlist` field back to the model when it renders it: the
    model keeps its stored string (values joined with the field's `delimiter`), and the selection goes to the
    input only. Code that reads the model after the form was rendered and expects an array now gets that string
    (e.g. `explode(CheckboxList::MULTI_VALUE_DELIMITER, $profile->$field)`). Submitted values are still an array
    until the model is saved.

- **`AdminMenu` and `AccountMenu` are section menus** (`humhub\widgets\menu\SectionMenu`: a card with
  the area's title and a vertical `.nav`), no longer `LeftNavigation` panels. Their entries are
  `.nav-link`s in `.nav-section` instead of `.list-group-item`s, and `panelTitle` is `title`.
  Entries added through the menus' events need no change; something waiting behind an entry is
  the entry's `count` (shown as the dot), not badge HTML in the label. Tests, tours and themes
  that select `.left-navigation`, `.panel-heading` or `.list-group-item` on these two menus need
  the new classes. The space and profile menus stay `LeftNavigation`s, as content cards.

- **Sudo mode** (`docs/develop/concept-sudo-mode.md`): changing the e-mail address, the username or the password,
  deleting the account and creating a personal access token ask for a recent confirmation instead of a "current
  password" field. `AccountDelete` has no `currentPassword` attribute any more; `Password`'s scenario `changePassword` neither (the forced change after a login uses the new
  scenario `mustChangePassword`, which still asks for it). The password change posts to `user/security/change-password`
  (was `user/security/login`). `humhub\modules\oauth\components\RecentAuthentication` was removed, as was
  `PersonalAccessTokenForm::$currentPassword`. Modules protect their own sensitive actions with the action filter
  `humhub\modules\user\components\SudoFilter` and mark the form with `ActiveForm::$sudo`, so the dialog opens before
  it is sent; `SudoFilter::$when` and inputs marked `data-sudo-field` narrow both to the changes that need it.
  `SudoMode::forCurrentUser()->isActive()` tells whether the user confirmed recently.
  `RequestClass::current()` classifies the current request as the gates do. An API controller of a module's
  administration sets `BaseController::$administration`, so the browser session needs the sudo mode there too.

- **`jbroadway/urlify` is no longer a dependency** (and with it `voku/portable-ascii` and `voku/stop-words`).
  Space URLs are generated with `yii\helpers\Inflector::slug()`. A module that uses `URLify` switches to
  `Inflector::slug()` or requires the package in its own `composer.json`.

- **`humhub\widgets\CropImage` runs on Cropper.js instead of Jcrop.** The package `raoul2000/yii2-jcrop-widget` is
  gone: `CropImage` no longer extends `raoul2000\jcrop\JCropWidget`, `raoul2000\jcrop\JCropAsset` no longer exists, and
  `.jcrop-*` styles have nothing to apply to. `selector` and `pluginOptions` stay, and the options keep their Jcrop
  names: `aspectRatio`, `minSize`, `setSelect`, `bgColor`, `bgOpacity`, `boxWidth`, `keySupport` and `onChange`, which
  gets `{x, y, w, h, x2, y2}` in pixels of the image. Other Jcrop options are ignored. The widget renders the hint for
  the keyboard, so it belongs below the image.

- **`mistic100/randomcolor` is deprecated and will be removed in 1.21.** The core no longer uses it: a new space gets
  its colour from `humhub\helpers\ScssHelper::getRandomColor()`, which keeps the contrast to its white initials. A
  module that uses `Colors\RandomColor` switches to that method for colours under white text, or requires the package
  in its own `composer.json`. `behat/gherkin` is no longer pinned in the core, Codeception brings it along for the tests.

- **Sizes are in rem on Bootstrap's defaults** (`docs/ui/typography.md`, `docs/ui/bootstrap.md`).
  `$font-size-root` is no longer set: `1rem` is the browser's font size (16px by default), not 14px. Text stays 14px
  (`$font-size-base: .875rem`).
  - rem values written against 14px are 14 % larger now. Use Bootstrap's steps instead (`$spacer * .5`, `p-2`,
    `$font-size-sm`, `.small`). px values keep working but don't follow the browser's font size.
  - The interface has six text styles (`docs/ui/typography.md`). The core's SCSS takes one with
    `@include hh-text-style(<name>)`; `h5`/`.fs-5` is a title (16px) and `h4`/`.fs-4` a large title (17.5px), one step
    below Bootstrap's sizes. A module's own stylesheet takes a style's size from `var(--hh-font-size-meta)`,
    `var(--hh-font-size-title)` or `var(--hh-font-size-title-lg)`. Buttons, tabs, menu entries (`.nav-link`,
    `.dropdown-item`) and form labels are weight 500; heading tags are 600 in the emphasis colour, `strong`/`b` 600.
  - A theme that set `$font-size-root` sets `$font-size-base` instead.
  - These overrides are gone, Bootstrap's defaults apply: `$grid-gutter-width` (`1.5rem`), `$btn-padding-*`,
    `$btn-font-size-lg`, `$btn-border-radius*` (6px), `$input-padding-y`, `$badge-font-weight`, `$badge-padding-*`,
    `$badge-border-radius`, `$dropdown-padding-y`, `$popover-border-radius`,
    `$progress-height`, `$progress-border-radius`, `$toast-font-size`, `$tooltip-font-size`, `$line-height-base`.
    Buttons and fields are 39px high (`$input-btn-padding-y: .5rem`).
  - Removed: `$select-menu-option-padding-y`, `$data-table-actions-toggle-size`, `$data-table-actions-toggle-icon-size`,
    `.badge-space-chooser`, `.module-controls`.
  - No rule sizes `h1`–`h6` by their context any more (`.panel h1`, `.hh-list h4`, `.wall-entry h4`/`h5`, a plain `h3`
    in a content card, the global `h4` and `h5`): a heading has Bootstrap's size unless it is the title of a component
    (`.card-title`, `.modal-title`, `.panel-heading`, `.panel-title`, `.wall-entry-title`) or carries `.fs-*`.
  - Text in a `.panel-body` and in a dialog is 14px (was 13px). Each top bar is `min-height: var(--hh-topbar-height)`
    (`3.5rem`, 56px) instead of `height: 50px`; `--hh-fixed-header-height` is derived from it. The account picture and the
    current space's image in the bars are 40px (were 32px).
  - A `.panel` looks like a content card: 16px padding (the heading `1rem 1rem .5rem`, as a card's header), 8px
    radius, a semibold heading in one tone (a `<strong>` in it takes the heading's weight). A view that made up for
    the old 8px padding (`pt-0` on the `.panel-body` below a heading, negative margins) drops that.
  - `_bootstrap3.scss` (the styles for Bootstrap 3 markup such as `.panel` and `.well`) is deprecated and will be
    removed in 1.21.

- **Core renders content cards instead of Bootstrap 3 panels** (`docs/ui/card.md`): the stream entries and the form
  above them, the sidebar widgets, the space and profile header and menu, the about pages, the sign-in, registration
  and password pages, the installer, the error pages, the notification overview and the wrapper of the section
  layouts.

  | Panel | Card |
  |---|---|
  | `.panel.panel-default` | `.card.content-card` |
  | `.panel-heading` | `.card-header` with the title in `.card-title` (the same tag: `h3.panel-title` → `h3.card-title`, text in a `div.card-title`) |
  | `.panel-body`, `.panel-footer` | `.card-body`, `.card-footer` |
  | `.panel-danger` | `.card.content-card.content-card-danger` |
  | `.btn-panel-title-action` | `.card-title-action` |

  - Kept: hook classes and ids (`.panel-profile*`, `#panel-activities.panel-activities`, `#space-members-panel`,
    `.panel-tour`, `.left-navigation`, `.wall_<id>`, …) and `LeftNavigation::$panelTitle`.
  - A module's `.panel` keeps its look until 1.21 (`_bootstrap3.scss`), and so do the `.panel-heading` and
    `.panel-body` of a module view inside the card of a section layout. To match core, a sidebar widget renders a
    `SidebarCard` (below), a page a `ContentCard`.
  - A content card has `$content-card-margin-bottom` (16px) below it, as a panel had; in a stack with a gap
    (`.d-flex.flex-column.gap-3`) the gap separates the cards.
  - Themes, tests and scripts that select `.panel`, `.panel-heading` or `.panel-body` in core's views (a stream entry,
    a sidebar widget, `#login-form .panel-heading`, `.closest('.panel')`) select the card classes.

- **A sidebar widget is a `humhub\widgets\SidebarCard`** (`docs/ui/sidebar-card.md`): the card beside the stream of
  the dashboard, a space or a profile, with its title, a ⋮ menu and the option to collapse it. Every sidebar widget of
  core renders one.
  - **Deprecated (removed in 1.21):** `humhub\widgets\PanelMenu` and its JS widget `ui.panel.PanelMenu`
    (`humhub.ui.panel.js`). A module's panel with `PanelMenu` keeps working until then.
  - To match core, a widget's view replaces the `.panel` and `PanelMenu` with:
    ```php
    <?php SidebarCard::begin([
        'title' => Yii::t('MyModule.base', 'Upcoming events'),
        'menu' => [new MenuLink(['label' => Yii::t('MyModule.base', 'Settings'), 'url' => $url, 'icon' => 'cog'])],
        'options' => ['id' => 'my-module-snippet'],
    ]) ?>
        …
    <?php SidebarCard::end() ?>
    ```
    `extraMenus` HTML becomes `menu` entries (`MenuLink`, or a `DropdownMenu`). The collapse option is on by default
    (`collapsible`); `PanelMenu`'s `collapseId` is `SidebarCard`'s, so a remembered state carries over.
  - `ActivityBox` renders a `SidebarCard` around its island; the island (`ActivityBox.vue`) renders the list only, its
    props `panelMenuHtml` and the heading are gone.

- **The container widths are Bootstrap's** (`$container-max-widths`: `md` 720px, `lg` 960px, `xl` 1140px, `xxl`
  1320px) instead of Bootstrap 3's 770/970/1170/1200px; below `md` the container keeps the full width. A theme or
  module that lined something up with the old widths (e.g. a fixed `width: 1170px`) takes the container's width instead.

- **Notification wording: capitalized Post, Comment and Space; the Comment and Reply links are one translated text**
  (humhub/humhub#8792):
  - The counter of the Comment link moved from `.comment-count` into `.comment-label` (`data-label` with the
    `{count}` placeholder, `data-label-zero`): the link is one translation, `Comment ({count})`, and the text without
    comments is the translation without the brackets (`CommentLink::getLabel()`, `getLabelTemplate()`,
    `getLabelWithoutCount()`). A theme or module that reads or styles `.comment-count` loses the counter, e.g. the
    clean-theme hides the link text and shows only `.comment-count`. The Reply link of a comment (`CommentEntry.vue`)
    shows `Reply ({count})` the same way and has no `.comment-count` any more.
  - `Post::getContentName()` and `Comment::getContentName()` return the capitalized nouns ("Post", "Comment"), like the
    other content types, because they are inserted into sentences ("... commented on your Post").
  - The keys `CommentModule.base` `comment`, `PostModule.base` `post` and the lowercase Space strings (`space`,
    `spaces`: e.g. `SpaceModule.chooser` `My spaces`, now `My Spaces`) are removed. A module that uses them
    shows the English text instead of a translation; use the capitalized keys, or your own texts.

- **A test suite runs with exactly the modules its `tests/config/test.php` lists** (`docs/develop/intro-testing.md`).
  Before each test (an acceptance suite: before the suite) every enabled non-core module that is not under `modules`
  is disabled, and functional suites now enable the listed modules too. A suite that relied on a module being left
  enabled by another suite, or by an earlier run on the same database, lists it now, the module under test included
  (e.g. a theme module whose `modules` is empty or missing). Removed: the step `HumHubHelper::initModules()`
  (`$I->initModules()`); the suite's `modules` list replaces it.
  - A listed module that is enabled already is not enabled again before each test. Its `enable()` no longer runs after
    the fixtures have loaded, so data it installs there (e.g. default records the fixtures delete) is set up by the
    test after `parent::setUp()`. The event handlers of its `config.php` are attached once instead of twice: a test that
    passed only because a handler ran twice fails now.

- **Only POST runs these state-changing actions**: `/admin/setting/clear-cache`, `/admin/setting/mailing-server-test`,
  `/admin/information/database?migrate=1` and `/tour/tour/hide-panel` answer a GET with 405. A link to one of them
  posts (e.g. `data-method="post"`). After saving the mail server settings, `/admin/setting/mailing-server` redirects
  with 307, so the browser repeats the POST request to `mailing-server-test`.

- **Tests run on PHPUnit 11** (was 9.6), with `codeception/module-webdriver` 4, `codeception/verify` 3 and
  `symfony/browser-kit` 7.4. For a module with its own tests:
  - `codeception/specify` is no longer installed, as it does not support PHPUnit 10 and later. Remove
    `use Codeception\Specify;` and the `use Specify;` trait from the test classes; a `$this->specify()` block becomes a
    test method of its own.
  - Data providers are `public static` methods.
  - A test class can't have methods of its own named like the final ones of `TestCase`, e.g. `name()` and `output()`.
  - `$this->getName(false)` is now `$this->name()`, and `$this->markTestSkipped()` replaces throwing `SkippedTestError`.
