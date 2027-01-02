HumHub Changelog
================

1.21.0 (Unreleased)
-------------------
- Chg #9018: Code: native `void` return type on public methods that return nothing; a module overriding one of them adds `: void` (see `docs/develop/module-migrate-1.21.md`)


1.20.0 (Unreleased)
-------------------
- Enh #9038: Dev: PHPStan also analyzes the views
- Enh #9039: Dev: PHPStan also analyzes the tests
- Enh #9037: Code: fixed the syntax and types of `@var` annotations, placed below the imports in views
- Enh #9032: Code: exceptions thrown in a `catch` keep the previous one, strict `in_array()` and `array_search()` on values of the same type
- Enh #9031: Code: double quotes instead of escaped single quotes
- Enh #9030: Code: curly braces on dynamic property and method names
- Enh #9029: Code: array types in `@param` and `@return` tags
- Enh #9028: Code: removed comments that only repeat the name of the class, method or property
- Enh #9027: The ⋮ button of posts and comments is a ghost icon button (`.btn.btn-ghost.btn-icon-only`) like in cards and page headers
- Enh #9026: Vue: `DropdownMenu` renders the ghost ⋮ button itself (`ghost-toggle`), used by headers, data table rows and `SelectionMenu`
- Fix #9025: Status messages shown after a redirect are now escaped for the inline script they are output in
- Fix #9011: The unsent text of a create form no longer shows up in the create form of another content type
- Fix: Files with brackets in the name or alternative text are attached to the post or comment, and not deleted when it is edited
- Fix: Old emoji shortcodes are not replaced in links, lists and addresses like `a;b;c` or `00:1a:cd:ee`
- Fix: WebDAV locks need the right to change the file, and the size of the clients' temporary files is limited
- Fix #9023: OAuth clients with full access or without a consent page can only be edited and deleted by system administrators
- Fix: Attaching an upload to a comment requires the right to edit the comment, not the post (the 1.19.6 fix, lost in a merge)
- Enh #9016: Dev: Rector runs in CI, run locally with `composer rector -- --dry-run`
- Enh #9021: Dev: registered Rector rules that need no change on the current code in `rector.php`, to keep it that way
- Enh #9017: Tests: `void` return type on public methods of new tests
- Enh #9035: Tests: `declare(strict_types=1)` in the remaining tests, more precise asserts
- Enh #9015: Tests: `declare(strict_types=1)` in the remaining tests
- Enh #9014: Code: param and return types on closures and arrow functions
- Enh #9034: Code: `readonly` private properties, `instanceof` over null compare, types on remaining closures
- Enh #9013: Code: `=== []` over `empty()` on arrays
- Enh #9012: Dev: Rector keeps class names in migrations as strings
- Enh #9033: Code: removed needless casts and `null` arguments, first-class callable syntax
- Enh #9004: Filter bar takes one row, the filters that don't fit fold behind "More filters"
- Fix #9005: The ⋮ button of sidebar cards, content cards and page headers has all four corners rounded
- Fix #9006: The pager shows chevrons for the first, previous, next and last page, no longer the same icon for first and previous, and for next and last
- Enh #8996: Delegated admins administrate and impersonate only users whose admin permissions they hold; Access Admin Information is read only
- Fix: A retryable queue job left in the queue after an aborted attempt runs again only while its `canRetry()` allows it, as yii2-queue 2.3.9 no longer checks this
- Fix #8999: The list of preloaded assets no longer grows with every registered asset bundle, which slowed down processes rendering many pages
- Fix #8988: Rendering a checkbox list of a form (`HForm`) no longer replaces the model value with an array
- Chng #8984: Updated Composer dev packages: Codeception, PHP CS Fixer, Yii debug, faker and gii
- Chng #8986: Updated Composer packages: PhpSpreadsheet, Yii Bootstrap 5, imagine, jui, queue and redis
- Fix: Security hardening found by Anthropic's OSS Scanner whose fixes change behaviour and therefore ship with 1.20, e.g. POST-only admin actions, mail links built from the Base URL, the installer staying closed while the settings cannot be read, and a strict `.env` parser (see `docs/develop/module-migrate-1.20.md` and `docs/admin/upgrade-v1.20.md`)
- Enh #8998: Dev: Codeception tests in CI keep their database in memory
- Fix #9036: Tests: messages passed to `assertValue()` in `ListFiltersTest` are shown on failure
- Enh: Code: removed `@param` and `@return` tags that repeat the native type
- Enh #8995: Tests: faster logins of test users
- Enh #8993: Dev: Codeception tests in CI run without Xdebug, a new push to a pull request cancels its outdated run
- Chng #8991: Tests: updated PHPUnit to 11 and the Codeception modules, removed unused `codeception/specify`
- Enh #8977: Code: valid types and order in docblocks
- Enh #8976: Code: removed needless parentheses and unused imports, `=== null` instead of `is_null()`
- Enh #8970: Dev: PHPStan on level 0 in CI, run locally with `composer phpstan`
- Enh #8978: Code: single quotes for strings without variables
- Enh #8979: Code: removed doubled empty lines
- Enh #8975: Code: space after `//` and `#` in comments
- Enh #8982: Code: removed dead docblock headers and doubled empty lines in docblocks
- Chng #8974: Updated Symfony mailer packages to latest 7.4
- Enh #8957: Docs: correct the module version rule and the release lines of the branches
- Enh #8967: Code: `===` over `==` where both sides have the same type
- Enh #8966: Code: `??=` over the remaining if-null assigns
- Enh #8965: Code: positive `instanceof` in ternaries over negated ones
- Enh #8964: Tests: `string` return type on test helper methods
- Enh #8963: Code: `bool` return type on `down()` of migrations
- Enh #8962: Code: `bool` return type on migration and test helper methods that return a bool expression
- Enh #8961: Tests: `void` return type on protected methods of tests and migrations
- Enh #8960: Code: `array` return type on methods of tests and final classes
- Enh #8959: Code: `void` return type on remaining public methods of tests, migrations and final classes
- Enh #8955: The confirmation before impersonating a user says that private Spaces and private content are hidden, when `allowPrivateContentAccess` is disabled
- Fix #8952: Notification settings: "Reset to defaults" and the autosave line are part of the categories card, not on the page's background
- Fix #8953: A file the rich text editor uploaded is deleted when an edit removes it from a comment, as for posts
- Enh #8941: Pill tabs that don't fit move into a "more" menu; edge fades on touch screens
- Fix #8947: The notification count in the top bar was hidden behind the Messages button, and a single digit made an oval
- Enh #8946: Code: `[] ===` over `empty()` on arrays, simplified negated conditions, `&&` and `||` over `and` and `or`
- Enh #8945: Code: direct paths over `dirname(__DIR__)` concat
- Enh #8944: Code: bool expressions returned directly
- Enh #8943: Code: explicit null returns
- Fix #8940: Hide empty "Pending approvals" tab for administrators who are also group managers
- Enh #8939: Dev: the docs of the file variants say what changes in 1.21
- Enh #8935: The search finds posts and comments by the transcript of their video and audio files (`transcript.txt`)
- Fix #8934: Data table: more columns visible by default than the limit locked a column switched off in the columns chooser
- Enh #8932: Dev: registered Rector rules applied in recent pull-requests in `rector.php`
- Enh #8931: Media viewer shows HEIC, HEIF and TIFF images as a JPEG copy
- Enh #8929: Code: removed unused private properties, constants and closure uses
- Enh #8928: Code: removed dead docblock tags
- Enh #8923: Code: removed dead code
- Chng #8930: Dev: upgraded Rector to 2.9.4 and PHPStan to 2.4.0
- Enh #8927: Icon buttons and badges show the core tooltip instead of the native title
- Fix: Latest activities: a sentence on one line has its time below it, as high as the picture beside it
- Enh #8922: Code: native types on private properties, readonly final classes
- Enh #8917: Code: `::class` instead of class name strings
- Enh #8919: Tests: `declare(strict_types=1)` in support files and configs
- Enh #8918: Tests: `declare(strict_types=1)` in fixtures and data
- Enh #8921: Code: native return types on arrow functions
- Enh #8924: Code: removed unused private methods
- Enh #8916: Code: `??=` instead of if-null assigns
- Enh #8913: Tests: `declare(strict_types=1)`
- Enh #8911: Code: identical comparison where both sides have the same type, no `else` after `return`
- Enh #8914: Code: `instanceof` instead of null checks on nullable objects
- Enh #8912: Code: `declare(strict_types=1)` where it is safe
- Fix: The reset button of the space chooser's search keeps the menu open and the focus in the field; a named button of 24px
- Fix #8910: The "Profile" entry of "My Settings" stays active on its "Tags" tab
- Enh #8910: Radio cards (e.g. the notification profiles) blend their edge and fill in on hover and when chosen
- Fix #8899: Icon-only buttons and dropdown toggles are as high as a labelled button; the notification bell is square
- Enh #8899: Removed animate.css (`AnimateCssAsset`), whose version 3 class names had no effect
- Fix #8909: The Marketplace no longer offers "Configure" after activating a module to administrators without the Manage Settings permission
- Enh #8905: Tests: `void` return type on public methods of tests
- Enh #8906: Code: removed null property defaults, unused imports and unused variable assigns
- Enh #8902: Code: `void` return type on public methods of final classes
- Enh #8903: Code: native types on closures, arrow functions and private methods
- Enh #8901: Tests: specific PHPUnit asserts and Codeception `DataProvider` attribute
- Enh #8900: Code: removed `@param`, `@return` and `@var` tags that repeat the native type
- Enh #8904: Code: `void` return type on public methods of migrations
- Enh #8897: Tests: specific PHPUnit asserts instead of `assertTrue()` on an expression
- Fix: Leaving the editor's full screen right after entering it keeps the focus on the button instead of moving it back into the editor
- Enh #8896: The browser floor is declared once (`browserslist` of `package.json`): the Vue build's target, checked by Stylelint and ESLint
- Fix: The Vue build compiles a module with the core's Vue compiler, not with one in the module's own `node_modules`
- Chg #8878: Vue islands on native ES modules: import map, one bundle per module loaded on first use, custom elements, `override()`
- Fix #8878: `humhub.i18n.preload()` no longer resolves before the categories asked for while a batch loads
- Enh #8879: Mention suggestions show a second line under the name: a user's subtitle, "no notification" for a Space, or a module's `description`
- Fix #8879: Selecting a mention suggestion without guid threw a JavaScript error instead of closing the list
- Fix #8879: Mention suggestions no longer read a user's online status before the name
- Fix: The text of an alert or pale badge also reads on the surfaces in the dark mode and reaches 7:1 in high contrast
- Fix: An invalid picker gets the focus of a form answered with errors: its input, not the hidden select or a chosen item's remove button
- Enh #8894: `Badge` named by meaning: `neutral()`, `success()`, `info()`, `warning()`, `danger()`; Bootstrap colours deprecated
- Fix #8887: A form answered with validation errors puts the focus on its first invalid field, in dialogs too
- Fix #8886: The chevron of a closed filter select points down, like the form selects
- Fix #8890: The themes of a module enabled in a running process (e.g. by a test suite) are listed
- Fix #8884: The data table shows the page before instead of "No results" when the last row of a page goes
- Enh #8881: Send e-mail through Microsoft 365 with the Graph API (`microsoftgraph+api://` DSN)
- Fix: The icon of a module's stream entry is no extra tab stop and no "Permalink" link beside the title
- Enh #8877: OpenID Connect provider: ID token, discovery, JWKS and RP-initiated logout
- Enh #8880: Badges: one pale look in PHP and Vue; data table column type `chip` renamed to `badge`
- Fix: Editing a comment puts the keyboard focus into the editor, at the end of the text
- Fix #8870: The data table and the Vue menus no longer lose the keyboard focus after an action (row, bulk, dialog, paging to the end)
- Fix: Activity mails link with "View online" like the notification mails
- Fix #8862: Profile header menu: the "Follow" entry lines up with the other entries
- Fix #8857: Highlighted code blocks follow the dark mode and high contrast; their colours reach 4.5:1
- Chg: Removed the styles of `.form-group-search` and `.form-control.form-search`; use `.search-field`
- Fix #8873: Creating a group with an empty file storage quota no longer fails; an empty quota is saved as 0 (unlimited)
- Fix #8867: Image upload buttons (appearance settings, profile and Space header) reachable by keyboard and named
- Chg #8866: Removed `humhub.modules.space.guid()`, which always returned `null`; use `content.container.guid()` with `space.isSpacePage()`
- Enh #8861: Docs: a menu handed to `PageHeader`, `ContentCard` or `SidebarCard` as an object fires `EVENT_INIT` only
- Fix #8868: No orphan separator in the header line of a stream entry
- Fix #8860: Tests: the acceptance helper `createProfileField()` selects the field type by its id (the `ProfileCest` failure since #8854)
- Fix #8865: Administration and My Settings no longer scroll sideways on a narrow screen when a menu entry shows the waiting dot
- Fix #8855: Message extraction no longer stops at an `i18n.t()` example in a JS comment; the stray `Category` message files are removed
- Fix #8836: Chips and pills (data table, Marketplace, Space and people cards, pickers) show the HumHub tooltip instead of the browser's `title`
- Enh #8854: Requests address records by `recordId` and profile field types by id instead of class names
- Fix #8847: The edit form of a comment lists its attached files again and removes them
- Fix #8859: Data table: the table below a page header is as wide as the header on a wide screen (`<data-table>` is a block)
- Fix: The Attach button of the editor is pressed like the other buttons; in the comments it keeps its edge
- Fix #8852: Comment: "Cancel Edit" is a button, the focus stays on the comment
- Enh #8850: Tests: a suite runs with exactly the modules it lists
- Enh #8853: Tests for a notification channel that is both fixed and excluded (on for the module, not delivered by core)
- Enh #8851: Data table: DOM event `humhub:data-table:row-action` after a successful row action
- Enh #8846: Carets are Tabler's chevron as in the design system, not Bootstrap's triangle (`$enable-caret` is off)
- Fix: A disabled field of a Vue form or of the filter bar stays in the Tab order (`aria-disabled`)
- Fix #8848: The ⋮ of a comment sits in line with the end of its text and its author's line
- Enh #8838: Extension slot `comment.addons` for a module's own output below a comment
- Enh #8845: A video in the rich text shows its subtitles; the editor's dialog of a video or audio file offers its edit handlers (subtitles) and opens with Enter
- Enh #8841: Attached images can be described for people who cannot see them (ALT in the file rows of a form)
- Enh #8842: Provisional hook for a module to upload some files itself in the Vue upload field and editor
- Enh #8839: Widget stack `WallEntryIcons` for the status icons in the header line of a wall entry, extendable by modules
- Enh #8840: A notification category can keep some channels always on while the others stay switchable (`NotificationCategory::$fixedChannels`)
- Fix: The update from 1.19 keeps the notification settings of module categories whose id is not the module id (e.g. Tasks)
- Enh #8830: `BaseNotification::beforeMailSend()` adjusts the mail of a standalone notification
- Enh #8833: Shared `EntityCard` Vue component; `UserCard` and `SpaceCard` usable on any page (`VueExtensions::register()`)
- Enh #8829: A notification class can leave out channels its module serves itself (`BaseNotification::excludedChannels()`), e.g. the e-mail when the module sends its own mails
- Fix #8832: A checkbox or radio row is 24px high, its label padded to it and the box or circle staying 20px; a switch's target is 24px high (WCAG 2.5.8)
- Fix: The `label` option of a checkbox or radio field renders a `<label>` of it, no longer plain text
- Enh #8834: Date range filter for lists (`DateRangeFilter`, filter bar type `daterange`)
- Enh #8831: `Chooser::$label` and `Chooser::$icon` set the label and icon of the space menu button outside a space
- Enh #8826: File storage quota per group, with the storage used as an optional column in the user administration
- Enh #8824: The compiled theme variables are kept for the process, so enabling a module (e.g. before every API test) no longer compiles them again
- Enh #8822: Editing a user in the administration has the pills Account and Profile with accordion groups instead of tabs; adding a user is one form
- Enh #8817: OAuth userinfo endpoint `/oauth/userinfo` with the scopes `profile` and `email` for single sign-on clients (claims named as in OpenID Connect)
- Enh #8817: OAuth clients of administrators ask for the consent once: a user holds one grant per client, later sign-ins of confidential clients continue it without the consent page and the sudo mode; the notification is sent for a new grant only
- Enh #8817: OAuth clients of administrators can be restricted to the members of groups
- Enh #8815: `php yii cache/warm` publishes the assets of the core and the enabled modules and builds the theme CSS in advance, e.g. after a deployment
- Enh #8814: Removed the unused asset bundles `Html5shivAsset` and `CaretjsAsset`
- Enh #8806: The search finds posts and comments by the subtitles of their videos and audio files and by the recognized text of images and PDFs (`recognized-text.txt`)
- Enh #8805: Accessibility option "Show subtitles automatically": videos and audio files start with the subtitles of the user's language, else the first ones; off by default
- Enh #8804: Export the audio track of a file, or a part of it, as WAV for speech-to-text servers (`AudioTrack::exportWav()`)
- Enh #8803: Audio track of video and audio files for speech recognition (`AudioTrack` converter, ffmpeg) and the extension slot `file.subtitles` in the subtitles dialog
- Enh #8802: Removed the unmaintained blueimp jQuery-File-Upload plugin; uploads use the core's own transport
- Enh: The preview image of an upload is created when it is first shown, not in the upload request
- Fix: Translation categories without translations in the user's language are no longer requested on every page and reported as not preloaded
- Fix: API requests keep the impersonation settings of the user component, e.g. `allowPrivateContentAccess => false` hides private content during an impersonation in API calls as well
- Enh #8798: Subtitles for video and audio files (persistent WebVTT variants per language), "Open" in the media viewer
- Fix #8798: Deleting a file version or a file variant deleted the file's whole directory
- Fix: The versions API of a file answers only for records that keep a file history; it named the uploader of any attachment
- Enh #8797: Attached videos as tiles beside the images, audio files as playable file rows; video and audio metadata (getID3, optional ffprobe)
- Enh #8793: Upload rows: files show as rows with progress while uploading, one request per file
- Fix: Image dimensions got lost on the first read of file metadata in a web request (deprecation in `StdClass`)
- Enh #8791: Attached files: images in left-aligned justified rows, file rows with a download button and "Show all", image dimensions as file metadata
- Enh: "Show more" as a pill button (`.btn-more`) for comments, replies, card and tile browsers and notifications; comments get "Show less" and grow in and out
- Fix: The richtext draft backup no longer restores discarded or outdated text, or text typed in another space
- Fix: Tooltips close on scrolling instead of moving with their trigger out of a list such as the activity box
- Fix: Checked boxes, radios and switches at 3:1 on dark surfaces in high contrast (WCAG 1.4.11)
- Fix: Dots in the dark mode and in high contrast at 3:1 on dark surfaces (WCAG 1.4.11)
- Fix: Initials of a space without a colour readable in high contrast (WCAG 1.4.3)
- Fix: A filter select is named by its label and the option it shows (WCAG 2.5.3)
- Fix: The toast at the limit of pinned items no longer shows a literal `<br>`
- Fix: Space initials in white or black, whichever is readable on the space's colour (WCAG 1.4.3)
- Fix: Form fields without a name (WAVE): filter fields by their block's title, the post form's pickers, hidden upload and editor inputs
- Enh: The sections of the "My Data" account settings as an accordion
- Enh: The container widths of Bootstrap 5 (up to 1320px on large screens) instead of Bootstrap 3's
- Enh: Sidebar widgets are `SidebarCard`s with a ⋮ menu that collapses them; `PanelMenu` is deprecated
- Enh: Core renders content cards instead of Bootstrap 3 panels
- Enh: Six text styles for the interface (`hh-text-style()`, docs/ui/typography.md)
- Fix: The like notification says "likes your post" in the web list and mail text, as in the mail subject
- Enh #8777: Sizes in rem on Bootstrap's defaults; text follows the browser's font size
- Fix #8778: Picker chips sit as far from the start of the field as from its top and bottom
- Fix #8783: Badges are one component, fully rounded and semibold as chips in the design system; `.badge-icon-only` is as high as a badge with text
- Fix: The search field and the directory link of the space chooser have a name, the confirm dialog's title is never empty
- Fix: Hidden skip links have no `href`, so accessibility checkers no longer report them as broken
- Fix: The hidden file pickers of the comment form have a name, the upload button's tooltip is translated
- Enh: Removed jQuery NiceScroll, lists scroll natively
- Enh: Editor: Home and End in the toolbar, the number of suggestions is said, the link dialog marks its required field
- Enh: Screen readers read the follow, archive and unread marks of the space chooser
- Enh: Profile fields and permission pages fit a 320 px screen, permissions show their state below them there
- Enh: Long names wrap in the profile header, names cut off in the top bar show in full as tooltip
- Enh: Tooltips stay while hovered, and the date and the state icons of a stream entry show theirs on keyboard focus
- Enh: Profile fields say their purpose for autofill (`autocomplete`) in the own profile and at registration
- Enh: Screen readers are told about a new comment, a like and a changed visibility (`humhub.ui.status.announce()`)
- Enh: A warning before the session ends lets the user stay signed in; messages stay at least 5 s, or open with the new setting "Keep messages open"
- Enh: Editor: the type menu is a menu with the current block type checked, Tab leaves a list where it can't indent and the editor says how to leave it
- Enh: Headings and lists for screen readers: stream entries are h2 and comments h3, one h1 on space and profile pages with a page header, notifications as a list
- Enh: WebDAV endpoint `/dav/` for the files of modules, authenticated by personal access tokens, with locks and its own rate limits
- Enh: Lists of many records: `RecordMap::getIds()` looks up their record ids at once, and the preview of an image is created on its first request rather than while the list is built
- Enh: Device connections: a module offers a dialog that creates a personal access token as the password of a device (network drive, calendar app), without the group permission to create tokens; personal access tokens are allowed by default
- Enh #8768: Images and videos open in an accessible media viewer (PhotoSwipe instead of blueimp Gallery) with zoom, video, download and a downscaled display version
- Enh #8759: Attached WAV, M4A, AAC and FLAC audio plays in the stream, media files without a preview (e.g. Ogg audio or AVI video) stay in the attachment list
- Enh #8757: A new space gets a colour its white initials are readable on, `mistic100/randomcolor` is deprecated, `behat/gherkin` no longer pinned
- Enh #8756: The image crop dialog runs on Cropper.js instead of Jcrop and works with the keyboard
- Enh #8755: Removed the dependency `jbroadway/urlify`, new space URLs follow the language of their creator (`ueber-uns`, `l-equipe`)
- Enh #8750: Indexes on `activity.created_at` and `user_auth (source, source_id)`: the mail summary and every auth client login no longer scan the whole table
- Enh #8752: Colour concept: two text colours, derived greys and tints, every text colour readable on its surfaces
- Enh: Dialogs keep Tab inside, a confirmation focuses "Cancel", Like/Unlike and the visibility switch keep the focus, the editor's full screen leaves with Escape
- Fix: Vue dialogs focus their safe choice and return the focus, the full screen editor's Escape spares a dialog around it, text reads on tinted surfaces
- Enh: Pickers, profile field flags, log filter, pager, code field and editor controls are named for screen readers, admin tables fit 320 px
- Fix: The colour field of a space (and of other colour groups) has a name for screen readers again
- Enh: The dialog of the richtext editor is a labelled modal, the mention and emoji suggestions are read out
- Enh: The hint of a form field describes its input (`aria-describedby`), the richtext editor included
- Enh: The header cells of a grid have `scope="col"`, the online status of a user image is read out
- Enh: The header search closes with a named button and its field has a border of 3:1, the avatar beside an author's linked name is no extra tab stop
- Enh #8747: Inputs have a border of 3:1, links in running text are underlined
- Enh #8746: Comments, search, notifications, editor and status bar are named and announced for screen readers
- Enh #8745: Sign-in pages have landmarks, a heading and labelled fields, inputs are described by their error message
- Enh #8744: White text on a theme colour needs 4.5:1, the default colours are darkened just enough to keep it
- Fix #8744: The richtext editor's placeholder is no longer drawn at half opacity, muted text reaches 4.5:1
- Enh #8742: Sensitive account actions, access tokens and optionally the administration ask for a password confirmation in a dialog (sudo mode)
- Enh #8741: Administration and "My Settings" menus as section menu cards: plain titles, the active entry filled
- Enh #8738: Account settings regrouped into "My Settings": profile categories as tabs, "Account" with username and e-mail, e-mail summaries under the notifications
- Fix: The inline richtext editor hides its toolbar when the keyboard focus leaves the toolbar for the page, not only when it leaves the text
- Fix #8737: The test server of the CI workflows allows 60 seconds per request, so the first request, which builds the theme CSS, no longer fails on a slow runner
- Fix #8736: "Skip to main content" lands in the content column, after the menu of a space, profile, account or admin page
- Fix #8735: The create-content form at the top of the stream expands when the keyboard focus enters it
- Enh #8734: The comments of a post are a feed inside its entry: PageDown and PageUp move between them, Ctrl+End leaves them into the post
- Enh #8733: The stream is a feed: PageDown and PageUp move between its entries, Ctrl+End and Ctrl+Home leave it (`humhub.ui.feed`); skip links to the navigation and the sidebar
- Enh #8732: The richtext editor's toolbar is one Tab stop; the arrow keys move between its buttons
- Fix #8730: The icon of a module's stream entry, which links to the permalink, has an accessible name
- Enh #8728: A deleted stream entry or comment hands the keyboard focus to the next one, an edited entry keeps it
- Enh #8727: In the richtext editor, Tab after the last table cell and Shift+Tab before the first leave the table instead of adding a row
- Enh #8726: Enter and Space trigger a `data-action-click` on an element that is neither a link nor a button
- Fix #8729: The menu of a comment is reachable by keyboard: it shows while the focus is inside the comment, and always on a touch screen
- Enh #8724: Tooltips appear on keyboard focus as on hover, hide on Escape and when the focus leaves (`humhub.ui.tooltip`)
- Enh #8723: A dialog gives the keyboard focus back to the element that opened it, or to the dropdown toggle or the content when that element is gone (`humhub.ui.focus`)
- Enh #8722: The top bars are a header and a navigation landmark, the active menu link carries `aria-current`
- Enh #8721: Keyboard rules of the UI styleguide (`docs/ui/keyboard.md`), a Keyboard section in the principles
- Enh #8718: Administration → Appearance → Accessibility sets whether the richtext editor asks for the alt text of an uploaded image: off, optional or required
- Fix #8720: A file embedded in the text of a Vue.js form (comments) was shown a second time in the attachment list
- Enh #8719: One keyboard focus ring for every control, in the accent as text; a text field shows it after Tab only
- Enh #8717: The theme colours in groups, each with the browser's colour picker beside a hex field and "Reset colours" instead of the "Default" checkboxes; a colour equal to the theme's is not stored, the light colour follows the surface
- Fix #8716: The error of a theme colour is shown below its field, which stays editable; the gap between an icon and its label is a margin, not a space, which high contrast underlined
- Enh #8715: Links, icons and status texts in a theme colour reach 4.5:1 on the surfaces in both colour modes, 7:1 in high contrast
- Enh #8715: Surface colour for the light and the dark mode in the theme settings, the page and the other surfaces are derived from it; a softer dark page
- Enh #8714: Emojis are stored as Unicode and rendered by the Noto Color Emoji font, with a new picker, `:name` autocomplete and without Twemoji
- Enh #8695: Removed unused styles from the core SCSS; theme values for `$link-hover-color`, `$isFluid` and the `*-contrast` variables are no longer overwritten
- Enh #8696: Removed rarely used Bootstrap 3 classes from the core SCSS
- Enh #8699: The `theme.css` puts the core and theme styles into cascade layers, a theme overrides the core without `!important`
- Enh #8700: Visual comparison of the CSS in pull requests and Stylelint for the SCSS
- Enh #8701: Removed `!important` from the core SCSS where a selector suffices, so a theme can override these declarations
- Enh #8704: Removed `!important` from the richtext editor, comments, mentions, date picker, Markdown and list group
- Fix #8704: A disabled switch shows its knob and the colour of its state
- Enh #8704: Image sizes (`--hh-content-container-image-width`/`--hh-content-container-image-height`) and the editor's height limit (`--hh-richtext-max-height`) can be changed by CSS variables
- Enh #8707: Colours as Bootstrap's semantic CSS variables (design tokens), old `--hh-*` colour tokens deprecated; dark mode screenshots in the visual CSS comparison
- Enh #8710: Dark mode: grey top bar, white links, dark neutral buttons and default banner
- Enh #8692: The richtext editor asks for the alt text of an uploaded image
- Enh #8690: New console command `version` prints the HumHub version, `version/info` details about the installation (edition, PHP, database, Docker image)
- Enh #8691: Picker filters (space, person, topic) suggest before anything is typed, loaded when first opened; fewer icons in the filter bar and one placeholder colour
- Enh #8688: The richtext field of the Vue.js forms renders the editor client-side; file handlers come with the page config, and the editor gets an upload and a file handlers option, Tabler icons and Bootstrap dropdowns
- Enh #8687: The richtext editor is part of the core, built from `protected/humhub/resources/js/richtext/` instead of the `humhub-prosemirror-richtext` package
- Enh #8685: A comment section loads by its content id alone; the comments popup opens without a server route
- Enh #8684: File versions and the activity history of one content, as API endpoints and Vue islands
- Enh #8683: Larger icons beside a button label, legacy list group look only in panels; card dropdowns stay above the next grid row
- Enh #8682: The account menu is filled with the primary colour
- Enh #8681: Icons on the Comment, Reply and Like links, spaced without separators
- Enh #8680: Form fields and buttons 38px high, fields with a 1px border, an accent edge on hover and a focus ring; 20px checkboxes and radios
- Enh #8679: The picker follows options a script adds to its select
- Enh #8677: Replaced Select2 with an own Vue picker
- Enh #8669: `isAttributeSyncAllowed()` is part of `UserSourceInterface`
- Fix #8662: The icon picker shows no icons
- Enh #8637: UI styleguide on Bootstrap 5; page header (on every core page), pill tabs, content card, filter bar, entity browser, item browser, toasts, data table (Administration › Users, Groups, Spaces, Modules, group and space members, topics, pending registrations, approvals, space invitations and requests) and unified context menus
- Enh #8645: Added Esperanto (eo) as available language
- Fix #8640: A mistyped `settings`, `migrate`, `cache` or `marketplace` console command ended in "An Error occurred while handling another error" instead of the command suggestions when the configuration carried parameters for a third-party module
- Enh #8629: Clear message when the API rate limit is reached; admin documentation for API access
- Enh #8628: Rate limiting for the API by scope; personal access tokens per user are capped
- Enh #8626: OAuth 2.0 server and personal access tokens for the HumHub app and integrations; the "Sessions" account tab becomes "Devices & Access"
- Fix #8626: Pickers no longer offer items that are already selected
- Enh #8611: New "Security & Privacy" account settings with an overview of the active sessions
- Fix #8610: Flaky grouping tests when a unit test ran across a 15-minute grouping bucket boundary; `HumHubDbTestCase` now waits out the last seconds of a bucket
- Enh #8592: `HUMHUB_ALIASES__CONFIG` also relocates the local configuration files; new `@logs` alias (`HUMHUB_ALIASES__LOGS`) for the application log
- Fix #8601: The marketplace offered updates for, and could remove, modules outside the marketplace module directory
- Fix #8599: The `humhub:file:created` handler of the file module threw an error, and blocked every later listener, when a file handler was offered without a legacy upload widget next to it (e.g. in a Vue island)
- Enh #8576: Rebuilt the notification system. A notification class is bound to its record and renders one sentence through `getMessage()` for the web list, the mail and push instead of view files and `html()`, with what a mail shows below the sentence declared as content blocks (`getBlocks()`: `NotificationBlock::text()`, `richText()`, `quote()`, `contentPreview()`, `button()`, …) and `standalone()` for notifications that always go out as a message of their own; its own message parameters are declared once (`getMessageParams()`, plain strings or the new `humhub\modules\notification\components\MessageParam`) and rendered per channel; notifications are sent with the static `send()` of the class, with named arguments (a queued job per call that filters, de-duplicates and writes one row per recipient) instead of the `instance()->from()->about()->send()` builder, grouped when they are written as declared by `grouping()` (`Grouping::byContent()`, `bySource()`, …) instead of when the list is read, and taken back with `revoke()`; several classes for one event go out as a ranked `NotificationSet`, so each recipient gets only the best-matching one — a new comment notifies the mentioned users, then the author of the replied-to comment (new `CommentReplyNotification`), then the followers, with "commented your …" for the content's author (`Mentioning::withoutNotification()` leaves the mentions of `RichText::postProcess()` to the caller). The notification category classes are replaced by the `NotificationCategory` value object: five core categories (directly addressed, reactions, new followers, new content, administration) plus, by default, one per module; users and administrators switch every category on or off per channel, the web list included, on a new settings page with profiles (Everything, Recommended, Important only) that saves every change at once (`NotificationSettings` island, `GET`/`PATCH /api/v2/notification/settings`), and the old per-category settings are converted. The `notification` table references the originator, content, container and any other source record by foreign keys instead of the polymorphic `source_class`/`source_pk`, so notifications go with what they are about; core notification classes got a `Notification` suffix, `SocialActivity` and the `components\rendering` classes are removed, channels are configured by id (`WebTarget::ID`, `MailTarget::ID`, `MobileTarget::ID`), and the module-facing API is marked `@api`, everything else is internal. Mail and push go through a delivery layer (`notification_delivery`, `DeliverJob`): adaptive delays per recipient and channel, everything pending collected into one message, nothing sent for what was seen meanwhile (the first mail waits a minute, so what the user sees on the site right away is not mailed), and a configurable rate limit per recipient and channel (`rateLimit`, 200 notifications per hour by default) beyond which mails and pushes are skipped with a warning in the log. Administrators choose how much mails, push and the activity summary mail show — *Full details*, *Hide content* (names without content, titles or space names) or *Minimal* (category and count only) — on the notification settings page or through `privacyMode` of the `notification` module (`NotificationPrivacy`, read-only on the page when configured); the core renders the levels centrally, a sentence that names only people and content (`MessageParam::content()`) is shown with the content types alone, and notification and activity classes offer a whole sentence without content for any other through the new optional `getRedactedMessage()`. Users notice: direct notifications cannot be switched off per category, follows are grouped, deleted-content notifications reach mail and push, soft-deleting content removes its notifications, un-liking removes the like notification, opening a notification marks its group seen, the list is ordered newest group first, and the activity summary mail mentions the number of unread notifications. Upgrade note: the restructure migration is irreversible and deletes notifications whose source no longer exists — take a database backup before upgrading (see the migration guide)
- Enh #8576: Activity classes declare their own message parameters once through `getMessageParams()` (plain strings or `humhub\modules\notification\components\MessageParam`), rendered per output like those of notifications, declare their grouping through `grouping()` with the `humhub\modules\notification\components\Grouping` value object shared with notifications, and are written with the static `send()` of the class, whose `EVENT_BEFORE_DISPATCH` carries a typed `BeforeDispatchEvent`; the per-output methods `getMessageParamsWeb()`, `getMessageParamsMailHtml()`, `getMessageParamsMailText()` and `formatDisplayNames()`, `getGroupingQuery()` with `$groupingThreshold`/`$groupingTimeBucketSeconds` `ActivityManager::dispatch()` and `BaseSpaceActivity` (every activity of a space has `spaceName`, `getSpace()` and `inSpaceContext()`) are deprecated but keep working, `getUrl()` is relative by default, plain text summary mails no longer show HTML-encoded content previews, the new optional `getRedactedMessage()` gives the summary mail a sentence without content for the notification privacy mode, and the activity API is marked `@api`/`@internal`
- Fix #8576: Jobs and live events triggered by a database change wait for the transaction to commit (new `humhub\components\db\AfterCommit`), so a queue worker or browser no longer acts on a change that is not visible yet: the search index jobs of a content, the reindex job of a user whose status changed, the jobs deleting a user, and the live events of a new content, comment and activity
- Fix #8546: `ContentContainerModuleManager::getContentContainerQueryByModule()` returned every container of a class whose default state for the module is enabled or always activated, including those that had switched the module off, and also containers of a type the module does not support or for which it is not available. It now matches exactly the containers whose module manager reports the module as enabled — so disabling a module globally no longer runs `disableContentContainer()` for containers where it was already off, and it now deletes the module's container permissions in every container
- Fix #8545: Polished the item browser kit — an open tile menu is no longer painted over by the checkboxes, actions and progress frames of the tiles after it, and its toggle stays visible while the menu is open; a tile's `meta` line spans the tile's width, so a long line is cut at the tile's edge instead of running past it; `PathBar` gained `focusCurrent()`, its current level focusable from script (`tabindex="-1"`), for an owner whose focused control goes away, and its root, ancestor and current crumbs show a focus ring for keyboard users
- Enh #8530: Added the filter types `space` and `topic` to the list model and the filter bar — `SpaceFilter` (`humhub\modules\space\components\listing`, one or several spaces the space list shows the caller as a picker, suggestions from `GET /api/v2/space?purpose=picker`) and `TopicFilter` (`humhub\modules\topic\components\listing`, up to 20 topics the caller may see, optionally of one container — its `containerId`, else the list context's container —, matching content with any of them), with their controls `SpaceFilterControl` and `TopicFilterControl` (the topic module's first Vue bundle, `TopicVueAsset`) on a shared core combobox `PickerFilterControl`, on which `UserFilterControl` is rebuilt too (its styles move from `.c-user-filter*` to `.c-picker-filter*`) — and the topic picker endpoint `GET /api/v2/topic/picker` (`TopicList`, the short topic shape), which takes only `q`, `ids`, `containerId` and paging, needs a search, ids or a container and returns at most 20 per page, following the rules of the user picker. Filter definitions gained `props`, settings of a registered type's own control passed to it verbatim as `filter.props`
- Enh #8527: Added a person filter to the list model and the filter bar — `UserFilter` (`humhub\modules\user\components\listing`), a ready filter taking the id of a user the user search shows the caller as a picker, and its control `UserFilterControl`, registered by the user module as the filter type `user`: a search over the new picker endpoint `GET /api/v2/user/picker` with avatars, the chosen user a chip, a user id from the page URL resolved by `ids` — for a list's "Author" or "Assignee". The picker endpoint is for every logged-in user, without the People permission: it takes only `q`, `ids`, `exclude`, `spaceId` and paging (anything else is `422`), needs a search, ids or a space, returns at most 20 per page in the short user shape and applies the restrictions modules add for the picker purpose; `GET /api/v2/user` keeps requiring the People permission
- Enh #8525: Rebuilt the People directory (`/people`) as a Vue island on the core card directory kit, fed by `GET /api/v2/user` — now the platform's user search (`UserList`, with `purpose` for directory, pickers and mentioning) — plus `user/states`, `user/field-values` for the profile field filters and the new `user/<id>/follow`. Cards load page by page with skeletons and show banner, title, the configured detail fields, friend or follower count, tags, the online status and the friendship and follow buttons, with the extension slot `user.card-subtitle`; the card footers of both directories are the extension slots `user.card-actions`/`space.card-actions`, into which the core registers its own buttons, and slot entries have ids (replace, `removeSlotComponent()`); the profile header's `UserFollowButton` is an island too, also as the follow entry of its controls menu, kept in sync with the `FriendshipButton` through the `user:follow-changed`/`user:friendship-changed` events. The space and people cards share the new entity card styles (`_entity-card.scss`). `PeopleQuery`, the People card and filter widgets, `user/people/filter-people-json`, `user/people/load-more`, `user/profile/follow|unfollow` and the `content.container.follow|unfollow` JS actions are removed; modules move to `UserList::EVENT_INIT` (one filter object) and `UserList::EVENT_BUILD`, and old `keyword`/`connection` links are redirected, see the migration guide
- Enh #8521: Added an item browser kit to the Vue component set — `ViewSwitch`, `PathBar`, `TileGrid`, `SelectionMenu`, `DropZone` and `ProgressFrame`, after the design system v2's file browser (`resources/scss/_item-browser.scss`), for module views that browse a collection level by level with selection and drag & drop; file payloads carry the Tabler name of their file-type icon as `icon` (`MimeHelper::getIconNameByExtension()`)
- Fix #8521: A `DropdownMenu` toggle that was only ever plain-clicked — never opened through the component's own `open()` — leaked its Bootstrap dropdown instance on unmount: only the instance the component itself creates was disposed, while Bootstrap's own data-api handler lazily creates and keeps its own instance for a plain-clicked toggle. That instance is now disposed too
- Enh #8519: Rebuilt the spaces directory (`/spaces`) as a Vue island on the core card directory kit, fed by `GET /api/v2/space` — now the platform's space search (`SpaceList`, with `purpose` for directory, chooser and pickers) — plus `space/states` and the new `space/<id>/follow`. Cards load page by page with skeletons and show banner, member and follower counts, tags and the membership and follow buttons; the space header's `FollowButton` is an island too. The directory widgets, `SpaceDirectoryQuery`, `SpaceDirectoryFilters`, `space/spaces/load-more` and the web actions `space/space/follow|unfollow` are removed; modules move to `SpaceList::EVENT_INIT` (one filter object) and `SpaceList::EVENT_BUILD`, and old `keyword`/`connection` links are redirected, see the migration guide
- Fix #8517: An `/api/v2` controller without any authentication method - one not allowing session authentication, on an installation where no module contributes a token method, or one whose session opt-in is misspelled - ran every action as a guest, even with guest access disabled, because Yii's `CompositeAuth` skips authentication when it has no method. Such a controller now answers with a 401 (guest-allowed actions aside) through the new `humhub\components\api\ApiAuth`, and logs a warning naming the controller
- Enh #8515: Rebuilt the marketplace as a Vue island on a new `/api/v2/marketplace` API. The page no longer waits for humhub.com: it renders at once with skeleton cards, and modules, categories and the version notice load afterwards, page by page. The groups are gone — one grid, modules with an available update first; installing, updating (one or all), enabling, the settings and licence keys run through the API and Vue dialogs, `POST /api/v2/module/<id>/enable` enables a module. Across `/api/v2`, the caller's relationships (like, space membership, friendship) are now set with `PUT` and operations are verb sub-paths taking `POST` (`marketplace/module/<id>/install`, `…/update`, `module/<id>/enable`), see `docs/develop/concept-api.md`. The page toolbar, filter bar and card grid are a reusable core kit (`PageToolbar`, `FilterBar`, `CardDirectory`) for People, Spaces and module pages later; lists and their filters are one server-side model (`humhub\components\listing`: `FilterableList`, `ListFilter`, ready filters) from which the API validates and applies and the pages get their filter definitions. The marketplace widgets, `FilterService`, the `marketplace` JavaScript module and the old install/update/purchase routes are removed, and the page's `keyword`/`tags` URL parameters are now `q`/`tag` (old `keyword` links are redirected); modules extending the marketplace filters add a filter on `ModuleList::EVENT_INIT`, see the migration guide
- Enh #8504: Replaced Font Awesome 4 with Tabler Icons. `humhub\widgets\Icon` renders `<i class="ti ti-<name>">` through the new `TablerIconProvider`, Tabler names are the canonical icon names from now on, and `Icon::getNames()` returns them from the installed package. Font Awesome is no longer shipped; raw `fa fa-<name>` markup in modules, themes and translations keeps rendering through `css/icon-legacy.css`, and Font Awesome names passed to `Icon::get()`, menu entries or stored in the database are translated by `LegacyIconMap` — both stay until 1.22. A name both libraries know renders the Tabler icon, which is outline where Font Awesome was solid. `FontAwesomeAsset`, `FontAwesomeIconProvider`, `Icon::$names` and the unused list-item and border options are deprecated and go in 1.21. Themes and custom SCSS styling `.fa` on core-rendered icons have to switch to `.ti`; the `IconPicker` hands the icon list to the browser instead of rendering thousands of options; see the migration guide. `Button` (and everything built on it — `Link`, `MenuLink`, the left navigation menus) now puts a space between an icon and its label instead of concatenating them directly: Font Awesome 4's fixed per-character advance width used to leave enough room on its own, Tabler's tightly-cropped glyphs do not. The left navigation menus (e.g. the admin menu) also lost their oversized 15px horizontal inset, cut to 8px in `.list-group-item`, now that the smaller Tabler glyphs no longer needed the extra room
- Enh #8500: The theming component no longer uses the settings table as a per-variable cache. The `theme` setting holds the theme name instead of an absolute base path, and everything derived from it — the resolved path, the parent chain and the SCSS variables — moves into a single `theme.state` row, replacing `themeParents` and the roughly 150 `theme.var.*` rows per theme, which were never cleaned up when a theme was switched. The state is validated against the theme name, the system revision, the custom SCSS and the modification time of every `scss/variables.scss` in the theme tree, so a moved installation, a deleted theme directory, an edited theme, changed design settings, a toggled module and a core update all invalidate it without an additional cache lookup. The admin design settings no longer rebuild the variables on every render of the page, which cost roughly 600 queries per page view
- Enh #8483: Moved the local configuration directory from `protected/config` to `config` in the installation root, beside the `.env` file. The old directory is still read, with the new one merged on top, so installations keep working and can be moved one file at a time — but `@config` follows the new directory, so translation overrides under `@config/messages` and view overrides under `@config/views` stop being applied where they are, which is the one part that fails silently. A new Prerequisites entry lists what is left behind; the dashboard warning follows in 1.21. `dynamic.php` is moved by a migration, and until then keeps being written where it already is. None of the local configuration files is shipped any more — the new directory holds `common.example.php`, `web.example.php` and `console.example.php`; see the upgrade notes
- Enh #8479: Dissolved the `stream` module into the `content` module — the actions land in `humhub\modules\content\actions`, the queries and filters in `humhub\modules\content\models\stream`, the two widgets beside the stream entry widgets that were already there, and the module class is gone. The old class names stay as deprecated shims until 1.21, but `Yii::$app->getModule('stream')` cannot be shimmed: its four properties are configured on `content` now, and the `stream.defaultSort` setting becomes `content.defaultStreamSort`. A theme overriding one of the two moved widget views has to move the override along, which is the one part that fails silently; see the migration guide
- Fix #8479: An event a module registered on a deprecated shim class silently stopped firing — `Event::trigger()` walks the parents of the sender upwards, and a shim is a subclass of the class the core instantiates, so the handler was never reached. `ModuleManager` now redirects such a registration to the replacement class and logs a warning naming the module. This affected every `config.php` naming a class moved out of the `ui` module in this cycle
- Fix #8475: Every stream filter panel crashed with `Class "FilterBlock" not found` because the move of the filter widgets dropped the import from `filterPanel.php` — view files carry no namespace, so a short class name there is not resolved against the widget's namespace (since #8469)
- Enh #8473: Moved the `TopicAsset` dependency from `FilterAsset` to `StreamAsset` — the filter JavaScript has no relationship to topics, whereas the stream filter navigation is what renders a topic picker; the scripts a page loads are unchanged
- Enh #8471: Removed the `ui` module — after its seven folders moved into the core namespace, the module class, its config, its three i18n categories (folded into `base`) and its test suite are gone; the deprecated class names keep resolving until 1.21 because `humhub\` is autoloaded from the `@humhub` alias rather than through a module registration
- Enh #8469: Moved the filter part of the `ui` module into the core namespace — `humhub\widgets\filter\*` for the widgets, `humhub\models\filter\*` for the two abstract models and `humhub\assets\FilterAsset` — and dropped three views nothing rendered; the old class names stay as deprecated shims until 1.21
- Enh #8467: Moved the remaining widgets of the `ui` module into the core namespace as `humhub\widgets\{BaseImage, CropImage, CounterSet, CounterSetItem, DirectoryFilters}`, together with their three views; the old class names stay as deprecated shims until 1.21
- Enh #8462: Removed the unused `ItemDrop` reordering model from the `ui` module — added in 1.4, never used by the core or any known module, and non-functional as shipped because `save()` calls a method the class does not define
- Enh #8464: Moved the menu part of the `ui` module into the core namespace as `humhub\widgets\menu\*`, flattening the entry classes and the menu widgets into one namespace; the old class names stay as deprecated shims until 1.21, but theme view overrides under `views/ui/menu/` have to be moved because themed views are resolved by path and stop being applied silently
- Enh #8463: Moved the icon part of the `ui` module into the core namespace — `humhub\widgets\Icon` and `humhub\components\icon\*` — and replaced the module's `iconAlias` map with the `icon.alias` application parameter, which was the last thing in the core needing the `ui` module class; the old class names stay as deprecated shims until 1.21
- Fix #8459: The `uploads` directory was served by the web server when the document root was the installation directory. It now carries its own `.htaccess` refusing every request, like `protected` already did — nothing was ever delivered from there directly, public files such as profile images are published into the assets directory
- Fix #8459: The shipped `.htaccess` failed to refuse dot directories such as `.git` on installations reached under a subdirectory — the rule was anchored to the start of the URL path, so `/humhub/.git/config` was served while `/.git/config` was refused. It now matches a dot segment anywhere in the path and applies without `mod_rewrite`
- Enh #8459: Moved the web-accessible files into a `public/` directory, which becomes the document root - `protected/`, `uploads/`, `themes/`, the Composer metadata and the `.env` file are no longer served. `@webroot` now resolves to `public/` and the new `@root` alias names the installation root. Existing installations keep working: the `index.php` in the installation root is now a deprecated shim that delegates to `public/index.php` without redirecting, and both it and an installation root that is reachable over HTTP are reported under Administration -> Information -> Prerequisites and in the incomplete-setup warning on the admin dashboard. Both `.htaccess` files now ship ready to use instead of as `.htaccess.dist` templates, and the one in the installation root maps every request into `public/` so a document root that cannot be moved is protected as well - note that local edits to them are overwritten on update. After updating, the `assets/` directory in the installation root is a leftover publish cache and can be deleted; see the migration guide
- Enh #8461: Moved the form widgets of the `ui` module into the core namespace — `humhub\widgets\form\*` for the eight widgets, `humhub\assets\CodeMirrorAssetBundle` and `humhub\interfaces\TabbedFormModel` — finishing the move 1.19 began; the old names stay as deprecated shims until 1.21, and the unused `IconValidator` was removed
- Enh #8460: Removed the unused `ContainerImageSet` widget together with its asset bundle, JavaScript and CSS — it was added in 2019 and never rendered by the core or any known module; first step of taking the `ui` module apart
- Enh #8457: Dissolved the `web` module — the security headers and the Content Security Policy are now applied by `humhub\components\Response` and configured as a flat header map on that component (`defaultHeaders`), replacing the `CSPBuilder`, the `SecuritySettings` model and the module itself. The policy now also reaches error pages and HTML rendered by AJAX actions, which were previously left without one, and is no longer sent with JSON or JavaScript responses where it had no effect; the automatic page reload on CSP violation was removed. The delivered policy itself is unchanged; see the migration guide
- Enh: Moved the PWA part of the `web` module into the core namespace — the manifest, service worker and offline page are now served by `humhub\controllers\PwaController` and built by `humhub\services\PwaService` / `ServiceWorkerService`. The public URLs `/manifest.json`, `/sw.js` and `/offline.pwa.html` are unchanged, but modules extending the service worker must switch from `ServiceWorkerController::EVENT_INIT` to `ServiceWorkerService::EVENT_BUILD_SCRIPT`, and `web.enableServiceWorker` is replaced by the `pwa.enabled` application parameter; see the migration guide
- Enh #8403: Added the Vue.js island layer (`humhub.vue` runtime, core component set, form suite, extension APIs) with the like link and the comment section as the first islands
- Enh #8403: Added the HTTP API framework in `humhub\components\api` and the first core endpoints under `/api/v2` (comment, like, account) — browser-session authentication is opt-in per controller, token methods come from the rest module, see `docs/develop/concept-api.md`
- Enh #8403: Comment payloads are caller-neutral and cached server-side (`comment\services\CommentPayloadCache`); like state and edit/delete permissions have their own endpoints
- Enh #8403: The status bar is a Vue island styled as a toast at the bottom centre (translucent card, level-coloured outline); `ui.status` keeps its API and forwards to it
- Enh #8403: Added the native `UploadField` form-suite component and the `/api/v2/file` upload endpoints
- Enh #8403: The notification dropdown and overview page are Vue islands on the new `/api/v2/notification` endpoints
- Enh #8403: Core ships the `/api/v2` endpoint documentation in `docs/api/` (OpenAPI sources, and a committed single-page reference, `index.html`, that opens straight from the checkout)
- Enh #8403: The space membership button is a Vue island on the new `/api/v2/space/<id>/membership` endpoints; its presentation is props instead of options posted back through the client, and the web actions `request-membership`, `invite-accept` and `revoke-membership` are removed in its favor
- Enh #8403: The friendship button is a Vue island on the new `/api/v2/user/<id>/friendship` endpoints; with it the button re-render, the `content.container.relationship` client action and the web `friendship/request` actions are gone (the manage pages render the island per row)
- Enh #8403: Added a `JavaScript Tests` CI workflow (vitest plus a rebuild check that fails on a stale committed Vue artifact) and `grunt build-vue --module=all` to rebuild every artifact at once
- Enh #8403: The activity box is a Vue island on the new `/api/v2/activity` endpoint, including live updates; the legacy `humhub.activity.js` and its custom scrollbar are gone
- Enh #8403: The space menu is a Vue island on the new general `/api/v2/space` endpoints; its list is paginated and searched server-side, and the legacy `humhub.space.chooser.js` is gone
- Enh #8403: Added the `ContentControls` island — a content record's context menu for a module's own Vue list, merging the resolved `WallEntryControls` stack (`GET /api/v2/content/<id>/controls`) with the host's own entries and the client registry; menu entries describe themselves through `humhub\widgets\menu\MenuEntry::describe()`/`DescribableWidget`, so a module contributing a control link keeps working unchanged
- Enh #8403: `DropdownMenu` can be opened by its host with `open(event)`, at the pointer when handed a mouse event, which is what gives a Vue-rendered list the right-click context menus the legacy `$.fn.contextMenu` gave server-rendered ones
- Enh #8403: Added `HumHubForm::focusFirstField()`, for a form opened in a dialog
- Enh #8403: Documented the `/api/v2/content/<id>/controls` endpoint in `docs/api/` and covered it with API tests
- Enh #8403: Fixed the `/api/v2` contract before its first release — everything under `/api/` answers JSON (errors included), what a `POST` creates travels in the body and what a `DELETE` is told in the query string, `PATCH` is the one (partial) update verb, `POST /comment` answers `201`, affirming a membership or friendship that already exists is a success, records are addressed by numeric id only (`space/states?ids[]`, `activity?containerId`, `recordId` without `model`/`pk`), comment windows take `cursor`/`focus`/`limit`, space visibility is a named enum and notification URLs are absolute
- Enh #8403: The API reference declares `/api/v2` as internal use only until it is complete; its sources are linted strictly by `docs/api/build.sh`, every operation carries an `operationId`, error answers have a schema, and the `API Reference` workflow fails CI on a stale committed `docs/api/index.html`
- Enh #8403: Attached files are a Vue island (`AttachedFiles`), shared by `ShowFiles` and the comment section; audio plays natively and jPlayer is gone
- Enh #8403: The control links of the content menu (`EditLink`, `DeleteLink`, `PermaLink`, … and `ContentTopicButton`) are `MenuLink`s instead of widgets and describe themselves to the `/api/v2/content/<id>/controls` endpoint; `WallEntryControlLink` is deprecated, `DescribableWidget` removed
- Fix #8403: The `excludeMediaFilesPreview` setting really excludes media files from the attachment list again
- Enh #8713: Admin menu item Appearance, account page Appearance & Accessibility (dark mode, high contrast, reduced motion, readable font)
- Fix #8748: Fix pickers not mounted in content forms loaded via the form menu on stream
- Enh #8767: A rich text link of an extension nobody handles stays as it is in the editor and leads to its url, the editor keeps the title of a link
- Enh #8767: Rich text `contextId` and plugin `contexts`, `EVENT_REGISTER_PLUGIN_ASSETS` loads rich text plugin assets, `AssetBundle::afterRegister()`
- Fix #8767: `oembed.load()` no longer requests an url twice while the first request for it is open
- Enh #8762: Files dropped onto the rich text editor are inserted into the text instead of being attached under the form
- Enh #8762: Files hidden in the stream (uploaded by the rich text editor) stay attached to a post only while its message references them
- Fix #8784: A plugin added to a rich text preset is also added to the presets extending it (`full`, `document`), but only once
- Fix #8784: The title of a link of an unavailable rich text extension is not shown as a tooltip
- Fix #8784: The plain text of a link of an unavailable rich text extension contains the url it carries
- Fix #8786: No e-mail deliveries for users without an address; a mail that is not sent is marked as failed, not as sent
- Fix #8788: A user mentioned in a new content gets the mention notification only, not also the "created" one
- Fix #8789: Grouped "new entries" notifications link to the stream of the space or profile and no longer preview only the last entry
- Fix #8790: The toast after changing the username or e-mail address no longer shows a literal `<br />` and has corrected wording
- Fix #8792: Notification wording ("commented on", capitalized Post, Comment, Space); the Comment and Reply links are one translated text with the counter
- Fix #8816: Notification lists no longer show content previews and Space badges for content the user can no longer view
- Fix #8821: Non-members of an invisible Space no longer receive notifications about its public content or their own content there
- Fix #8825: A grouped "new entries" notification leads to the stream of the container, not to its default page
- Fix #8898: Skip e-mail and push notifications if the recipient loses access to the content before delivery
- Enh #8933: Let modules prioritize role notifications when content is first published
- Enh #8936: Support Mercure 1.0 for live updates and send subscriber tokens in the Authorization header
- Fix #8971: Prevent background live requests from extending idle sessions for non-remembered logins
- Fix #8972: Keep Mercure subscriber tokens within the hub's topic limits
- Enh #9001: Cache background request detection to avoid repeatedly resolving the same route

1.19.7 (Unreleased)
-------------------
- Fix #9045: The list of users who like a content or comment, and the names in its tooltip, no longer show users the viewer may not see (e.g. a hidden profile or a disabled account); their likes are still counted
- Fix #9046: OEmbed requests only use HTTP and HTTPS and follow at most 5 redirects, also when no proxy is configured
- Fix #9024: Status messages shown after a redirect are now escaped for the inline script they are output in
- Fix #8973: Docker images were not built for a release whose target is a commit instead of a branch; the notification now sends the branch that contains the tag
- Fix #8981: Update from 1.17 or older: the colors of a custom LESS theme were reset to the defaults and its folder was not renamed to `.bs3.old`
- Fix #8697: A request that changed nothing in the session overwrote what a parallel request stored in it (e.g. the user name of the two-step login)
- Fix #8987: Text profile fields with a Link Prefix now generate working links, including `tel:` links for phone numbers
- Fix: Flaky profile and banner image upload acceptance tests waited a fixed time for the uploaded image instead of until it appeared
- Fix #8992: No image preview for photos with a padded ICC profile (e.g. Samsung Galaxy) with libpng 1.6.47 or later; with Imagick before 3.8.1 their upload failed
- Fix #9003: "Duplicate entry" error when two processes mapped the same record in `record_map` at the same time
- Fix #9007: User and Space list modals now display 10 items per page by default
- Fix #9009: The `alt` text of user and Space images, file previews and the logo was HTML-encoded twice (e.g. `&amp;amp;` for `&`)
- Fix #9010: Disabling a module failed when a content container record pointed to a deleted user or space
- Fix #9040: Stream sorted by last update skipped content with the same sort date when loading more entries
- Fix #9041: Making a Space private marked all its content as updated and changed the order of streams sorted by last update
- Fix #9049: Users with attributes which are not valid anymore could not be disabled or enabled
- Fix #9048: Content search and filters failed when content of a removed module still existed
- Fix #9047: Activity box skipped activities while scrolling when activities were grouped
- Fix #9050: LDAP sync disabled users when the LDAP search was not completed, e.g. because of a missing base DN or a size limit of the server

1.19.6 (December 17, 2026)
--------------------------

> This release also fixes [security](https://github.com/humhub/humhub/security/advisories) issues.

- Fix GHSA-83xm-rjcp-mm99: Validate class names, module ids and paths taken from request parameters; release packages no longer contain the test suites
- Fix GHSA-hmv7-gw44-5xpw: Permission checks for users with delegated administration rights (group management, mail server settings, web installer, administration actions)
- Fix GHSA-c4x7-982j-7625: Cross-site scripting in rich text content and administration views
- Fix GHSA-c8w5-f2xj-p92c: Account linking, invitations and registration (exact e-mail comparison, single-use captcha, links from the Base URL)
- Fix GHSA-gx8v-44mv-593c: Information disclosure and resource consumption issues
- Fix: Update `predis/predis`, `web-token/jwt-library`, `spomky-labs/pki-framework`, `lcobucci/jwt`, `nesbot/carbon` and Symfony components (security fixes)
- Fix #8969: Checkbox list profile field: "Array to string conversion" when its raw value was read after the profile form was rendered or submitted
- Fix #8951: Usernames longer than 50 characters were cut when `maximumUsernameLength` was raised; the column now holds 100 characters
- Fix #8925: Validating an invite and approving a user invited to a Space failed in queue jobs and console commands
- Fix #8915: Search (MySQL driver) did not find content by the name of its first topic; rebuild the search index to update existing content
- Fix #8883: A fixed setting whose value is the name of a PHP function (e.g. `HUMHUB_FIXED_SETTINGS__BASE__MAILER_TRANSPORT_TYPE=file`) called that function and broke the application
- Fix #8893: `module/list` listed the core modules as `disabled`
- Fix #8891: Closing a dialog with a post form (e.g. a module's preview of the dashboard) asked to confirm unsaved changes when nothing was changed
- Fix #8889: A dialog whose content fails to load (e.g. a URL answering 404) shows the error and closes instead of loading forever
- Fix #8885: The hint of the LDAP "allowed authentication methods" was not shown, and the e-mail summary form gave its activity list a stray `labeloptions` attribute
- Fix #8876: Editing a text that mentions a deleted user or Space no longer breaks the mention
- Fix #8875: The post edit form suggested all users instead of the members of the Space when mentioning
- Fix #8869: Dialogs rendered with `Modal::widget()` logged a JavaScript error (`Cannot read properties of undefined (reading 'backdrop')`)
- Fix #8864: Admin Space settings: JavaScript error on load; a private default visibility did not lock the default join policy and content visibility
- Fix #8874: Pressing Enter on a Space selected in the Space chooser search did not open it, and clicking the edge of a Space caused a JavaScript error
- Fix #8871: The label of a checkbox or radio list names its group for screen readers (`role="group"`, `aria-labelledby`)
- Fix #8849: `$space->can()` / `$user->can()` answered for the previous user after the identity changed in the same request
- Fix #8844: Saving a Space whose creator was deleted, or that has no creator, failed
- Fix #8835: `Yii::$app->user->can()` answered for the previous user after a login, logout or switch of the identity in the same request
- Fix #8828: Updating a module on the command line (`module/update`, `module/update-all`) failed if the module has settings in the configuration file
- Fix #8794: Files in a Space's about text were accessible to users who cannot view the Space
- Fix #8813: Closing a guide on its last step (close button, Escape key or a click outside the guide window) started the next guide or opened the dashboard instead of just ending it
- Fix #8796: Space invite links are only shown to Space admins and create a membership request on "Invite and request" Spaces
- Fix #8799: Deleting a file version (e.g. in the Files module) deleted the file's content and all its other versions
- Fix #8808: File links in emails only use the recipient's permissions while the account is enabled
- Fix #8807: File download returned HTTP 500 instead of 400 for array `guid` or `token` parameters
- Fix #8809: Cached search results could show content the user could no longer access
- Fix #8818: Pages of a Space without a description (e.g. created by a console command) failed with HTTP 500
- Fix #8820: The per-container name and description of a module (`getContentContainerName()`, `getContentContainerDescription()`) were not HTML-encoded in the module lists of Spaces and profiles, and the module name was not encoded in the tooltip of disabled picker entries (e.g. the target Space picker when moving content)
- Fix #8810: The user picker search now applies the same visibility rules as the mention search
- Fix #8827: `module/update-all` and `module/list-online` used a cached module list and missed recently released module updates
- Fix #8819: The registration form was not shown to users of an auth client whose account could not be created automatically (e.g. missing required profile fields) if the self-registration is disabled
- Fix #8811: Space member and invite searches respect user visibility and "Hide Members"; Member search requires login
- Fix #8812: Notification list and overview no longer show notifications about content the user can no longer view
- Fix #8823: Update `symfony/http-client`, `symfony/http-foundation`, `symfony/mailer`, `symfony/mime`, `twig/twig`, `league/flysystem` and `web-token/jwt-library` (security fixes)
- Fix #8892: Forms can be scrolled while a select dropdown is open, and on phones the field moves up
- Fix #8949: Editing private content now respects the private-content access setting during impersonation
- Fix #8958: Show an error if a username change fails to save and send the confirmation email only after saving
- Fix #8968: The mobile share dialog only offers Spaces where the user is an active member with permission to post

1.19.5 (November 25, 2026)
--------------------------

- Fix #8782: Topics used only on hidden content (e.g. wiki pages) were missing from the topic sidebar, and filtering the stream by a topic left out hidden content
- Fix #8781: Empty registration page instead of an error message if a user of an auth client could not be created automatically and the registration form is not visible
- Fix #8780: The first login via LDAP or an auth client with its own user source (e.g. Keycloak) could be assigned to an existing user whose ID matched the external user ID
- Fix #8774: "Guide: Spaces" was not available for users who don't manage a space, and the dashboard guide led back to the dashboard instead of starting it
- Fix #8772: Permission pages failed to load if a configured non-HumHub module was not installed (e.g. a `gii` module without the `yiisoft/yii2-gii` package)
- Fix #8770: Activity mails (e.g. the mail summary) showed the whole preview text of a content in bold, not only its type
- Fix #8769: German text of the content created activity used the article of a neuter noun for every content type (e.g. "ein neues Datei")
- Fix #8765: Like tooltip of a single like showed no space between the name and the text in some languages (e.g. German)
- Fix #8771: Outlook on Windows showed a grey line between entries of the mail summary
- Fix #8760: Profile and banner images uploaded before 1.19 showed only their small cropped version in the full-size view and became blurry when cropped again; the update makes their originals the source again and keeps the cropped version where the image is displayed
- Fix #8758: Attached media files without a preview (e.g. WAV audio or AVI video) were not shown on a post or comment if media files are excluded from the attachment list
- Fix #8753: Logins via LDAP or an auth client and the LDAP sync no longer scan the whole `user_auth` table, which holds the LDAP identities since 1.19
- Fix #8751: `ContentContainerModuleManager::isEnabled()` still reported the previous state right after `enable()` or `disable()` on the same container
- Fix #8740: Password recovery page redirected to the login page in maintenance mode
- Fix #8743: Followers with a hidden profile (or not visible to the commenter or author) were not notified of new comments, or of new content in a followed space or profile, unless the author was an admin or user manager
- Fix: The current space's image in the space chooser button sat above the centre of the top bar, and the caret beside it moved after a page change
- Fix: The `assertLogRegex()` and `assertContainsRegex()` test assertions only checked the first message or element, and `assertNotLogRegex()` and `assertNotContainsRegex()` passed even if a later one matched
- Fix #8749: Posts with an empty message could be saved when only a file uploaded by the rich text editor was attached
- Fix #8775: Long top navigation entries briefly wrapped into a second row on page load before being moved into the "Menu" dropdown

1.19.4 (November 9, 2026)
-------------------------

> This release also fixes [security](https://github.com/humhub/humhub/security/advisories) issues.

- Fix GHSA-wp2f-p7f6-j3rw: Validate the message categories requested from the JavaScript translations endpoint
- Fix #8718: A message without translation in a JavaScript translation category was rendered empty instead of in English
- Fix #8711: The mobile app settings (`/mobile-app/get-settings`) failed with a `TypeError` after the mobile settings were saved with no whitelisted URL, as the empty field was stored as an empty string instead of an empty list
- Fix #8663: `module/remove` did nothing for an enabled module whose files are missing (e.g. no compatible version to reinstall); its enabled flag is now removed from the database
- Fix #8665: The latest HumHub version (About page, update notification) was only refreshed after flushing the cache
- Fix #8667: `Undefined property: Application::$user` when the `user` component sets a `returnUrl` (regression of #8657)
- Fix #8668: Member search actions in the group administration now check access to the requested group
- Fix #8686: LDAP user filter without enclosing parentheses (e.g. `objectClass=person`) caused a "Bad search filter" error on login
- Fix #8669: Auth clients allowed only for login (e.g. JWT, password, SAML) cleared or overwrote the LDAP-managed profile fields of LDAP users; new `BaseUserSource::isAttributeSyncAllowed()` decides whether an auth client may write managed attributes; LDAP accepts only its own client
- Fix #8676: In the login page, if the login form is disabled, and an SSO button is displayed, don't show the "Or continue with" separator (same behavior as the modal login page)
- Fix #8671: The service worker is served at `/sw-js` instead of `/sw.js`, as web servers serving `.js` URLs as static files answered it with a 404 (the old URL still works when it reaches HumHub)
- Fix #8689: `module/update-all` reported all modules as up to date when the HumHub API could not be reached or was disabled; it now fails with an error
- Fix #8694: Wide gap between icon and caret of dropdown buttons (e.g. space header settings menu)
- Fix #8693: Accent border of the main menu flashed black on hover
- Fix #8708: Browser hung in an endless loop when the top menu overflowed without its "Menu" sub dropdown
- Fix #8706: Wide avatar column in the space member request widget
- Fix #8712: Secrets were not masked in the context dump of log targets configured outside the core (e.g. an `EmailTarget`)
- Fix #8705: Browser autofill of the password field in the admin user edit form caused a "must be equal to Confirm new password" error on save
- Fix GHSA-8fxv-7qxv-3x3r: Labels of top menu, footer menu and People heading button entries were not HTML-encoded

1.19.3 (October 27, 2026)
-------------------------

- Fix #8646: Text of notifications in the top bar dropdown was invisible (top bar text color instead of the list text color, since 1.19.1)
- Fix #8648: Invite tokens (link and email) could end with `-` or `_`, which is often cut off when the link is auto-detected in texts
- Fix #8647: Text of notifications in the top bar dropdown was invisible (top bar text color instead of the list text color, since 1.19.1)
- Fix #8652: Concurrent requests with the same new or expired session ID (e.g. several AJAX requests after the session expired) failed with "Duplicate entry" in `user_http_session`
- Fix #8654: Activity types excluded from e-mail summaries reappeared after the update to 1.19 (renamed activity classes were not migrated in settings)
- Fix #8656: A failing daily or hourly cron handler caused the whole run to repeat on every cron tick (e.g. daily summary e-mail spam); run times are now stored before the handlers run; Exceptions of cron handlers are now logged (category `cron`)
- Fix #8657: A user gate page (e.g. `/twofa/check`) opened by a guest was stored as the return URL and caused an endless redirect loop after login
- Fix #8660: Update `phpoffice/phpspreadsheet` to 5.10.0 (GHSA-3x94-m842-937c), `symfony/http-foundation` and `symfony/yaml` to 7.4.21 (security fixes)

1.19.2 (October 26, 2026)
-------------------------

> This release also fixes [security](https://github.com/humhub/humhub/security/advisories) issues.

- Enh #8644: "Template" profile fields allow more Twig features (e.g. `for`, `set`, `join`, `split`, `date`, `range`), configurable via `'user' => ['profileFieldTemplateAllowedTags' | 'profileFieldTemplateAllowedFilters' | 'profileFieldTemplateAllowedFunctions' => [...]]`
- Fix #8641: "New like" emails for a liked comment were not sent ("Getting unknown property: Comment::user" in `MailContentEntry`)
- Fix #8642: `ItemDrop::save()` always failed (call to the undefined `moveItemIndex()`, undeclared `$id`, broken sort order access, transaction left open when the index did not change); `ProfileHeader` crashed when no `user` was given instead of detecting the profile user from the controller
- Fix #8636: A failed session write printed the database exception into the response, so a login by the "remember me" cookie failed with "headers already sent" and HTTP 500; the exception is now logged (Yii and PHP error log) instead
- Fix #8622: Console `module/update`, `module/update-all`, `module/install` and `module/enable` failed the `requirements.php` check of modules depending on another module (e.g. "You must first install and enable the Clean Theme module." for Clean Theme Pro), as other modules are not loaded in these commands since 1.19.0. Module dependencies declared in `module.json` (`humhub.modules`, optionally with a `minVersion`) are now checked from metadata only when a module is installed, updated or enabled (new `ModuleDependencyService`), and registered before `requirements.php` is evaluated; `module/update-all` checks them against the versions installed after all updates, skips updates whose dependencies stay unmet and updates dependencies first
- Enh #8614: People cards: Twig template for additional card details via `'user' => ['peopleCardDetailsTemplate' => ...]` (one HTML block with the profile fields as variables, e.g. with links and `<br>`), shown below the selected "Information 1-3" fields
- Enh #8612: Optional `Content-Security-Policy-Report-Only` header (`web.enableCspReportOnly`) to test a stricter policy; violations are logged as warnings, also reports from guests
- Fix #8607: The two-step login picked a random user when the entered login was one user's username and another user's email
- Fix #8594: Images in emails already sent (mail header, logo, profile images) broke whenever the published assets were removed, e.g. by the cache flush after every update; absolute `AssetImage` URLs now point to a controller that republishes the image and redirects to it
- Fix #8605: Users of a user source other than "local" could not log in with their password although their source allowed the Password client; a source allowing it also blocked the password login of local users
- Fix #8602: Flaky acceptance test logins when the sign-in form pre-filled a username left by an earlier test
- Enh #8596: Added a `Forward next` CI workflow that merges `develop` into `next` once a day or when started manually (fast-forward or merge commit, fails on a conflict)
- Fix #8591: Dropdown items in the top bar notification area (e.g. added by modules) had the top bar text color instead of the dropdown text color
- Fix #8617: Posting from a content form in a modal (e.g. sharing files from the mobile app) failed with "Cannot read properties of undefined (reading 'find')"
- Enh #8584: `HForm` fields of type `multiselectdropdown` accept `lockedItems` to prevent removing certain selected items
- Fix #8583: File links opened directly (e.g. a copied link or a link posted as text) showed a modal without layout that could not be closed; the file modal now opens on top of the content page
- Fix #8581: Attached videos opened in the gallery showed an error icon instead of playing
- Fix #8577: Child themes (e.g. Enterprise White) lost their parent theme views when an empty parent theme list was cached, e.g. while the module providing the parent theme was not loaded during an update
- Fix #8580: Users without an active impersonation lost access to their private spaces ("Space is invisible!") when an impersonation marker was left in the session, e.g. after the auth timeout of an impersonated session (since 1.19.0)
- Enh #8579: Private content and private spaces are accessible again while impersonating a user (as before 1.19); hiding them is now opt-in via `'user' => ['impersonation' => ['allowPrivateContentAccess' => false]]`
- Fix #8582: Fix "Add/Edit License" button link when pretty URLs are disabled
- Fix #8588: Upgrade to 1.19 failed in the activity migration when a not yet updated module (e.g. Files 0.17) could not be loaded
- Fix #8586: Like notifications redirected to the Dashboard instead of the liked content; likes on comments now link to the comment itself
- Fix #8590: Fix hidden upload button on empty image containers on the Design settings form
- Fix #8600: AssetManager base URL alias (`@web/assets`) was not resolved, breaking URLs built from an asset bundle's `baseUrl` (e.g. PDF Viewer)
- Fix #8604: The PWA manifest (`/manifest.json`) was redirected to the page of an open user gate (e.g. the 2FA check or a forced password change) and could set it as the return URL; `web/pwa-manifest` is now an infrastructure route that no gate intercepts
- Fix #8606: Installer pages are marked `noindex`; an already installed instance answers `/installer` with 404 instead of a logged 500 error
- Fix #8609: Topic sidebar counted deleted, archived, hidden, draft and scheduled content, so a topic stayed listed although filtering by it showed no matches
- Enh #8613: The `Template` profile field ignored source fields hidden from the profile (Visible off) and rendered them empty; hidden fields are now available as variables; Source fields with the value `0` are no longer treated as empty
- Fix #8618: Pending registrations page crashed on PHP 8.5 (null used as array key)
- Fix #8621: Mail summary job failed with a TypeError when a space limit mode setting was stored as a string
- Fix #8623: Secrets from `.env` (e.g. `HUMHUB_CONFIG__*` passwords, keys, tokens, DSNs) were written in plain text to `app.log` and the `logging` table via the `$_SERVER` dump; values are now masked by key name (PASS, SECRET, KEY, TOKEN, DSN, AUTH, COOKIE, ...)
- Fix #8624: Stored XSS via the user display name in the friendship confirmation dialog
- Fix #8627: The full-size profile image overlay now closes on the browser Back button instead of staying open over the previous page
- Fix #8638: The default Content-Security-Policy blocked fonts embedded as `data:` URIs (e.g. the icon font of the Calendar module), which logged a violation in the browser console; `data:` is now allowed in `font-src`
- Fix #8639: Dates containing non-ASCII characters (e.g. the `fa-IR` and `ar` locales) were rejected as invalid on PHP 8.4+, because `IntlDateFormatter::parse()` now returns the position in bytes while Yii compares it with the character count
- Fix #8643: Permission states fixed for a group (e.g. "Manage content" for registered users) could be changed by a manually crafted request to the permission settings

1.19.0 (October 12, 2026)
-------------------------
- Fix #8508: Fixed mention notifications crediting the original author instead of the user who added the mention on edit
- Enh #8509: Marketplace wording "Community modules" replaced by "Non-curated modules", without a status badge on the module card
- Fix #8511: The like title's "and {count} more like this." text appeared even when every liking user was already listed by name, and inflated the total like count
- Fix #8513: Migration "record_map" failed with "Illegal mix of collations" on MySQL 8; new tables now match the existing collation
- Fix #8514: Files and directories created on local filesystem mounts (`uploads/`, `assets/`) were only accessible by their owner, e.g. flushing the cache failed on directories created from the CLI; they now use the Yii2 modes 0775/0664 (private: 0770/0660) (since 1.19.0-beta.1)
- Enh #8535: Email is carried over between Sign In, Sign Up and Password recovery forms
- Fix #8539: `Followable` looked up follow records by the owner class instead of `getObjectModel()`, causing duplicate entry errors on subclasses (e.g. form models); include the object model in the follow record cache key
- Enh #8565: Added `GateManager::hasOpenGate()` to let modules hold back optional UI (hints, banners) until the user has passed every user gate, which `findOpenGate()` cannot answer on a gate's own page
- Fix #8566: Removed the leftover desktop notification scripts (`desktop-notify-min.js`, `desktop-notify-config.js`) from `AppAsset`; they still requested notification permission on every page load without a user gesture, which browsers block and security extensions flag as excessive notification requests
- Fix #8544: Buttons with only an icon or a caret (e.g. an empty `.dropdown-toggle`) were shorter than buttons with a text (since 1.19.0-beta.2)
- Fix #8549: `integrity/run` crashed on activities with a missing class (`Activity::hardDelete()` does not exist since 1.19)
- Fix #8551: Remove dead `admin/setting/notification` action, which failed with a missing view
- Fix #8552: PHP 8.5 deprecation on registration when guest access is enabled and no default profile visibility is set
- Fix #8554: Allow password managers to save username and password pair on the two-step login
- Fix #8560: Unified the license statement to `AGPL-3.0-only` (license file, `LICENSE`, `package.json`)
- Enh #8559: Show Docker image build information (tag, platform, build time, commits) on the About page
- Enh #8562: Add an index on `live.created_at` to speed up the live polling query
- Enh #8564: Modules can declare controller routes that deliver no user content but that every page depends on to render (e.g. a generated stylesheet) as gate infrastructure routes via `GateManager::registerInfrastructureRoute()`, so that no user gate intercepts them (see `docs/develop/user-gates.md`)
- Enh #8567: Remove nowrap on stream header elements (prevents from the document to become wider that the viewport)
- Fix #8570: correct link from the Marketplace PE Modules to the HumHub Website -> Professional Edition page
- Enh #8571: Show the username on the password step of the two-step login
- Fix #8572: Fix height of the status area on marketplace module cards
- Enh #8575: Account settings: picker to review and remove allowed external content sources

1.19.0-beta.3 (September 22, 2026)
----------------------------------

> This release also fixes [security](https://github.com/humhub/humhub/security/advisories) issues.

- Fix #8414: A grouped activity named the same user twice when they had several activities in the group, and named nobody at all when the group's only other participant was the reader
- Fix #8417: Top menu keeps the previous entry highlighted after a pjax navigation (since 1.19.0-beta.1)
- Fix #8412: Applying a UI addition by its id did nothing when it was registered without a selector, and `additions.extend()` with `applyOnInit` threw instead of applying
- Enh #8411: Removed the `AssetBundle::$defaultDepends` mechanism — a property-name typo kept it from ever running, and activating it makes the core bundle depend on itself, see `docs/develop/module-migrate.md`
- Fix #8401: Module version migration crash when module versions cannot be determined
- Fix #8400: Button text horizontal centering and spacing in People heading (since 1.19.0-beta.2)
- Fix #8404: Remove deprecated function `curl_close()`
- Fix #8410: Select2 library is loaded twice by the browser
- Fix #8415: A user picker or space picker request without a `keyword` parameter crashes with a `TypeError`
- Enh #8416: Auto-focus the newly loaded content after a pjax swap, so Tab no longer restarts at the top of the page
- Enh #8419: Add a space between at the top of the card icons (in the card header)
- Fix #8418: Replace the leftover Bootstrap 3 class `pull-right` with `float-end` in the admin basic settings and the space directory heading buttons
- Enh #8421: Customize Bootstrap through its Sass variables in `variables.scss` instead of redeclaring the generated `--bs-*` CSS variables in the component SCSS files (buttons, badges, dropdowns, list groups, navs, popovers, progress bars, tables and tooltips)
- Fix #8422: Replace removed `.sr-only` class with `.visually-hidden`
- Fix #8434: `Badge::action()` and `Badge::withLink()` rendered the badge markup escaped inside the link, since the wrapping link encoded the label it is given in `Badge::run()` — which is the already rendered badge, not text
- Enh #8425: Implement visible focus for elements in cards for keyboard accessibility
- Fix #8269: File-handler dropdown menu items had no href, so they were skipped by Tab and could not be focused via keyboard or the dropdown's arrow-key navigation
- Fix #8423: Fix tab order of the reset filters button in the search area
- Fix #8438: Endless scrolling stalled whenever the loaded stream entries did not push the stream end indicator out of the observed area (compact streams, short entries, viewport not filled), because an `IntersectionObserver` only reports state *changes* — the stream now keeps loading until the observed area is filled
- Fix #8438: The mobile "Load more" button of a stream was hardwired to the `#wallStream` id, so it failed with "Handler not found" in any stream rendered with a custom `id`
- Fix #8349: Adding a user to (or removing from) a group left stale cached group relations and system-admin/group-manager flags on the passed user instance, so a following isSystemAdmin()/permission check in the same request used outdated data
- Fix #8448: Destructive admin actions (remove all space members, delete profile category, reset invite link, remove licence) ran on GET via CSRF
- Enh #8452: `docs/develop/module-migrate.md` is now only an index — each release line keeps its breaking changes in its own `module-migrate-<version>.md`, so `develop` and `next` no longer collide in a shared `Unreleased` section
- Enh #8454: The core functional test suite could not run a single test — `FixtureHelper::_afterSuite()` unloaded fixtures against the application the Yii2 module destroys after every test, aborting the whole run; the suite also lacked the `Asserts` module
- Fix #8484: The documented `php yii installer/...` console commands (`write-db-config`, `install-db`, `write-site-config`, `create-admin-account`, `set-base-url`, `auto`) all answered "Unknown command": the installer module config declared no `consoleControllerMap`, so its command controller was never registered
- Fix #8492: Concurrent requests could store a like on a content itself twice, inflating the like counter — the unique index on `like` cannot catch this, since such a like stores NULL in `content_addon_record_id` and MySQL/MariaDB treat NULLs in a unique index as distinct; likes on the same target are now serialized through the `mutex` component, re-checking after the lock
- Enh #8408: Highlight the stream "Show more" link on focus and move focus to newly loaded entries afterward
- Fix #8495: The "Use SMTPS" and "Allow self-signed certificates" checkboxes of the mailing settings and of the installer's mail step ignored `isFixed()`, so on an instance that fixes `mailerUseSmtps` or `mailerAllowSelfSignedCerts` they stayed editable while every field around them was read-only, and a change silently did nothing because `SettingsManager::set()` discards writes to a fixed setting
- Fix #8495: `ConfigTest::testFixedSettings()` asserted the nested `HUMHUB_FIXED_SETTINGS__BASE__MAILER__*` form, which still parses but yields `fixed-settings['base']['mailer'][…]` — not a setting name since the mailer settings were flattened in `m250226_125226_rename_mailer_vars`, so the test documented a form that configures nothing; it now asserts the working flat form, and the nested behaviour keeps its own test
- Fix #8496: Retire the `themes/HumHub` directory the 1.19 move of the core theme (#8102) leaves behind in the webroot, and repair the theme setting when it still points at it
- Fix #8505: Topic sidebar widget showed topics unused in the Space, and its position is now configurable
- Fix #8536: LDAP `pageSize` set to `0` failed with "Failed to create paged result control value" instead of disabling pagination

1.19.0-beta.2 (August 19, 2026)
-------------------------------
- Fix #8350: A configured but unreachable database presented the web installer — offering to re-setup an already installed instance during a transient outage — instead of an error; such requests now return a 503
- Fix #8393: #8350 returned a 503 for any database error, so a fresh or incompletely configured install (server reachable but the database missing, credentials wrong, or the DSN lacking a database name) was blocked instead of shown the installer; a 503 is now returned only when the database server itself is unreachable
- Enh #8390: Removed the redundant My Spaces dropdown click handler — the lazy space list is already loaded on open, and the case where the dropdown was opened before its widget initialized is covered by the init-time check from #8384
- Enh #8389: Removed the unused `$right` parameter from `BootstrapVariationsTrait::icon()` (`Button`/`Badge`/`Link`/`Alert`) and from `MenuLink::setIcon()` — `$options` is now the second parameter of `icon()` instead of the third, see `docs/develop/module-migrate.md`
- Enh #8389: Buttons styling by using flex and gap instead of a right margin on the icon
- Fix #8380: Activities of private spaces leaked into the activity summary mail and dashboard activity box of users with a pending space invite or join request
- Fix #8366: Duplicate key error when concurrent requests stored the same setting, e.g. theme variables after a theme switch
- Enh #8363: A download served by a redirect to a temporary storage URL (a mount whose `useTemporaryUrls()` returns true, e.g. the S3 module) arrived in the browser named `file` and without a usable content type — uploads are stored under an object key ending in `file` and the redirect target carries no `Content-Disposition`, so the browser derived both from the URL path; `DownloadAction` now passes the file name and mime type to `temporaryUrl()` via the new storage-neutral `MountConfigInterface::CONFIG_CONTENT_DISPOSITION` and `CONFIG_CONTENT_TYPE` config keys, which backends able to override response headers on a temporary URL (S3's `response-content-disposition`) honor and others ignore. Added `FileHelper::getContentDispositionHeaderValue()` for the header value, since `Response::getDispositionHeaderValue()` builds the same thing but is protected
- Fix #8352: A `themes/HumHub` directory left behind in the webroot by the 1.19 move of the core theme into `protected/humhub/themes` (#8102) shadowed the real core theme whenever a theme was resolved by name — `ThemeHelper::getThemes()` keys themes by name and merged the webroot themes over the core ones, so the SCSS build looked for `themes/HumHub/scss/variables.scss` and the CSS could not be compiled; core themes now win on a name collision. This also affected the theme parent lookup, so a child theme in `themes/` or in `<module>/themes/` inherited from the stale directory. Unlike #8335 this also covers a leftover directory that still contains its `scss/variables.scss` and therefore loads as a valid theme
- Fix #8352: A theme whose source directory no longer exists (e.g. a stale stored theme path) made `Theme::publishResources()` and `Theme::getBaseUrl()` throw, aborting the request in `Theme::register()` before the #8335 fallback to the core theme could run — publishing such a theme is now logged and skipped instead
- Fix #8352: Added `Theme::getPublishedBasePath()`, the published counterpart of `Theme::getBasePath()` — since the 1.19 move of the core theme into `protected/humhub/themes` (#8102) the theme source directory is outside the webroot, so anything served to the browser is only reachable below the published path. `getPublishedBasePath()` and `publishResources()` now resolve through a single asset manager `publish()` call, so the published path and the published URL can no longer refer to different published copies — the published directory name is derived from the modification time of the theme source directory, so resolving the path independently (via `getPublishedPath()`, as `getPublishedResourcesPath()` did) could return a stale directory, and returned an absolute path or a mount-relative one depending on whether the theme had already been published in the same request
- Fix #8348: The installer, the admin welcome tour and the content-search CLI looked up the admin user (and welcome space) by the hardcoded id 1, which is null on a Galera/MariaDB cluster where the first inserted row does not get id 1 — the installer crashed on the final step
- Fix #8347: The web installer dropped custom PDO `attributes` (e.g. SSL options) from the db config when testing/creating the database, so installs against a server that requires SSL failed with "SSL is required"
- Fix #8345: A widget whose `init()` threw an exception stayed permanently broken on its DOM node — the component instance is cached on the node before `init()` runs, so every later initialization pass resolved the broken cached instance instead of retrying; a failed construction now removes the cached instance, letting the next pass initialize the widget again
- Fix #8344: Module scripts served from a cross-origin `assets` mount (S3/CDN `baseUrl`) executed asynchronously and out of document order when loaded with an ajax/pjax response — widgets initialized before their module registered (`Required a non initialized module: …`) and a module could run before a library it depends on (e.g. the space calendar's FullCalendar bundle), breaking the first open of ajax-loaded views; scripts from the announced asset origins are now fetched through a synchronous XHR like same-origin scripts, restoring document-order execution (requires CORS headers on the asset host; without them a warning is logged and scripts fall back to in-order asynchronous execution)
- Enh #8337: Added a mail (SMTP) delivery configuration step to the web installer (after the basic step) reusing the admin mailing settings form, with an inline "Test" button that verifies the entered settings via AJAX; configuring mail never blocks completion, and the step is skipped on automated/managed-hosting installs (fixed mail config)
- Fix #8343: The new installer mail step (#8337) did not appear under Docker, where the auto-setup flag only automates the technical setup while the config wizard still runs interactively — the step is now only skipped when the mail transport is pinned via static config
- Enh #8337: Added a mail (SMTP) delivery configuration step to the web installer (after the basic step) reusing the admin mailing settings form, with an inline "Test" button that verifies the entered settings via AJAX; configuring mail never blocks completion, and the step is skipped on managed-hosting installs (fixed mail config)
- Enh #8337: The `php` mail transport (native mail()/sendmail) is no longer offered under Docker (`HUMHUB_DOCKER`) — hidden in the mailing settings form and rejected in validation, since containers ship no local MTA
- Enh #8336: Unified the two near-identical `UserModule.auth` translation keys for the maintenance mode message that differed only by a trailing period — the maintenance page heading now reuses the punctuated key, so the sentence no longer has to be translated twice
- Enh #8339: The tour navigation buttons (Next/Previous/Done) and progress text are now translatable
- Fix #8335: The mailer view theme pointed at `@humhub/themes/Humhub` (lowercase `h`), a dead path on case-sensitive filesystems since the directory is `HumHub` — it now uses the `Theme::CORE_THEME_NAME` constant like the main view theme
- Fix #8335: An update that moves the theme out of the webroot (the 1.19 move of `static`/`themes` into `protected/humhub`, #8102) could leave an empty `themes/HumHub` skeleton behind while the stored active theme still pointed at it — every request then failed with a fatal SCSS build error ("Can't find stylesheet to import") and the fallback looped forever because the empty skeleton shadowed the real core theme by name; a theme directory without its `scss/variables.scss` is now ignored when resolving themes (so the stale path no longer loads and no longer shadows the core theme and affected installations self-heal), the theme CSS fallback only switches to and refreshes for a different, buildable core theme instead of risking an endless redirect loop, and a theme's `variables` import is skipped when the file is missing
- Fix #8351: SSO buttons can overflow on login page
- Fix #8358: On an instance with public self-registration disabled (`auth.anonymousRegistration = 0`) but invite-by-e-mail or invite-by-link enabled, opening a valid invitation link rendered the registration page without the actual form fields — `RegistrationController` gated `showRegistrationForm` on the same global setting as public sign-up; a validated invite token/link is now treated as its own authorization and no longer subject to it (`AuthController::isRegistrationFormVisible(bool $hasValidInviteToken = false)`)
- Fix #8360: A config file still setting the removed `modules.content.adminCanViewAllContent`/`adminCanEditAllContent` options (replaced in 1.17 by `modules.admin.enableManageAllContentPermission`) crashed every request with an `UnknownPropertyException` instead of a graceful warning — these keys are now stripped from the loaded config like other legacy settings and flagged on the Administration → Information page
- Enh #7551: Add a "Create Space" button in the space directory page
- Fix #8364: The comment/reply "Attach Files" trigger is a non-focusable `<span>`; clicking it dropped focus without moving it anywhere, which instantly hid the upload/submit button row again since it is only shown via `:focus-within`/`:has()` (#8318) — before the click's own action could run, so opening the file picker either did nothing or made the row disappear while its dialog was open. The trigger now gets focus like the adjacent handler dropdown-toggle button via `tabindex`/`role="button"`, and is keyboard-operable via Enter/Space; the button row also stays visible once a file has been attached, not just once the message has text
- Enh #8372: Private content and private spaces are now hidden while impersonating a user, and each impersonation is logged — both configurable via the new `Yii::$app->user->impersonation` component; the impersonation state now fails closed (no auto-login cookie for the impersonated identity, only the impersonator's id in the session)
- Fix #8371: Fix mixed param type nullable by default in `ForceExplicitNullableParamRector`
- Fix #8383: Removed the unreachable `ContentContainerControllerAccess::RULE_CONTAINER_ACCESS` validator (`validateContainerAccess()`, `canAccessSpace()`, `getSpaceMembership()`, `canAccessUser()`) — the rule was never added to any access rule set, so it never ran; the space/profile visibility checks it duplicated are already enforced by the container controller behaviors
- Fix #8388: Fix styles of the widget "Latest activities"
- Enh #8396: Show a loading spinner on RichText content until the Markdown source has been rendered to HTML client side

1.19.0-beta.1 (July 21, 2026)
--------------------
- Fix #8334: The module administration showed a "Configure" button on disabled modules to users holding `ManageSettings` but not `ManageModules` — a disabled module now only offers the "Enable" action; the `ManageSettings` permission description now also mentions module settings, since module config controllers are guarded by this permission
- Enh #8332: Add test coverage for the unencoded short text converter (`FORMAT_SHORT_TEXT`) — the existing test exercises the encoded legacy `FORMAT_SHORTTEXT` path only
- Fix #8326: Deleting a user or running the `PurgeDeletedContents` job crashed with a fatal error when hitting a content entry whose underlying record no longer exists — orphaned entries are now removed directly, matching the integrity check (#8312)
- Fix #8327: The 1.19 upgrade aborted with a foreign key violation in the comment `content_id` migration when the database contained a reply whose parent comment (or a comment whose content) was already gone — such orphaned comments are now deleted before the RESTRICT foreign keys are created
- Enh #8321: Add the `UnreadCountChangedEvent`, triggered whenever a user's unseen notification count changes or by modules such as Messenger
- Fix #8322: On iOS (Safari & Chrome), programmatically focusing a field (e.g. opening a comment reply form) only showed the keyboard without scrolling the field into view until the first keystroke — a just-focused input, textarea or richtext editor that ends up hidden behind the keyboard is now scrolled into view once the keyboard has settled, network-wide
- Fix #8318: Comments inserted via AJAX (a newly posted comment, "Show previous/next comments", the comments popup) were missing the separator line and spacing towards the preceding comment — most visibly a new comment sticking directly to the highlighted comment on a comment permalink view; the BS5 refactoring (#7902) moved the separator out of the comment view into the list views, so the `comment/post` and `comment/show` responses no longer contained it (regression from #7902)
- Fix #8318: Submitting a comment right after a page reload restored the entered text via the richtext backup but failed with "Message cannot be blank" — the backup was only restored into the editor, while the underlying input is synced on focusout only; the restored content is now written to the input right away, so the form can be submitted without focusing the editor again. Also, submitting a restored value within the first backup interval (3s) left the stored backup behind, so the text reappeared on the next reload — the restored value now counts as the backuped value, so the reset after submitting reliably clears it
- Enh #8318: The comment counter of a content ("Comment (n)") now includes sub comments instead of counting only top-level comments; posting or deleting a sub comment updates both the reply counter of its parent comment and the total counter, and deleting a comment subtracts its sub comments from the total
- Enh #8318: The upload and submit buttons of the comment form only appear once the text input is focused or already has content (e.g. a prefilled mention), in line with the upcoming comment UI design
- Fix #8318: Action links created via `Link::withAction()` (e.g. the "Show previous/next comments" pagination, "Notify members", the timezone toggle) rendered as anchors without `href` — no pointer cursor, not keyboard focusable and not announced as links by screen readers; they now carry `href="#"` (the action framework prevents the default), and loading more comments moves the keyboard focus to the loaded continuation link or the first loaded comment instead of dropping it
- Fix #8318: Replying to a sub comment did nothing on the first click (the second click worked) — the reply form is hidden via an inline style, but the BS5 jQuery shim decided the `slideToggle()`/`fadeToggle()` direction solely by the `d-none` class, so the first toggle slid the already hidden form further up and only the thereby added `d-none` made the next toggle work; the shim now respects the computed display and `slideDown()` also reveals elements hidden by an inline style or stylesheet rule (latent since #7902 — in 1.18 a broken `instanceof` check in the comment `Form` widget kept reply forms always visible, so the wrong toggle direction never surfaced)
- Enh #8318: Improved comment list pagination — the "Show previous/next {count} comments" links show the real remaining count (counting down while loading) and are centered, a single remaining comment is shown directly instead of a pagination link (#8320), and the list on a comment permalink stays anchored around the linked comment (a window of previous comments with a "Show previous" link) instead of inlining up to 25 previous comments without pagination
- Fix #8313: Notifications, activities and mail subjects for content without text (e.g. a post containing only an image) rendered broken sentences like "Sam likes ." or "Sam just commented your in Space Misc" — the content preview (`SocialActivity::getContentInfo()` / `ContentHelper::getContentInfo()`) now falls back to the content name ("Sam likes post."); the `NewComment` notification showed the misleading "[Deleted]" placeholder for such content and, for actually deleted records, leaked the comment text as preview — "[Deleted]" is now shown if and only if the commented record no longer exists. Also fixed the capitalized "Space" in the "commented … in Space {space}" / "just wrote … in Space {space}" notification mail subjects (translation keys renamed accordingly, existing translations were preserved)
- Fix #8303: Pinned `npm-asset/intl-messageformat` (11.1.2) and `npm-asset/socket.io-client` (2.5.0) — the newer mirror packages ship an "iife" file that is actually an ES module (its top-level `export` broke the combined `humhub-app.js` entirely) resp. no longer contain the `dist/` files referenced by `SocketIoAsset`
- Fix #8294: Likes were not deleted when their content was hard-deleted — the like module now deletes a content's likes on `ContentActiveRecord::EVENT_BEFORE_DELETE` (matching the comment module)
- Enh: Removed the now-unused `Controller::$doNotInterceptActionIds` flag and `Controller::isNotInterceptedAction()` — action interception is handled by the user gate system (see `docs/develop/user-gates.md`); see the migration guide
- Enh: When Step 1 of the two-step login form redirects to an external auth client, the resolved user's e-mail address is now stored as a one-shot login hint (`LoginHintService`) — external auth clients (SAML, OIDC) can consume it and forward it to the IdP so its login mask is pre-filled with the identity the user already typed
- Enh #8292: The installer "Modules" step no longer downloads a recommended module from the marketplace when it is already available locally (e.g. via `moduleAutoloadPaths`) — the local module is enabled instead
- Enh: Added the central user gate system (`humhub\components\gates`) for modules that intercept requests to route the user through a mandatory flow (2FA check, terms acceptance, wizards) — gates register via `GateManager::EVENT_INIT_GATES`, are evaluated in a deterministic order with at most one redirect per request, answer AJAX/API requests with machine-readable responses instead of HTML redirects, and cache the all-closed state per session; the must-change-password and maintenance-mode enforcement were migrated from `ControllerAccess` fixed rules to the first core gates, and the unused legacy `codeCallback` mechanism was removed (see `docs/develop/user-gates.md` and the migration guide)
- Enh #8284: Remote (e.g. S3) mount support hardening — `AssetImage::exists()` lookups are cached (previously every rendered avatar, banner, logo and favicon paid one `fileExists()` round trip against the data mount per request), module asset publishing is driven by the cached `AssetManager` publish state instead of per-request `is_file()` checks against the mount, the ALTCHA captcha worker is served same-origin via `captcha/worker` (the `Worker` constructor rejects cross-origin scripts), and `useXSendfile` is applied only to local data mounts — other mounts fall through to the temporary-URL redirect / stream
- Enh #8190: Added guest mode config options `comment.guestHideComments` (hide the comment panel for guests; Comment and Like buttons stay visible and lead to the login modal) and `post.guestExpandPosts` (always show posts fully expanded to guests)
- Enh: Asset publishing copies far fewer files (a dev instance published 7,500+ files, most of them never referenced) — all bundles publishing the whole `@humhub/resources` tree now share default publish options (`AssetBundle::HUMHUB_RESOURCES_PUBLISH_OPTIONS`) excluding the production build output (`build/`, ~1,800 files) and `scss/` sources, and the npm-based core bundles (`jquery-ui`, `@fontsource/open-sans`, `font-awesome`, `animate.css`, `bluebird`, `select2`, `timeago`, `jquery.cookie`, `intl-messageformat`, `jquery`) now publish only the files they register plus runtime-loaded locales/fonts. Note: bundles sharing a source path must declare identical publish options, as the published copy is keyed by source path only
- Fix: Mercure live driver could not deliver updates when the hub is co-located with the app but the public address is not reachable over loopback (e.g. the Docker image with a non-`localhost` `SERVER_NAME`) — the single `hubUrl` was used for both server-side publishing and browser subscribing. Added `MercurePushDriver::$internalHubUrl` (defaults to `hubUrl`): the server now publishes via `internalHubUrl` while the browser keeps subscribing via the public `hubUrl`
- Fix #8242: Within a space, "member joined"/"left" activities now link to the member's profile instead of the (redundant) space; in the global/dashboard stream and for grouped entries (multiple members) they keep linking to the space
- Enh: A `UserSource` can declare email optional via `UserSourceInterface::isEmailRequired()` (default `true`); `User::isEmailRequired()` now consults the user's source (through `UserSourceService`), so sources for external/federated users can provision accounts without an email address
- Fix: `migrate/up --includeModuleMigrations=1` now fully registers each enabled module before applying its migrations (namespace alias from `config.php`, module instance available via `Yii::$app->getModule()`), matching the web-based migration — id-derived aliases alone could not autoload classes of modules whose id differs from their namespace (e.g. `auth-keycloak` vs. `humhub\modules\authKeycloak`); a module that fails to register (e.g. a stale module during a core upgrade) is skipped with a warning and migrated when the module itself is updated
- Fix #8227: Clear cache no longer fails with "Permission denied" when the assets mount directory is not deletable (e.g. on Docker); only its contents are removed
- Enh: Added `#[WithoutModuleAutoload]` attribute for console controllers that do not require module loading (e.g. `settings/*`, `cache/*`)
- Enh #8214: Introduced `ModuleDiscoveryService` centralising all module filesystem discovery and `ModuleService` encapsulating per-module lifecycle operations (enable, disable, remove); slimmed down `ModuleAutoLoader` and `ModuleManager`
- Enh: Refactored `MarketplaceController` CLI — skips third-party module autoloading at bootstrap (`#[WithoutModuleAutoload]`), loads each module on demand, and runs `update-all` sub-updates in isolated subprocesses
- Enh: Icon-only `Button` automatically derives `aria-label` from tooltip; logs a warning in `YII_DEBUG` mode when neither is set
- Enh: Improved community module handling in the marketplace — admins can opt in via a new "Include community modules" option to show modules contributed by the community
- Fix #8181: Encoded HTML entities in notification mail subjects
- Enh #8179: Improved meta tag handling — use `property` instead of `name` for `og:image`, do not override meta tags set by modules with proper key, and allow image URL strings in `ViewMeta::setImages()`
- Enh #8011: Added `AssetImage` as replacement for `ProfileImage`, `SiteIcon`, `LogoImage`, `LoginBackground`, `MailHeader`
- Enh #8011: Added `AssetManager` FlySystem support — data and asset storage are Flysystem mounts, enabling remote storage (e.g. S3); image processing reads and writes through the store and applies the `imageWebpQuality` option (#8310)
- Enh #8078: Added client-side translation support via the new `i18n` JS module (`humhub.i18n.js`), including a message extractor command
- Enh #7980: Remove deprecations
- Enh #7917: Refactored the comment module — comments reference their content via `content_id`/`parent_comment_id` foreign keys instead of polymorphic `object_model`/`object_id` columns; introduced `CommentListService` (see the migration guide)
- Enh #7933: Refactored the activities system — content activities extend `BaseContentActivity`, are dispatched via `ActivityManager::dispatch()` and render via `getMessage()` instead of view files; the `activity` table's polymorphic `object_model`/`object_id` columns were replaced by content/container foreign keys. Upgrade note: the restructure migration is irreversible and permanently deletes activities that cannot be resolved to existing content — take a database backup before upgrading (see the migration guide)
- Enh #8025: Implement URL for Content Created Activity
- Fix #8031: Border Radius for Color Picker under Theme Customisation
- Fix #8006: Web Installer Nginx Example
- Fix #8041: Update `Button::asLink` to `Link::to`
- Fix #8070: Refactor Content deletion to make it possible only from ContentActiveRecord
- Fix #8071: Fix button link with icon only
- Enh #8083: Store module version in DB
- Enh #5141: Added CLI command to delete disabled or soft deleted users
- Enh #8100: Move `static` and `themes` into `protected/humhub`
- Enh #8128: Exact search for user id in admin user search
- Enh #8129: Limit activity content length
- Enh #8139: Update rector rules
- Fix: Auto-flush cache when database schema is missing (recovers from dev DB wipes that left a stale `InstallationState=INSTALLED` cache entry)
- Fix: SingleLogout — always clear the local Yii identity in `AuthController::actionLogout()`, even when the AuthClient short-circuits with an SLO redirect. The user is now locally logged out at the moment they leave HumHub, regardless of whether the IdP ever redirects back (e.g. front-channel iframe SLO setups).
- Enh #8147: Sort modules alphabetically in admin module list
- Enh: View overrides via `components.view.theme.pathMap` in `common.php` — per-file (`.php` key) and directory entries supported; mapping survives runtime theme switches
- Enh #8165: Rename `User::STATUS_DISABLED` to `STATUS_DEACTIVATED` (deprecated alias kept); i18n labels `Disabled` / `Disabled users` renamed accordingly
- Enh #8168: Improve safe migration methods
- Enh: Added optional post title (off / optional / required, configurable under Admin → Design); shown as a heading above the post content
- Fix #8005: Remove space followers on change to private visibility
- Enh #8178: New sign in & sign up flow
- Enh #8180: Topic picker handling
- Fix #8201: [Security] Restrict live event `unserialize()` to `LiveEvent` subclasses to prevent PHP object injection
- Enh #8223: Define default user idle timeout to 4 hours
- Enh #8232: Fix absolute URLs in mail summary
- Enh #8237: Allow symfony/mailer ^7.0 and widen all mailer bridge constraints to unblock symfony/event-dispatcher 7.x
- Enh #8244: Log progress of the queued search index rebuild (`SearchRebuildIndex`) — start, interim item count, completion, and failures/skips, each prefixed with the worker process ID — via the `search-indexing` log category
- Fix #8246: Add aria-label attribute for icon-only buttons
- Enh #8255: CI tests now support a database engine selector (MariaDB/MySQL); per-push runs use MariaDB 11.8, plus a weekly DB-compatibility sweep across MariaDB and MySQL versions
- Enh #8261: In the mobile app settings, change Whitelist domains to URLs, and also send auth client (SSO) URLs to the mobile app to open all of them in the in-app browser instead of the external one
- Enh #8254: Allow reading content in State mode for owner
- Fix #8267: Delete `\humhub\widgets\PageAddonStack` unused class
- Fix #8283: Redirect invite links to the external single auth client instead of the local registration form when local registration is disabled
- Enh #8287: Add `ContentContainerActiveRecord::EVENT_INIT_PROFILE_IMAGE` and `EVENT_INIT_BANNER_IMAGE`
- Enh #8150: Topic sidebar widget
- Fix #8312: Fix Integrity Checks on cleaning up orphaned content, like, comment, activity data

1.18.7 (Unreleased)
-------------------

- Fix #8507: Prevent errors caused by outdated time zone identifiers (e.g. `Europe/Kiev`) which are unknown to systems without legacy tz data
- Fix #8529: Allow membership requests only for "Invite and request" spaces and non-blocked users; Restore and HTML-encode the request message in approval emails (lost since 1.11)
- Fix #7954: Fix wrong date and author of comments in mention and like notification emails
- Fix #7777: Fix images visibility in system email templates to users
- Fix #8028: "Mark as seen" on the notification overview affects only the currently filtered notifications
- Fix #8537: Fix `UserHelper::getUserByParam()` error in console (`Yii::$app->getUser()` is not available there)
- Fix #8538: `Followable` looked up follow records by the owner class instead of `getObjectModel()`, causing duplicate entry errors on subclasses (e.g. form models), and cached a stale record for the whole request
- Fix #8550: `content-search/rebuild` crashed on content whose model class no longer exists (e.g. removed module)
- Fix #8556: Refined content tag and content addon validation
- Fix #8568: Prevent browser password managers from autofilling the username into "New E-Mail"/"New username" fields
- Fix #8563: Cache `Module::getIsEnabled()` per request to avoid repeated `queue_exclusive` queries on each call (e.g. from theme view events); Invalidate it on module enable/disable/remove and when a disable/remove job is queued

1.18.6 (September 22, 2026)
---------------------------

> This release also fixes [security](https://github.com/humhub/humhub/security/advisories) issues.

- Fix #8409: Add :focus styles for Administration left navigation menu items
- Fix #8420: Fix hover flicker and keyboard focus on profile image upload buttons
- Fix #8407: Make Select2 picker choices keyboard-accessible: the "Remove all items" button and each item's own remove icon
- Fix #8426: Add a visible keyboard focus indicator for the stream filter toggle and its checkbox/radio filter options
- Fix #8430: Make the password show/hide icon focusable and operable via keyboard
- Fix #8439: Fix editing file-only Posts and clear `fileList[]` after posting so it isn't reused on the next post
- Enh #8440: Add the user ID as tie-breaker to the default user list sorting for stable ordering and pagination
- Fix #8442: DatePicker date-format mismatches (month names, digits, whitespace) between jQuery UI and PHP intl/ICU across 35+ locales
- Fix #8445: Restrict direct space joins to free-join spaces, so "Invite and request" spaces require admin approval instead of instant membership
- Fix #8446: Restrict Topic management (create/rename/delete) on user profiles to the profile owner or users with full content management permissions
- Fix #8443: Prevent silent demotion of public content to private when saved by an editor lacking CreatePublicContent permission
- Fix #8451: Encode the redirect URL in the htmlRedirect view as a safe JS string so it can no longer break out of the inline <script> block
- Fix #8456: Block delegated admins from self-granting admin permissions and from editing/impersonating the System Administrator account
- Fix #8458: Compare old-theme Accent/Success colors to their own defaults, not the new theme defaults, in the 1.19 migration
- Fix #8485: Prevent group managers from removing default-space associations for spaces they don't administer
- Fix #8486: Enforce InviteUsers permission on space membership search-invite to prevent member user enumeration
- Fix #8482: Remove stray 'callback' array key from Space event config
- Fix #8489: Add unique index on user_follow to stop race-condition follower-count inflation; catch duplicate-key errors in follow/like/friendship
- Fix #8490: Prevent private Content changes and comments from being emailed to subscribers who can no longer view them
- Fix #8493: A guest posting to the logout action (e.g. a stale tab resubmitting the logout form after the session already ended) triggered a `TypeError` in `getCurrentAuthClient()`
- Fix #8499: Encode the fieldset legend and class attribute rendered by the compat `HForm`

1.18.5 (August 19, 2026)
------------------------

> This release also fixes [security](https://github.com/humhub/humhub/security/advisories) issues.

- Fix #8340: Defer module update `opcache_reset()` to the end of the request to avoid interrupting the update in worker runtimes (e.g. FrankenPHP)
- Fix #8357: Cast app name to string (This fixes the issue of instances with names consisting of numbers not being able to be added to the mobile app)
- Enh #8346: Force Select2 dropdowns to always open below the field instead of flipping above when there's not enough space
- Fix #8359: Display user sub name on invite after space creating
- Fix #8361: Prevent non-creators from attaching or deleting another user's unassigned file
- Fix #8365: Encode deletion reason in comment and content deletion notifications
- Fix #8374: Ensure adding group members is restricted to groups the current user manages
- Fix #8373: Ensure the oEmbed consent prompt encodes the requested URL so embedded markup stays inert
- Fix #8381: Limit request supplied membership and friendship button options to presentation values, so titles, urls and action attributes stay server generated, and encode the membership button markup in the membership request response so it cannot break out of the script context
- Fix #8376: Ensure space member role changes are limited to assignable roles
- Fix #8378: Ensure marketplace module metadata is rendered as encoded text in the administration views
- Fix #8375: The My Spaces dropdown could open before its JS widget initialized, staying empty until reopened — now it loads immediately once ready
- Fix #8386: Fix collapsing of the widget "Member of these Spaces"
- Fix #8391: Harden pagination cursor validation in Comments and Notifications against loose-type comparisons
- Fix #8392: Wait for the comment submit button to become clickable in the stream acceptance tests, which intermittently failed on CI
- Fix #8395: Update composer package phpoffice/phpspreadsheet to fix a Gnumeric reader unbounded gzip expansion causes memory exhaustion

1.18.4 (July 21, 2026)
----------------------
- Enh #8170: Handle controllers with using external modules
- Enh #8176: Upgrade Twig package to v3.26.0
- Fix #8189: Scroll to highlighted comment when navigating from Last Activities
- Enh #8187: Update composer package symfony/mime
- Fix #8188: AutoContrast and Sign In Footer Links
- Fix #8193: Fix rendering of the widget `AuthChoice`
- Fix #8195: Improve permalink error handling for guest users
- Fix #8196: Fix whitespace between notification bar items
- Fix #8205: Fix permission filter alignment
- Fix #8197: Don't use the setting "Allow individual topics" for user and space tags
- Fix #8222: Fix filter people page by checkbox list field
- Enh #8231: Activate a search dialog for CodeMirror fields
- Enh #8238: Reset OPcache after update a module
- Enh #8248: Fix updating of space notification state per user after reset for all users
- Enh #8260: Make form fieldset focusable and expanded via keyboard
- Fix #8253: Fix Select2 dropdown flickering/closing when it doesn't fit the viewport at browser zoom > 100%
- Fix #8264: Update Twig to 3.28.0 (GHSA-529h-vh3j-85hq / CVE-2026-46636 - sandbox allow-list bypass on cached templates)
- Fix #8268: Fix dropdown menu hidden behind topbar when flipped upward
- Fix #8273: Fix confirm modal getting stuck open forever when closed while still transitioning in
- Fix #8282: Fix confirm modal closing itself on next open after being closed during its hide transition
- Enh #8286: Display a success toast when a module is enabled
- Enh #8300: Update composer package web-token/jwt-library to 4.1.7 (GHSA-3prj-6hqw-cm82, GHSA-jc38-x7x8-2xc8)
- Fix #8301: Revert missed `MobileAppHelper::registerHideOpenerScript()`
- Enh #8307: Add `public` and `standalone` file flags for module-managed files (e.g. config images) with explicit access semantics
- Fix #8324: Fix `ActiveFileUpload` remove button for standalone files (new `standalone` widget option)

1.18.3 (May 18, 2026)
---------------------
- Fix #8079: Hide wall entry topics container when no topics
- Fix #8075: Filtering by Global Topic in Dashboard
- Fix #8081: Adds null check for removeItem and appendItem.
- Fix #8086: Fix Daylight Saving Time issue in `DbDateValidator`
- Fix #8090: Show only visible groups on the profile field "Group memberships"
- Fix #8091: Bypass `StreamViewer::$showFilters` when `topics` query param is present
- Fix #8093: Fix Yii2 debug panel
- Enh #8095: Improve authorization checks
- Fix #8099: Validate content visibility before switching content notifications
- Enh #8098: Improve notification authorization checks
- Enh #8088: Improve people/space filters
- Enh #8105: Fix adding of new individual user and space topics
- Fix #8107: Hide option "Update Space memberships" on administrative group edit form
- Enh #8106: Ensure migrations are run after reinstallation of enabled modules
- Enh #8114: Fix old theme updating migration
- Enh #8120: Allow using filter toggling in modals
- Fix #8118: Keep list start number on RichText rendering
- Enh #8113: Optimize user space membership lookups
- Enh #8114: Fix old theme updating migration
- Enh #8122: Update PHPspreadsheet
- Enh #8112: Update Mobile-Detect library to 4.10.0
- Fix #8125: Show oEmbed warning only for supported embed URLs
- Enh #8131: Support video and audio tags by RichText converters
- Fix #8134: Revert "Improve `<p>` style in RichText editor"
- Fix #8133: Rebuild search index after file updating
- Fix #8132: Improve RichText styles in email message
- Fix #8135: Missing border around profile pictures in Spaces overview
- Fix #8136: Missing vertical paddings in Followers / Following snippets
- Enh #8140: Preserve selected profile columns in pending approvals
- Fix #8143: Fix updating of Space memberships for existing members
- Fix #8145: Preserve login return URL for PJAX requests
- Fix #8144: Restrict file view action
- Enh #8156: Enhance behavior for vertical videos and multiple video attachments
- Fix #8148: Yii2 2.0.55 compatibility
- Fix #8163: Fix remove all space members permission
- Fix #8164: Fix space members list visibility

1.18.2 (March 22, 2026)
-----------------------
- Fix #8046: Profile Header Title HTML encoded twice since 1.18.1
- Fix #8050: Fix page title on PJAX request
- Fix #8043: User display name bottom truncated in top bar
- Fix #8051: Registration - Display Captcha field if invalid after form submit via keyboard
- Enh #8051: Add `AltchaCaptchaInput::$showOnFocusElement` and `YiiCaptchaInput::$showOnFocusElement` (see [migration guide](https://github.com/humhub/humhub/blob/master/MIGRATE-DEV.md#version-1181) for details)
- Fix #8054: Login layout widths (Default: Bootstrap width, Registration: 500px, Login & Password: 300px, Login with multiple SSO buttons: 500px)
- Enh #8044: Update package `firebase/php-jwt` to v7
- Fix #8056: Fix linked badge icon
- Fix #8059: Prevent previous message reused on attachment replies
- Fix #8060: Double HTML encoding of the Tour widget menu "remove" item
- Enh #8061: Display warning when URL cannot be embedded
- Fix #8062: Fix global topics
- Fix #8072: Fix missing translations
- Fix #8077: Topics in new post won't save

1.18.1 (March 2, 2026)
----------------------

> This release also fixes a [security](https://github.com/humhub/humhub/security/advisories/GHSA-qxjh-478x-23gm) issue.

- Fix #8003: `Migration::foreignIndexExists()` doesn't find tables in braces
- Fix #8002: Comment dropdowns truncated (e.g. to select a title)
- Fix #8007: Fix unsaved changes warning on Profile Edit page
- Fix #8008: Space Tour Wrong Target for "Preferences" menu
- Fix #8013: Fix error displaying on update a module
- Fix #8009: Administration Group label misplaced
- Fix #8012: Modal backdrop over the account deletion modal for new Users
- Enh #8017: Exclude `vendor` from module i18n extract
- Fix #8020: Some email notifications are missing auto-contrast for the button text color
- Fix #8027: Cannot register if `showRegistrationForm` is disabled
- Enh #8029: Display and cache virtual profile field in the user name subtitle
- Fix #8030: Fix abandoned composer packages
- Fix #8039: Encode `Button`, `Link`, `Badge` and `DropdownMenu` labels by default to fix potential XSS security issue (see [migration guide](https://github.com/humhub/humhub/blob/master/MIGRATE-DEV.md#version-1181) for details)
- Fix #8038: Improve paragraph and image styles in RichText content
- Enh #7978: Show `DisplayNameSub` in UserPicker

1.18.0 (February 4, 2026)
-------------------------

> See also: HumHub 1.18 - [Release Notes](https://docs.humhub.org/docs/about/releasenotes/release_notes_1_18)

> Info: The minimum PHP version is now `PHP 8.2`!

> Bootstrap 5 is the default CSS framework, which may require migration of custom modules or themes.

> Caching must now be configured via the [configuration file](https://docs.humhub.org/docs/admin/performance), with `FileCache` as the default.

- Fix #7921: Alert widget broken since beta.6
- Fix #7925: Space Members dropdown menu
- Fix #7924: Admin Pending Approvals buttons layout
- Fix #7928: Top menu: long usernames overlap notification buttons for md screen sizes
- Fix #7930: Remove bottom margin to RichText Create Input fields
- Fix #7937: Spaces and Marketplace layouts are missing fluid container
- Fix #7932: Fix content default visibility after form submit
- Enh #7941: Display http exception name when message is not provided
- Fix #7940: Fix space acronym on the picker for saved items
- Fix #7943: Fix MailButton widget color when the type is specified
- Fix #7946: Warnings when compiling CSS
- Enh #7948: Update styles of the "About Humhub" page
- Enh #7955: Add `safeAlterColumn()` method to `humhub\components\Migration` class
- Fix #7956: In "New User" form, "or" divider is not translated
- Fix #7957: Clean up markdown syntax from email notification subject
- Enh #7958: Improve topic url for hidden content on stream
- Fix #7960: Opening Modals indents Topbar
- Fix #7961: In menu dropdowns, hide divider if it's the first or the last element
- Fix #7963: If the Registration form has multiple Auth clients, make the container wider
- Enh #7964: Add option for disabling certificate checking for ldap connections.
- Fix #7967: Don't store fixed settings to DB
- Fix #7966: ENV loading for Queue workers
- Fix #7970: Margins in comments
- Fix #7972: Content footer comment/like links separator spacings
- Enh #7975: More details in the log message in case of error with AltchaCaptcha
- Fix #7977: Skip adding of a default group when another is selected on the registration form
- Fix #7981: Error on sending mail
- Fix #7987: Fix registration by link with existing email
- Fix #7979: Topics and Online profile images margins
- Enh #7988: When the Altcha Captcha box is not checked, don't log any error
- Fix #7991: Space image acronym in banner on mobile
- Enh #7991: On medium size, don't display the Space statistics under the Space image in the banner
- Fix #7989: Fix site icon on installer pages
- Fix #7994: Opening Modals indents top bars

1.18.0-beta.6 (January 8, 2026)
-------------------------------
- Enh #7834: Login Screen: revert container width to 300px when less than 2 SSO buttons and remove Language Chooser label
- Fix #7843: Allow child theme not to have a build.scss file (only variables.scss is mandatory)
- Fix #7842: Fixed php deprecation warning in `ConfigHelper`
- Enh #7836: Improved `required` and `trim` validators
- Fix #7847: Fixed missing translations in `Admin/People` page
- Enh #7851: New admin module option for group manager inheritance
- Fix #7854: Tour for Spaces if no visible and active Space
- Fix #7850: Fix required validator to not remove binary content
- Fix #7862: Fix redirect loop on `ErrorAction`
- Fix #7860: Fix type error in installer
- Enh #7852: New `humhub\helpers\ScssHelper::getColorContrast()` for text color in emails, to contrast with the button background when customized
- Enh #7852: Allow overwriting Sass variables and maps via the "Custom SCSS" field of the Appearance form and this custom value via `humhub\components\Theme::variable()`
- Chg #7852: Font family set for emails
- Enh #7852: Unit tests for `humhub\helpers\ScssHelper` class
- Fix #7861: Post attachments container width
- Ehn #7864: Rename proxy settings
- Fix #7867: ScssHelper variable extractors for code with parentheses, and add more tests
- Fix #7865: In mail notifications, use auto-contrast color in header, and increase font weight in buttons if light background
- Fix #7868: Add a minimal fallback CSS in case of CSS compilation issue
- Fix #7872: Email inline style from Sass variables, e.g. when overwriting `$mail-font-family` in the Custom SCSS field
- Fix #7873: Fix `required` validator
- Fix #7875: Fix theme color default settings after initial installation
- Fix #7876: Support for .mjs (ES modules)
- Chg #7878: Registration form definitions now requires to use the `EVENT_AFTER_SET_FORM` instead of `EVENT_AFTER_INIT`
- Enh #7883: Allow CheckboxList Profile Field Type to be used "as Directory filter"
- Fix #7884: On small screen, the modal box is not centered
- Fix #7885: Layout padding on small screens
- Fix #7886: View using the Login layout (auth, registration, must-change-password and password-recovery): Styling, Back button, remove inline CSS, add unique ID
- Fix #7887: Delete Account Spaces List
- Fix #7888: Activate License link styling
- Fix #7888: User/Space List Modals
- Fix #7889: Remove btn class from sub-menu dropdowns and fix extra space after the icon
- Fix #7890: Modal moves the topbar to the right when it opens
- Fix #7895: Button styling when in Input form field
- Fix #7896: Top bar notification block not centered
- Fix #7897: Admin Advanced OEmbeded styling
- Fix #7900: About HumHub Information page styling
- Fix #7901: Database Information page styling
- Fix #7903: Admin User Export button group spacing and missing line in the table header
- Fix #7904: Logging admin page styling
- Enh #7904: New Sass text color contrast variables, `$text-color-contrast` is now deprecated
- Fix #7902: Community Theme - Container Paddings in different Breakpoints
- Fix #7902: Marketplace update colors
- Fix #7910: `.row` HTML elements without `.container` overflow
- Fix #7907: In the Profile, allow unlimited selections for Checkbox Lists
- Fix #7906: Comment menu disappear when the cursor moves out the comment & refactor _comment.scss
- Enh #7911: Use BS5 for form fieldset
- Enh #7914: Show "Group" column on the pending user approvals list
- Fix #7915: Invalid multiple inputs in Content form
- Fix #7918: Fix `transport type` to be readonly/disabled when fixed in mailer settings

1.18.0-beta.5 (November 13, 2025)
---------------------------------
- Enh #7719: Make Add/Remove Group Member optional for group managers
- Fix #7720: Saving the new Mobile App admin form when no whitelisted domain
- Fix #7733: Ignore mailer `TRANSPORT_CONFIG` option in `ComponentLoader`
- Fix #7724: Bootstrap 3 compatible SCSS overwrites unwanted values such as Markdown h1 font size
- Fix #7722: Fix mailer settings loss after upgrade
- Fix #7736: Fix scroll of meta search modal window
- Enh #7737: Disable `ComponentLoader`s initialization warning for `mailer`
- Fix #7739: Wall Stream entry header misalignment with the content
- Fix #7741: Form input border color inconsistency
- Fix #7742: Images in HTML created by TinyMCE are not responsive
- Fix #7740: Acceptance tests for captcha in password recovery, and buttons order and color in the form
- Enh #7744: Review SSO auth buttons layout in login form
- Enh #7746: Fix is initial installation state
- Fix #7749: Fix post ui form model name identification
- Fix #7755: Altcha Captcha validation: Remove HTML5 browser validation to use the selected language (server side validation)
- Fix #7757: Use theme variable values from customization settings
- Enh #7753: New modal full screen size
- Fix #7754: Tour module - the bottom part of the Profile image is hidden
- Fix #7752: Fix content resetForm after form submit
- Fix #7759: Flush content search cache after update a record
- Fix #7760: Content form menu text color same as background
- Fix #7764: File Handler Dropdown menu items styling
- Enh #7768: Improved `Pretty URL`s detection and guidance during installation
- Fix #7767: Added PK in `content_fulltext` for Percona-XtraDB-Cluster installations
- Fix #7771: Disable make private space as default for new users on space creating
- Enh #7770: Implements Button `disabled()`
- Fix #7772: File handler buttons in non-dropdown context
- Fix #7775: Show more padding button in the comments section
- Fix #7776: Profile image background width
- Fix #7773: Improve detection of selected items of `PickerFilterInput`
- Fix #7784: PHP 8.4 compatibility when compiling SCSS, move all Sass mixins to the `_mixins.scss` file and move the `@if not $prev-filename` condition from `build.scss` to the related file
- Fix #7779: Improved value formatting in `SpreadsheetExport``
- Fix #7789: On the profile page, the "Followers" and "Following" widgets cannot be minimized
- Enh #7793: Improve access rules for create space controller
- Enh #7785: Auto text color (black or white) for buttons based on the background color, darkening the success color to match WCAG minimum contrast while keeping white text color
- Enh #7801: Auto contrast text color for other components, and add `--hh-{bs-color}-contrast` CSS variables (see MIGRATE-BS5.md)
- Enh #7809: New virtual profile field "Group memberships"
- Fix #7808: Select fields are missing border radius
- Enh #7811: Installer enhancements
- Enh #7810: Apply AutoContrast to Checkbox and Select Choice
- Enh #7813: Add more auto text colors for Primary and Accent light color
- Enh #7822: When saving a URL profile field type, append the Link Prefix (e.g. `https://`)
- Fix #7824: On mobile, display list group items side by side
- Enh #7828: Improve Installer Cron Page & Selftest
- Enh #7827: Text Area Profile field type: display line breaks
- Fix #7826: Comments context menu button is missing margin
- Fix #7821: Fix FilterPicker UI Issues
- Enh #7831: Mercure push driver

1.18.0-beta.4 (September 19, 2025)
----------------------------------
- Enh #7690: Allow uploading a custom Email Header image, or using the Logo image
- Fix #7690: Remove "Mobile appearance" from Appearance form
- Fix #7697: Fix submitting a form with file upload from a modal window
- Fix #7699: Fixed old Mailer Vars usage
- Fix #7700: `<code>` styling
- Fix #7701: Activity Box Bottom Padding
- Fix #7702: Selectors/Pickers BG color
- Fix #7554: Delete `logging` DB table (keep `log` only)
- Fix #7704: Maintenance mode alert box
- Enh #7620: Add box shadow to cards (such as cards in the People and Spaces pages)
- Enh #6969: Added `UserHelper` for better `user` param method handling
- Enh #7695: Extend permissions for group manager
- Enh #7703: New `ActiveFileUpload` field widget
- Enh #7716: Use Altcha captcha provider by default instead of Yii captcha, and upgrade Altcha library to v1.1
- Fix #7715: Enable Bootstrap box-shadows, mainly for dropdown menus

1.18.0-beta.3 (September 9, 2025)
---------------------------------

> Updated minimum required PHP version to 8.2.

> Bootstrap 5 is the default CSS framework, which may require migration of custom modules or themes.

> Caching must now be configured via the [configuration file](https://docs.humhub.org/docs/admin/performance), with `FileCache` as the default.

- Fix #7680: Migration of Theme Colors broken
- Fix #7681: Add missing 'DatabaseForm' to 'InstallController
- Fix #7685: In custom themes, the default colors in the Appearance Settings are overwritten by the base theme colors
- Chg #7687: Link color is now black. Use the `link-accent` class to emphasize a link.
- Fix #7688: Fix notifications filter toggler
- Fix #7694: Admin menu active "Information" item for the Logging page

1.18.0-beta.2 (September 4, 2025)
---------------------------------

> Updated minimum required PHP version to 8.2.

> Bootstrap 5 is the default CSS framework, which may require migration of custom modules or themes.

> Caching must now be configured via the [configuration file](https://docs.humhub.org/docs/admin/performance), with `FileCache` as the default.

- Enh #7029: Add Altcha captcha provider for an alternative to the default Yii captcha
- Enh #7412: Confusing message after creating an account
- Enh #7328: `Mailer`, `User` and `Cache` configs removed from `dynamic.php`
- Enh #7332: Optimized `DynamicConfig` to store and read database information only
- Enh #7338: Remove `horImageScrollOnMobile` config option
- Enh #7367: Changed Auto Debug Mode Detection
- Enh #7361: Refactor application state mechanism
- Enh #7425: Installer Wording update due to `.env` configuration
- Enh #7433: Use strikethrough style for disabled user name
- Enh #7444: Rename Mailer settings keys to work with `.env`
- Fix #7451: Fix Module permissions visibility in content containers when not enabled
- Fix #7450: Fix stream load suppressed when previous content is deleted/archived
- Enh #7454: Upgrade compose packages
- Fix #7443: Exclude inactive users from `followers` and `following` lists
- Fix #7447: Update the comment counter when deleting a comment
- Fix #7456: Fix setting manager backwards compatibility
- Enh #7468: Remove deprecated widget `DataSaved`
- Enh #7493: Add possibility to define content search order via module config
- Fix #7483: `BasePicker`: when posting the form, use the `itemKey` value instead of the `guid`
- Fix #7485: Fix initialization of the registration form definitions
- Fix #7512: Fix priority of `dynamic.php`
- Fix #7518: Fix Incorrect German Translation
- Fix #7522: Fix mailer config
- Fix #7526: Fix `installationState` issues
- Enh #7535: Tour module: replace unmaintained [bootstrap-tour](https://github.com/sorich87/bootstrap-tour/) with [driver.js](https://driverjs.com/)
- Fix #7508: Fix missed messages on search spaces in top space chooser
- Fix #7538: Mail layout: button not centered because of table width not 100%
- Fix #7542: HTTP Session Cleanup Issue
- Fix #7550: Don't show opener if logout triggered by mobile app
- Enh #7547: Change title when disabling a module
- Fix #7562: Device system bottom bar on top of HumHub: Add bottom padding for mobile (safe area)
- Fix #7438: Allow admins to manage profile topics, permission fixes
- Fix #7565: Fix stream filter placeholder text
- Fix #7566: Throw an exception during registration if email sending fails
- Fix #7575: Add safeguard to deletion of content when deleting a user/space with an empty `contentcontainer_id`
- Fix #7588: Fix depreciation warnings on PHP 8.4
- Fix #7604: Fix registration by auth clients
- Enh #7584: Mobile App: allow configuring whitelisted domains
- Fix #7545: Collapsed panels are briefly shown on page load
- Fix #7561: Added ability to check if a component is explicitly defined in the config file in `ComponentLoader`
- Fix #7617: Add validation for user profile field translation category
- Enh #7619: Mail Summary - Text length of the `ContentCreated` activity configurable
- Fix #7631: Hide date picker on press Enter on phone browser
- Fix #7628: Fix space membership modal
- Fix #7636: Send button inside upload-buttons class
- Fix #7640: Installer - Small buttons
- Enh #7645: Allow displaying a custom loading message using `Button::loader('Custom Loading Message')` or `LoaderWidget::widget(['text' => 'Custom Loading Message'])`
- Fix #7652: Installer - Replace loading modal box with button loading custom messages
- Enh #7666: Enable dashboard filters when filter query parameters are present
- Fix #7654: Share intent modal dialog not closing since BS5 (1.18)
- Fix #7656: Fix logo on registration last step page
- Fix #7658: Fix loader on attach image to RichText field
- Enh #7661: Parent groups
- Enh #7662: In buttons, add right margin to the icon, so that the space char between the icon and the label is no longer needed (see MIGRATE-BS5.md -> ## Buttons)

1.17.5 (December 11, 2025)
--------------------------
- Fix #7835: Truncate application name in the theme header
- Fix #7841: Send user approval notification only to active group managers
- Fix #7891: Edge shows blank home page

1.17.4 (November 11, 2025)
--------------------------
- Fix #7734: Add nonce for script from OEmbed content
- Fix #7750: Mail summary may not sent for new users on higher intervals
- Fix #7796: Administrator group cannot have group managers
- Fix #7803: Fix number of pending space members
- Enh #7806: New live event to prevent PJAX on the next click after theme changing
- Fix #7814: Fix meta searching

1.17.3 (July 17, 2025)
----------------------
- Fix #7484: Use password type on the installation DB config form
- Fix #7486: Catch errors in external file handlers
- Fix #7487: Fix comments list when comment is active from another parent comment
- Enh #7492: Fix access to options on space invite form
- Fix #7503: Don't run migration on updating of disabled module
- Fix #7513: Fix priority of `dynamic.php`
- Enh #7514: Update Redis example in `env.example`
- Fix #7532: Prevent multiple execution of jobs canceled due to max. execution time.
- Enh #7549: Allow logout from Mobile App
- Enh #7546: Improve member space list box
- Fix #7560: Fix SafeBaseUrl to not repeat the `base URL` in the `script URL`
- Fix #7563: Top padding on medium screen size for some themes such as Entreprise theme
- Fix #7570: Fix `CodeMirrorInputWidget` in collapsible fields
- Fix #7573: Update test user passwords
- Enh #7577: Increase Group Name max length to 120chars
- Enh #7576: Do not invite existing space members when selected `all registered members`
- Enh #7579: Mail headers to restrict auto-reply
- Fix #7646: Fix account password recovery captcha exception
- Fix #7543: Remove duplicate UserInvites Cleanup job
- Fix #7563: Top padding on medium screen size for some themes such as Entreprise theme

1.17.2 (April 7, 2025)
----------------------
- Fix #7457: Fix changing of space visibility
- Fix #7464: Fix searching with not full latin words
- Fix #7465: Formatted Arabic numbers displays 0 instead of the number
- Fix #7471: Fix advanced searching by space filter
- Fix #7472: Fix missing fields when creating a new user from admin
- Fix #7477: Refactor Registration Form Options
- Enh #7455: Add Share Intend feature for the Mobile app
- Fix #7482: Fix the post submit button title after back from draft mode

1.17.1 (March 6, 2025)
----------------------
- Fix #7377: Configured Redis cache key prefix was overwritten by the default value
- Fix #7375: Use default language for email invitation and show language chooser on registration form
- Enh #7383: Improve SelfTest for Base URL
- Enh #5426: Show language chooser for guest on the sidebar footer
- Fix #7395: Fix profile stream for guests
- Fix #7400: Fixed `Default user profile visibility` field visibility in the user settings
- Fix #7404: Marketplace - Allow symlinked `@app/modules` directory
- Fix: Always allow admins to edit/delete content in the other Profile stream
- Fix #7414: Fix profile field encoding
- Fix #7419: Reset modal window after close
- Fix #7428: Fix picker autofocus
- Enh #7424: New event on get registration groups
- Enh #7437: Add beforeInitCallback `humhub.ui.picker`
- Fix #7441: Hide "Remember me" option on mobile app
- Enh #7408: Update code to manage users from external modules
- Fix #7453: Fix registration form submit

1.17.0 (January 13, 2025)
-------------------------

See also: HumHub 1.17 - [Release Notes](https://docs.humhub.org/docs/about/releasenotes/release_notes_1_17) and [Changelog](https://github.com/humhub/humhub/blob/master/CHANGELOG.md)

Info: The minimum PHP version is now `PHP 8.1`!

- Fix #7365: `DeviceDetectorHelper::isMobile()` and `DeviceDetectorHelper::isTablet()` when no user agent
- Fix #7376: `humhub\helpers\ArrayHelper::flatten()` not compatible Yii base ArrayHelper
- Enh #7382: Allow initial collapsed comments bu setting `\humhub\modules\comment\Module::$commentsPreviewMax` to 0

1.17.0-beta.4 (December 24, 2024)
---------------------------------
- Enh #7307: Improve request scheme detection
- Fix #7308: Fix Hungarian symbol error in `Open Sans` font
- Fix #7309: Fix style of the "Notification Settings" button on small screen
- Fix #7312: Auto refresh a page with violated script-src because of obsolete nonce
- Fix #7308: Fix Hungarian symbol error in `Open Sans` font
- Fix #454: Profile about page missing left and right margin on mobile screen
- Fix #7316: Fix formatter default time zone
- Enh #7317: Space browser: Make the whole space card header and body clickable
- Enh #7329: Add a new "Manage All Content" Group Permission (see [migration guide](https://github.com/humhub/humhub/blob/develop/MIGRATE-DEV.md#version-117-unreleased) for details)
- Enh #7325: Add missing IDs in the modal login forms
- Enh #7333: Improved Yii alias handling and added ENV support
- Enh #7334: New safe method to rename a database column
- Enh #7336: Update GitHub workflow versions
- Enh #7339: Add `DeviceDetectorHelper::isMultiInstanceApp()` method to detect if the app is running in a multi-instance mode
- Enh #7342: Mask .env `DB__PASSWORD` variable in logs
- Enh #7344: Disable editing Base URL when setting is fixed
- Fix #7345: Fix debug mode setting in .env
- Enh #7349: Add body classes about the current device and methods to the `DeviceDetectorHelper` class
- Enh #7353: Enable dot env to read variables based on application type

1.17.0-beta.2 (November 12, 2024)
---------------------------------
- Enh #7280: Allow to add a space as default for new users from "Invite members" modal window
- Fix #7281: SelfTest for DynamicConfig broken when not exist yet
- Fix #7284: Content tag visibility
- Enh #7287: Add `Template` virtual field
- Enh #7291: Disable link in `TopicLabel` when contentContainer is not present
- Enh #7293: Add Twig string extension
- Fix #7287: Fix `Profile::getFormDefinition` to skip virtual fields
- Fix #7295: iOS mobile app detection for iPad devices
- Fix #7299: Fix public content from spaces on the profile in guest access mode
- Fix #7301: Profile header: on small screens, the space at the left and the right of the image must be equal
- Fix #7298: Don't check email for existing on password recovery (CVE-2024-52043)
- Enh #7038: Optimize notification overview
- Enh #7346: Change cache settings keys to meet dot env naming

1.17.0-beta.1 (October 28, 2024)
--------------------------------
- Enh #7070: Add GitHub action for PHP CS Fixer
- Enh #7073: Add a link to notification settings on top dropdown list
- Fix #7100: Enable all file handlers on RichText editor toolbar
- Enh #7127: Prerequisites - Check that Web and Cli php version and user is the same
- Enh #7128: Prerequisites - check for mixed table collations
- Enh #7131: Introduce new CSS variables: `--hh-fixed-header-height` and `--hh-fixed-footer-height`
- Enh #7129: Link `wall-entry-controls`- color to `--text-color-soft`
- Chg #7136: When opening a modal box, don't autofocus automatically on the first form input
- Enh #7138: Added missing DB relations to UserInvite model
- Enh #7139: Export `confirmUnload` function from `humhub.client.js`
- Enh #7068: Bulk re-send email invites
- Enh #7144: Add `DeviceDetectorHelper` class to detect devices such as the mobile app
- Fix #7149: Fixed dropdown issue on mobile
- Fix #7151: Disable new post's required validation for `message` when post has attached files
- Enh #7106: Enable option for non-member users of a space to create posts
- Enh #7160: Default state set to Deny for `Create Private Spaces` and `Create Public Spaces` Groups permissions
- Enh #7166: When browsing HumHub from the mobile app, add a warning to the dashboard (`IncompleteSetupWarning` widget) if HumHub doesn't support push notifications
- Fix #7174: In lists, when an item text is displayed on multiple lines, the lines below are not lining up with the first one
- Fix #7173: Fix marketplace module label "Professional Edition"
- Fix #7176: Fix of broken tests related to `Create Private Spaces` and `Create Public Spaces` Groups permissions
- Enh #7198: Increase default Upload Max File Size to 64mb
- Fix #7197: Increased version of `PHPOffice/PHPSpreadsheet` to v2.2+
- Enh #7167: Disable DEBUG mode automatically after successful humhub installation. Add `.env` support
- Enh #7202: Increased minimum PHP version to 8.1
- Enh #7208: Improvements in dotenv parsing
- Enh #7213: By default, enabled "Mobile" notification types for those enabled for "Web"
- Fix #7215: Wording: replace British "licence" with American "license"
- Fix #6987: Added LatAm Spanish
- Enh #7214: Replace theme variables with CSS variables
- Enh #7221: Increase language column size for new language codes
- Enh #7226: Added configuration option for default stream sorting on space level
- Enh #7224: Added `user\Module::$invitesTimeToLiveInDays` to automatically clean up User Invites after a specified number of days
- Enh #7231: Removed deprecated `ShowMorePager` widget
- Fix #7230: Update module with new id
- Enh #7234: Remove using of database timezone
- Enh #7233: Mobile view: enlarge images in gallery preview of entries for the wall stream
- Enh #7237: Changed PoweredBy URL
- Enh #7238: Fixed PHP warning related to `.env`
- Enh #7239: Added option `\humhub\modules\installer\Module::$enableAutoSetup` to enable/disable auto setup of humhub installation
- Enh #7240: Fixed maximum file size setting in initialization
- Enh #7244: Changed .env var depth separator from `.` to `__`
- Enh #7251: Commands for module info and test DB connection
- Fix #7248: Upgrade jQuery Highlight plugin
- Fix #7254: Fix Login view HTML element ID from `user-auth-login-modal` to `user-auth-login`
- Fix #7250: Check writable path
- Enh #7255: Improved CSP headers
- Enh #7253: CSV/XLSX export improvements
- Enh #7252: Show "Powered by HumHub" even if no entries in the Footer menu
- Enh #7257: Move "About" into Space Control Menu
- Enh #7262: Disable `Like` on archived content
- Enh #7125: Prerequisites - Check test for pending migrations
- Fix #173 : Remove UISetting "Include Captcha in Registr
- Fix #7066: Allow using `Space::canJoin($userId)` in command line
- Enh #7037: Space creation notification to users allowed to manage spaces
- Enh #7243: Server time zone
- Enh #7188: Helper for detecting a current path by module/controller/action
- Enh #7265: Profile "About" page: don't display the menu if only one entry
- Enh #7269: Remove desktop notifications
- Enh #5423: Display password rules in form field hint
- Enh #7223: Global Topics
- Enh #7274: Restrict user content visibility on Dashboard for guests

1.16.3 (Unreleased)
--------------------------
- Fix #7212: Fix horizontal scroll bar on space stream on small screen
- Fix #7210: Small style fix for top account menu (temp fix for Mac Safari browser)
- Fix #7218: Fix visibility of wall stream content creating form
- Fix #7219: Renamed deprecated meta tag
- Fix #7174: In lists, when an item text is displayed on multiple lines, the lines below are not lining up with the first one
- Fix #7222: Fix rendering of checkbox on MacOS and iOS
- Fix #7225: Fix module JS config initialisation on AJAX request
- Fix #7227: Fix search reindexing after create new content
- Fix #7232: Refresh the `updated_at` timestamp of invitation after resend it
- Fix #7241: Fix file visibility for object with viewable interface
- Enh #7229: Hide invitations with unknown sources
- Fix #7276: Cron jobs cannot "Create public content" (since 1.15.3)
- Fix #7278: Don't remove html tags by JS from search post record because it is done by PHP
- Fix #7296: Fix email validation of invite new users
- Fix #7319: Display correct profile field value in user subtitle
- Fix #7322: Always allow invitation by link from Administration. Implement separate invitation by link from People.
- Enh #7335: Update GitHub workflow versions
- Fix #7351: Fix caching of space permissions in user stream
- Fix #7297: Auto refresh a page with obsolete nonce value

1.16.2 (September 5, 2024)
--------------------------
- Fix #7102: Fix content search with word ending with hyphen
- Fix #7104: Missing `--text-color-default` CSS variable
- Enh #7105: Add an external link icon to the "Install Updates" button to avoid thinking it updates the modules directly
- Fix #7116: Fix rebuilding the search index with Grunt (since 1.16.0)
- Fix #7120: Error after failed migration of content fulltext index
- Fix #7126: Fix member count on a space directory
- Enh #6794: Improve log wrong parsing of OEmbed URL
- Fix #6794: Add `User-Agent` to oEmbed CURL request (fix for Reddit)
- Fix #7146: Fix search request by container guid
- Fix #7141: Fix meta searching twice for the same keyword
- Fix #7150: Remove js statement `with` to avoid error on build assets by grunt uglify
- Fix #7156: Fix duplicated following spaces in the chooser widget
- Enh #7157: Highlight content after open a page from search results
- Fix #7153: Fix content visibility of disabled users
- Fix #324: Focus on active and selected nav page after reload on mobile
- Fix #7170: Fix rendering of new line on email messages
- Fix #7178: Highlight only words with 3 or more characters
- Fix #7180: Fix active form on registration and user edit forms for correct working of widget inputs
- Fix #7181: Fix duplicated label of checkbox profile field
- Fix #7182: Fix initialization of several select2 inputs on the same page
- Fix #7187: Fix search reindexing after content deletion
- Fix #7152: Fix search starting with special characters
- Enh #7148: Improve rendering of meta search content
- Fix #7192: Deny deleting user from single group
- Fix #7200: Fix module description for space and user
- Enh #7204: Make "Invite new people" always possible for user with permission "Manage Users"

1.16.1 (July 1, 2024)
---------------------
- Fix #7084: Fix compatibility for PHP 8.0+
- Fix #7088: Improve handling of legacy configuration for "search" component
- Fix #7089: Fix markdown sub list style
- Fix #7092: Missing closing `div` HTML tag in the registration by link view
- Enh #7094: Allow color boxes in select2 picker

1.16.0 (June 19, 2024)
----------------------
See also: HumHub 1.16 - [Release Notes](https://docs.humhub.org/docs/about/releasenotes/release_notes_1_16) and [Changelog](https://github.com/humhub/humhub/blob/master/CHANGELOG.md)

- Fix #7059: Saving of empty password by admin
- Cgh #7074: Text in lists is smaller than in paragraphs
- Fix #7059: Saving of empty password by admin
- Enh #7067: Display more context menu options on search results
- Fix #7059: Saving of empty password by admin
- Fix #7065: Space members manager crashes on HumHub 1.16.0-beta.3
- Enh #7062: Render emojis also in email content
- Enh #7079: Improve `MenuEntry::isActiveState` to support query params check

1.16.0-beta.3 (June 10, 2024)
-----------------------------
- Fix #5629: Legacy configuration self test not showing "OK"
- Fix #6909: Fix the marketplace searching when a module config file has missed fields
- Enh #6920: Enhancing of meta search for advanced search providers
- Enh #6952: Improve container title encoding in header
- Fix #6954: Search out of viewport on mobile
- Enh #6950: Ability to reset some notification settings to all users without resetting "Like" notifications by email
- Fix #6954: Search out of viewport on mobile
- Fix #6962: People filter - Hide follower options if Following is disabled in the User module
- Fix #6961: Fix people dropdown filter without defined keys
- Fix #6967: Use same order for meta searching that is used for content page searching by default
- Enh #6968: Meta search: open external links in new window
- Fix #6970: MultiSelect loads wrong options (since #6768 in 1.16.0-beta.1)
- Enh #6974: Highlight a content searching keyword on show more comments
- Enh #6971: Meta search: Highlight keyword in single content view
- Fix #6977: Index sub comments for searching
- Fix #6978: Fix module enabling from marketplace
- Enh #6984: In forms, change checkbox style to match other input types
- Enh #6990: Unifying positions of button on modals for consistency and better UX
- Enh #6986: When moving a content from a container to another, prevent updating the content dates to keep the stream sort as it was
- Enh #6992: Improve handle database connection errors
- Fix #6552: When a JS file has `module.initOnAjaxLoad = true;`, if the `initOnAjaxUrls` contains multiple params in the URL, the `init` function is not triggered
- Fix #7006: Disable `mustChangePassword` check for impersonated access tokens
- Fix #7004: Fix people filter by group
- Enh #6979: Content Search: use AND operator by default and don't apply mask for phrases
- Fix #7011: Fixed performance issue in `Members::getPrivilegedUserIds`
- Enh #7010: Rich text tables: Vertical align top instead of middle
- Enh #5310: Mobile - Zooming into pictures
- Fix #7017: Fix content search order after restoring from cache
- Fix #7021: Image cropping: prevent vertical images from being displayed higher than the browser window
- Fix #7007: Allow resetting of people filters
- Fix #7023: Fix `Unsupported configuration type: object` Exception when running `php yii` on fresh installation
- Fix #7025: Fix empty password
- Enh #7033: Add search tests
- Enh #7035: Use LESS variables in search.less
- Enh #7041: Marketplace meta search provider
- Enh #6947: Improve meta search record calling for handling from config
- Enh #7053: Search content by ID (mysql driver)
- Enh #7060: Implement new field template radio pills

1.16.0-beta.2 (April 9, 2024)
-----------------------------
- Fix #6928: Disabled users without "ignoredDN" settings
- Fix #5629: Better handling of legacy configuration file options
- Fix #6931: Fix visibility of private spaces in the user notification settings
- Enh #6757: Allow changing visibility of global content
- Fix #5419: Lock search index while reindexing
- Fix #5629: Better handling of legacy configuration file options for disabled non-core modules
- Enh #6976: Migrate to PhpSpreadsheet 2.0

1.16.0-beta.1 (April 5, 2024)
-----------------------------
- Fix #6770: Improve migration error messages
- Enh #6750: Code de-duplication by introducing `PermissionManager::handlePermissionStateChange()`
- Fix #6772: Polymorphic relation lookup (Regression #6587)
- Enh #6745: Harmonise term `enabled/disabled` vs `active/inactive` for modules
- Fix #6754: Regression due to return type (#6550)
- Enh #6550: Improve module migrations
- Fix #6237: Migration errors during module activation are ignored
- Enh #6711: run migrations manually
- Enh #6720: Consolidate `isInstalled()`, `setInstalled()`, and `setDatabaseInstalled`
- Fix #6693: `MigrateController::$migrationPathMap` stored rolling sum of migrations
- Enh #6697: Make state badge customizable
- Fix #6636: Module Manager test
- Enh #6587: Apply UUID validator
- Enh #6530: Small performance improvements
- Fix #6511: Only test compatible modules in `onMarketplaceAfterFilterModules()`
- Enh #6511: Backup folder path is now return from `removeModule()`
- Fix #6511: `canRemoveModule` no longer throws an Exception
- Enh #6511: Allow an empty filter list to filter all registered modules
- Enh #6511: Allow module paths for `enableModules()`
- Enh #6511: Verify module's event definition
- Enh #6511: Make module's module.json keywords accessible and searchable
- Enh #6511: Add Event tracking capabilities to HumHubDbTestCase
- Enh #6511: Add test for ModuleManager
- Fix #6519: Ensure e-mails would always have a sender address set
- Enh #6512: Show error messages when DB connection configuration is invalid
- Enh #5315: Default stream sort by `created_at` instead of `id`
- Fix #6337: Update `created_at` after first publishing of content record
- Fix #6631: Fix visibility of the method `Controller::getAccessRules()`
- Enh #6650: Add assets GZIP compression with Apache
- Fix #6662: Change the start_url of the PWA from home to base URL
- Enh #6667: Allow view file when owner object provides this
- Enh #6671: Remove interface `ReadableInterface`
- Enh #5751: Allow user blocking from profile page
- Enh #6486: Add module "Not available" option in spaces or for users
- Enh #6616: Added `data-has-auth-client` in Registration page allowing to know if returning from the SSO provider
- Enh #6686: Make the container header clickable to return to the container's home
- Enh #6609: Monthly email summary
- Fix #6721: Top menu entries for spaces are not highlighted when clicked
- Fix #6725: Allow theme without second topbar menu
- Enh #6760: Change default browser site icon
- Fix #6752: Allow sending a notification to originator when sending to a single user and suppressSendToOriginator is false
- Enh #131: Online Indicator- People Cards, Members Snippet, My Profile
- Enh #6335: Pending approvals: possibility to send a message
- Fix #6774: When enableMailSummaries is false in the configuration file, prevent accessing the "E-Mail Summaries" page in the account settings
- Fix #6777: Allow access to pending registrations to non-system admins
- Enh #6783: Lowercase user email before save
- Enh #6786: Improve password hashing
- Enh #6788: Allow to disable login/registration form via configuration file
- Enh #6788: Allow new user registration of specified SSO providers via configuration file
- Fix #6790: Fix marketplace searching
- Fix #6811: `SpaceModelMembership::removeMember()` should always return a boolean value (returns void if success)
- Fix #6808: On small screens, in the "Spaces" page, for spaces not having an image, the acronym text is not vertically centered
- Enh #6812: Reduce people filter options depending on what filtered users have
- Fix #6810: Top menu on small screens: the previous page remains active when the new page is in the drop-down submenu
- Fix #6830: Wrong view filename after module enabling
- Enh #6838: Fix LDAP encryption labels and allow ignore also part of DNs
- Enh #6490: Update button style on force password form
- Enh #6847: Use prosemirror file handler flag
- Fix #6839: The getObjectModel() method should work for all ActiveRecord classes
- Fix #6849: In the "Module Administration" page, remove "Show in Marketplace" for modules not in the `@app/modules` directory
- Fix #6863: If a top menu entry opens a modal box, don't mark it as active when clicked
- Enh #6873: Change people header with selected group
- Fix #6875: On Group::addUser(), if the current user is not logged in (console command or user registration), the method returns false even if the user was added to the group
- Enh #6874: Update open-sans font from composer
- Enh #6707: Uninstalling modules should be done in a background job
- Enh #25: Improve contrast of @default button color
- Fix #6889: Issue with modal boxes when positioning an element at the bottom of the screen
- Enh #6892: Implement new method `getCommentUrl` for comment permanent URL
- Fix #6881: Fix layout styles after run migration
- Enh #6904: Content Search: Add Tests regarding `state`
- Enh #2758: Make sure we understand how to configure who receives notifications about new users to approve
- Fix #6908: Fix default mentioning URL
- Enh #6879: Better UX for the maintenance mode administration form
- Enh #6901: Auto load pages on content search
- Fix #6913: Fix API tests
- Fix #6730: Invitation link for existing user
- Enh #6147: New space service `MemberListService`
- Enh #6487: Remove general setting "Server Timezone"
- Enh #6552: Allow module initializing on each loading
- Fix #6768: MultiSelect when empty selection is given

1.15.6 (June 10, 2024)
----------------------
- Fix #7013: Opening more auth clients
- Fix #7024: Automatic mapping of existing AuthClient users failed
- Fix #7030: Fix list style near aligned image
- Fix #7024: Automatic mapping of existing AuthClient users failed
- Fix #7044: Don't cache markdown profile field in session
- Fix #7047: Update visibility of activities according to the parent object
- Fix #7050: Fix container setting for broken records
- Fix #7005: Fix flag of new content notification space

1.15.5 (May 8, 2024)
--------------------
- Enh #6899: Fix a missed module config file
- Fix #6913: Fix API tests
- Fix #6919: Fix saving of user profile country field value and enable a searching by country title
- Fix #6919: Migration to revert user profile country names to Iso 3166 codes
- Fix #6966: Make "Invite new people" always possible for Admins
- Fix #6969: Create unique index for the table `like` - Avoid counter manipulation (Thanks to @viliald)
- Fix #6973: Fix wide dropdown on small screens
- Fix #6869: Display notifications only of published contents

1.15.4 (March 20, 2024)
-----------------------
- Enh #6888: Better support for custom caches
- Fix #6851: Update HumHub Prosemirror (fixes legacy emoji support)
- Fix #6859: Hide scheduled and draft content on other user profile pages
- Fix #6871: Cache is not deleted after deleting a value in the settings
- Fix #6894: Fix obsolete notifications
- Fix #6897: Fix clearing of "Follow" records on space deletion

1.15.3 (February 8, 2024)
-------------------------
- Fix #6713: Keep class option for Pjax Widget
- Enh #6779: Added Twig Sandbox Extension for Statistic Tracking Codes
- Fix #6791: Fix number of filtered modules on Marketplace
- Fix #6744: Make sure to call `humhub\components\Module::update()` on Module updates
- Fix #6796: Files in the RichText doesn't open as new tab
- Fix #6800: Fix missed domain of profile url in email notifications
- Fix #6801: Add missed twemoji images
- Fix: Iso3166Codes class calls
- Fix #6813: Fix for displaying whether I follow a user
- Fix #6126: `Session::$timeout` takes effect before configured `User::$authTimeout`
- Fix #6795: Fix searching of disabled users in Administration
- Fix #6834: Fix notification switcher in wall stream entry context menu
- Fix #6836: Fix check permission of changing content to public from context menu
- Fix #6837: Fix saving of public content

1.15.2 (December 19, 2023)
--------------------------
- Fix #6753: Non-unique key used for permission caching
- Fix #6741: Fix no pretty url of password recovery link
- Enh #6734: Trim Base URL on save
- Fix #6708: Fix displaying of alert when RichText is changed on refresh a page
- Fix #6747: Fix loading of default container permissions from cache
- Fix #6766: Since Humhub 1.15.1, getting content polymorphic relation changes the content object_model to the wrong class

1.15.1 (December 13, 2023)
-------------------------
- Enh #6697: Make state badge customizable
- Fix #6698: Content relations
- Fix #6644: Fix push service
- Fix #6645: File dropdown not visible at the bottom of the page
- Fix #6639: Apply image inline styles in email message
- Fix #6649: Fix birthday format on welcome page
- Fix #6656: Fix people and space filters
- Fix #6652: Fix profile update on welcome page
- Fix #6660: Fix memory usage on integrity check
- Fix #6666: Limit jQuery with version < 3.7.0 to avoid dropdown error
- Fix #6653: URL in email notification removes the sub-folder of the Base URL
- Fix #6674: Fix visibility of draft and scheduled content on dashboard
- Fix #6679: On the space invitation by link page, the language chooser doesn't save the selected language
- Fix #6677: Do not check mobile push module in requirements check on installation
- Fix #6678: Refactor auto start tour for new user
- Fix #6694: Remove the "Offline" tooltip when my own "Online" status is not displayed
- Fix #6700: Reload theme variable `@baseTheme` after flushing cache

1.15.0 (November 6, 2023)
--------------------------------

See also: HumHub 1.15 - [Release Notes](https://docs.humhub.org/docs/about/releasenotes/release_notes_1_15) and [Changelog](https://github.com/humhub/humhub/blob/master/CHANGELOG.md)

Warning: HumHub now employs JavaScript nonces for enhanced security (CSP), which may necessitate manual adjustments for inserted scripts, such as statistics codes, to ensure compatibility. See [Migration Notes](https://docs.humhub.org/docs/admin/updating-migration2#115) for details.

- Enh #6619: Add a link to "Module Administration" from Marketplace
- Enh #6620: Marketplace: Add more module checks
- Enh #6621: Avoid PHP error when trying to download a file without guid in the URL params (return 404 exception instead)
- Enh #6623: Add a hint in the "Dropdown space order" settings to inform that a manual sort is always applied first
- Enh #6626: Content state flag "was published"
- Enh #6628: Add self test check: "Mobile App - Push Service"
- Fix #6634: Refresh cache after set a permission
- Fix #6638: Padding for logo image on login page

1.15.0-beta.2 (October 5, 2023)
-------------------------------
- Enh #6594: Add field `file.metadata`
- Enh #6593: Add field `file.sort_order`
- Enh #6592: Add field `file.state`
- Enh #6591: Add field `file.category`
- Enh #6568: improve UUID validation and add `UUIDValidater`
- Enh #6553: Support log assertions
- Fix #6551: Migration's transaction with invalid savepoint
- Fix #6549: Empty profile field type causing an unspecific error
- Fix #6547: Invalid class name validated as valid and improve validation
- Enh #6529: Add boolean return-type to `*safe*` methods in migrations
- Fix #6516: Humhub test case would fail on skipped tests
- Enh #6478: Add pseudo test class to allow population of DB with standard test data
- Enh #6480: Convert assert* and db* methods to static, in line with general usage pattern
- Enh #6505: Introduce Application interface; now also fire the `onInit` event when the web application has initialized
- Fix #6502: Link notification for pending space approval to manage page
- Fix #6472: Initialization of account profile field type "Markdown"
- Fix #6471: Wording "Default Homepage" in Space Default Settings
- Fix #6468: Module Administration - Marketplace Links broken without Pretty URLs
- Enh #6469: Added Info text for Marketplace page
- Fix #112: Reorder Table Rows
- Fix #6476: Fix module disabling in queue
- Enh #6469: Implement conditions for `fixed-settings` in config
- Enh #68: Online Indicator Position
- Fix #6492: Fix module form "Set as default"
- Fix #6457: Regression with membership cache. Also move cache to `Membership::findMembership`.
- Enh #6498: Implement option "disabled" for picker fields
- Enh #6506: Allow event data from module config
- Fix #6510: Fix online status position on people page
- Fix #6526: Fix a disabled button after post a content record with state "Draft" or "Scheduled"
- Fix #6537: Sort profile fields on People directory filters
- Fix #6558: Avoid PHP 8.1+ deprecated null parameter on preg_replace in richtext converters
- Fix #6544: Registration not possible with SSO and email invites if "New users can register" is disabled
- Fix #6572: Posts count in space should be only for published content
- Fix #3755: Fix default oembed styles for twitter posts
- Fix #6582: Enabled `RuntimeCache` during tests
- Fix #6583: Refresh modules available updates counter after updating of modules
- Fix #6585: Exclude database views on self checking

1.15.0-beta.1 (July 31, 2023)
-----------------------------
- Fix #6461: Test server support to serve web module's `/manifest.json`, `/sw.js`, & `/offline.pwa.html`
- Enh #6460: Test server output: print application requests
- Fix #6423: log.fata in frontend logging is redirected to log.fatal, which did not work
- Fix #6220: User Soft Delete doesn't remove third party auth references
- Enh #6270: Add tests for SettingsManager
- Enh #6272: Always return integer from settings, if value can be converted
- Fix #6267: SettingsManager::flushContentContainer() only clears the collection in the current instance, not the underlying cache
- Enh #6271: Add input and type checks, as well as strict types to SettingsManager
- Fix #6266: BaseSettingsManager::deleteAll() does use prefix as wildcard
- Fix #6259: Add json & pdo extensions as requirement; updating composer dependencies and node modules
- Fix #6192: Where Group::getAdminGroupId() would sometimes return int, sometimes string
- Enh #6260: Improve migration class
- Fix #6199: Module manager Add types to properties
- Fix #6189: Module settings survive deactivation in cache
- Enh #6236: Logging: Show log entries from migrations with category migration
- Fix #6216: Spaces icon in admin menu
- Chg #6212: Revise email sender (always use the system name)
- Fix #6229: Bug on saving forms: Zend OPcache API is restricted by "restrict_api"
- Enh #6225: Removed deprecated MarkdownEditor usages
- Enh #6240: Add ability to set showAtDashboard in SpaceMembership::addMember method
- Enh #6164: Invitation by link: when registering within an SSO, the email should only be requested on the service provider
- Enh #6240: Add ability to set showAtDashboard in SpaceMembership::addMember method
- Enh #5668: Allow Admin to sort the Spaces in a custom order
- Enh #29: AutoStart Tour for new Users
- Fix #6243: Do not send notification when ApprovalRequest is not valid
- Enh #6215: Added `LongRunningActiveJob` to avoid timeout for long running queue jobs
- Enh #6253: Remove `DefaultSwipeOnMobile` checkbox
- Enh #10: Added `collapsedPostHeight` to the Post module for set collapsed post default height
- Enh #6277: Bring back Pjax Functionality
- Enh #6285: Change background color for confirmation of oembed content
- Enh #6289: Refactored UserWall and Wall widgets
- Fix #44: Mail Module Indicator Problem
- Enh #6295: Add the possibility to display if users are online
- Fix #6299: Fix ambiguous space sort order column
- Enh #2590: Possibility to add a dropdown button to upload audio, image or video file type
- Enh #6298: Move the "Write a new comment" field style to a generic field that can be used by other modules
- Enh #6310: Module information is localized with `docs/uk/README.md` or `README.uk.md`.
- Enh #6311: Added {cols, rows} to textarea() control.
- Enh #6304: Update button title on creating of not published content
- Enh #6319: Duplicate File Converter Logs
- Fix #5962: Make top menu shrink and grow on resize window
- Enh #6328: Add arrows for gridview sort columns
- Enh #6327: PHP error when calling `Password::setPassword` on unsaved User records
- Enh #2: Store Default Markdown Editor Mode
- Enh #6355: Fix limit results in People: Country Filter
- Enh #6327: PHP error when calling `Password::setPassword` on unsaved User records
- Enh #6356: Added SqlDataProvider support for `ImageColumn` and `DisplayNameColumn`
- Enh #6169: Replace deprecated `yii\base\BaseObject::className()`
- Enh #6361: Use `LongRunningActiveJob` on more active jobs
- Enh #6363: Add an event in the NotificationManager to allow removing some notifications categories in the settings
- Enh #6371: Space Hide Member Option disables Member Joined/Left Activities
- Enh #6375: Performance Improvements
- Enh #6369: Don't pin draft and scheduled contents on dashboard
- Enh #6370: Remove FlatElements CSS
- Enh #6379: Normalize integer columns after load data to ActiveRecord
- Enh #6384: Added Serbian(sr) language
- Enh #6389: Remove deprecated JS function `setModalLoader()`
- Enh #6394: Removed custom DateValidator.php after Yii 2.0.48 release
- Enh #6393: The installer should clear all caches early
- Fix #6391: Fix initialization of account profile field type "Markdown"
- Enh #5713: Disabling modules will be done in a background job
- Enh #6400: Enable nonce in config web header
- Enh #6405: Uploading a file larger than PHP's limits does not tell the user about the file weight issue
- Enh #6407: FileHandlerButtonDropdown - Possibility to have a custom CSS class
- Enh #6130: Add default settings for space creation
- Enh #6079: Migrated Content Tag Logic into `ContentTagService`
- Enh #5718: Use Select2 plugin for all drop-down list fields
- Enh #6132: Widget `AjaxButton` now deprecated. Consider use `data-action` instead
- Enh #6411: Make invite by link from a space work for registered users
- Enh #6409: Redirect to the invited space after registration
- Enh #6386: Fix absolute base URL in console commands
- Fix #79: Fix Headline HelpText Style
- Fix #6418: Fix login from modal window
- Fix #6395: Link notification for pending space approval to manage page
- Fix #6415: Fix caching keys on space directory
- Fix #6424: Fix width of select2 dropdown inputs
- Fix #6425: Fix default dropdown select2 options
- Fix #6428: Translation for custom profile field is served from wrong file
- Fix #6429: Fix Marketplace view
- Fix #6383: Remove permission verifying from archive methods
- Enh #6439: Add collapsible filter state in URL
- Chg #6174: Users allowed to manage settings can access to module configurations
- Enh #6440: Sort user groups by `group.sort_order` and alphabetically
- Enh #6454: Account deletion confirmation
- Enh #6458: Redirect to the latest-visited page after login or registration

1.14.5 (November 6, 2023)
-------------------------
- Fix #6596: Fix duplicate error and hint for RichText editor with defined form
- Fix #6595: Fix mimetype of converted preview svg file to png after uploading
- Fix #6614: Fix undefined error on live event of follow action
- Fix #6615: Improve scrolling to anchor with fixed header
- Fix #6629: Fix visibility of new message counter on space chooser
- Fix #6630: Fix visibility of top sorted stream entries on dashboard from external filters
- Fix #6635: Fix visibility of the method `Controller::getAccessRules()`

1.14.4 (September 20, 2023)
---------------------------
- Fix #6489: Never delete original file on store new version
- Fix #6507: Reload page after accepting of invite in Space header
- Fix #6531: Fix active style for `btn-lg`
- Fix #6534: Cannot change Homepage of space in PHP 8.x
- Fix #6543: Fix errors of inside modal actions
- Fix #6539: Fix overriding of loaded value with default value on HForm
- Fix #6464: Fix access to own user container
- Fix #6349: Fix error on login new user from external service when maintenance is enabled
- Fix #6557: Fix not initialized groups array on the module administration
- Fix #6556: Fix command `theme/switch`
- Fix #6574: Improve a sort order of wall entry creating tab menu and form
- Fix #6577: Wrong usage of user model scenarios
- Fix #6578: Refactor user edit form

1.14.3 (July 27, 2023)
----------------------
- Fix #6345: Fix updating of post on wall stream
- Fix #6351: Error when config `defaultReloadableScripts` is not array
- Fix #6359: Avoid double call of `afterSave` on creating of a published content
- Fix #6373: Use integer format for Content columns "visibility" and "state" right after creating
- Fix #6377: Forgot Password - Display email input error after successful captcha verification.
- Fix #6378: Fix visibility of the link "Uninstall" on Windows server
- Fix #6404: Fix visibility of global content on dashboard for registered users
- Fix #6441: Display topics and content types in filters header on load page with selected filters
- Fix #6433: Avoid duplicate activities on save published content

1.14.2 (May 22, 2023)
----------------------
- Fix #6257: Editing Draft lead to unexpected error
- Fix #6333: Fix installer crash on fresh installs
- Fix #6342: Fix broken file uploading

1.14.1 (May 15, 2023)
---------------------
- Fix #6251: Emulate execution on `readable()` content
- Enh #6252: Implement new method to handle changing of content active record state
- Enh #6248: If admins can view all contents, users allowed to manage spaces or users cannot view all content (they should be able)
- Enh #6255: Updated activities to same state as parent record
- Enh #6248: If admins can view all contents, users allowed to manage spaces or users cannot view all content (they should be able)
- Fix #6264: Fix date format for columns `created_at` and `updated_at`
- Fix #6265: Broken HMTL in Visibility and Hidden Checkbox
- Enh #6242: Submit button hidden when editing a comment having a long "code" line
- Fix #6282: Hard delete content records on integrity check
- Fix #6257: Fix error after publishing of a draft content
- Fix #6258: Send notification to mentioned user only after publishing of a content
- Fix #6273: Fix automatically login user after registration
- Fix #6292: Messages: Notification Indicator Problem
- Fix #6296: Update style variable `background-color-secondary`
- Fix #6228: Administrators allowed to manage users cannot invite by email or by link if disabled in the settings
- Fix #6293: Delete content from DB completely on purge content by cron job
- Fix #6316: Dashboard Activity Sidebar Loading Speed
- Fix #6262: Fix visibility of deleted content

1.14.0 (April 20, 2023)
-----------------------
- Fix #6196: Use class names for default logging targets in default common config
- Fix #6202: Invite by link is not possible for a user already invited by email
- Fix #5718: Fix profile field "Country" to use js plugin Select2
- Enh #6214: Improved SoftDelete implementation
- Fix #6221: Improved SaaS handling in installer
- Fix #6232: Fix Error DateValidator::parseDateValuePHP in php8.2
- Fix #6246: Can change email in `AccountController`

1.14.0-beta.2 (March 28, 2023)
------------------------------
- Enh #6173: Theme variables background-color-highlight and background-color-highlight-soft
- Fix #6099: Empty buttons in GlobalConfirmModal footer
- Fix #6100: Broken area reference in some modal boxes
- Enh #6171: Make email in user administration and user approval clickable
- Enh #6184: Use same font for RichText editor as it looks on view mode
- Enh #6181: Replace png "search" icon with font-awesome icon
- Fix #5537: Space Starting Page gets lost when changing URL
- Enh #5681: People: Add Group Description
- Enh #6197: Updated translations. User module. Ukrainian
- Enh #6187: Deny custom input for Space Picker field

1.14.0-beta.1 (March 10, 2023)
------------------------------
- Enh #4803: Added more panel styles (panel-info and panel-primary)
- Enh #5972: Removed old vendor CSS prefixes (e.g. -moz or -webkit)
- Enh #6006: Fix activity settings test
- Fix #6018: Disable profile fields textarea and checkbox list when they are not editable
- Ehn #6017: Hide Password Tab in administration for LDAP users
- Enh #6031: On users list grid, show Auth mode badge only for sys admins
- Enh #6033: Moved more logic into AbstractQueryContentContainer
- Enh #6035: Added Estonian language
- Fix #5956: Display all newer comments after current comment
- Enh #6061: Administration: Add a confirmation on profile field delete button
- Enh #5699: Allow users to invite by link
- Enh #6081: Added corresponding CSS variables for LESS color variables
- Fix #6022: Fix Changelog Link with new Marketplace URL
- Enh #5973: Stylesheet Prefix Cleanup and removed temporary style
- Enh #6077: Always display content tabs
- Enh #5263: Allow members of groups other than system admin to view all content (groups that can manage users for profile content and groups that can - manage spaces for space content)
- Enh #6102: Also allow Messages module to inject new message count into page title
- Enh #6109: Added enabled Pretty URL as self test
- Fix #6113: Ensure displayNameSub doesn't return NULL values
- Enh #5904: Make Dynamic Post Font Size Optional
- Enh #6109: Added enabled Pretty URL as self test
- Enh #6119: Added UserInfoWidget for User Notification Settings
- Enh #6116: Scheduled content publishing
- Enh #6135: Added new ContentState and Content events (e.g. SoftDelete)
- Enh #5625: Update jQuery UI to version 1.13
- Enh #6144: Added ability to change/disable Forgot your password? link
- Fix #4988: Unable to archive space on Form Validation errors
- Enh #6123: Added check for proc_open function in Requirement Checker
- Enh #6149: Added AuthClientUserService and AuthClientService instead of AuthClientHelpers
- Enh #4712: When changing space Visibility to Private, the all content visibility will be changed to private too

1.13.3 (Unreleased)
--------------------
- Fix #6195: Fix `ModuleManager` disabling logging when no modules set

1.13.2 (March 27, 2023)
-----------------------
- Fix #5965: Suppress log warning 'Invalid session auth key attempted for user'
- Fix #6084: Automatic LDAP user registration broken when not all req. attributes provided
- Fix #6104: Fix update user with not existing group
- Fix #6103: Fix null passing to parse_str()
- Fix #6108: Fix log time in the `date()` function
- Fix #6122: Fix deleting a content with empty reason
- Fix #6128: Reset backuped content after submit form
- Fix #6141: Hide invisible users on People page even for admins
- Fix #6142: Fix saving empty values in admin settings
- Fix #6145: Fix duplicate people cards on sort
- Fix #6152: Avoid duplicate container(Space/User) tags on save
- Fix #6182: Fix Date and Datetime profile field type with null values on PHP 8.1+

1.13.1 (January 25, 2023)
-------------------------
- Fix #5985: Space user search in picker
- Fix #5993: Broken images on installations with multiple URLs
- Fix #5996: Fix param type in strpos() (PHP 8.1)
- Fix #5997: Possible NULL param value in Birthday field (PHP 8.1)
- Enh #6001: Added new `ContentActiveFixture` and migrated `PostFixture` to it
- Fix #6007: Fix number of space members
- Fix #6012: View own invisible profile
- Fix #6027: Fix private user visibility by guest
- Fix #6030: Use all searchable profile fields in UserPicker searching
- Fix #6026: Fix visibility members counter for guests
- Fix #6041: Fix search of obsolete cached objects
- Fix #6043: Fix permission to lock/unlock comment for admin
- Fix #6051: Fix visibility of "NEW UPDATES AVAILABLE!" for space creator
- Fix #6055: Fix click event of notification filter
- Fix #6054: Fix pagination after filter notifications

1.13.0 (December 21, 2022)
--------------------------
See also: HumHub 1.12 - [Release Notes](https://docs.humhub.org/docs/about/releasenotes/release_notes_1_13) and [Changelog](https://github.com/humhub/humhub/blob/master/CHANGELOG.md)

- Fix #5954: Clear margin bottom of fieldset control label
- Fix #5958: Fixed members list in Space overview when Space members are hidden
- Fix #5980: ModuleManager - Module Info is not cached properly
- Fix #5982: Use modules method getContentContainerName in ContentContainer module overview

1.13.0-beta.2 (29 November, 2022)
---------------------------------
- Enh #5951: Added default spacing between icon and text inside buttons
- Fix #5950: Fixed failing updater when user:auth_key is not applied yet
- Fix #5953: Display issue left border from divider of dropdown menu

1.13.0-beta.1 (28 November, 2022)
---------------------------------
- Enh #5821: Remove "regular" style of checkbox and radio
- Enh #5827: Wall menu tabs for create content forms
- Enh #5808: Add a menu to remove all members of a space
- Enh #5841: Possibility to show Members/Followers as list from Space about page
- Enh #5850: Display all levels by default on info logging page
- Enh #5864: Use Base URL from general settings for all generated absolute URLs
- Enh #5868 #3506: Add Open Graph support to have preview of the pages on other websites (Facebook, Twitter, etc.)
- Enh #5872: Invalidate active sessions after password changing
- Enh #5820: Selftest for base URL
- Enh #5891: Improve select2 width on people filters
- Enh #5894: Remove EE from Licence Manager
- Fix #5903: ContentContainerModule::getEnabledContentContainers() returns an empty array
- Enh #5908: New filter ActiveQueryUser->available()
- Enh #5785: Adding option for custom .well-known routes
- Enh #5100: Added SelfTest for HumHub API connectivity
- Enh #5811: Don't require current password if not exists on force change password
- Enh #5913: Possibility to configure the "Follow" activity in the e-mail summaries
- Enh #5923: Moved Tour configuration from Config Params to Module class
- Enh #5924: Auto add secure flag for cookie on detected SSL
- Fix #5926: Renamed default profile field Url to Website URL
- Enh #5686: Add the logo image to the registration page
- Fix #5856: Fixed Mail Settings Help Text SMTPS Port to 465
- Enh #5932: Added advanced space settings Hide About Page, Hide Activity Sidebar Widget, Hide Follower and Hide Members
- Enh #5931: Show Spaces pages always when in Guest Mode
- Enh #5929: Add property createMode for wall stream entry widget

1.12.3 (December 12, 2022)
--------------------------
- Fix #5928: Invalid Mailer DSN breaks whole application
- Fix #5960: Fix cropping of space banner
- Fix #5967: Fix creating of user from administration with enabled notification for default group
- Fix #5966: Fix invalid message pattern without initialized source language

1.12.2 (November 11, 2022)
--------------------------
- Fix #5851: Admin User Settings cannot saved
- Fix #5856: Fix SMTPS Config Migration
- Fix #5854: Don't validate user language on approve
- Fix #5875: LDAP user creation broken without email address
- Fix #5877: Fix wrong empty profile stream message
- Fix #5874: Fix adding licence key after removing it from marketplace
- Enh #5891: Improve select2 width on people filters
- Enh #5906: Allow Space Invites with empty originator
- Fix #5909: Fix optional parameter on ldap user searching

1.12.1 (August 15, 2022)
------------------------
- Fix #5822: Fix content width in mobile view
- Fix #5825: Fix format date to mysql on date stream filter
- Fix #5832: Exception in file open dialog when last update user no longer exists
- Fix #5814: Fix numerated lists in mail summary content
- Fix #5830: Fix cron job of search index rebuilding
- Fix #5838: Fix deprecated null value for `file_exists()` on PHP 8.1
- Enh #5846: Improved PHP minimum version checks
- Fix #5845: Fix unknown `streamQuery` on load `Filter`

1.12.0 (July 27, 2022)
----------------------

See also: HumHub 1.12 - [Release Notes](https://docs.humhub.org/docs/about/releasenotes/release_notes_1_12) and [Changelog](https://github.com/humhub/humhub/blob/master/CHANGELOG.md)

- Enh #5788: Limit picker results for country filter on "People" page
- Fix #5779: Fix user settings updating on disabled visibility "Guest"
- Enh #5809: Improve checkbox and radio styles on load page
- Fix #5807: SMTP Mail component not loading with empty `Port` config value

1.12.0-beta.1 (June 27, 2022)
-----------------------------
- Enh #5655: Possibility to archive and lock comments on global contents
- Enh #3593: Allow SSO provider to register and auto create username on registration
- Enh #5695: Truncate long profile texts in People cards
- Enh #5499: Add new Date Range Stream Filter option
- Enh #5602: Added API to inject additional validation rules by modules on demand
- Enh #5741: Possibility to Like global contents
- Enh #5560: Possibility to create custom profile field types via Events
- Enh #5739: Added Event in `MentioningController` raised after searching for space members on mentioning request
- Enh #5752: Improved Display Name Subtitle Usage and Administration
- Enh #5757: Make sure `setupApproved` is always called when status changes
- Enh #5598: Added `cy` Welsh language
- Fix #5338: Content topic/visibility changes are re-indexed in search index
- Enh #5535: Invisible users
- Enh #5747: Switch Mailer Library to `Symfony Mailer`
- Fix #5766: Fix email markdown format
- Enh #5747: Switch Mailer Library to `Symfony Mailer`
- Enh #5769: Added more right margin on wall entries
- Enh #5767: Display placeholder for date filter
- Enh #5747: Switch Mailer Library to `Symfony Mailer`
- Fix #5765: Fix rendering content form on external modules

1.11.5 (Unreleased)
---------------------
- Fix #5806: Alignments for People filters with Select2 mode
- Fix #5813: Fix deprecated null value for hour param in `mktime()`

1.11.4 (July 6, 2022)
---------------------
This release also fixes a [security](https://github.com/humhub/humhub/security/advisories/GHSA-p7h3-73v7-959c) issue. HumHub was vulnerable to a stored Cross-Site Scripting (XSS) vulnerability. For exploitation, the user would need a permission to administer Spaces. An update is STRONGLY recommended.

- Fix #5776: Hide beta modules on disabled filter
- Fix #5799: Incorrect selection when multiple custom filters are in place
- Fix #5780: Don't hide icon "remove item" on picker
- Fix #5800: Hide data of disabled users on picker filters on "People" page
- Fix #5791: Fix XSS in membership confirmation

1.11.3 (June 27, 2022)
----------------------
- Fix: #5736: Fix status message on user approval
- Fix #5734: Fix error message when uninstall module and module folder is not writable
- Fix #5740: Fix logout action on force change password
- Fix #5735: OEmbed migration might fail with more complex Endpoint URLs
- Fix #5760: Fix context menu position on the right window side
- Fix #5759: Fix tests on enable space module
- Fix #5773: Fix PHP 8 incompatibility with conversion false to array
- Fix #5775: Missing encoding of profile labels in profile field administration

1.11.2 (May 30, 2022)
---------------------
- Fix: #5652: Fix undefined UrlOembed provider pattern
- Fix #5660: Individual modules marked with "Official" label in Marketplace
- Fix #5657: Fix links of user counters in container headers
- Fix #5676: Use 404 page for deleted content request
- Fix #5679: Fix message on decline multiple users
- Enh #5690: Use theme colors in marketplace modules
- Fix #5689: Check value on color picker
- Fix #5691: Fix attach file to profile markdown field
- Fix #5693: Scroll to comment on single view
- Fix #5709: Fix input size for placeholder length in picker field
- Fix #5704: Don't send notification for non-member of private space
- Fix #5716: Fix saving of OEmbed provider endpoint URL
- Fix #5706: Fix confirmation window for buttons
- Fix #5724: Deny custom input for UserPicker field
- Fix #5659: Improve module loading error handling

1.11.1 (April 22, 2022)
-----------------------

See also: HumHub 1.11 - [Release Notes](https://docs.humhub.org/docs/about/releasenotes/release_notes_1_11) and [Changelog](https://github.com/humhub/humhub/blob/master/CHANGELOG.md)

Warning: The minimum PHP version is now `PHP 7.4`!

- Fix: #5654: Added `laminas/laminas-zendframework-bridge` to legacy support `Zend\Http` usage in 3rd party modules
- Enh: Updated translations

1.11.0 (April 20, 2022)
-----------------------

See also: HumHub 1.11 - [Release Notes](https://docs.humhub.org/docs/about/releasenotes/release_notes_1_11) and [Changelog](https://github.com/humhub/humhub/blob/master/CHANGELOG.md)

Warning: The minimum PHP version is now `PHP 7.4`!

- Fix #5637: Allow update setting "include beta updates" on modules page
- Fix #5648: Introduce new config value for min. required PHP version

1.11.0-beta.3 (April 13, 2022)
------------------------------

Warning: The minimum PHP version is now `PHP 7.4`!

- Fix #5603: Syntax error in database view installer
- Fix #5605: Fix warning on render ajax content on register file after View::endPage()
- Fix #5608: Remove duplicated field "Hostname" on install
- Fix #5612: Fix RichText post process event pass data
- Enh #5610: Show menu item "Add Licence Key" for purchased modules
- Enh #5599: Introduce a variables in the Space model to call ProfileImage and ProfileBannerImage classes
- Enh #5621: Optimize footer views
- Fix #5616: Don't display oEmbed confirmation in text field
- Fix #5631: Fix enabling module on functional tests
- Fix #5633: Fix tests NonceCest
- Fix #5635: Fix cached comments

1.11.0-beta.2 (March 18, 2022)
------------------------------

Warning: The minimum PHP version is now `PHP 7.4`!

- Fix #5434: Hide disabled next/prev buttons on guide first/last steps
- Fix #5456: `canImpersonate` only possible for SystemAdmins
- Enh #5462: Added Single Page Post View
- Enh #5476: Rework modules administration section
- Enh #5472: New interface `TabbedFormModel` for activate first tab with error input
- Enh #5224: Add reply-to email in the settings
- Enh #5471: On the pending approval page, add grouped actions and custom columns
- Enh #5490: Display confirmation message before display embedded content
- Enh #5258: Display who invited the user on the Approval page
- Enh #5475: Option for forbidden usernames
- Enh #4890: Allow to define actions in a controller which should not be intercepted by other actions
- Enh #5503: Allow profile fields link prefixes like "tel://"
- Enh #5510: oEmbed support for other social networks, redesign of oEmbed settings pages
- Fix #5534: Statistic input loading problem
- Enh #5523: Option to include E-Mail address to search
- Enh #5352: Remove "NewMembers" widget from Core
- Fix #5478: Avoid permalinks on comments related to a global content (not in a container) to crash.
- Enh #5538: People - Show Text Profile Field Filters as DropDown with AutoComplete
- Fix #5547: Remove Google Fonts from E-mails
- Enh #5536: Optional notification w/ reason when admin deletes content/comment
- Fix #5549: Topic icon is missing in TopicPicker search
- Fix #5556: Formatted output for date fields in "About me" profile area.
- Fix #5553: Cannot have two or more users without email when emailRequired is disabled.
- Fix #5506: Modal: Close Icon optimization
- Fix #5564: Close modal button doesn't work after form validation
- Fix #5533: Users can't live in UTC
- Fix #5460: Untranslatable string New Updates in Stream
- Fix #5573: Allow replying for sub comments
- Fix #5518: Number of activities reported in the mail summary is always limited to 20
- Enh #5358: Remove deprecated "Directory" module
- Fix #5524: Mentioning Permission
- Fix #5529: Tooltip: improving readability
- Enh #5298: Added Followers to Space About Page
- Enh #4558: Deprecate CompatModuleManager
- Enh #5323: Remove deprecated "Setting" classes
- Enh #5381: Optimize module states query
- Enh #4823: Removed CHTML and CActiveForm classes as well as usages (plus refactoring)
- Fix #5449: File - Update info after `setStoredFileContent` and `setStoredFile`
- Enh #5127: LDAP: Reset mapping for single user only
- Enh #5522: Add content id in the file table
- Fix #5581: Fix long words in comment form
- Fix #5578: Improved `rememberMe` parameter handling for thirdparty auth provider
- Fix #5304: In a button, data-action-cancel-text doesn't work
- Fix #5340: Mobile navigation: width detection problem
- Enh #5432: Possibility to add buttons in the People page with a module
- Fix #5585: Don't force password change on user simulating
- Fix #5591: Fix people/space cards banner
- Enh #5575: Add content topics to search

1.10.4 (April 19, 2022)
-----------------------

This release also fixes a [critical security](https://github.com/humhub/humhub/security/advisories/GHSA-2h35-f226-3f57) issue. Users who were forced to change their password by an administrator could perform unauthorized actions and retrieve other users' data. An update is STRONGLY recommended.

- Fix #5480: `el` language file in Admin section broken
- Fix #5479: Fix ContentContainerPermissionAccess without provided container
- Fix #5513: Fix PermaLink controller error for content without container
- Fix #5517: Don't send "Follows" notification on request friendship
- Fix #5563: Limit backup duration of RichText editor for 2 hours
- Enh #5601: Backup RichText in sessionStorage
- Fix #5638: Removed return values from `codeCallback`
- Fix #5634: Fix tests NonceCest
- Fix #5644: Fix console command space/assign-all-members

1.10.3 (December 20, 2021)
--------------------------

See also: [HumHub 1.10 - Release Notes](https://docs.humhub.org/docs/about/releasenotes/release_notes_1_10) and [Changelog](https://github.com/humhub/humhub/blob/master/CHANGELOG.md). This release also includes a [security fix](https://github.com/humhub/humhub/security/advisories/GHSA-f5hc-5wfr-7v74). It could have been possible for registered users to become unauthorized members of private Spaces. Thanks to [Huntr](https://huntr.dev/bounties/943dad83-f0ed-4c74-ba81-7dfce7ca0ef2/) and @brenu.

- Fix #5465: Fix empty RichText
- Fix #5466: Default `.htaccess.dist` broken
- Fix #5469: Mixed up title for Space membership button
- Fix #5464: Fix comment highlighting on permalink
- Fix #5473: Insufficient member invite check on Space creation

1.10.2 (December 7, 2021)
-------------------------

See also: [HumHub 1.10 - Release Notes](https://docs.humhub.org/docs/about/releasenotes/release_notes_1_10) and [Changelog](https://github.com/humhub/humhub/blob/master/CHANGELOG.md)

- Fix #5450: Fix confirmation before close a form with unsaved changes on modal window
- Fix #5453: Fix migration of default group
- Enh #5461: Added Event after a new file content (new version) is stored
- Enh #5457: Use permalink comment in notifications

1.10.1 (November 26, 2021)
--------------------------

See also: [HumHub 1.10 - Release Notes](https://docs.humhub.org/docs/about/releasenotes/release_notes_1_10) and [Changelog](https://github.com/humhub/humhub/blob/master/CHANGELOG.md)

- Fix #5445: Checkbox view style unaligned
- Fix #5447: Comments disappeard
- Enh: Updated translations

1.10.0 (November 25, 2021)
---------------------------------

See also: [HumHub 1.10 - Release Notes](https://docs.humhub.org/docs/about/releasenotes/release_notes_1_10) and [Changelog](https://github.com/humhub/humhub/blob/master/CHANGELOG.md)

- Enh #5437: Tests with MySQL Galera compatibility
- Fix #5427: Fix deep comment link with enabled caching
- Enh #5435: Allow non modal links in header counter
- Enh #5436: Better usage of UserPicker in Form Definition
- Fix #5441: No deletion of file variants in CLI tools
- Fix #5443: Fix misplaced checkboxes on installer forms

1.10.0-beta.3 (November 12, 2021)
---------------------------------
- Enh #5437: Tests with MySQL Galera compatibility
- Fix #5427: Fix deep comment link with enabled caching
- Enh #5435: Allow non modal links in header counter
- Enh #5436: Better usage of UserPicker in Form Definition
- Fix #5441: No deletion of file variants in CLI tools

1.10.0-beta.2 (November 12, 2021)
---------------------------------
- Enh #5403: Confirmation before close a not saved modal form
- Fix #5401: Fix profile field value result type
- Fix #5402: Fix mentioning search in comment content
- Enh #5418: Allow to detach file from simple ActiveRecord

1.10.0-beta.1 (October 27, 2021)
--------------------------------
- Enh #4399: Direct deep links to comments and highlighting
- Enh #4242: More failsafe module loading when reading module config
- Enh #5197: Default `.htaccess` - Remove `Options +FollowSymLinks`
- Enh #4495: Allow locking comments per content
- Enh #3688: Use `Image` widget in user list
- Enh #5194: Confirm leave page for Post & Comment forms
- Enh #5188: People/Spaces: Endless Scrolling
- Enh #5216: Separate View document button
- Enh #5229: Use `RichTextField` for user approval messages
- Enh #100: Allow additional toggle for elements with context menu
- Enh #5170: `UserPicker`: Allow zero as min input size
- Enh #4133: Backup a content of `RichTextEditor`
- Enh #100: Extend upload buttons to use a paste zone
- Enh #5256: Limit uploading profile images (Thanks to @tuhin1729 for discovering the issue.)
- Enh #5257: Delete old unread notifications of inactive users
- Fix #5143: Unlimited page size for profile fields
- Enh #5269: Allow adding new item on ui selector
- Enh #5005: Possibility to invite a registered user to a space by email
- Enh #3546: Sign in back from impersonate mode
- Fix #5282: On account creation, registration form has HTML tag set with English language
- Enh #5280: Allow to set the number of contents from which `Show {i} more.` appears in the stream
- Enh #5303: Unassigned files are only accessibly for creator
- Enh #5293: Added File History API for versioning
- Enh #4399: Changed default `@warning` color to `#FC4A64`
- Enh #5302: Improve checkbox widget ContentVisibilitySelect
- Enh #5151: ContentContainer scoped URL Rules
- Enh #5094: Reflect and reload Stream filters by URL
- Enh $4879: Refactoring of `Followable` behavior
- Enh $4879: Added supported of "protected" module groups
- Enh #5330: Added option to hide "Spaces" top menu item
- Enh #5080: Show available module updates directly in admin menu
- Fix #5331: Fix js error on pjax open "Directory" page
- Enh #5333: Module's events handlers registration: check if method exists
- Enh #5300: Blocking users for space
- Enh #5347: Caching added for group permissions (reduced db queries)
- Enh #5349: Archived Spaces on Spaces directory
- Enh #4945: Collapsible-fields now accessible by tab and enable/closable by keypress, check-boxes now focusable
- Enh #5354: Space - pending invites and approvals: add the image of the users
- Enh #5361: Optimize People directory details query
- Enh #5357: SpaceChooser - lazy load added, widget refactoring.
- Fix #5360: Mentioning search fails apostrophe in a user's displayName
- Fix #5359: Removed encoding of user's name in UserPicker
- Enh #5363: Optimize duplicated SQL queries on profile edit
- Enh #5362: Optimize getting of ContentContainer tags
- Fix #5386: Fixed empty stream in archived space

1.9.3 (Unreleased)
------------------
- Fix #5372: Text shortening in Japanese broken - Fix truncating of multi-byte strings
- Fix #5398: Fix checking of foreign table index

1.9.2 (October 15, 2021)
------------------------
- Fix #5265: Fix logging filter "Error" when not entries
- Fix #5285: Layout too wide for container pages without sidebar
- Fix #5307: Fix reset of the space homepage settings
- Fix #5301: Change people default sorting in administration broken
- Fix #5313: ContentContainer Tags were not cleared when all tags are deleted
- Fix #5316: Fix filter "I'm involved" on dashboard
- Fix #5324: Theme Loader broken when module is provided via string
- Fix #5327: Fix update container tags by not original model
- Fix #5342: Fix mime type detection for extensions: dotx, xltx, potx

1.9.1 (August 30, 2021)
-----------------------

See also: [HumHub 1.9 - Release Notes](https://docs.humhub.org/docs/about/releasenotes/release_notes_1_9)

- Fix #5172: Missing translations for "New Member" and "New Spaces" directory widgets
- Fix #5195: Fix export users with tags data
- Fix #5200: Auto creating following for friends
- Fix #5187: Fix birthday with hidden year in a language-specific format
- Enh #5189: Reduce minimum character limit for space and user tags to 2 chars
- Enh #5189: Hide tags on space chooser if no keyword inside tags
- Fix #5215: Fix links to old directory
- Fix #5096: Render links in email notifications
- Fix #5095: Fix space between URLs and text in notification message
- Fix #5238: Typo in Offline Page Text
- Fix #5204: Migration of container tags
- Fix #5238: Typo in Offline Page Text
- Fix #5247: Fix translate with not defined language
- Fix #5252: Removed "strong&gt;" from the Dutch translations
- Enh #5259: Protection of the logout action by POST method. (Thanks to @avjesadiya13 and @VishnuChebolu for disclosing the problem.)
- Fix #5262: Fix visibility of email requiring on backoffice add user form

1.9.0 (July 22, 2021)
---------------------

See also: [HumHub 1.9 - Release Notes](https://docs.humhub.org/docs/about/releasenotes/release_notes_1_9)

Note: HumHub version 1.9+ requires PHP 7.3 or higher!

- Fix #5174: Tour module crashes with enabled tags field
- Fix #5176: Closing the action confirmation modal window on top close icon
- Fix #5177: Move directory widgets
- Enh #5049: Required profile field should not be required in administration (Fix for checkbox field type)
- Fix #5009: Fix video thumbnail on Safari browser
- Fix #5182: Password field should not be required if user has no password

1.9.0-beta.2 (July 14, 2021)
----------------------------

Note: HumHub version 1.9+ requires PHP 7.3 or higher!

- Fix #5128: Prerequisites: Increase PHP Min version to 7.3
- Fix #5135: Remove checking for PCNTL extension (revert #5065 and #5071)
- Fix #5136: Fix get value of user profile fields with types "Checkbox List" and "Checkbox"
- Fix #5137: Fix convert to short integer on PHP 8
- Enh #5144: Show sort order in profile fields settings
- Fix #5149: Use a link mode for space button "Join" from space header
- Fix #4830: Fix Prerequisites / Self Test translations
- Fix #4459: Make UserFollow activity public
- Enh #3824: Run acceptance tests with pretty URLs
- Enh #5169: Enable more than 50 groups to a user

1.9.0-beta.1 (June 15, 2021)
----------------------------

Note: HumHub version 1.9+ requires PHP 7.3 or higher!

- Fix #5071: Add CLI hint to PCTL Requirements Warning

1.9.0-beta.1 (June 15, 2021)
----------------------------

Note: HumHub version 1.9+ requires PHP 7.3 or higher!

- Enh #3733: Forbid to open AJAX actions as separate page
- Enh #677: Allow to create new database and set database port on installation wizard
- Fix #4877: Check for writable uploads/profile_image directory
- Enh #4868: Reset email summaries / notifications settings for all users
- Enh #4884: New Space module setting to allow all users to add users without invite
- Enh #4902: Added CodeMirror and created form field widget
- Enh #4964: New CLI command to delete users
- Enh #4871: Configurable default timezone for guests
- Enh #5019: Alternative `DashboardMemberStreamFilter` based on Live module `LegitmationIDs`
- Fix #4626: Visibility of content in profile stream of archived spaces
- Chg #5016: Allow impersonate for `ManageUsers` permission
- Enh #5043: Improved Space membership lookup caching
- Enh #4935: Render images in email messages
- Enh #5037: `RichTextToShortTextConverter` renders images as `[Image]`
- Enh #5042: Improved Space/User PrettyURL performance
- Enh #4958: Add possibility to register purchased modules via CLI
- Enh #4894: Implemented `.label-light` label variant
- Enh #5012: Space: Allow change space owner also for users `ManageSpaces` with permission
- Enh #5045: Removed deprecated `Yii::$app->formatterApp` component
- Enh #5026: Tests for tokenized image urls in email message
- Enh #5049: Required profile field should not be required in administration
- Enh #5065: Add checking for php `PCNTL` extension
- Enh #5073: Enhance Rest API tests
- Fix #5078: Fix enabling of REST module on run API tests
- Enh #4776: Added `acknowledge` option to all relevant forms
- Enh #4757: Updated to `PHPUnit 8.5`
- Enh #4790: Added more logging on authentication errors
- Fix #5054: Force `InnoDB` Table Engine on migration and added engine configuration option
- Enh #4862: Tag picker for Space and User containers
- Enh #4927: Hide post input field on single entry stream
- Enh #5062: Show user ID on admin user edit page
- Enh #4848: Include space tags in the space’s “About” page
- Enh #5061: Preserve linebreaks and added "ReadMore" option in Logging
- Enh #4982: Skip DN List to avoid duplicated ldap error logs
- Fix #5088: Set max length option to space description input
- Enh #5089: Allow to follow users independently of friendship
- Enh #34: Removed membership icon from my Spaces chooser
- Enh #117: Show/Hide the “Following” buttons depending on updated friendship/membership state after AJAX action
- Enh #5102: Use short number format for Space members count on Space Directory
- Fix #5101: Fix to allow admin editing of not required profile fields
- Enh #123: New sorting option "Default" for people directory page
- Fix #122: Fix button "Load more" initialization on Pjax loading
- Enh #5114: Added `EVENT_BEFORE_CHECKING_USER_STATUS` in `AuthController.php` to give the possibility to add an event before checking the user status
- Fix #5122: `RichText::output` produces `p` HTML element instead of `div`

1.8.3 (July 14, 2021)
----------------------
- Fix #29: Fix login form view on browser back button after footer link
- Fix #5066: Fix pin and archive global content without container
- Fix #5107: Fix captcha client validation after request new code
- Fix #22: Fix misplaced OEmbed provider buttons on general settings form
- Fix #5130: Don't require type for first param of the function ProsemirrorRichText::replaceLinkExtension()
- Fix #5155: Open basedir restriction error in with PHP 7.4.21/8.0.8

1.8.2 (April 26, 2021)
----------------------
- Fix #4959: Horizontal scrollbar for images
- Fix #4898: No streamExcludes option when loading single stream entry
- Enh #4960: Added “codeception/module-rest” for testing of REST API modules
- Enh #4976: Added REST API Codeception tester
- Enh #4967: Module update broken with expired licence key
- Enh #4972: Fix enabling to send notification on remove user from group
- Fix #4985: Fix Activity Mail QueryParams on console mode
- Enh #23: Allow to read image URLs with token param
- Fix #4989: Translate profile field title in admin list
- Fix #5002: Fix loading of fixture spaces on tests
- Fix #5018: Activity stream problems with many user accounts
- Fix #5013: XSendFile broken when no SERVER_NAME header provided
- Fix #5004: Preview text maxLength issue
- Fix #5017: File CLI Command fails due to manually deleted files
- Fix #5020: Space visibility options shown to users without permission
- Enh #5024: Disable text wrapping in stream richtext
- Fix #5022: Fix assign default group on user registration
- Fix #5015: Fix visibility of admin menu entries which are initialized with deprecated method
- Fix #5039: RichText converter for some string patterns in HTML format

1.8.1 (March 12, 2021)
----------------------

- Fix #4931: Fix highlight parent navigations for sub section "Profile Permissions" (and LDAP)
- Fix #4934: Show error instead of warning when using different MySQL Table Engines
- Fix #4936: Fix emoji in sample content
- Fix #4940: Typo in German translation "Benachrichtigungen"
- Fix #4942: MemberOf Display in LDAP CLI Show User Details
- Fix #4465: LDAP PHP 8 incompatibility (multiPageSearch)
- Enh #4569: Config to overwrite module path
- Fix #4946: Fix migration of the default permissions
- Fix #4955: Fix convert emoji with sign "+"
- Fix #4956: Fix file hash column length

1.8.0 (March 1, 2021)
---------------------

- Fix #4893: Richtext extension events are ignored when using deprecated maxLength option
- Fix #4896: Error thrown if live poll broadcast focus event is triggered
- Fix #4907: Positions of Comment / Like links under posts
- Fix #4911: Auto logout user on maintenance mode
- Fix #4912: Restrict guest access on maintenance mode
- Fix #4918: Comment richtext gets focused when closing comment section
- Fix #4917: Hide user groups in directory without option "Show At Directory"

1.8.0-beta.2 (February 18, 2021)
--------------------------------

- Fix #4853: Removed obsolete Group::getSpace() relation
- Fix #4828: Display default permissions of all modules even if they are deactivated by default
- Fix #4841: Fix misplaced notification filters
- Fix #4842: Prerequisites Test - Improved database version detection for MariaDB
- Fix #4850: New AuthClient method onSuccessLogin() not available on standard OAuths
- Fix #4856: Allow to invite users to space with pending membership application
- Fix #4869: Fix cached comment content in email notification
- Fix #4857: Fix wrong content id on building cache key
- Fix #4838: ProsemirrorRichText::replaceLinkExtension() not compatible with HumHub < 1.8
- Fix #4847: RichText::postProcess(null) throws error
- Fix #4886: Improved styling of aligned richtext images
- Fix #4891: Typo 'charachters' in chooser message

1.8.0-beta.1 (February 4, 2021)
-------------------------------

- Enh #3996: Force password change on first log in for users created by admin
- Enh #3996: Allow admin to change option "Must change password" for existing users
- Enh #3414: Allow to change user passwords by admin
- Enh #4543: Order members by newest in `about` page
- Enh #4347: Add `hideMembersSidebar` to make members sidebar optional in space stream page
- Enh #4585: Group notifications must be enabled explicitly
- Fix #4646: Clean up duplicated array keys
- Enh #242: Allow multiple default spaces for groups
- Enh #4670: Editable default permissions for Content Containers(Space and User)
- Enh #48: Improve "Admin Can View All" Feature
- Fix #4692: Fix visibility of the button "Add new space"
- Enh #4579: Optimized dashboard stream query
- Enh #4579: Optimized live legitimation id queries
- Enh #4579: Added `dashboard\Module::$guestFilterClass` and `$memberFilterClass` to replace dashboard filter class
- Enh #4586: Rebuild group default Space Mapping
- Enh #4225: Delete open/pending registration invites automatically after a period of time
- Fix #4718: Fix space or profile banner size after crop
- Enh #4738: Allow CanComment permission also on profile level
- Enh #4511: Default group for users who are not assigned to any other group
- Enh #4749: Add Migration helper to determine installation state
- Enh #4611: Added console command to display LDAP attributes of a user
- Enh #4750: OAuth: Automatically link OAuth Account with same e-mail address
- Enh #4706: Marketplace: Possibility to prohibit modules via the configuration
- Enh #4770: Added CLI commands for Professional Edition licence management
- Enh #4752: Added file column `hash_sha1` to avoid caching problems
- Enh #3345: Maintenance mode
- Enh #4751: Hide separator between widgets `LikeLink` and `CommentLink`
- Enh #4751: New `ContentObjectLinks` widget for the detail views of module content
- Enh #4754: Shorten high member numbers
- Enh #4781: Change allowed characters in username
- Enh #4416: Added reply to sub comments
- Enh #4571: humhub/libs/Html::containerLink() now adds a "data-guid" attribute
- Enh #4791: Delay failed login attempts
- Enh #4787: Always enable Space Membership Web Notifications
- Enh #4795: Added support for collapsible form fields
- Enh #4796: Added option to disable PWA/ServiceWorker support
- Enh #4808: Improved richtext styles
- Fix #4752: Fix saving hash of a deleted file from disk
- Enh #4671: Implemented live poll result sharing by BroadCastChannel
- Enh #4829: Renamed account "Security" page and make it optional
- Enh #4818: Added database related checks (Driver, Collation, Table Engine)
- Fix #4831: Validate username by pattern only on change or for new users
- Fix #3662: Encoding issues in mails
- Enh #4686: Implemented richtext converter to following formats: plaintext, shorttext, html, plain markdown
- Enh #4686: Enhanced richtext extension API for convterting and post-processing
- Enh #4686: Added caching mechanism for richtext converter results

1.7.3 (February 26, 2021)
-------------------------
- Fix #4792: Guest access to user profile home page
- Fix #4794: CountrySelect profile field broken
- Fix #4793: Form labels (HForm) are not displayed correctly
- Fix #4569: Prevent double module registration
- Fix #4389: Require to check a checkbox if the profile field is required
- Fix #4281: Update space chooser after following a space
- Fix #2950: Close modal window on click link with url in href
- Fix #3687: Disable profile field type for existing record
- Fix #4819: Fixed some PHP8 issues. (Updated to Yii 2.0.40 / Imagine 1.0+)
- Fix #4825: Ensure unique setting values (Added unique table index)
- Fix #4895: Fix js warning of not loaded module space.chooser
- Fix #4921: Fix ambiguous column status
- Fix #4923: Replace denied characters with underscore in uploaded file names

1.7.2 (January 21, 2021)
------------------------
- Fix #4668: table-responsive tables do not overflow due to default word break style
- Fix #4679: Richtext extension scan does not include full title if title contains a `)`
- Fix #4703: SSO login drops no warning if AuthClient cannot be stored
- Fix #4700: Deep Links from Microsoft Office Documents
- Fix #4714: Use HTTPS protocol for default OEmbed endpoint URLs
- Fix #4727: Nav tabs with data-toggle are styled in link color
- Fix #4649: Success message rendered although password validation failed
- Fix #4717: Repsonsive layout alignment issue on small screens
- Fix #4715: Call to `Content::canArchive()` throws error on global content
- Fix #4744: Banner image orientation not being processed
- Fix #4743: Hide "Like" link when no permission "Can like"
- Fix #4768: Use only letters and digits from Space name for logo acronym (Thanks to @jrckmcsb)
- Fix #3617: Deny slashes in usernames

1.7.1 (November 27, 2020)
-------------------------
- Fix #4612: Dashboard wall stream entry displays user name in sub title in post style layout
- Fix #4614: Profile Image crop broken
- Fix #4607: Changed grid size of image preview on fluid themes
- Fix #4609: Error on downscale command
- Fix #4621: Wrong image orientation on downscaling with imagick
- Fix #4628: Fixed stream gallery ratio issues on fluid themes
- Fix #4636: Jplayer overflow on mobile stream
- Fix #4591: Registration error text "You are already logged in!" not translatable
- Fix #4630: Transfer default content of user approve/decline email to approve/decline form
- Fix #4650: `adminCanChangeUserProfileImages` option has no effect
- Fix #4660: Topic stream filter leads to stream entry duplication in combination with stream suppression
- Fix #4638: Profile settings do not accept birthdate in russian format
- Fix #4596: Set `autocomplete="off"` on date picker fields
- Fix #4666: Richtext attachment of multiple files without title fails

1.7.0 (November 4, 2020)
------------------------
- Fix #4590: Page loader color contrast too low
- Fix #4599: File preview not visible if initialized in background

1.7.0-beta.2 (October 26, 2020)
-------------------------------
- Fix #4504: Fix `hasSidebar()` for empty sidebar
- Fix #4526: `HeaderControlsMenu::init` called twice
- Fix #4529: Aligned default dropdown text size
- Fix #4533: Removed "Can Like" permission from permission settings for "Not registered users"
- Fix #4534: In profile checkbox field, `Other:` not translatable
- Fix #4547: Fixed wall stream entry header title text style
- Fix #3980: Empty stream on permalink for content a user is not allowed to access
- Enh #4448: Exclude all media preview files from file list if `excludeMediaFilesPreview` setting is active
- Fix #4542: Ignore displaying `Member Since` for empty created_at membership
- Fix #4549: Handle invalid timezone validation in registration process
- Enh #4531: Remove wall entry left padding on mobile
- Fix #4554: Code blocks in comments uses same background color
- Fix #4574: Different style between clickable and non clickable space/user counter
- Fix #4575: Increased text size of "Read more" link on short-text post
- Fix #4575: Increased text size of "Read more" link on short-text post
- Fix #4559: Don’t check platform php extensions by composer v2
- Fix #4581: Users see content of archived spaces on dashboard

1.7.0-beta.1 (October 16, 2020)
-------------------------------
- Fix #4327: Internationalization of user approval/decline message text
- Fix #4139: Dashboard post input on mobile cuts editor menu
- Fix #4328: Top navigation overlaps post input richtext menu on dashboard page
- Fix #4257: Notification dropdown text breaks after notification image on mobile
- Enh #4341: Simplified console controller map
- Fix #4272: Guess timezone for new accounts
- Fix #4230: Auto enable "Hide file info (name, size) for images on wall" option
- Chg: Move CHANGELOG to humhub root
- Fix #4330: Allow users with permission ManageUsers to modify profile images
- Enh #4179: Removed deprecated mysql character set in log table migration
- Enh #4324: Improved line break for menu entries with many characters
- Enh #4186: Add Timezone validation rules to admin prerequisite view
- Enh #4378: Implemented generic ContentContainerActiveRecord::is() function
- Enh #4310: Add "Can Like" Permission
- Fix #4111: Issues Cropping Images
- Enh #4283: Implemented UserMemberSince and UserLastLogin user's profile virtual fields
- Fix #4385: Tour broken when profile start page is changed
- Enh #3882: Rework of wall stream entry widget design and API
- Enh #3882: Introduction of alternative `WallStreamModuleEntry` widget for collaborative content types
- Chg #4397: Deprecated old wall entry widget and related stream logic (see `humhub\modules\stream\actions\LegacyStreamTrait.php`)
- Fix #4391: ActiveRecord `created_at` and `updated_at` contains invalid value after save
- Chg #4397: Default theme color alignment and new `@link` color variable
- Enh #4419: Implementation of view context http header `HUMHUB-VIEW-CONTEXT`
- Fix #4420: Uncaught Throwable destroys search layout
- Enh #4421: Added `Html::addTooltip()` to add tooltips to an option array
- Fix #4422: Invalid Html semantic in activity stream (`li` wrapped by `a`)
- Enh #4423: Implemented icon alias configuration in ui module class
- Enh #4424: Posts content with short text is emphasized
- Enh #4425: Use of accessibility compatible icon tooltips
- Fix #4408: JPlayer on mobile overflows stream content
- Fix #4382: Use of proper word break style
- Fix #3566: Bug in models/filetype/CheckboxList.php
- Enh #4401: Allow to use less variable name in value of another less variable
- Fix #4434: Fix title quoting for space icons in widget “Member in these spaces”
- Fix #4428: Replace db Expression time now with func date('Y-m-d G:i:s')
- Enh #4370: Add "about" to `Space` model
- Enh #4370: Add `humhub\modules\space\widgets\MyMembership` to manage render user state in a space
- Enh #4370: Add `humhub\modules\space\widgets\AboutPageSidebar` to manage about page sidebar
- Enh #4370: Add `About Space` page
- Fix #3994: Live event legitimation array include followed users
- Fix #3994: Live event legitimation consider `cached` argument in processing data
- Fix #4452: `humhub.ui.filter.getActiveFilterCount` returns wrong value with exclude array option
- Fix #4452: Ignore `scope` profile filter in stream filter count and hasActiveFilters
- Fix #4456: PHP8 deprecated warning for LessHelper::updateVariables()
- Fix #4451: PHP Deprecated Warning in ProsemirrorRichText::replaceLinkExtension
- Enh #4195: Increased scaled logo size for high res displays
- Enh #4469: Added TextConverter maximum length
- Enh #4469: Added file converter id attribute
- Enh #3978: Added option to compress and resize images automatically on upload
- Enh #3889: Prevent automatically resized site icons by manually added files (e.g. `/upload/icon/180x180.png`)
- Enh #4458: Remove cacert.pem in order to avoid curl error
- Enh #4467: Inject stream entries by event (experimental)
- Fix #4473: Catch all Throwables when loading module configuration
- Fix #4474: Loader not removed from event trigger
- Enh #4476: Reworked TimeAgo widget
- Chg #4482: Removed old legacy richtext editor which is deprecated since v1.3
- Enh #4475: Add Console UserAdmin Command
- Chg #4482: Removed old legacy richtext editor which is deprecated since v1.3
- Enh #3851: Migrate components from ZendFramework to Laminas
- Fix #4354: Set `about` as target url of space invitation notification
- Fix #4493: Removed legacy ControllerAccess in notification ListController
- Chng #4509: Removed `humhub\modules\space\widgets\Picker` which is deprecated since v1.2
- Fix #4396: Submitting only picture in comment results in debug error.
- Enh #4469: Added alias for file uploads folder
- Fix #4513: Make like counter clickable in first like

1.6.5 (Unreleased)
------------------

- Fix #4555: Default password validation error message missing translation and wrong min. characters
- Fix #4494: Empty "Add Modules" step on space creation when all modules are always enabled

1.6.4 (October 9, 2020)
-----------------------

This release also brings a [security update](https://github.com/yiisoft/yii2/security/advisories/GHSA-699q-wcff-g9mj) of the Yii2 framework. HumHub itself and the modules provided by our offical marketplace are not affected by this bug.

- Fix #4361: Added missing nonce attribute in inline marketplace script
- Fix #4363: Open file modal throws permission denied for unauthenticated users in guest mode
- Fix #4371: Word break issue in notification dropdown
- Fix #4355: Fixed error when authclient not providing an id attribute
- Fix #4384: Upgrade to Yii 2.0.38
- Fix #4403: Space Picker Double HTML Encode
- Fix #4385: Tour broken when profile start page is changed
- Fix #4430: Invalid notifications breaks notification overview

1.6.3 (September 9, 2020)
-----------------------
- Fix #4315: UserInvite (E-Mail Approval) not deleted when declining users
- Fix #4318: Timezone issue with LDAP and birthday fields
- Fix #4331: Directory pageSize module option has no effect
- Fix #4333: Marketplace download of beta versions broken
- Fix #4342: Missing Emoji mappings used for plain richtext output
- Fix #4343: Autofocus of picker input in modal not working
- Fix #4323: TabbedForm validation switches to erroneous tab on every client form validation

1.6.2 (August 4, 2020)
-----------------------
- Fix #4305: 2nd level comment "Submit" button not visible

1.6.1 (August 3, 2020)
----------------------
- Fix #4282: Sub-comment richtext menu dropdown does not hover main comment section
- Fix #4285: All ThirdParty modules are also marked with "Community"
- Fix #4287: Fixed Yii2 compatibility issue with MySQL 8+
- Fix #4303: Fixed syntax error in comment query

1.6.0 (July 29, 2020)
---------------------
- Fix #4256: MOV file support broken with wrong MIME Type
- Fix #4274: Force profile field attribute values of BaseTypeVirtual fields
- Fix #1438: Error "User or Password incorrect." not translatable
- Fix #4262: Additional hr in comment section
- Fix #4161: Number of "n more" likes is invalid

1.6.0-beta.1 (July 16, 2020)
----------------------------
- Enh: Improved performance of cli marketplace module updater
- Fix #4054: Duplicate "font-weight" value
- Enh: Prevent 100% image height in blueimp gallery
- Chg #4170: Updated codeception to v4.1.6
- Chg #4138: Updated jQuery to v3.5.1
- Chg #4158: Cleanup post table removed unused column
- Fix #4182: Native edge password reveal icons interferes with custom one
- Fix #4173: Notification overview HTML compliant issue
- Enh #4191: Added SortOrder Form Input Field
- Enh: Added `ContentVisibilitySelect` ActiveField widget for content forms
- Enh #4213: Only render topic chooser if there are topics available or user can create topics
- Enh: Added `humhub\modules\ui\form\widgets\ActiveField:preventRendering` to manage render state within field classes
- Enh: Added `humhub\modules\ui\form\widgets\JsInputWidget:emptyResult()` helper to manage render state of JsInputWidget
- Enh: Added `humhub\modules\ui\form\widgets\JsInputWidget:field` in order to access ActiveField instances within JsInputWidget
- Enh #4216: Added `humhub\modules\ui\filter\widgets\DropdownFilterInput` in order to support dropdown stream filters
- Enh: Added support for non-free marketplace modules without a fixed price
- Enh: Show more information about installed module in marketplace when possible. Instead of limited README.md
- Enh #3923: Add ability to disable profile stream
- Enh #4222: Added virtual profile fields to display users e-mail address and username
- Enh #4194: Increased max pinnable space content
- Enh #4194: Make max pinnable content configurable on space/profile level
- Chg #4228: Removed unnecessary `ContentActiveRecord:initContent`
- Fix #4229: `Space::canAccessPrivateContent()` throws error for guest user if `globalAdminCanAccessPrivateContent` setting is true
- Fix #4227: Removed redundant code from `humhub.ui.widget.js`
- Fix #4232: Metadata request creates guest session if CSP nonce header is enabled
- Enh #4234: Enhanced custom test environment configuration in `@protected/humhub/tests/config/env/env.php` file
- Fix #4233: `humhub\modules\web\security\helpers\Security:setNonce()` does not remove nonce session value if nonce is null
- Fix #4235: Misleading error message 'Unable to determine dataType from response' logged on ajax error
- Enh #4238: Added module marketplace option for Community Modules. Updated third-party Module disclaimer
- Enh #4238: Added module marketplace option to enable module beta version updates
- Fix #4199: Pinned posts of other spaces are excluded from profile stream
- Enh #3995: Added additional user profile stream filter to include or exclude non profile stream content
- Enh: Added `humhub\modules\stream\actions\Stream:initQuery` to manage query filter in subclasses
- Enh: Make profile content archivable
- Enh: Archived stream filter now only included archived content

1.5.3 (July 16, 2020)
---------------------
- Fix #4036: Profile images are not rotated correctly
- Fix #4168: Erroneous pagination in notification overview
- Fix #4060: Profile description and text regex error message not translatable
- Fix #4153: Administration: Email transport configuration 'Save & Test' Gives No Result
- Fix #4187: Use of invalid LivePushAsset namespace
- Fix #4140: Profile field hint is double encoded
- Fix #4166: Typo in LDAP settings form

1.5.2 (May 20, 2020)
--------------------

- Fix #4031: Notifications with non existing base model breaks notification list
- Fix #4038: Cannot use yii\helpers\Html as Html because the name is already in use in ProfileBannerImage
- Fix #4050: Broken Cron-job documentation link used in cron info sidebar snippet
- Fix #4036: Uploaded photos are not rotated correctly
- Fix #4078: Richtext linkextension pattern fails on link extensions with containing `)` in link title
- Fix #4080: Invalid absolute urls created in acceptance tests
- Fix #4030: #search-menu-nav required in theme view layout main
- Fix #4086: Maximum call stack size exceeded thrown on ActivityStreamEntry.remove
- Enh #4088: Improved table overflow handling in richtext content
- Chg: Updated humhub richtext version to 1.0.25
- Fix #4091: Richtext compatibility parser translates links within code blocks
- Fix #4096: Missing CreatePost permission check in post model canMove
- Fix #4098: Space setting edit fails due to unique name validation
- Fix #4100: Empty message validation errors on post and comment edit broken
- Enh #4061: Improved post context menu order
- Fix #4056: Images not rendered in markdown profile field
- Fix #4034: Premission filter pagination shown without reason and broken
- Fix #4012: Permission filter dropdown shows module id instead of module name
- Fix #4046: Search results not highlighted
- Fix #3975: Space chooser directory button visible, even if user is not allowed to access directory
- Fix #4106: Profile about displays birthdays in current user timezone
- Fix #4108: Issues deleting network logo
- Fix #4119: Oembed not found due to different encoding
- Fix #4084: Blueimp gallery image assets not published
- Fix #4069: Duplication of log level filter parameter in pagination url
- Fix #4075: Use of array_key_fist in space CreateController fails on PHP < 7.3
- Fix #4033: Checkboxlist profile field does not support `Key => Option` format as described in help text
- Fix #4125: See password field addition calculates wrong position with container animation
- Fix #4127: Richtext fullscreen mode within modal or login-container broken
- Fix #4116: Definitive user deletion doesn't work

1.5.1 (April 19, 2020)
----------------------

- Fix #4001: LDAP user sync error
- Fix #4004: Missing translation strings
- Fix #4009: Yii queue error handling broken
- Fix #4008: Some richtext images are embedded as Base64
- Fix #4019: Animated Gifs not handled correctly with GMagick extension
- Fix #4021: Activity mail queue job timeout error handling
- Fix #4005: The uploaded logo is scaled too small.
- Enh #4026: Check memory limit in prerequisites check
- Fix #4023: Background flickering on firefox page transition
- Fix #4028: Image previews rendering in stream do not perform well.

1.5.0 (April 15, 2020)
----------------------

- Fix #3976: User profile stream could not be initialized
- Fix #3977 Reverted nicescroll version to 3.6.6 due to mobile scroll issues
- Chg: Only use nicescroll on space chooser, notifications, and activity stream on large devices
- Chg: Replaced `humhub.ui.view.isNormal()` with  `humhub.ui.view.isLarge()`
- Fix #3973: Profile Categories Not Editable
- Fix #3925: "Back to stream" button visible after pin to top in stream
- Chg: Removed all style assets from CoreBundleAssets
- Fix #3991: Archive content triggers "New updates available" stream badge

1.5.0-beta.1 (April 6, 2020)
----------------------------

- Enh #3858: Support SameSite cookies
- Fix #3861: Improved warning details when auto delete inconsistent notification
- Fix #3873: Invalid visibility handling in `Content::canView()` for private global content
- Fix #3896: Top menu dropdown double border on focus/hover
- Fix #3834: Many entries in the top menu crashing layout
- Enh #3907: Allow `client.ajax().abort()`
- Enh #3909: Add filters to `Administration -> Information -> Logging`
- Enh #3910: Add javascript url util `humhub.util.url.getUrlParameter()`
- Enh #3557: Add permission filter to space and user permission settings
- Enh #3844: Add directory menu icons
- Enh #3792: Render profile field description as form hint
- Enh #3841: Allow * as group-id in `defaultPermissions` configuration
- Enh #3924: Implement `StreamQuery->$to` field and query for stream updates
- Enh #3927: Add `content.container.guid()` function to determine active container on the frontend
- Enh #3924: Display update stream badge once an update is available
- Enh #3924: Implement `Stream.isUpdateAvailable()` to determine if there is an update available
- Enh #3924: Implement `Stream.onUpdateAvailable()`, `Stream.loadUpdate()` and `Stream.options.autoUpdate` to manage stream updates
- Enh #3924: Added `humhub\modules\content\live\NewContent:$streamChannel`
- Enh #3928: Implement auto updates on activity stream
- Enh #3930: Add default `Stream.initScroll` with support of IntersectionObserver
- Fix #3904: Removed unused "alt" attribute on Span element
- Enh #3950: Include non profile content to users profile timeline
- Enh #3937: Add test mail to mail settings
- Fix #3912: Unneeded inline style breaks stylesheet in logo.php
- Enh #3402: Replaced ImageConverter class with Imagine
- Enh #3939: Add `client.redirect` action to client js module
- Enh #3941: Core asset bundle optimization
- Enh #3428: Added dashboard stream filter
- Fix #2456: Only display list of relevant modules on space creation (@armezit)
- Fix #3954: Support LDAP servers without pagination
- Enh #3958: Mark legacy modules in module overview
- Chg: Added gradient to `ui.showMore` feature
- Chg: Removed legacy `humhub\assets\PagedownConverterAsset` from AppAsset
- Chg: Removed legacy `humhub\assets\JqueryCookieAsset` from AppAsset
- Chg: Removed legacy `resources/file/fileuploader.js` from AppAsset
- Chg: Removed legacy `resources/user/userpicker.js` from AppAsset
- Chg: Removed legacy `js/humhub/legacy/jquery.loader.js` from CoreApiAsset
- Chg: Removed legacy `js/humhub/legacy/app.js` from CoreApiAsset
- Chg: Removed legacy `js/humhub/humhub.ui.markdown.js` from CoreApiAsset
- Chg: Deprecated `humhub\modules\ui\form\widgets\MarkdownField` in order to favor `humhub\modules\content\widgets\richtext\RichTextField`
- Chg: Use lazy js module fallback for `humhub.require()` by default
- Chg: Only register live push asset and `SocketIoAsset` on demand
- Chg: Updated Yii2 Queue Extension to v2.3.0
- Chg: Migrated from Zend Http to Yii2 HttpClient
- Enh #3916: Rework profile field administration overview
- Fix #3635: Search rebuild job timeout
- Fix #3965: Space deletion not possible on some AuthClients without password
- Chg: Replaced Space archive and Space delete buttons
- Fix #3813: Too high memory consumption on Notification cleanup
- Chg: Updated richtext version to 1.0.22

1.4.5 (Unreleased)
------------------
- Fix #3945: Default object-src policy prevents loading pdf on safari
- Fix #3963: Richtext/Markdown links not highlighted by default
- Fix #3986: Cannot use yii\helpers\Html as Html because the name is already in use in `humhub\libs\ProfileBannerImage`

1.4.4 (March 24, 2020)
----------------------
- Fix #3908: `DateHelper::parseDateTime()` returns invalid date if given value is not parsable
- Fix #3905: `accountTopMenu` renders redundant `<li>` tag
- Fix #3911: Error thrown in UrlRule for non existing user names
- Fix #3914: Directory link in space chooser still visible when directory module not active
- Fix #3915: Removed default border from canvas style
- Fix #3885: Prevent comments on archived content
- Fix #3940: Empty visibility for some new spaces
- Fix #3942: Show password icon not placed correctly if field was initially hidden
- Chng: Updated richtext version to 1.0.21
- Fix #3906: Prevent emoji chooser focus when triggered by input rule
- Fix #3890: Richtext list menu item disappears

1.4.3 (March 4, 2020)
---------------------
- Fix #3887: CSS presentation issue for tables wider than the container and videos missing borders (areasas)
- Fix #3893: New user invite headline broken in German translation
- Enh: Updated translation files
- Fix #3894: Pjax call does not does not release scroll body scroll lock when default swipe is active
- Fix #3897: Top menu dropdown on mobile does not update active state

1.4.2 (Februrary 27, 2020)
--------------------------

- Fix #3865: "Use default swipe" setting not working
- Fix #3875: Profile image click does not open gallery overlay
- Fix #3879: New mobile swap interfers horizontal scroll
- Enh: Added `humhub.ui.view.isActiveScroll()` in order to check current scroll state (e.g. used to prevent swipe)
- Enh: Added `humhub.ui.view.preventSwipe()` in order to prevent default swipe
- Fix #3866: Emoji chooser broken after pjax link
- Enh: Added emoji richtext menu item
- Enh: Updated humhub richtext version to 1.0.20
- Fix #3883: Former & soft deleted LDAP user produces multiple warnings

1.4.1 (Februrary 17, 2020)
--------------------------

- Fix #3852: Error when OpenSSL extension is not installed
- Fix #3849: ModuleCleanupJob produces an error due to ".." in path
- Fix #3860: Console/Cli Marketplace actions broken
- Fix #3862: Profile field type checkbox list with multiple values broken
- Fix #3864: Some profile field translations broken

1.4.0 (February 4, 2020)
------------------------

- Fix #3789: TopicPicker `addOptions` flag ignored
- Fix #3790: "Create post" permission visible in profile permissions settings for guest user group
- Fix: `AdminMenu:reset()` fails on console requests using user switch
- Fix: Default `ContentContainerController::subLayout` can't be overwritten directly or within controller `init`
- Fix #3791: Topic overview missing for user profiles
- Fix #3787: Required checkboxlist input shows asterisk on each option
- Chng: Removed `static/temp.css`, moved required form style to `form.less`
- Enh: Use of colored required input field asterisk
- Fix #3784: `ActiveQueryContent::readable()` not working for global content
- Chng: Removed italic text from summary mail of comment and content activities for better readability
- Fix #3798: DBValidator not working with time value and swedish locale
- Enh #3779: Added `ui.view.getContentTop()` for calculating the top position of the layout content with theme support
- Fix #3704: Public space is not displayed when guest user accesses "Space directory".
- Fix: Fixed modal width calculation on mobile (ee)
- Fix: Dropdown width issue on mobile (ee)
- Fix: Prevent sidebar swipe on menu scroll
- Fix #3805: Cannot select more than one activity in E-Mail Summaries settings
- Fix #3802: 'usersearch-status' dropdown triggers reload on click
- Chng #3816: Use of `static::class` query class within `ContentActiveRecord::find()` instead of `getObjectModel()`
- Fix: DBDatevalidator returns unix epoch date when parsing with a time value fails
- Enh: Notification targets can be deactivated or overwritten by configuration
- Fix #3810: Print Media Cluttered by HREF Content
- Enh: Added further print style enhancements
- Fix #3803: Invalid editor preset handling
- Fix #3829: Guest user access to counter set freezes
- Enh: `data-action` url now can be set as `href` attribute additionally to  `data-action-url`
- Fix #3837: Legacy modal may freeze in case of errors
- Fix #3796: Guest users can't access public posts from 'Latest activities'
- Fix #3797: User `humhub\modules\user\widgets\Image` link was disabled by default
- Fix #3795: Open Sans load downloadable font: kern: Too large subtable, table discarded
- Chng: Dropped open-sans npm dependency and updated and included font in `static/css/open-sans.css`
- Enh: Update Yii version to 2.0.32
- Enh #3822 Added content id to notification urls as fallback in case notification was deleted
- Fix: Settings cli rewrite dynamic config when required
- Fix #3806: Using `Receive notifications for new content` will not include the space to the notification setting view until settings are saved
- Enh: Added possibility to disable mail summary feature
- Fix #3848: Error page does not use theme

1.4.0-beta.2
------------

- Fix #3703: Fixed user profile image dimension of mobile
- Fix #3732: Reverted changes of default oembed style
- Enh: Added link to changelog for module marketplaces updates
- Fix #3674: Back button breaks layout on login page when guest access enabled
- Enh: Added `safeCreateTable`, `safeDropTable`, `safeDropColumn`, `safeAddColumn` to `humhub\components\Migration`
- Fixed `.layout-nav-container` padding issue
- Fix #2605: User display name cropped in profile header
- Fix #3729: Integrity check used deprecated methods
- Enh #3697: Stay of module update page after updating a module
- Fix #3692: Icon Upload Problems
- Fix #3705: Don't render empty menus
- Fix #3706: Space mentioning broken
- Fix #3742: OAuth timeout doesn't respect configured timeout
- Enh: Added `DateHelper:getUserTimeZone()`, `DateHelper:getSystemTimeZone()`, `DateHelper:isInDbFormat()`
- Fix #3711: Fullscreen Richtext menu broken on ios safari
- Enh #3768: Add `Module::afterUpdate`, `Module::beforeUpdate` events to `humhub\components\Module`
- Enh: Add `OnlineModuleManager::EVENT_BEFORE_UPDATE`, `OnlineModuleManager::EVENT_AFTER_UPDATE`
- Fix: Double encoding of `&` in `Richtext::output()`
- Enh: Added `SocialActivity::getContentPlainTextPreview()` mainly used in mail subjects
- Enh: Added `data-ui-addition` way of definint ui additions
- Enh: Added `data-ui-addition` way of defining ui additions
- Enh #3771: Added `data-ui-addition="acknowledgeForm"` in order to prevent page changes without save/confirmation
- Enh #3771: Added `humhub\modules\ui\form\widgets\ActiveForm:acknowledge` flag
- Chng: Use of `BlueimpGalleryAsset` npm asset instead of static asset file
- Enh: Updated richtext version to 1.0.18 see (https://github.com/humhub/humhub-prosemirror/blob/master/docs/CHANGELOG.md)
- Enh: Added mobile swipe in order to show sidebar (needs to be activated `Administaration -> Settings -> Appearance`)

1.4.0-beta.1
------------

- Enh: GroupPermissionManager - allow to query users by given permission
- Enh: Automatic migrate DB collations from utf8 to utf8mb4
- Enh: Added Icon widget as wrapper class
- Enh: Moved from bower to npm assets
- Chng: Removed `jquery-placeholder` asset and dependency
- Chng: Removed `atwho` asset and dependency
- Cnng: Removed old IE support
- Fix #2946: Use Yii2 default timezone handling
- Enh: Use LocalStorage in panel menu
- Chng #2164: Removed MSN & Google+ social bookmarks during setup
- Enh: Added a user module configuration for setting password strength rules (Baleks)
- Fix #3103 Password recovery links pjax layout issue
- Enh: Added `humhub.ui.widget.Widget.loader()` for default loader functionality
- Enh: Added `humhub.ui.widget.Widget.reload()` in combination with `humhub\widgets\Reloadable` interface
- Enh: Implemented an auto loading mechanism for notification filters (Baleks)
- Enh: Modules can add or overwrite oembed providers by means of `humhub\models\UrlOembed:EVENT_FETCH` event (Baleks)
- Fix: `WallEntry::EVENT_AFTER_RUN` event not triggered
- Enh: Added `humhub\components\Widget::widgetLayout`
- Enh: Added an option for user to change username (Baleks)
- Enh: Added warning confirmation when module is being deactivated from console (Baleks)
- Enh: Moved 'Default spaces' setting from Basic settings to Space settings (Baleks)
- Enh: Add inviter name to Space Admin Member section (Baleks)
- Fix #3463 Changed 'Deny Invite' to 'Decline Invite' for space invites (Baleks)
- Enh: Responsive mobile view enhancements
- Enh: Added `humhub\widgets\Link::target()` and `blank()`
- Fix: `humhub.client` does not resolve promise on 302 redirects
- Enh: Separated marketplace methods into own submodule
- Enh: Added consistent user "sub" display-name handling
- Enh: Added possibility to manage database settings via CLI
- Fix: Force redirect to login instead 404 when guest access is disabled (thanks to Security Research Team, Datafarm Co.,Ltd.)
- Enh: Added "web" submodule for web specific features (e.g. security headers or PWA)
- Enh: Added Progressive Web App (PWA) support
- Enh: Added integrated page icon handling
- Enh: Raised minimum PHP Version to 7.1
- Chng: New Menu and MenuEntry rendering
- Enh: Added Icon abstraction `humhub\modules\ui\icon\widgets\Icon`
- Enh: Added `humhub\libs\Html::addPjaxPrevention()` for link options
- Enh: Added obj support for `humhub\libs\Sort`
- Enh: Reorganized WallEntry context menu
- Enh: Added new configurable security module with nonce script support
- Chng: Updated jQuery version to 3.4.0
- Enh: Added `humhub\modules\user\controllers\AuthController::EVENT_AFTER_LOGIN` triggered after login success response is rendered
- Enh: Make sure embedded video controls are enabled
- Fix #3404 Richtext `Heading` text not translatable
- Fix #3642 Welcome tour not using community name
- Chng: Moved collapsible panel logic into own js module
- Enh #3649: Provide a way to S/MIME sign e-mails (@ChadiRachid)
- Fix `humhub\modules\file\widgets\Upload::progress` config options not working
- Enh: More generic approach to determine themed view files
- Enh: Always use ISO 639-1 alpha-2 (and ISO 3166-2) language codes
- Enh: Reorganized translation method categories to reduce language files
- Enh: Removed deprecated methods/classes since v1.1 - see migration guide for details
- Enh: Show registration form captcha per default
- Enh: Added abstract `ContentContainerActiveRecord::getDisplayNameSub()`
- Enh: Allow `humhub\modules\files\widgets\Upload::withName($submitName, $cfg);`
- Enh: Auto add `data-container-id` to Space and User `Image` widget
- Enh: Added `grunt test --debug` option
- Fix #3653: Add PHP LibXML requirement
- Enh: Added show password feature for password form elements
- Fix: `humhub\components\acces\AccessValidator` now returns http code `401` for guest and `403` for users by default
- Enh: Added generic `humhub\modules\ui\helpers\models\ItemDrop` model for drag/drop reordering
- Enh: Added `ContentContainer::findRecord($guid)` for loading a ContentContainerActiveRecord by guid
- Enh: Implemented `ProfileImage::render($width, $cfg)` for e.g. `$container->getProfileImage()->render(400)`
- Enh: Added `ContentTag::sort_order` field to provide a default order mechanism for content tags
- Enh: Added `sort_order` configuration for topics
- Enh #3564: Link MemberAdded activity to new member instead of the space
- Enh: Added `humhub.modules.ui.form.submit` action e.g. `data-action-change="ui.form.submit"`
- Chng: Added `humhub.ui.form` namespace to core api asset
- Fix #3567: Profile field type Checkbox List with comma in option list not working
- Enh: Added `changed` and `resetSearch` js widget events to `humhub.space.chooser.SpaceChooser`
- Enh: Added a way to specify script urls, which should not be reloaded (`yii.reloadableScripts`) by configuration and event
- Enh: Add base provider url as `data-oembed-provider` attribute to oembed container
- Fix #3547: Invalid font-family in system mail
- Chng: `humhub\compat\CActiveForm` and `humhub\compat\CHtml` is now deprecated
- Enh: Updated to twemoji v12
- Enh: Editable `['twemoji']['path']` config parameter
- Enh: Added configuration option to hide/disable the Like module
- Enh: Added link to changelog for module marketplaces updates
- Fix #3674: Back button breaks layout on login page when guest access enabled
- Enh: Added `safeCreateTable`, `safeDropTable`, `safeDropColumn`, `safeAddColumn` to `humhub\components\Migration`
- Enh: Added support of upcoming HumHub Professional Edition in Marketplace module
- Enh: Added module marketplace categories
- Enh: Added isFluid LESS variable for automatic HTML container handling
- Fix #2605: User display name cropped in profile header
- Enh: Updated Yii to 2.0.30

1.3.21 (Unreleased)
-------------------
- Fix #3846: Timeline sort by "update" looses entries

1.3.20 (January 9, 2020)
------------------------

- Fix #3814: File uploads broken with restricted file extensions
- Enh: Added `withTimeZone` parameter to `humhub\libs\TimezoneHelper::generateList()`
- Chng: Remove offset information in `humhub\widgets\TimeZoneDropdownAddition` by default

1.3.19 (December 20, 2019)
--------------------------

- Fix #3759: Allow individual file extensions (e.g. msg)
- Fix #3147: Module related permissions are not properly removed on deactivate/uninstall
- Fix #3740: Profile field type Checkbox List does not show "other"
- Fix #3484: Encoding issue in german space visibility translation
- Fix #3717: Account deletion incomplete if related to an identity provider
- Fix #3800: Birthday "Hide year in profile" inconsistent with LDAP

1.3.18 (November 22, 2019)
--------------------------

- Fix #3698: Approval by group manager broken
- Enh: Set max signs of User tags to 250
- Fix: https://github.com/humhub/humhub-modules-wiki/issues/103 Topic attachment fails with given topic instances
- Fix #3366: Set max-width for stream entry image file attachments
- Fix: `ContentContainerController::getAccess` uses `ContentContainerControllerAccess` also for global access
- Fix: Global content does not allow guest access
- Fix #3727 Bug with Bluebird and Firefox 71 breaking mentioning requests

1.3.17  (October 17, 2019)
--------------------------

- Fix #3690: Rollback from broken version 2.8.6 to 2.8.1 of bower-asset/clipboard.js

1.3.16  (October 17, 2019)
--------------------------

- Fix #3647: GroupID field is not translatable in Registration Form
- Fix #3655: Fix CommentLink widget Comment class usage conflict
- Fix #3638: Update Notification Causes System Warning
- Fix #3512: Broken error handling if SQL mode cannot be switched
- Fix #3599: Removed HTML encode for FROM attribute of Email (@githubjeka)
- Fix #3637: Allowed using apostrophe in filename (@githubjeka)
- Fix #3602: Trim function for username (@githubjeka)

1.3.15  (August 22, 2019)
-------------------------

- Fix #3587: New user tour broken on some template variants
- Fix #3589: Reduced integrity check memory usage in Like/Comment module
- Fix #3595: LDAP config file values ignored
- Fix #3598: Removed Google+ default profile field
- Fix #3552: Updated to Yii - AuthClient 2.2+ library
- Fix #3588: OEmbed CSS class not provided
- Fix #3609: LDAP paging control limits max. users
- Fix #3618: Some LDAP CLI commands requires a authClientId parameter
- Fix #3625: If user is following a space of which he is also a member, it shows up twice under "my spaces"
- Fix #3626: SimpleStream reloads unexpected

1.3.14  (June 26, 2019)
------------------------
- Fix: LinkedIn API call to v1 deprecated use v2 (@Felli)
- Fix #3531: File module Fil: isAssignedTo method broken
- Fix: Added missing admin group title encodings
- Enh: Added featured module flag to marketplace view
- Fix: Directory stats progress color (@Felli)
- Fix #2724: Edited post does not display the space on dashboard
- Fix #3533: Responsive design issues
- Fix #3471: Display of Date Time Column in excel with empty/false value
- Fix #3581: Search form with GET causes repeated sticking of url parameters (@Bhoft)
- Enh: Added configuration option to hide Activity sidebar widget on dashboard
- Fix #3570: en-GB language code Datepicker 404
- Fix #3584: "Array to string conversion" on some LDAP attributes
- Fix #3437: Composer warning for bower-asset/jPlayer

1.3.13  (May 3, 2019)
----------------------
- Enh: Added HomeUrl support to ConsoleApplication
- Fix #2536: Incorrect log of "Attempt to steal file" due to faulty File::isAssignedTo() check
- Fix: Wrong help block position in admin basic settings
- Chng: Removed yiisoft/yii2-apidoc dependency
- Enh: Double file extension check is now optional and disabled by default
- Fix #3552: `humhub\modules\user\authclient\AuthAction:auth()` not compatible with `yii\authclient\AuthAction:auth()`
- Fix #3545: OEmbed fetch limit ignored
- Enh: Added `humhub\libs\RestrictedCallException`
- Chng: Switched from [bootstrap-tour](https://github.com/sorich87/bootstrap-tour) to [bootstrap-tourist](https://github.com/IGreatlyDislikeJavascript/bootstrap-tourist) due to incompatibility to bootstrap v3.4.1
- Enh: Added `humhub.modules.tour` module for handling tour logic
- Fix: Added PHP 7.3 compatibility workaround for ZF2 ArrayObject
- Fix #3513: Profile schema cache not refreshed after adding new profile field
- Fix: Removed Codeception files from HumHub packages builds due to possible XSS flaw (thanks to Kağan Eğlence)
- Fix #3534: Mark ID Attribute in LDAP settings as required
- Fix #3662: Group picker encode issue

1.3.12  (March 26, 2019)
---------------------------
- Enh: Use of new Richtext for About section
- Chng: Force blank links in old markdown editor
- Fix: Profile Markdown field files are not attached
- Chng: Don't restrict`humhub\modules\file\components\FileManager::attach()` to `humhub\components\ActiveRecord`
- Fix: Richtext preview new line backslash issue
- Enh: Migrated LDAP features into own submodule
- Enh: Added new LDAP command line tools
- Fix #3347: Fixed searching members in space and users with white space in full name (Baleks)
- Fix: Deleted Records are not correctly removed from the search index
- Fix #3459: Notification counter increment after manual notification fetch
- Fix: Notification count update does not respect notification group
- Fix: Change email form is restricted to max 45 characters. Changed to 150 (current DB restriction)
- Fix: Footer menu renders redundant `<li>` end tag.

1.3.11  (March 06, 2019)
---------------------------
- Fix: Disabled module notification category visible in notification settings.
- Enh: Added `ModuleManager::getEnabledModules()`
- Enh: `LikeAsset` is now part of `AppAsset` and does not need further registration
- Fix (CVE-2019-9093) and (CVE-2019-9094): Reflective XSS in file post upload and cfiles upload (thanks to **Rubal Jain** for testing and reporting)
- Enh: Added further upload file name validation
- Enh: Added `ContentContainerModuleManager::flushCache()`
- Fix: Bootstrap modal blocks richtext prompt focus
- Fix: Richtext images with dimension setting not attached
- Fix: `Stream::renderEntry()` overwrite does not work
- Fix: Removed markdown line breaks from richtext preview
- Fix: WallEntry of global content throws error
- Fix: `ActivityAsset` does not depend on `StreamAsset`
- Fix: Uploaded png preview files lose transparency
- Fix: Modal options `backdrop` and `keyboard` deactivation has no effect

1.3.10  (February 22, 2019)
---------------------------
- Fix: Removed ContentTag logging in search update
- Fix #2567 No results in directory search containing single quote ( ' )
- Fix #3468 Private space stream contains public content filter
- Fix #3473 Captcha validation breaks invite by mail
- Enh: `data-action-confirm` now works on non action based links in combination with `data-action-method`
- Enh: `grunt test` now uses the composer codeception version instead of a global executable
- Enh: `grunt test` supports an additional `--env` option in order to set the codeception environment
- Fix: Absolute url generation in tests not working
- Enh: Added `HumHubHelper:fetchinviteToken()` in order to fetch invite tokens from emails in functional tests
- Fix: Added "utf8mb4" character set support to database requirements
- Fix: Finnish language name in language dropdown

1.3.9  (February 13, 2019)
--------------------------

- Fix: StreamSuppressedQuery with limit = 2 throws query not executed exception
- Fix #3378: Update user in search index when group memberships changes
- Fix: Space un-archived activity view path broken
- Enh: Accepting module README.md files in 'docs' directory
- Fix: Include user profile posts option in dashboard stream broken
- Fix: Check SoftDeleted user state in ControllerAccess
- Fix: Removed database charset configuration in dynamic config
- Fix: User soft deletion membership cache overwrite
- Fix #3422 Stream suppressed loading logic loads unnecessary stream entries
- Fix: "Back to home" button in registration broken with user approvals and guest mode activated
- Fix #1683 #553: Added link to show/edit users awaiting admin approval
- Fix: TextFilterInput uses `keypress` event instead of `keydown`
- Fix #3452: Soft deleted user remain in other users as friends
- Fix #3170: Wrong cancel invitation mail handling
- Enh: Added `humhub\modules\space\models\Membership::isCurrentUser()`
- Enh: Added `humhub\widgets\Link::post()` for `data-method="POST` requests
- Fix: Use `humhub\modules\user\components\ActiveQueryUser::active()` on UserPicker fillquery by default
- Added `relativeUrl` to notification view parameter
- Fix #3335: Queue migration broken on some database configurations
- Enh: Added new admin setting "Include captcha in registration form"
- Enh: Added contentTags to the search index

1.3.8  (December 10, 2018)
---------------------------

- Fix #3359: Weekly summary e-mails are not sent in default configuration
- Fix #3365: Legacy richtext emojis not parsed in richtext preview
- Fix: Friendship button adds additional spaces
- Fix: SpaceController::actionHome throws 403 Http error for guests
- Enh: New `humhub\modules\user\components\User::EVENT_BEFORE_SWITCH_IDENTITY`
- Fix: Administration menu item visible after user impersonation
- Enh: Added PermissionManager findUsersByPermission feature

1.3.7  (October 23, 2018)
---------------------------

- Enh: Added maximum username length & maximum/minimum space url length (rekollekt)
- Fix: Error message during database installation
- Enh: "Powered by" message handling by widget
- Enh: Add less options for mail font url/family (@rekollekt)
- Fix: Fixed typo in space (un-)archived activities
- Enh: Removed ErrorEvent which will be removed in yii-queue 3.0 (@acs-ferreira)
- Enh: Added config option to remove "user profile posts" entry from directory navigation
- Fix #2912: Deleting single stream item does not reload stream
- Fix: Updated blueimp/jQuery-File-Upload to 2.94.1

1.3.6  (October 11, 2018)
---------------------------

- Fix: Richtext loses mark state
- Fix: New comment scroll behavior not used in edit comment
- Chng: Updated `humhub-prosemirror-richtext` to v1.0.12
- Fix #3322: Disabled users still receive emails notifications

1.3.5  (October 10, 2018)
---------------------------

- Fix: Serialization of notifications without originator fails
- Fix: Hide unapproved member activities
- Fix #3313: Unable to deny invitation to private space
- Fix: Added missing `parent::init()` to `humhub\modules\stream\widgets\StreamViewer`
- Fix: Added PHP GD extension to the requirements (docs and selftest)
- Fix: Comment edit triggers new activity
- Fix: Fixed typo from `MailSummary::INTERVAL_HOURY` to `MailSummary::INTERVAL_HOURLY`
- Enh: Added `humhub.modules.ui.filter.TextInput` and related `humhub\modules\ui\filter\widgets\TextFilterInput`
- Enh: Enable `data-action-keypress` by default
- Enh: Added `preventDefault` argument to `humhub.modules.action.bindAction` to disable prevent default behaviour for action events
- Fix: Fix bootstrap-datepicker.en.min.js 404 (Not Found)
- Fix: Comment form files not cleared
- Enh: Added `humhub\modules\file\models\isAssignedTo($record)` argument in order to check if a File is attached to a specific record
- Fix: rich-text mobile view wrong min-height calculation
- Fix #3314: layout container width differences
- Fix #3315: Exception on first login with ldap
- Fix comment scroll overflows button
- Fix widgetAction events case issue
- Added `humhub.modules.util.string.capitalizeFirstLetter` and `lowerCaseFirstLetter`

1.3.4  (September 25, 2018)
---------------------------

- Fix: Theme parent lookup cache causes installer crash

1.3.3  (September 24, 2018)
---------------------------

- Fix: img overflow in markdown view
- Enh: Added console command to list and change themes
- Enh: Improved theme parent lookup performance
- Enh: Added auto file attachment in `humhub\modules\content\widgets\richtext\ProsemirrorRichTextProcessor`
- Fix: z-index issue with fixed richtext menu
- Fix #3294: space picker encoding
- Chng: Prevent `ActiveRecord::save()` call in `humhub\modules\file\components\FileManager::attach`
- Fix: Added additional notification validation
- Fix: Notification previews contains new line
- Enh: Allow urls in array form in homeUrl configuration
- Fix: Javascript `humhub.modules.util.object.extend` not working on older Safari version
- Enh: Enable usage of `humhub\modules\content\widgets\PermaLink` outside of `humhub.modules.content.Content` components.
- Fix #3302 smiley are not render into last activity module and email
- Fix: Space head count includes disabled user
- Fix: Broken picker image alignment (acs-ferreira)
- Fix: File handling in upgrade path between 1.0.x and 1.3.x
- Chng: Updated `humhub-prosemirror-richtext` to v1.0.10
- Fix: File handling in upgrade path between 1.0.x and 1.3.x

1.3.2  (September 4, 2018)
--------------------------

- Fix #3241: Profile header space count invalid
- Fix: Disabled Notification E-Mails for installation sample contents
- Fix: No e-mail summary immediately after installation
- Enh: Added queuing for search updates of commments
- Enh: Added queue clear option at Administration - Information
- Enh: Improved support of languages unsupported Yii2
- Enh: Added Amharic language support
- Enh: Added Finnish language support
- Enh: Added dashboard warning for admins if cron jobs not working
- Fix: Queue worker problem with spaces in PHP binary path
- Fix: Comment buttons overlap editor text
- Enh: Added windows support for grunt tasks
- Enh: Added `grunt test-server` and `grunt test`
- Chng: `humhub\modules\content\models\Content` now implements `humhub\modules\content\interfaces\ContentOwner`
- Fix: Target container not available in `humhub\modules\content\components\ContentActiveRecord:afterMove()`
- Chng: `humhub\modules\topic\models\Topic::attach` now accepts `humhub\modules\content\interfaces\ContentOwner` instances
- Fix: Richtext without focusMenu on small devices overlaps previous sibling
- Enh: Added random default color to `humhub\modules\ui\form\widgets\ColorPicker`
- Chng: `humhub\modules\content\models\ContentTag:deleteAll()` and `humhub\modules\content\models\ContentTag:findAll()` now respect the tag type condition by default- Fix: Space admin user remove broken
- Fix: Space admin user remove broken
- Fix: Invalid "Member since" date in space administration
- Fix: Suprressed stream entry button not rendered.
- Fix: Author stream filter not working.
- Chng: Use of relative urls in richtext files/images
- Fix: Permalink better handling of deleted content
- Fix: Activity exception on integrity check
- Fix: Ensure profile field "internal name" contains at least one character
- Fix: Do not allow user self deletion via admin section
- Fix: Refactored ActiveQueryContent::contentTag method, added method parameter
- Fix: Richtext prompt not removed on pjax load
- Enh: Added `humhub\modules\content\widgets\richtext\ProsemirrorRichText::parseOutput` for pre render parsing
- Enh: Added `humhub.modules.file.getFileUrl` and `humhub.modules.file.filterFileUrl` for file guid based url handling
- Fix: `humhub\modules\space\modules\manage\components\Controller` only accessible by system admins
- Enh: Added scheme parameter to Content::getUrl method
- Enh: Added `ui.richtext.prosemirror.config.link.validate` to intercept link input validation
- Chng: Updated `humhub.prosemirror` dependency to 1.0.9

1.3.1  (August 7, 2018)
-----------------------

> Warning: Please read the [Update Guide](http://docs.humhub.org/admin-updating-130.html) before updating from 1.2.x!

> Note: A full list of changes is available here: [Changelog](https://github.com/humhub/humhub/blob/v1.3.1/protected/humhub/docs/CHANGELOG.md)

- Fix: Complete table cache flush on profile field update
- Fix: Improved handling of inconsistent notifications
- Fix: Vietnamese translation syntax error

1.3.0  (August 3, 2018)
-----------------------

> Warning: Please read the [Update Guide](http://docs.humhub.org/admin-updating-130.html) before updating!

- Enh: Added `PolymorphicRelation::strict` to throw exceptions when accessing invalid polymorphic relations
- Fix: Mail summaries not correctly triggered by cron
- Fix: Click to topics lead on streams without topic filter throws javascript error. (https://github.com/humhub/humhub-modules-polls/issues/49)
- Fix: Existing files may cause NULL pointer exception
- Fix: Newly created profile fields cannot be updated
- Enh: Added `AbstractRichTextEditor::layout` in order to change richtext style
- Enh: Added `block` type RichText for non focus menu style

1.3.0-beta.3  (July 30, 2018)
-----------------------------

- Fix: prevent user serialization for SocialActivity
- Fix: wrong return value for `Content::move()`
- Fix: space archive activity wrong originator assignment
- Fix: suppress "unable to determine dataType" error for aborted xhr requests
- Enh: added `FunctionalTester::loginBySpaceUserGroup()` and `FunctionalTest::assertSpaceAccessStatus()` for ACL testing
- Fix #2721 delete space button not visible for system admin
- Enh: added `humhub\modules\space\behaviors\SpaceModelMembership::canDelete()`
- Fix #3221: Popover Space title "&" to "&amp;"
- Fix invalid translation syntax used in croatian language
- Enh added highligh.js as ui addition
- Fix: ui.addition.applyTo with filter ignores first filter index
- Fix: introduction tour not working
- Chng: Moved static js dependencies from `static/resources` into `static/js`
- Fix: Comment edit cancel edit context item not shown
- Fix #2700: Prevent GroupManager access to system admin group management
- Enh: Styled user deletion view
- Fixed: Space and User Admin Filterbar padding
- Fix: Source serialization of Notification ActiveJob
- Enh: Added 'requireSource' & 'requireOriginator' flags in SocialActivities

1.3.0-beta.2  (July 18, 2018)
-----------------------------

Please read the [Update Guide](http://docs.humhub.org/beta/admin-updating-130.html) before updating!

> If you're using the sources directly from GitHub, you need to build the required assets manually. Please see the chapter [Build production assets](http://docs.humhub.org/dev-environment.html#build-production-assets) for more details.

- Enh: Added CounterSet Widget to handle Space/Profile header statistic counts
- Fix: UI addition mutation observer interfering with new rich-text mutation logic
- Fix: ThemeLoader publishes assets on CLI requests
- Enh: Add possibility to delete an invitation [#2980](https://github.com/humhub/humhub/issues/2980)
- Enh: Moved search index tasks (add, update & delete) into asynchronous tasks
- Enh: Added search index rebuild button
- Fix #3200: wall stream scroll not working after single entry load request
- Fix added missing required validation of target space for move content feature
- Enh: Added `humhub.modules.stream.StreamState.firstRequest` in order to determine the initial request
- Fix #3204: invalid russian translation in module overview
- Fix #3169: post markdown not stripped in mails and activities
- Fix #3157: invalid use of relative space target link in MailContentEntry widget
- Fix force invite not working on space creation
- Enh: Enable invite all instead of force membership in case force invite checkbox is not selected
- Fix: prevent MembersAdded activity when using force space membership
- Enh: added `humhub.modules.ui.picker.Picker.disable()` in order to disable/enable userpicker fields
- Enh: topic labels now redirect to space stream with active topic filter if clicked outside of space stream
- Fix: #3123: unbalanced html tags leads to broken comment after load more
- Fix: #3211: escaped html rendered on space list modal
- Fix: invalid userpicker translation syntax in czech language
- Fix: added missing layout-snippet-container class in space and profile layout
- Fix: move profile content not possible
- Fix: Stream wall scroll event not detached on pjax call
- Fix: Error thrown for empty url links in `humhub\libs\Markdown` when used in console environment
- Fix: UserUrlRule double User model import
- Fix: Skip soft delete validation
- Fix: Added user dn to ldap attributes on login
- Enh: Added Twig template engine for usage in modules
- Enh: Added id data attribute on contentcontainer links
- Fix: Wrong permission check on force invite check
- Fix: Space homepage doesn't allow custom pages on first position
- Enh: Added integrity check for notification originator
- Enh: Use of new richtext version 1.0.4 see https://github.com/humhub/humhub-prosemirror/blob/master/docs/CHANGELOG.md
- Enh: Added max-height for post/comment/edit richtext
- Enh: Richtext style enhancements (dashed selection)
- Fix: Upload preview for comments not cleared after submit
- Fix: Profile/Space image upload not working after full page reloads
- Fix: File upload errors not handled by richtext
- Enh: Removed built and compressed assets from GitHub sources

1.3.0-beta.1  (July 4, 2018)
----------------------------

Please read the [Update Guide](http://docs.humhub.org/beta/admin-updating-130.html) before updating!

- Enh: Added file search indexing
- Enh: Updated composer.json (acs-ferreira)
- Chg: Switched from Composer FXP plugin to Asset Packagist repository
- Enh: Committed composer.lock
- Enh: Refactored ContentContainer Controller
- Chg: Added ContentContainer ModuleManager, instead of individual handling (Space/User)
- Fix: Rebind LDAP connection after successful login with administrative user
- Enh: Make utf8_mb4 as default database charset
- Enh: Moved queueing into own submodule and updated to yii2/queue extension
- Enh: Added user soft deletion without contributions
- Enh: Moved user deletion into asynchronous tasks
- Enh: Improved user grid view design (Administration, User Approval, Space Members)
- Enh: Moved SyncUsers (LDAP) and session table cleanup handling into ActiveJob
- Enh: Added Push live module driver using Redis and Node.JS
- Enh: Added tooltip option to space Image widget.
- Enh: Added `humhub.client.json` javascript util for directly receiving json instead of a Response object.
- Enh: Added `humhub.file.Upload.run()` for triggering the upload of the Upload widget.
- Chg: Moved `humhub\widgets\RichText` to `humhub\modules\content\widgets\richtext\RichText`
- Chg: Moved `humhub\widgets\RichTextField` to `humhub\modules\content\widgets\richtext\RichTextField`
- Enh: Added rich text abstraction by means of configuration parameter `richText`
- Enh: Added `humhub\modules\content\widgets\richtext\ProsemirrorRichText` as default rich text.
- Enh: Added `humhub.oembed` js module for loading oembed content
- Enh: Added `RichText::preview()` helper for minimal rich text output
- Enh: Added `RichText::output()` helper for rendering the richtext
- Enh: Added `RichText::postProcess()` for post-processing rich text content (mentionings/oembed etc.)
- Enh: Added `content` module setting `Module::$maxOembeds` for setting the maximim amount of oembeds in a richtext.
- Chg: Deprecate `humhub\modules\user\models\Mentioning::parse()` and in favor of `humhub\modules\content\widgets\richtext\RichText::postProcess()`
- Enh: Added `humhub.user.getLocale()` javascript helper for checking the user locale on client side
- Enh: Added `humhub\widgets\InputWidget::getValue()` for determining the field value
- Enh: Added `humhub.client.json` for directly receiving the json result instead of a response wrapper object
- Enh: Added option ContentContainerController to restrict container type
- Enh: Ensure valid permalinks when URL rewriting is enabled
- Fix: Birthday field refactoring (@danielkesselberg)
- Enh #2811: Added option to resend invites (@danielkesselberg)
- Enh: Added current database name to the "Administration -> Information -> Database" (githubjeka)
- Chg: Depreciated Instagram OAuthClient & removed (@Felli)
- Enh: Added random default space color on creation
- Enh: Updated to Yii 2.0.14.2
- Chg: Reduced email length to 150 chars to support utf8mb4 charset
- Enh: Added UI core module to group UI components
- Enh: Added new IconPicker form field
- Chg: Moved form widgets from `humhub\widgets` to `humhub\modules\ui\form\widgets` (added compatibility layer)
- Enh: Added surpressed e-mail addresses configuration variable
- Chg: `Create a new one.` to `Forgot your password?` (@Felli)
- Enh/Fix: Cache Handling + File Preview Fix (@Felli)
- Enh: BaseSettingsManager allow to bunch delete settings with prefix
- Chg: Migrated view and theme components to  `humhub\modules\ui\view` package
- Enh: Improved Theme component
- Enh: Added notification for MembershipSpace by role member changes (@githubjeka)
- Enh: Added Theme cascading to reduce view overwrites
- Enh: Automatic theme stylesheet loading including parent theme stylesheets
- Chg: Moved OpenSans font to core assets
- Chg: Renamed information cronjob section to Background jobs and added queue status
- Chg: MySQL queue is now the default job queuing driver
- Enh: Add steps to using Facebook Oauth (@Felli)
- Enh: Added css `footer-nav` class for footer navigation
- Enh: Added Pin/Archived/Public wallentry icons
- Enh: Added move content behavior by means of a `humhub\modules\content\models\Movable` interface
- Enh: Added sortOrder utility `humhub\libs\Sort`
- Enh: Added `humhub\modules\content\helpers\ContentContainerHelper` util with `ContentContainerHelper::getCurrent()`
- Enh: Added `humhub\modules\stream\helpers\StreamHelper` util with `StreamHelper::createUrl()`
- Chg: Shifted activity stream logic to `humhub\modules\activity\actions\ActivityStreamAction` and `humhub\modules\activity\controllers\StreamController`
- Chg: Added activity stream action `humhub\modules\activity\actions\ActivityStreamAction`
- Enh: Added `humhub\modules\stream\models\WallStreamQuery` class used for wall streams e.g. Space content stream
- Enh: Added `ui` core module
- Enh: Added abstract ui filters used for dynamic/extendable filter views
- Chg: New Stream and Stream Filter API
- Enh: Added `topic` content filter concept with stream integration

1.2.8 (July 3, 2018)
--------------------

- Enh: Added user email to javascript user config
- Fix: Module Assets are not republished after module update
- Enh: Added `humhub\components\ModuleManager::EVENT_BEFORE_MODULE_ENABLE` and `humhub\components\ModuleManager::EVENT_AFTER_MODULE_ENABLE` events
- Enh: Added `humhub\components\ModuleManager::EVENT_BEFORE_MODULE_DISABLE` and `humhub\components\ModuleManager::EVENT_AFTER_MODULE_DISABLE` events
- Fix: Improved ZendLucence driver error handling
- Fix #3148: Upload space picture dose not use file size setting in HumHub (acs-ferreira)
- Fix: Incorrect last visit date shown in space admin pending members view (acs-ferreira)
- Enh: Allow enable/disable modules by CLI
- Enh: Added UTC only timezone in server timezone dropdown
- Fix #3176: Integrity checker removes modules default state
- Enh: Updated translations

1.2.7 (May 23, 2018)
--------------------

- Fixed empty modal dialog response issue
- Fix #3146 invalid bootstrap.min.css link in installer
- Enh: Load `humhub\modules\content\models\ContentTagAddition` model in `humhub\modules\content\models\ContentTag::load()`
- Enh: Auto save `humhub\modules\content\models\ContentTagAddition` within `humhub\modules\content\models\ContentTag::afterSave()`
- Enh: Added `humhub\modules\content\components\ContentActiveRecord::isOwner()` to check the ownership of a content
- Enh: Make directory access configurable by `humhub\modules\directory\Module::active`, `humhub\modules\directory\Module::guestAccess`
- Enh: Added `humhub\modules\directory\permissions\AccessDirectory` permission for group level directory access
- Fixed `User `namespace issue in `humhub\modules\user\components\BaseAccountController`
- Chg: Added footer menu to account menu on small display resolutions

1.2.6  (May 14, 2018)
-----------------------

When you are using a custom theme, you may need to add the newly introduced footer navigation to your overwritten view files. You can find a full list of the view changes here: https://github.com/humhub/humhub/commit/a1815fb61d83619ce9ca40166800b8c5dcb9d539

- Fix #3108: Fixed cronjob examples with leading zero (acs-ferreira)
- Fix: Memory leak in activity mail summary processor cron
- Fix: With enabled guest mode BaseAccountController does not redirect to login page
- Enh: Added footer navigation - FooterMenu widget
- Enh: Added HForm class events EVENT_AFTER_INIT and EVENT_BEFORE_RENDER
- Enh: Updated translations

1.2.5  (April 11, 2018)
-----------------------

When you customized or used the createCVS method of PendingRegistrationsController please migrate your code to SpreadsheetExport. PHPOffice is replaced by PHPSpreadsheet.

- Enh: Added BaseURL setting protocol scheme validation
- Fix #2849: ActiveQueryContent doesn't find public profile content when guest access is enabled
- Enh: Fixed username alignment in comments (@githubjeka)
- Enh: More readable WallEntryAddon links (@githubjeka)
- Fix: Documentation grammar fixes (@Felli)
- Fix: Let's Encrypt ACME Error (@Felli)
- Fix: Typo in password recovery (@acs-ferreira)
- Fix: Profile posts of friends not appears on dashboard
- Fix #2745: Yii2 2.0.13 will break the admin interface
- Enh: Allow auto detection of response dataType
- Fix #2947: Allow json success result on modalSubmit
- Enh: Disabled automatic content following on likes by default
- Enh: Improved IntegrityChecker memory usage
- Chg: `PendingRegistrationsController->createCVS` removed
- Fix: Stream image preview size not changeable
- Fix: Increased maximum e-mail address length from 45 characters to 254
- Fix: Group member search by firstname/lastname
- Enh: Added Slovene language
- Enh: Added Croatian language
- Fix: User approval, lastname field is shown twice to admins
- Fix: User model namespace issue in `humhub/modules/user/components/UrlRule`
- Enh: Raised notification over view pagination size to 20
- Enh: Added `humhub/modules/space/models/Module::flushCache()` and `humhub/modules/space/behaviours/SpaceModelModules::flushCache()` in order to flush the space module cache
- Enh: Added further `FunctionalTester` utilities
- Enh: Added Norwegian Nynorsk language
- Fix #3009: Change the Space URL raises 404

1.2.4  (December 13, 2017)
--------------------------

- Enh: Translation updates
- Fix: Added `ManageSpaces` and SystemAdmin check to `UserGroupAccessValidator`.
- Fix: Only include content with `stream_channel = default` into spacechooser update count.
- Enh: Add LinkedIn auth to login. (Felli)
- Enh: Add Twitter auth to login. (Felli)
- Enh: Add Instagram auth to login. (Felli)
- Enh: Add Twitter, LinkedIn & Instagram auth to docs (Felli)
- Enh: Make lucene search term limit configurable via `ZendLuceneSearch::$searchItemLimit`.
- Fix: Empty stream message between friends
- Enh: Improve composer-asset-plugin config (cebe)
- Enh: Added a link to the permalink from the ago text (benklop)
- Enh: Added directory group description (githubjeka)
- Enh: Added configuration option to include user profile posts in dashboard without following
- Fix: User profile sidebar disappered
- Fix: Like notification for comments not working
- Fix: Add example users to default Users group
- Fix #2851: getting model attribute value using Html::getAttributeValue()
- Fix #2844: Directory member search broken on page 2
- Fix #2702: Disable content search for guest users due to space visibility
- Fix #2806: Register process broken on some environments (Felli)

1.2.3  (October 23, 2017)
-------------------------

Important note for LDAP users: There is a new setting "ID Attribute" which should be set to clearly identify users. Important note for Git/Composer installations: http://www.yiiframework.com/news/148/important-note-about-bower-and-the-asset-plugin/

- Fix: Readonly markdown field issue.
- Enh: Fixed registration approval/denial mails and made their default value configurable.
- Enh: Updated primary auth client interface for more flexibility
- Enh: Added LDAP ID attribute to improve user mapping
- Enh: Option to disable e-mail address requirement in User model
- Fix: Overwrite of static image in theme + added documentation section
- Fix: Account Controller exception when user is not logged in
- Fix: Exception on notification overview page when not logged in
- Enh: Added possibility to sort groups in directory
- Enh: Removed LDAP UserFilter/LoginFilter length restriction
- Fix: UTC timezone issue with `TimeZoneDropdownAddition` and added `$includeUTC` flag to `TimezoneHelper::generateList()`
- Fix: ControllerAccess json rule
- Enh: added `closable = false` as default `ModalDialog` widget setting
- Fix: trigger richtext `clear` when submitting comment.
- Fix: missing return in `FileContent::beforeValidate`
- Fix: Mentioning search with `-` not working
- Fix #2730: Mentioning search with `-` not working
- Fix: File search with suffix not working
- Enh: Added SearchAttributesEvent to improve content addon indexing (comment/file)
- Fix: Do not automatically force modal close on stream edit
- Enh: Added DurationPickerWidget
- Enh: Allow `ContentActiveRecord($contentContainer, $config)` initialization
- Fix: `WallEntry::addControl` with simple array options
- Enh: Added `$scheme` Argument to `DownloadFileHandler::getUrl()`
- Fix: Clear UserModule cache after save/delete
- Fix: Prevent Integrity check failures.
- Enh: Added default open content as modal action
- Enh: Added possibility to add attachments in Notification MailTarget
- Enh: Added surpressSendToOriginator Notification option
- Chg: #2745 Removed `GroupPermission::instance()` for yii 2.0.13 compatibility
- Enh: Added `MobileTargetProvider` abstraction for mobile push notifications
- Enh: Added `humhub:notification:updateCount` js event
- Enh: Show space administrators and moderators in member snippet
- Fix: `humhub\modules\live\Module::getLegitimateContentContainerIds` behaviour with friendship module enabled
- Enh: Added `BaseNotification:priority` to mark high priority notifications
- Enh: Added new `User::isVisible` and `ActiveQueryUser::visible` methods
- Fix: MarkdownEditor cursor position after inserting file/
- Fix: Make sure own profile content is always visible to user
- Fix #2501: Do not try to embed Youtube unauthorized videos (acs-ferreira)
- Fix #2613: Wrong username encoding with pretty url (githubjeka)
- Fix #2791, #2749: Force private join policy on private spaces + non changeable post visibility
- Fix wrong Comment date issue in notification mails
- Enh: Added `data-file-*` attributes to download links, for beeing able to intercept file downloads
- Enh: Added `apple-mobile-web-app-*` and `mobile-web-app-capable` meta tags to `head.php`
- Fix #2783: E-Mail notification link broken when guest mode is enabled (Buliwyfa)
- Enh: Added `ContentActiveRecord::silentContentCreation` for disabling ContentCreated Activity/Notification on ContentActiveRecord level
- Enh: Now the `NewContent` live event is always fired with `sourceClass` and `sourceId` information and a `silent` flag for silent content creations

1.2.2  (August 2, 2017)
--------------------------------
- Enh: Allow returning class names beside BasePermission instances in `Module::getPermissions()`
- Enh: Increase profile image size to 800px.
- Fix #2644 overlapping popup preview image after increasing preview image size (hagalaz)
- Fix: Button widget child class static instantiation not working
- Fix: ModalButton instantiation and added ModalButton::close()
- Fix: Respect `max_file_uploads` setting in UploadInput widget
- Enh: Include `kartik-v/yii2-widgets`
- Enh: Added `getAccessRules()` to `humhub/components/Controller`
- Fix: AccessControl action restriction bug
- Fix: `ModuleAutoLoader` exceptions not logged
- Fix: `I18N` formatter user timezone not set
- Enh: Automatically set space default visibility in `Content::setContainer()`
- Fix: Fixed ContentContainerSettingManager caching issue if space/user id are equal
- Enh: Use of select2 dropdown for time zone selections
- Fix: Bypass AccessControl behavior in installer
- Fix: Use of JS-Widget internal event object instead of node
- Enh: Added `Formatter::getDateTimePattern()` and `Formatter::isShowMeridiem()`
- Fix: Set formatter locale in I18N when changing locale
- Enh: Added `$hideInStream` flag for upload component/action for changing `show_in_stream` file flag
- Enh: Added `$showInStream` flag for `FilePreview` widget to only include files with certain `show_in_stream` flag
- Enh: Added `FileManager::findStreamFiles()` for querying files with either given `show_in_stream = 1` or `show_in_stream = 0` flag.
- Enh: Added `humhub\widgets\Tabs` and `humhub\widgets\SettingsTabs` with view type tab support
- Enh: Added new `MarkdownField` input widget which as replacement of deprecated `MarkdownEditor`
- Fix: Fixed markdown file upload pjax issue
- Fix: Removed `display: table-cell` from markdown image css to enable inline images
- Enh: Added `humhub/widgts/Button::userPickerSelfSelect()` for creating self select button for userpickers.
- Enh: Added `humhub/widgts/Link::withAction()` for creating action based links
- Enh: Added `SelectTimeZoneDropdown` widget
- Enh: Added `Modal::closable` in order to respect `backdrop` and `keyboard` data setting of `Modal` and `ModalDialog` widget
- Enh: Avoid cutting oembed entry in stream if it's the first part of a richtext
- Enh: Added `humhub/widgets/TimePicker` widget
- Enh: Added `DbDateValidator::timeZone` for setting input time zone
- Enh: Additional WallEntry settings: `$jsWidget`, `$addonOptions`, `$controlsOptions`, `$renderControls`, `$renderAddons`
- Enh: Added possibility to overwrite WallEntry settings in `humhub/stream/actions/Stream::renderEntry()`
- Enh: Added `ShowFiles::preview` and `ShowFiles::active` flag
- Enh: Allow `$adminOnly` for User base ContentContainerController Controller
- Enh: Added `ContentContainerActiveRecord::getDefaultContentVisibility()` and `User::getDefaultContentVisibility()`
- Enh: Added automatic Notification Class loading by convention. No need to overwrite `Module::getNotifications()`
- Enh: Added `ContentActiveRecord::getIcon()` for adding an badge icon to WallEntry content type badge
- Enh: Added `ContentActiveRecord::getLabels()` for managing WallEntry labels (badges)
- Enh: Added `Label` widget for creating sortable labels
- Fix: Reset modal dialog size + add `size` option
- Enh: Added `size` option `ui.modal.Modal.set()`
- Enh: Use `ContentActiveRecord::getUrl()` for content perma links (if given)
- Enh: Added `ContentTag` concept for creating content categories/filter on module level
- Fix: Mentioning keeps running even if previous input result was empty
- Enh: Darkened comment links for better readability
- Fix #2582 Userfollow activity click action not working
- Enh: Make space membership activities clickable
- Chg: Removed `yii2-codeception` dependency
- Chg: Added `phpoffice/phpexcel` dependency
- Enh: Added `JsWidget::fadeIn` for smooth widget initialization
- Enh: Enhanced `AccessControl` filter with `ControllerAccess` layer for better testability and flexibility
- Enh: Added `Pending Registrations` admin view with `csv`, `xlsx` support.

1.2.1 (June 17, 2017)
--------------------------------
- Fix: Invite error in french language
- Fix #2518: ActivityStreamWidget::EVENT_INIT is missed (githubjeka)
- Enh: Fixed accessibility issues in Dashboard/Login/Profile
- Fix: module beforeInit and afterInit event
- Enh: Added Registraion::EVENT_AFTER_REGISTRATION UserEvent
- Enh: Added grunt `migrate-up` and `migrate-create` task
- Enh: Added profile field type `CheckboxList`
- Fix: Fixed `ui.addition` `MutationObserver`, only apply additions to inserted nodes.
- Enh: Changed invite mail subject text
- Fix #2571: last_login not set after registration direct login
- Enh: Always trigger dom widget events for widget `fire` until `triggerDom` is set to false
- Enh: Added `richtextPaste` event
- Enh: On search index rebuilding - use batch queries
- Fix: `ActiveQueryContent:readable()` for guNest users missing join
- Enh: Added `ContentActiveRecord:managePermission` for changing the default write permission of ContentActiveRecord classes
- Enh: Moved all default `WallEntryControls` to `WallEntry:getContextMenu()` widget.
- Fix: Connect google OAuth under `Profile Settings -> Connected Accounts` throws invalid redirect uri.
- Fix: Invite Users does not respect ManageUsers/ManageGroups permission
- Fix: Mail summaries sent in incorrect language
- Fix: Send button text on request space membership dialog
- Fix #2555: Friendship notification category visible even if friendship system deactivated
- Enh: Don't auto focus space chooser search on small devices
- Fix #2612: Single list item hides markers
- Fix #2558: No notification for user profile posts send
- Fixed #2560: Markdown profile field editable flag not working
- Fix: Hide also header (space, profile) counts when following system is disabled
- Fix: Perma link to space contents broken when space homepage was changed
- Fix: Properly sort language and country select by users locale
- Enh: Allow search in country profile field dropdown
- Fix: js action api empty data attribute
- Enh: Added button helper widgets `<?= Button::primary('myButton')->action('myJsAction')?>`
- Enh: Enhanced ContentActiveRecord instantiation `$model = new MyContent($space, Content::VISIBILITY_PRIVATE)`
- Fix #2625 Pjax problem with local links to files within stream
- Enh: Use of `target="_blank"` for stream links
- Fix #2594 Bug: Url with unicode in stream markdown
- Fix: Notification grouping not working
- Fix: Show more suppression entries with sort order update + equal update_at not working.
- Fix #2627: Incorrect language used in group admin user approval e-mail
- Fix #2631: Module configuration link shown for disabled modules
- Fix #2785 #2172: Added iconv PHP extension to the requirement check (leuprechtroman)

1.2.0 (April 16, 2017)
--------------------------------
- Fix: SVG file uploads broken (mime type: image/svg+xml)
- Fix: Public badge missing after create post
- Fix: Mentioning notificaiton in user not working
- Fix: Catch yii\db\Expression error for updated_at in wallentry
- Enh: Added 'client.back' js action
- Fix #2219: Overlapping summary mail content
- Fix: Wall entry layout link/text overflow
- Fix: Stream - Do not surpress if only particual contents are displayed
- Fix: GlobalModal extends base Modal widget and GlobalModal::$backdrop is false by default (githubjeka)
- Fix: Search StreamEntry options delete/editModal
- Fix: Tour popover close behaviour
- Fix: Incorrect permissions in space with guest mode

1.2.0-beta.4 (March 28, 2017)
--------------------------------
- Fix: Notification count '0' visible after click on notification link
- Fix: Default space permissions not adopted
- Fix: Use of $permission->getId() instead of $permission->id in PermissionManager (allow dynamic permission ids)
- Fix #2393: Markdown h4,h5,h6 broken
- Fix #2389: calculate max upload file size on PHP 7.1 (githubjeka)
- Fix: LDAP - Lost authclient ldap class configuration on user update
- Fix #2400: Space ownership transfer form shows wrong users
- Fix: Enable user approval without available registration groups or default group
- Fix: Activate 'User' navigation in Admin Menu "Administration -> User -> Settings"
- Enh: Improved administration user deletion view
- Enh: Added 'containerLink' HTML Helper method
- Enh: WallEntry layout layout improvements
- Fix: Default user & space module configuration lost after foreign key migration
- Fix: Respect pinned post when inserting a a new stream entry
- Fix: Show comments in modal not working
- Fix: #2374 Comment input not focused on comment link click
- Enh: Toggle comment box
- Enh: Added global copyToClipboard
- Enh: Added "weekly" mail summary interval
- Fix: Invalid temp.css file
- Fix: Default stream sort setting not applied
- Enh: Show different login message, when registration is disabled
- Fix: Norwegian translation code for Yii messages
- Fix: Also allow comment editing by admins if content 'adminCanEditAllContent' is enabled
- Enh: Added Make Private/ Make Public link to wall entry controls
- Enh #2392: Added Latvian language
- Fix: Hide image file info setting
- Fix #2297: Failed to open stream: No such file or directory when attaching files in UploadAction

1.2.0-beta.3 (March 20, 2017)
--------------------------------
- Enh: Added Grunt tasks `build-assets`, `build-theme`, `build-search`
- Fix: Error when saving account setting permission.
- Fix: #2296 stream scroll issue for mobile webkit browsers (martinbeek)
- Fix: Added unknown upload error if server cancels upload (e.g in case of a post_max_size violation issue)
- Enh: Added warning if php max upload/post is less than the humhub setting.
- Enh: Added mp4/ogg blueimp support in post gallery
- Enh: Added global (default) notification space settings
- Enh: #2359 Use Jplayer playlist feature for post mp3
- Enh: added js module 'ui.view' for view state and utils - Changed 'ui.state.getState' to 'ui.view.getState'
- Enh: added view helper as getHeight/Width and isSmall/Medium/Normal (width) to 'ui.view' js module
- Fix: removed popover image preview from mobile
- Fix: removed target-densitydpi not supported warning
- Enh: Added Stream::renderEntry for rendering Streamentries from ContentActiveRecord
- Fix: Wallentry menu not working in search view
- Fix: Double notifications when mentioning in comments
- Enh: Raised collapse value for posts to full embeded youtube video height
- Fix: Fixed oembed post edit
- Enh: Included select2-humhub theme into the new theming
- Enh: Added select2 dropdown for language selection in account and admin settings
- Enh: Added data-ui-select2 addition for simple select2 dropdowns
- Fix: Don't apply js additions if there was no matching element
- Fix: #2336 use of invalid message key in comment notification (dutch)
- Enh: Disable user and space follow by means of module settings
- Fix: Setting of submitName and upload input name in file upload JsWidget
- Fix: Rendering of UploadButton without given id
- Enh: Added preventPopover and popoverPosition options to file preview
- Enh: Added uploadSingle option for uploads with only one file
- Fix: Missing margin of wall-entry-controls in comments
- Enh: Added alignHeight setting to js loader module
- Enh: Allow Response as arguments for modal.setDialog
- Enh: Enable modal loading events with dataType json
- Enh: Allow direct class export instead of module export in JS Modules e.g. module.export = MyClass
- Enh: Added xhr to client response instances
- Enh: Added response.header for receiving response header from xhr
- Enh: Added post action to client module for data-action-click="client.post"
- Fix: Try using options url as fallback in client calls if the action instance does not provide an url. e.g. client.post(evt, {url:...}
- Enh: Enable setting ajax dataType from trigger e.g. data-action-click="modal.load" data-action-data-type="json"
- Enh: Added action event.data for receiving action specific data options
- Enh: Added default run for JsWidget
- Enh: Added File::findByRecord for searching all attached files of a given ActiveRecord
- Fix: Only set js view state for non full page load and pjax
- Fix: Small gap on TopNav mouse hover (acs-ferreira)
- Enh: Humand readable file sizes. (acs-ferreira)
- Enh: Changed default $minInput of SpacePickerField to 2. (githubjeka)
- Fix: Error when saving "Administration -> Settings -> General" without default space. (githubjeka)
- Fix: #826: Notification status not updated right after like.
- Fix: #2316: Reinvitation by email not working
- Fix: #2314: Html helper namespace issue in Markdown.php class
- Fix: #2302: Hide file info for images on wall settings not applied.
- Fix: German translation error in Admin -> Users -> Groups -> Members -> Add Member UserPicker.
- Fix: German translation "Notify Users" placeholder too long.
- Fix: Admin group add members placeholder.
- Fix: Stream entry root not removed for content delte (poll,etc)
- Enh: Easier save feedback by using 'module.log.success('saved')'
- Fix: Admin group add members placeholder.
- Enh: Easier save feedback by using module.log.success('saved');
- Fix: Set jsWidget id when autogenerated
- Fix: Use of Html::activeLabel instead of $form->label in RichtextField
- Enh: Added pjax redirect capability to js client
- Fix: Show default error in status bar if invalid message object was provided
- Fix #2304: Users not loaded in user selection fields.
- Enh: Added User module 'displayNameCallback' attribute for custom display name formats
- Enh: Added Clipboard.js and Permalink "Copy to clipboard" link
- Enh: Validate minimum PHP version in Console Application
- Enh: Added optional ActiveRecordContent::canEdit() method for custom ACLs
- Fix: Better error handling/logging on corrupt GD Image files
- Fix #2288: Pjax breaks OAuth2 ReturnUrl
- Fix: Incorrect First name & Last name message key (githubjeka)
- Fix: Do not store complete comments with search index (helnokaly)
- Fix #2319: Run console application before installation
- Fix: Directory Knob statistics on included modules (e.g. Enterprise Edition)
- Enh: Added widget to display user profile image
- Enh: Directory view templates cleanups
- Fix: All LDAP Users have been disabled and not reenabled by hourly cronjob if ldap server not reachable.
- Enh: Cleanup authentication layout file
- Fix: Console image converter memory limit allocation
- Enh: Added new controller init event
- Enh: Made admin base controller method "getAccessRules()" non static
- Enh: Created new ImageController for user image and banner handling
- Enh: Decreased OEmbed url max length 180chars (acs-ferreira)
- Enh: Added APCu Support
- Enh: Added ContentContainer integrity check (Daha62)
- Fix #2331: Bug image load on PHP 7.1 with dynamic memory alloc (githubjeka)
- Fix #2367: `ImageConverter::allocateMemory` uses common units(MegaBates) of memory (githubjeka)
- Fix: #2369: typo issue (Felli)
- Fix: Better notification compatiblity - mail views and enabled WebNotificationTarget
- Fix #2312: Pinned post appears twice on stream
- Enh: Added option to show/hide deactivated user content in stream
- Enh: Allow any url route as homepage by homeUrl array application parameter
- Fix #2255: Added missing Social Account Settings menu
- Fix: Added missing file download http caching
- Enh: Added console email test command
- Enh: Added stream module defaultStreamSuppressQueryIgnore to ease overwrites
- Enh: Added 'archived' badge to archived spaces in directory

1.2.0-beta.2 (February 24, 2017)
--------------------------------
- Fix: TimeAgo locale not loaded in production mode, added AppDynamicAsset (luke-)
- Enh: Translation message rebuild and auto translated duplicates (luke-)
- Enh: Combined all directory translations into base message category (luke-)
- Enh: Added logging table cleanup job (luke-)
- Enh: Added new version check as ActiveJob (luke-)
- Enh: Moved user configuration params 'minUsernameLength' + 'adminCanChangeProfileImages' to user module class (luke-)
- Enh: Added .editorconfig code style configuration file (luke-)
- Enh: Added 'show_in_stream' column in file table to hide output in wall entries (luke-)
- Enh: Added 'renderGalleryLink' link method to PreviewImage converter (luke-)
- Fix: Search view links not working (buddh4)
- Fix: Markdown in comment layout issue (buddh4)
- Enh: humhub.ui.showMore module for cutting post text and comments (buddh4)
- Fix: Javascript issues with guest users, removed initialitation of some modules for guest user (buddh4)
- Fix: Mutliple use of same emoji in richtext.
- Enh: Use of Yiis new afterRun for humhub Widgets.
- Fix: Word break issue in markdown posts.
- Fix: Richtext with emoji only on post edit where ignored.
- Enh: Added data-action-confirm for confirming actions.
- Fix: File StorageManager setContent method broken
- Enh: Added FileHelper methods createLink & getContentContainer
- Enh: Javascript HumHub Client - better handle ajax redirects
- Enh: TopMenu / TopMenuRightStack hide content when user is not logged in without guest mode
- Enh: Added showUserName option in AccountTopMenu widget
- Enh: Added isGuestAccessEnabled method in User component
- Enh: Added flash variable (executeJavascript)to execute js on the next page load
- Enh: Added possibility to create own file handlers (edit, create, import, export)
- Enh: Added data-action-process to handle modal processes
- Enh: Added upload file event (humhub:file:created)
- Enh: Added custom file handler positions
- Enh: Moved UploadAction::getFileResponse method to FileHelper::getFileInfos
- Enh: Added JS context menu to ui.additions module
- Enh: Enhanced ContentContainer Module enable/disable
- Enh: Added client.reload for pjax and non pjax page reloads
- Enh: Added ContentContainerAsset to AppAsset
- Enh: Added editModal for editing wallentries within a modal instead of inline
- Fix: Oembed not rendered in richtext.
- Enh: Smarter show more logic - Only cut text if it overlaps the max height by a specific span.
- Enh: Added getContextMenu for defining wallentry context options.
- Enh: Added editMode to WallEntry for allowing modal based edits.
- Fix: file-preview text overflow in HumHub theme.
- Fix #2280: Meta data (rotation) not respected for camera images (ImageMagick)
- Fix: Activity stream rendering issue on page unload.
- Enh: Optimized stream entry fade animation.
- Enh: Added $maxAttachedFiles to content module to restrict the uploaded file count of comments and posts
- Fix: Hide notification count badge if notification count is 0
- Fix: Only flush js config if not empty
- Enh: Use of theme variables in mail all views
- Fix: Submit comment with only files leads to Internal Server Error
- Fix: Prevent spacechooser message count update on own content creation
- Fix: Abort overlapping space chooser search requests
- Fix: Problem in notification group_count with only one involved user
- Fix #2257: Set module as default in space/user broken

1.2.0-beta.1 (February 08, 2017)
--------------------------------
- Enh: Moved HumHub browser icons to HumHub theme (luke-)
- Enh: Moved support css/js for older IE version into own AssetBundles (luke-)
- Enh: Moved CSRF Tag output to View renderHeader (luke-)
- Enh: Moved LayoutAddons widget from main layout to View endBody() method (luke-)
- Enh: Added PJax page loading (luke-)
- Enh: Refactored File module (luke-)
- Enh: Added yii2-imagine Extension (luke-)
- Enh: Use of blueimp image gallery (buddha)
- Enh: JS module system with build in logging/text/config features (buddha)
- Enh: JS core api under humhub namespace (buddha)
- Enh: Use of compressed assets (js,css) in production mode (buddha)
- Enh: Enhanced testability (buddha)
- Enh: Added administrative backend group permissions (buddha)
- Enh: Enhanced AccessControl filter with permission rules. (buddha)
- Enh: Splitted less files to facilitate theming. (buddha)
- Enh: Added user status bar for user feedback (buddha)
- Enh: Better UserFeedack (buttons/messages) / Replacement of old DataSaved widget (buddha)
- Enh: Overwrite default permission settings (buddha)
- Enh: SpaceChooser rewrite with following spaces and remote search (buddha)
- Enh: Modal widget rewrite.
- Enh: Enhanced Archived Space handling (buddha)
- Enh: Upload widget rewrite. (buddha)
- Enh: Picker widgets rewrite (UserPicker/SpacePicker/MultiselectDropdown). (buddha)
- Enh: Richtext widget rewrite. (buddha)
- Enh: Removed almost all inline JS blocks. (buddha)
- Enh: StreamAction now uses flexible StreamQuery Model. (buddha)
- Enh: Post markdown support. (buddha)
- Enh: Added 'live' module for push/pull messages to the frontend (luke-)
- Enh: Added asynchronous job queues (luke-)
- Enh: Changed minimum PHP version to 5.6
- Enh: Added possibility of global content (content w/o contentcontainer) (luke)
- Enh: Added new profile field type: checkbox (luke-)
- Enh: Refactored mail summaries activity module (luke-)
- Enh: Moved all static files (js, fonts, css) into own static folder @web-static (luke-)
