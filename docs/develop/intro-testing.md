# Testing

HumHub uses [Codeception](https://codeception.com/) (^5.0) for unit, functional and acceptance tests. The Codeception binary lives at `protected/vendor/bin/codecept` — Composer manages it, no global install needed.

## Test types

| Type           | Browser? | JS? | What it's good for                                                         |
|----------------|----------|-----|----------------------------------------------------------------------------|
| **Unit**       | no       | no  | Individual classes / services. Fastest. Default for component logic.       |
| **Functional** | no       | no  | Controllers, forms, access rules. Direct access to the Yii app context.    |
| **Acceptance** | yes      | yes | End-to-end through Chrome via Selenium. Slowest. Use for UI / JS coverage. |

See [Codeception's introduction](https://codeception.com/docs/01-Introduction) and the [Yii testing guide](https://www.yiiframework.com/doc/guide/2.0/en/test-overview).

## Setting up the test environment

### 1. Test database

```sql
CREATE DATABASE `humhub_test` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### 2. Database access

Configure the test connection in `protected/humhub/tests/config/common.php`:

```php
'components' => [
    'db' => [
        'dsn' => 'mysql:host=localhost;dbname=humhub_test',
        'username' => 'myUser',
        'password' => 'myPassword',
        'charset' => 'utf8',
    ],
]
```

### 3. Run migrations

```sh
cd protected/humhub/tests/codeception/bin
php yii migrate/up --includeModuleMigrations=1 --interactive=0
```

Repeat this whenever core or a module ships new migrations.

### 4. Install test environment

```sh
php yii installer/auto
```

### 5. `HUMHUB_PATH` (non-core modules only)

For module repositories outside the core tree, set `humhub_root` in `<module>/tests/config/test.php`:

```php
return [
    'humhub_root' => '/path/to/humhub',
];
```

## Test configuration

Suite configs are merged in this order — later entries override earlier ones:

1. `protected/humhub/tests/config/<suite>.php` (e.g. `functional.php`)
2. `<module>/tests/config/common.php`
3. `<module>/tests/config/<suite>.php`
4. `<module>/tests/config/env/<env>/common.php` *(if exists)*
5. `<module>/tests/config/env/<env>/<suite>.php` *(if exists)*

### Per-environment configuration

Run against a specific HumHub checkout via Codeception's `--env`:

```sh
codecept run functional --env master
```

Provide an env-specific config — e.g. `<module>/tests/config/env/master/test.php`:

```php
return [
    'humhub_root' => '/path/to/humhub-master',
];
```

A module's `test.php` must list every non-core module the tests rely on under `modules`, the module itself included.
The list is exact: before each test (an acceptance suite: before the suite), the listed modules are enabled and every
other non-core module is disabled, so a module enabled by an earlier suite does not run in later ones. Disabling only
deregisters the module; its tables and data stay, so enabling it again later does not run its migrations from scratch.
On a database shared by several checkouts, a suite run therefore disables the modules of a suite another checkout is
running at the same time (an acceptance suite, for example, loses its module under the running web server).

## Building tests

After adding or removing modules, rebuild Codeception's actor classes:

```sh
cd protected/humhub/tests
codecept build
```

Or pass `-b` to a `grunt test` run.

## Running tests

### All core tests

```sh
cd protected/humhub/tests
codecept run
```

Or via Grunt:

```sh
grunt test
```

### A single core module

```sh
cd protected/humhub/modules/user/tests
codecept run
```

Or:

```sh
grunt test --module=user
```

### A single suite, file or method

```sh
codecept run unit
codecept run unit FollowTest
codecept run unit FollowTest:testFollowUser
```

Equivalent Grunt invocations:

```sh
grunt test --module=user --suite=unit
grunt test --module=user --path=unit/FollowTest
grunt test --module=user --path=unit/FollowTest:testFollowUser
```

`grunt test` currently only handles core-module tests — for non-core modules, run `codecept` directly.

### Non-core modules

In your module's `tests/config/test.php`:

```php
return [
    'modules' => ['myModuleId'],
];
```

If the module sits outside `protected/humhub/modules/`, also extend the autoload path in `tests/config/common.php`:

```php
return [
    'params' => [
        'moduleAutoloadPaths' => ['/path/to/my/modules'],
    ],
];
```

## Acceptance tests

Acceptance tests drive Chrome through Selenium / `chromedriver`.

### 1. Install ChromeDriver + Selenium

Download a [chromedriver](https://chromedriver.chromium.org/downloads) matching your Chrome version and a [Selenium server](https://www.selenium.dev/downloads/).

Start Selenium with the driver path:

```sh
java -Dwebdriver.chrome.driver=/path/to/chromedriver -jar selenium-server.jar standalone
```

### 2. Start the test web server

The test suite hits `http://localhost:8080/`.

```sh
grunt test-server
```

Or directly:

```sh
php -S 127.0.0.1:8080 index-test.php
```

If another web server already exposes HumHub on port 8080, you can skip this — but you may need to adjust `test-entry-url` in `codeception.yml` and the `url` in `acceptance.suite.yml`.

### 3. Build production assets

Acceptance tests run against the production asset bundle. See [Build → Build production assets](intro-build.md#build-production-assets).

### 4. Run

```sh
codecept run acceptance
```

## Visual comparison of the CSS

The `visual` suite (`protected/humhub/tests/codeception/visual/VisualCest.php`) takes screenshots of a fixed set of pages with the default fixtures: the login page, dashboard, space, profile, the directories, account and administration pages, the opened menus of the top bar, and a few pages at phone width. The CI workflow `.github/workflows/css-visual.yml` takes them twice for a pull request that changes the SCSS - with the stylesheets of the base branch and with those of the pull request, everything else unchanged - and compares them pixel by pixel. The job summary lists the screenshots that differ; the `css-visual-diff` artifact contains all screenshots and, for each difference, the base, the changed version and the changed pixels in red side by side. The workflow does not fail on differences: an intended change of the look shows up there as well. A refactoring of the SCSS should come out with all screenshots identical.

The suite is skipped unless `HUMHUB_VISUAL` names the folder under `codeception/_output/visual/` to write to. Locally, with the test server and ChromeDriver or Selenium running as for the [acceptance tests](#acceptance-tests):

```sh
cd protected/humhub/tests
HUMHUB_VISUAL=base php ../../vendor/bin/codecept run visual
# change the SCSS, then let the theme be compiled anew
rm -f ../../../public/assets/tests/*/resources/css/theme.css
HUMHUB_VISUAL=changed php ../../vendor/bin/codecept run visual
python3 ../../../.github/scripts/visual-diff.py codeception/_output/visual/base codeception/_output/visual/changed codeception/_output/visual/diff
```

The comparison needs Python with [Pillow](https://pypi.org/project/pillow/). To cover another page, add it to `VisualCest::takeScreenshots()`. `HUMHUB_VISUAL_THEME=<name>` takes the screenshots with another theme, e.g. of a module (enable the module first); a menu the theme does not have is left out.

A module that provides a theme compares its theme the same way, by calling the workflow of the core. The module is checked out into the core (`develop` by default, `core-ref`), and the `themes` folder of the pull request's base and head is compared:

```yaml
# .github/workflows/css-visual.yml of the module
name: CSS Visual Comparison
on:
    pull_request:
        paths:
            - 'themes/**'
jobs:
    compare:
        strategy:
            matrix:
                theme: [enterprise, enterprise-white]
        uses: humhub/humhub/.github/workflows/css-visual.yml@develop
        with:
            module: enterprise-theme
            theme: ${{ matrix.theme }}
```

## Accessibility checks

The `a11y` suite (`protected/humhub/tests/codeception/a11y/A11yCest.php`) checks a fixed set of pages with [axe-core](https://github.com/dequelabs/axe-core) (an npm dev dependency, nothing of it is shipped) against WCAG 2.2 A/AA: the login page, dashboard, space, profile, the directories, account and administration pages, the opened menus of the top bar and two pages at phone width, each in the light and the dark colour mode, with and without high contrast. It writes `codeception/_output/a11y/report.json` and `summary.md`; the CI workflow `.github/workflows/a11y.yml` runs it for a pull request that changes the core and puts the summary into the job summary.

A violation listed in `a11y/known.php` (rule, a part of the element's selector, the planned fix, optionally the modes) is reported as known, every other one as new. `HUMHUB_A11Y=report` only reports, `HUMHUB_A11Y=fail` fails on a new violation; the workflow reports for now and is to fail from the next release cycle on. A fix removes its entry from the list. Locally, with the test server and ChromeDriver or Selenium running as for the [acceptance tests](#acceptance-tests):

```sh
cd protected/humhub/tests
HUMHUB_A11Y=report php ../../vendor/bin/codecept run a11y
cat codeception/_output/a11y/summary.md
```

`HUMHUB_A11Y_PAGES` adds pages (comma-separated paths), `HUMHUB_A11Y_THEME` takes another theme. A module checks its pages by calling the workflow of the core; the module is checked out into the core (`develop` by default, `core-ref`) and enabled:

```yaml
# .github/workflows/a11y.yml of the module
name: Accessibility Checks
on:
    pull_request:
jobs:
    check:
        uses: humhub/humhub/.github/workflows/a11y.yml@develop
        with:
            module: calendar
            pages: /calendar/global/index
```

## Linting the SCSS

[Stylelint](https://stylelint.io/) checks the core's SCSS with the correctness rules of `stylelint-config-recommended-scss` (`.stylelintrc.json`), in CI by `.github/workflows/stylelint.yml`:

```sh
npm run lint:scss
```
