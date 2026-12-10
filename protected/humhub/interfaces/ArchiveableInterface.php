<?php

declare(strict_types=1);

/*
 * @link      https://www.humhub.org/
 * @copyright Copyright (c) 2023 HumHub GmbH & Co. KG
 * @license   https://www.humhub.com/licences
 */

namespace humhub\interfaces;

use humhub\modules\user\models\User;

/**
 * Deletable Interface
 * @since 1.16
 */
interface ArchiveableInterface
{
    /**
     * Checks if the given user can edit/create this element.
     *
     * @param User|int|string|null $user user instance or user id
     */
    public function canArchive($user = null): bool;

    /**
     * Archive this object
     */
    public function archive(): bool;

    /**
     * Unarchive this object
     */
    public function unarchive(): bool;
}
