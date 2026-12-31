# Coding Standards

HumHub follows [PSR-12](https://www.php-fig.org/psr/psr-12/) (extending [PSR-1](https://www.php-fig.org/psr/psr-1/)), with a few additional rules borrowed from the [Yii core code style](https://github.com/yiisoft/yii2/blob/master/docs/internals/core-code-style.md).

The configuration is checked into the repository:

- [`.php-cs-fixer.php`](../../.php-cs-fixer.php) — PHP-CS-Fixer ruleset (extends `@PER-CS`)
- [`rector.php`](../../rector.php) — Rector rules, checked in CI
- [`phpstan.neon`](../../phpstan.neon) - PHPStan static analysis
- [`.editorconfig`](../../.editorconfig) — indentation, line endings, trailing whitespace

Run the formatter before submitting a pull request:

```sh
vendor/bin/php-cs-fixer fix
```

CI runs the same fixer in `--dry-run` mode and rejects PRs that diverge from the ruleset.

## Static analysis

CI also runs PHPStan. Run it locally with:

```sh
composer phpstan
```

There is no baseline: fix reported errors instead of ignoring them.

CI also runs Rector in `--dry-run` mode and fails when it would change code. Run it locally with:

```sh
composer rector -- --dry-run
```

Without `--dry-run`, Rector applies the changes. If a Rector rule and PHPStan disagree on some code, skip the rule for those paths in `rector.php` instead of changing the code back and forth.

## Strict types

New PHP files, tests included, start with `declare(strict_types=1);` right after the opening tag:

```php
<?php

declare(strict_types=1);

namespace humhub\modules\example\services;
```

Scalar arguments, return values and typed properties are then no longer converted: request
parameters and settings stay strings, and a numeric array key such as `'100'` is an int. Cast
such values where they are passed on, e.g. `(int)Yii::$app->request->get('id')`.

## API surface

Classes and methods are `final` wherever possible. What modules are meant to use or extend is
marked `@api`; everything else is `private` or marked `@internal`. `@api` elements are stable
across minor versions; changing them requires a deprecation period.

```php
/**
 * @api
 */
final readonly class Grouping
{
    /**
     * @api
     */
    public static function byContent(): self { /* ... */ }

    /**
     * @internal read by the core's GroupingService
     */
    public function getThreshold(): int { /* ... */ }

    private function with(string $column): self { /* ... */ }
}
```

## JavaScript

JavaScript code under `static/js/` follows the existing patterns — 4-space indent, no semicolons omitted, `humhub.module(...)` registration. There is no automated formatter for JS at the moment; match the surrounding file.

## Migrations

Core migrations must not load module classes — not even via `class_exists()` on
a stored `object_model`. They run during core upgrades while outdated module
versions are still installed. See [Core migrations](concept-models.md#core-migrations).

## Commit style

- Imperative subject ("Fix X" not "Fixed X" or "Fixes X")
- Subject line under ~70 characters
- Body explains *why* when it isn't obvious from the diff
