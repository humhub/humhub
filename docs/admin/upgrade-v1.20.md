# Upgrading to HumHub 1.20 — notes for system administrators

1.20 moves everything the web server should serve into a `public/` directory. This page covers what
that means for your server configuration, and the configuration changes that come with the release.
Nothing here is about the database or the application update itself.

## What changed

```
<installation directory>/
├── public/          ← the new document root
│   ├── index.php    ← the entry script
│   ├── .htaccess
│   ├── robots.txt
│   └── assets/      ← published assets, must be writable
├── index.php        ← deprecated, still works
├── .htaccess        ← maps everything into public/
├── config/          ← your configuration, moved up out of protected/
├── protected/       ┐
├── uploads/         ├ no longer meant to be reachable over the web
├── themes/          ┘
└── composer.json, .env, docs/, node_modules/ …
```

Before 1.20 the document root was the installation directory, which meant `.env`, `protected/`,
`composer.json` and your uploads were only kept out of reach by `.htaccess` rules. On nginx, where
those rules do not apply, they were reachable outright. Serving from `public/` removes the whole
class of problem: what is not in that directory has no URL.

## Pick the situation that matches your host

### You control the web server configuration

Point the document root at `public/` and you are done.

**Apache**

```apache
<VirtualHost *:443>
    ServerName example.com
    DocumentRoot /var/www/humhub/public

    <Directory /var/www/humhub/public>
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

`AllowOverride All` lets `public/.htaccess` do the URL rewriting. If you prefer to keep `.htaccess`
disabled, move its rewrite rules into the `<Directory>` block.

**nginx**

```nginx
server {
    listen 443 ssl;
    server_name example.com;

    root /var/www/humhub/public;
    index index.php;

    location / {
        try_files $uri $uri/ /index.php$is_args$args;
    }

    location ~ \.php$ {
        include fastcgi_params;
        fastcgi_pass unix:/run/php/php8.2-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
    }
}
```

Only the `root` line changes — it used to point at the installation directory. The `try_files` rule
is unchanged. **Do not leave the old `root` in place**: on nginx nothing else protects `.env` and
`protected/`.

### Your hosting panel lets you choose a document root per domain

Plesk, cPanel and DirectAdmin can all point a domain at a subdirectory. Set it to
`<installation directory>/public`. Same result as above.

### The document root is fixed (typical shared hosting)

Leave everything where it is. The `.htaccess` shipped in the installation directory maps every
request into `public/`:

```apache
RewriteRule ^\.well-known/ - [L]
RewriteRule ^public/ - [L]
RewriteRule ^(.*)$ public/$1 [L]
```

Nothing beside `public/` can be requested any more, so `.env`, `protected/` and `uploads/` are out
of reach even though they sit in the document root. URLs stay clean — visitors never see `/public`
in the address bar — and a subdirectory installation (`example.com/humhub/`) works without further
configuration.

This needs Apache with `mod_rewrite`. Without it nothing is mapped and the site falls back to the
deprecated entry script described below.

### None of the above

The `index.php` in the installation directory still serves the site, without a redirect. It is
deprecated, will be removed in a future version, and while it is in use your installation directory
is served by the web server — which is what you want to get away from. Assets are loaded from
`/public/assets/…` in this mode.

The shipped rules still keep `.env`, `composer.json`, dot directories like `.git` and the whole
`protected/` and `uploads/` trees out of reach without `mod_rewrite` — each of those two directories
carries its own `.htaccess`, which is the only way to protect a directory from a parent `.htaccess`
(`<FilesMatch>` matches file names, not directories, and `<Directory>` is not allowed there). What
stays readable is the rest of the installation directory: `README.md`, `CHANGELOG.md`, `docs/`,
`node_modules/` and `themes/`. That is why HumHub reports this situation as an error rather than a
warning.

## What HumHub reports

*Administration → Information → Prerequisites* gains two entries under **Web server**:

| Entry | Meaning |
|---|---|
| Entry script — OK | The site is served through `public/index.php`. |
| Entry script — warning | The deprecated `index.php` in the installation directory is in use. |
| Document root — OK | The installation directory is not reachable over the web. |
| Document root — error | It is reachable. Move the document root, or let the `.htaccess` map requests. |
| Document root — warning | HumHub could not check, because the installation cannot reach itself over HTTP (split-horizon DNS, container networking). Verify by hand that the installation directory is not served. |
| Configuration — OK | Nothing is left in the old configuration directory. |
| Configuration — warning | `protected/config/` still holds configuration. It names the files; see the next section. |

The two document-root findings also appear in the incomplete-setup panel on the admin dashboard.
The configuration one does not — it is a move you can take your time with.

The document-root check asks the site over HTTP for a file that only exists in the installation
directory. It only does so when the site is reached under a `/public` path segment — for a properly
served installation it makes no request at all. The result is cached for an hour.

## Things to watch after the update

**`.htaccess` is now shipped, not a template.** Both `.htaccess.dist` files are gone; `.htaccess`
and `public/.htaccess` are part of the release. There is no renaming step any more — and forgetting
it can no longer leave your installation directory exposed. The flip side: if you had edited your
`.htaccess`, copying the new release over your installation replaces it. Host-specific
configuration — HTTPS redirects, caching headers, IP restrictions — belongs in the virtual host,
where updates cannot touch it. A subdirectory installation no longer needs `RewriteBase`; the rules
derive it.

**`uploads/` is now refused outright.** It gained an `.htaccess` of its own, like `protected/`
already had. Nothing there was ever served directly — what is meant to be public, profile images and
the site icon, is published into `public/assets/` on demand — so this only closes a hole that the
old layout left open. If you have a rule of your own that serves anything from `uploads/`, it stops
working.

**Dot directories are now blocked for subdirectory installations too.** The previous rule was
anchored to the start of the URL path, so on an installation reached under `example.com/humhub/` a
request for `/humhub/.git/config` was served rather than refused. The rule now matches a dot segment
anywhere in the path, and sits outside the `mod_rewrite` block so it applies without that module.
If you run HumHub in a subdirectory, this is worth verifying after the update.

**`Options +FollowSymLinks`** is in both files, as it was in the `.dist` files before, because
`mod_rewrite` requires it inside `.htaccess`. A host that allows `.htaccess` overrides but not
`Options` answers every request with *500 Internal Server Error*. If that happens after the update,
remove that one line from both files and tell your host.

**The old `assets/` directory** in the installation directory is a leftover publish cache. Published
assets now live in `public/assets/`, which must be writable by the web server. The old directory can
be deleted; HumHub does not remove it for you.

**Asset URLs change** from `/assets/…` to `/public/assets/…` while the deprecated entry script is in
use. If you have a CDN or a caching proxy in front of HumHub, its rules may need the new path — one
more reason to move the document root instead.

**`.env` is read strictly.** A malformed `.env` file — for example a value with an opening quote but no
closing one, or a variable name that is not valid UTF-8 — now stops every web and console request with an
error that names the problem (e.g. *missing closing quote*). Before, the broken value and every line after
it were silently ignored, so settings below it never took effect. If HumHub does not start after the
update, check `.env` first. A UTF-8 byte order mark at the start of the file, which failed before, is now
accepted.

**`HUMHUB_PUBLIC_URL`** exists for layouts the automatic derivation cannot cover: the deprecated
entry script in use *and* `public/` not below it. Set it in `.env` to the URL `public/` is reachable
under. You almost certainly do not need it; Prerequisites tells you when you do.

## The configuration directory moved

Your local configuration now lives in `config/` in the installation directory, next to `.env`,
instead of in `protected/config/`. Same files, one level up and out of `protected/`:

```
<installation directory>/config/
├── common.example.php   ┐
├── web.example.php      ├ shipped with the release, copy one to drop the `.example`
├── console.example.php  ┘
├── common.php           ┐
├── web.php              ├ yours
├── console.php          ┘
├── dynamic.php          ← written by HumHub, moved for you
├── messages/            ← translation overrides
└── views/               ← view overrides
```

The three example files are new. They are commented-out starting points for the overrides most
installations end up making — URL rewriting, view overrides, a reverse proxy, a separate console
log. Copying one and removing the `.example` is all it takes.

**Nothing breaks if you do nothing.** `protected/config/` is still read, and the new directory is
merged on top of it, so you can move one file at a time. Support for the old location will be
removed in a later release.

**`dynamic.php` moves itself** during `php protected/yii migrate/up`. It is the file HumHub writes
your database credentials into, so leaving it behind would mean the installer and future updates
keep writing into a directory that is on its way out. If the move cannot happen — the new directory
is not writable, or a `dynamic.php` is already there — the migration says so and leaves your file
untouched.

**Move the rest yourself:**

```sh
cd <installation directory>
mv protected/config/common.php protected/config/web.php protected/config/console.php config/
mv protected/config/messages protected/config/views config/
```

Skip what you do not have; a stock installation only ever had the three empty files, and
Prerequisites tells you what is actually left.

**`messages/` and `views/` have to move.** Unlike the configuration files these two are *not* read
in the old location any more. Translation overrides and view overrides left in `protected/config/`
stop being applied, without an error — the Prerequisites entry is the only sign. The `@config` alias
you use to point at them from your configuration follows the new directory automatically.

**Updating with git?** `protected/config/common.php`, `web.php` and `console.php` were part of the
repository and are not any more, so the pull deletes them. If you edited one, git refuses to pull
until you deal with it — copy it to `config/` first, then `git checkout -- protected/config` and
pull again.

**Keeping data outside the installation directory?** Container images and similar setups can
point every directory that has to survive an update somewhere else through the environment,
without entry scripts or links of their own:

```sh
HUMHUB_ALIASES__CONFIG=/data/config        # configuration files, dynamic.php, messages/, views/
HUMHUB_ALIASES__LOGS=/data/logs            # app.log, by default in protected/runtime/logs
HUMHUB_ALIASES__THEMES=/data/themes        # custom themes
HUMHUB_CONFIG__COMPONENTS__FS__MOUNTS__DATA__PATH=/data/uploads
```

The `.env` file itself stays in the installation directory — it is where these variables are read
from — and so does `protected/config/` for as long as it is still read.

## Configuration changes

Three core modules were dissolved in 1.20: `stream` into `content`, `web` onto the response
component, and the last configurable part of `ui` into an application parameter. If you configured
any of them in `config/common.php` or `config/web.php`, the options have moved.

**A `modules` section for any of the three is ignored, without an error.** Nothing reads the
configuration of a module id that no longer exists — there is no message in the log, nothing in
Prerequisites, and the site keeps running. It simply runs with the defaults again. This is the one
kind of change on this page that gives you no feedback at all, so look at your configuration files
even if the site seems fine after the update.

### `stream` moved into `content`

The stream module had no controllers and no routes, and everything in it was content specific.
Move its options from the `stream` key to the `content` key; the option names themselves do not
change:

```php
// config/common.php — before
'modules' => [
    'stream' => [
        'showDeactivatedUserContent' => false,
        'streamSuppressLimit' => 4,
    ],
],

// after
'modules' => [
    'content' => [
        'showDeactivatedUserContent' => false,
        'streamSuppressLimit' => 4,
    ],
],
```

The five options concerned are `streamExcludes`, `streamSuppressQueryIgnore`,
`defaultStreamSuppressQueryIgnore`, `streamSuppressLimit` and `showDeactivatedUserContent`. Left
behind, a content type you had excluded from the stream reappears, `showDeactivatedUserContent`
returns to `true`, and the "Show more" grouping returns to two entries.

**A custom theme that overrides a stream view has to follow, and this one fails silently.** Themed
views are resolved by file path, so an override left at the old path is never applied again — no
error, no log entry, the stock view is rendered instead. Two files are affected:

| Before | After |
|---|---|
| `themes/<theme>/views/stream/widgets/views/wallStream.php` | `themes/<theme>/views/content/widgets/stream/views/wallStream.php` |
| `themes/<theme>/views/stream/widgets/views/wallStreamFilterNavigation.php` | `themes/<theme>/views/content/widgets/stream/views/wallStreamFilterNavigation.php` |

**The default stream sort order is migrated for you.** The value behind *Administration → Settings
→ Appearance → Default Stream Sort* was stored as a setting of the `stream` module and belongs to
`content` now. The update moves it; there is nothing to do. The sort order configured per space, and
its default under *Administration → Spaces → Settings*, were never stored under `stream` and are
untouched.

### `web` moved onto the response component

The security headers and the Content Security Policy are applied by the response component now, and
configured on it as a flat map of header name to value. The `csp` section with its per-directive
arrays, the separate `csp-report-only` section and the `nonce` switch are gone — not renamed, so a
policy expressed that way has to be rewritten as a header string:

```php
// config/web.php — before
'modules' => [
    'web' => [
        'security' => [
            'headers' => ['X-Frame-Options' => 'sameorigin'],
            'csp' => ['nonce' => true],
        ],
    ],
],

// after
'components' => [
    'response' => [
        'defaultHeaders' => [
            'X-Frame-Options' => 'sameorigin',
            'Content-Security-Policy' => "… script-src {{ nonce }} 'self' …",
        ],
    ],
],
```

The shipped defaults are in `protected/humhub/config/web.php` and are merged per header name, so
overriding one header leaves the others in place. Any header can be configured there, not only
security related ones, and entries are applied as defaults — a header an action set itself is left
alone.

Two placeholders are available in a value: `{{ nonce }}` is replaced with the nonce of the current
session, `{{ reportUri }}` with the URL of the report endpoint. **A header containing `{{ nonce }}`
is what turns nonce support on**; there is no separate switch any more, so the two can no longer
contradict each other. Violation reports are only logged when a header actually points at the
endpoint through `{{ reportUri }}`. For report-only mode, add `Content-Security-Policy-Report-Only`
to the same map — both header names are treated alike.

**The report endpoint moved** from `web/security-report` to `csp-report/index`. If you allowlisted
or monitored the old URL, update it.

**The policy now reaches every HTML response.** It used to be skipped on AJAX requests and, because
the error handler clears the response before rendering, on error pages. Whether a policy is sent is
decided by the response content type now: HTML documents get one, JSON and JavaScript do not. If a
module renders HTML from an AJAX action with an inline script, that script needs a nonce where it
previously needed none — worth a look at the browser console after the update.

**The automatic page reload on a CSP violation is gone.** It reloaded the page — losing unsaved
input — on any `script-src` violation. If your users saw sporadic reloads, that is what it was.

**Service worker support** is no longer `web.enableServiceWorker` but the `pwa.enabled` application
parameter:

```php
// config/common.php — after
'params' => ['pwa' => ['enabled' => false]],
```

### `ui`: the icon alias map became an application parameter

The map of semantic icon names lived on the ui module as `iconAlias` and is an application
parameter now. The defaults are unchanged and shipped in `protected/humhub/config/common.php`; a
name the map does not cover is still used as given.

```php
// config/common.php — before
'modules' => ['ui' => ['iconAlias' => ['edit' => 'pen']]],

// after
'params' => ['icon' => ['alias' => ['edit' => 'pen']]],
```

As an environment variable: `HUMHUB_CONFIG__PARAMS__ICON__ALIAS__EDIT=pen`.

### Icons: Tabler Icons replace Font Awesome

The icon font is Tabler Icons now; Font Awesome 4 is no longer shipped. Nothing changes for
installations that only use the shipped themes and modules — markup and icon names of older modules
keep rendering through a compatibility layer until 1.22.

Custom SCSS entered under *Administration → Appearance* and themes that style icons by
their Font Awesome class have to be adjusted: icons rendered by HumHub carry the class `ti` (and
`ti-<name>`) instead of `fa` (`fa-<name>`), so a rule such as `.panel-heading .fa { color: … }`
stops applying and becomes `.panel-heading .ti { color: … }`. Font Awesome glyphs placed by
`content: '\f0xx'` with `font-family: FontAwesome` need the Tabler codepoint and
`font-family: tabler-icons`, see https://tabler.io/icons.

## Apps and API access

1.20 brings an OAuth 2.0 server and personal access tokens: the HumHub app signs in through the
system browser, administrators can register clients for integrations, and users can create
tokens for scripts. The app and personal access tokens are allowed after the update; clients
stay off until you allow them under *Administration → Users → Settings → Apps & API Access*.
Users create tokens of their own only with the group permission *Create personal access
tokens*, which no group has by default; modules create tokens as passwords for devices (see
below). A white-label build of the app needs its app ID entered there. See
[Apps & API access](api-access.md).

## WebDAV

HumHub 1.20 serves the files of modules over WebDAV at `/dav/`: users connect them as a network
drive, with a password the module creates for the device in a dialog (a personal access
token). It is off while personal access tokens are not allowed. See
[Apps & API access](api-access.md#devices) for how it works and what the web server must pass
on.

## Rate limiting of the API

`/api/v2` is rate limited as of 1.20, by the OAuth scope of each action and per token (per user
for the platform's own frontend, per IP for guests). Defaults: reading 300 requests per minute
and 5000 per hour for tokens (600 and 10000 for the frontend), writing 60 and 1000 (120 and
2000). Refused requests answer `429` with a `Retry-After` header. Personal access tokens are
capped at 10 unexpired tokens per user (`maxPersonalAccessTokensPerUser`, 0 = unlimited; also
under *Apps & API Access*).

Override the policies in `config/common.php` or per environment variable, which takes the
policies as one JSON value, and switch the limiter off entirely if needed:

```sh
HUMHUB_CONFIG__COMPONENTS__RATE_LIMITER__POLICIES='{"token.*:read":{"burst":{"limit":600}},"session.*:read":false}'
HUMHUB_CONFIG__COMPONENTS__RATE_LIMITER__ENABLED=false
HUMHUB_CONFIG__MODULES__OAUTH__MAX_PERSONAL_ACCESS_TOKENS_PER_USER=10
```

**Use Redis on clusters.** With Redis as application cache (or a `redis` component) all nodes
count together. With other caches every node counts on its own, and under `DummyCache` nothing
is limited. Give the Redis connection a short `connectionTimeout` (e.g. `1`): if Redis is
unreachable, requests are not refused, but each attempt waits for the timeout, by default
PHP's `default_socket_timeout` of 60 seconds. After a failure, rate limiting pauses for 60
seconds.

**Behind a reverse proxy or load balancer, configure `trustedHosts`** of the request component.
Otherwise every guest request appears to come from the proxy and all guests share one budget.
Details: [Apps & API access — Rate limiting](api-access.md#rate-limiting), and for developers
[Rate limiting](../develop/concept-rate-limiting.md).

## Live updates with Mercure

If you use `humhub\modules\live\driver\MercurePushDriver`, HumHub 1.20 defaults to
Mercure 1.0. Upgrade the hub and replace its legacy JWT directives with a trusted
`issuer` block. In `config/common.php`, set these options under
`components.live.driver`:

| Option | Value |
| --- | --- |
| `protocolVersion` | `'1.0'` (default) or `'0.x'` for a legacy hub |
| `issuer` | The trusted issuer ID in the hub. Defaults to the origin of `hubUrl`. |
| `resourceIdentifier` | The hub's audience identifier. Defaults to `hubUrl`. |
| `hubUrl` | The public endpoint used by browsers. |
| `internalHubUrl` | The server-side endpoint if it differs from `hubUrl`. |
| `jwtKeyPublisher`, `jwtKeySubscriber` | The signing keys for the corresponding hub roles. |
| `caFile` | Optional CA bundle for the publisher when the hub uses a private HTTPS CA. |
| `groupSubscriberTopics` | Defaults to `false`. Set to `true` for a dedicated Mercure 1.0 hub to group subscriber topics when the exact matcher limit is exceeded. The bundled Docker hub enables it by default. |

With a separate internal listener, configure the same resource identifier on both
listeners or set it to the identifier expected by the publishing listener and
configure the public listener to accept it too. Both URLs use the same token
audience. For a hub on another origin, allow the HumHub origin and the
`Authorization` request header in its CORS configuration. The browser sends the
subscriber token as a Bearer header in both protocol modes.
Configure reverse proxies in front of the hub to accept large `Authorization`
headers, since the subscriber token grows with the number of subscribed topics.
The relevant settings are
[`large_client_header_buffers` in nginx](https://nginx.org/en/docs/http/ngx_http_core_module.html#large_client_header_buffers)
and [`LimitRequestFieldSize` in Apache](https://httpd.apache.org/docs/2.4/mod/core.html#limitrequestfieldsize).

Mercure 1.1.7 limits a token to 100 matchers, including exact topics, and 64 KiB
for the entire token. HumHub uses exact topics when they fit within the matcher
limit. With `groupSubscriberTopics` enabled, it groups container IDs into URL
patterns as needed, staying below 4,096 bytes per pattern and within 8 KiB
across patterns. Any remaining exact topics also count toward the matcher limit.
When all eligible topics cannot fit, HumHub keeps the user's own container first,
then memberships and friends, then follows, and logs a warning about omitted
topics. Live updates for those omitted topics are unavailable.

Enable grouping on a dedicated external hub where HumHub controls published
topic URLs. Leave it off on a shared hub, where other publishers may use topic
URLs that normalize to the same path.

To keep an external 0.x hub during the transition, set `protocolVersion` to
`'0.x'`. This setting is also required for a 1.0 hub running with
`protocol_version_compatibility 8` and configured with the legacy
`publisher_jwt` and `subscriber_jwt` directives. That configuration rejects 1.0
tokens for both publishing and subscribing. Switch the hub and HumHub to 1.0
together when ready. See the [Mercure upgrade guide](https://mercure.rocks/docs/UPGRADE).

## Notification settings

The notification settings of users and your defaults are converted on update. Those of the core
categories and of most modules carry over; a module whose former category id differed from the
module id loses its settings and starts from the default again. If users had switched module
notifications off, you may want to ask them to check their notification settings. Details:
[Notifications — Updating from 1.19](notifications.md#updating-from-119).

## Appearance

*Appearance* is a menu item of its own in the Administration now, with the tabs General (name,
default language and time zone, date format), Logo & Images, Theme, Dark Mode, Accessibility and
Custom SCSS. Pagination, display name, "My Spaces" sorting, stream order and post title moved to
*Settings → General*. All values carry over. The dark mode is experimental and off until you allow
it. Users find their language, time zone, editor, colour mode and the accessibility options (high
contrast, reduced motion, readable font) under *Account → Appearance & Accessibility*.

**Text on coloured buttons needs 4.5:1 now.** White text on a theme colour as a fill (a button, a
badge, the top bar) has to reach a contrast of 4.5:1, the WCAG AA level for normal text; before it
was 3:1. On a colour where white does not reach it, the text turns black. The default colours are
darkened just enough to keep white text, so nothing changes for an installation that uses them. If
you chose your own colours under *Administration → Appearance → Theme*, look at your buttons after
the update: a slightly darker colour keeps the text white. To bring back the former behaviour, add
this line under *Administration → Appearance → Custom SCSS*:

```scss
$min-contrast-ratio: 3;
```

White text then shows again from 3:1 on, which is below the AA level and may be flagged by
accessibility checks.

## Browsers and asset hosts

**HumHub 1.20 needs Chrome or Edge 111, Firefox 121 or Safari 16.4 or newer.** Parts of the
interface, such as the notification bell, the status messages and the data tables, are JavaScript
modules loaded through an import map; in older browsers they stay empty, and HumHub shows a notice
at the top of every page that asks to update the browser. Colours and some layouts need these
versions too. Devices that cannot be updated past iOS 15 (iPhone 6s and 7, the first iPhone SE) are
affected.

**An asset host has to allow CORS.** If the assets are served from another origin than the pages
(a CDN or an asset domain set as the asset manager's `baseUrl`), that host must send an
`Access-Control-Allow-Origin` header for them. Browsers load JavaScript modules with CORS: without
the header those parts of the interface stay empty, and only the browser console says why (a
request blocked "by CORS policy"). Assets served by HumHub itself need nothing. On nginx, for
example:

```nginx
location /assets/ {
    add_header Access-Control-Allow-Origin "https://humhub.example.com";
}
```

## Modules

Module code that used the `@webroot` alias may need updating — it now resolves to `public/`, and the
new `@root` alias names the installation directory. Marketplace modules compatible with 1.20 have
this handled; see `docs/develop/module-migrate-1.20.md` for custom modules.
