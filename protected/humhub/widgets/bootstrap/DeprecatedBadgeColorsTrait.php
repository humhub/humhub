<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\widgets\bootstrap;

/**
 * The Bootstrap colours a badge no longer has: a badge says what it means, `neutral()`, `success()`, `info()`,
 * `warning()` or `danger()` (docs/ui/badges.md). Each of these renders the neutral badge.
 *
 * @since 1.20
 * @see Badge
 */
trait DeprecatedBadgeColorsTrait
{
    abstract public static function neutral(?string $label = null): static;

    /**
     * @deprecated since 1.20, use {@see Badge::neutral()} or the tone the badge means
     */
    public static function primary(?string $label = null): static
    {
        return static::neutral($label);
    }

    /**
     * @deprecated since 1.20, use {@see Badge::neutral()}
     */
    public static function secondary(?string $label = null): static
    {
        return static::neutral($label);
    }

    /**
     * @deprecated since 1.20, use {@see Badge::neutral()} or the tone the badge means
     */
    public static function accent(?string $label = null): static
    {
        return static::neutral($label);
    }

    /**
     * @deprecated since 1.20, use {@see Badge::neutral()}
     */
    public static function light(?string $label = null): static
    {
        return static::neutral($label);
    }

    /**
     * @deprecated since 1.20, use {@see Badge::neutral()}
     */
    public static function dark(?string $label = null): static
    {
        return static::neutral($label);
    }
}
