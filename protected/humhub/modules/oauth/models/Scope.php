<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\oauth\models;

/**
 * A scope a grant can hold. A module scope id starts with the module id and a colon.
 *
 * @since 1.20
 */
final readonly class Scope
{
    public function __construct(
        public string $id,
        public string $label,
    ) {
    }
}
