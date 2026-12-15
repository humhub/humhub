<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\file\libs;

use humhub\modules\file\models\File;
use humhub\modules\user\models\Group;
use humhub\modules\user\models\User;
use Yii;

/**
 * The file storage a user may use and uses, see docs/develop/concept-file-quota.md
 *
 * ```php
 * $quota = new FileQuota($user);
 * if (!$quota->allows($uploadedFile->size)) {
 *     // refuse
 * }
 * ```
 *
 * @since 1.20
 */
class FileQuota
{
    /**
     * The bytes of an MB of `group.file_quota`: decimal, as the formatter shows sizes
     */
    public const MB = 1000 * 1000;

    private ?int $limit = null;

    public function __construct(private readonly User $user)
    {
    }

    /**
     * The limit in bytes, 0 = unlimited: the highest `file_quota` of the user's groups and their parent groups, `0`
     * if one of them has none. A user without a group gets the quota of the default group.
     */
    public function getLimit(): int
    {
        if ($this->limit !== null) {
            return $this->limit;
        }

        $groups = $this->user->groups;

        $parentIds = array_filter(array_map(static fn(Group $group) => $group->parent_group_id, $groups));
        if ($parentIds !== []) {
            $groups = array_merge($groups, Group::findAll(['id' => $parentIds]));
        }

        if ($groups === []) {
            $defaultGroup = Yii::$app->getModule('user')->getDefaultGroup();
            $groups = $defaultGroup !== null ? [$defaultGroup] : [];
        }

        $quotas = array_map(static fn(Group $group): int => (int)$group->file_quota, $groups);

        return $this->limit = ($quotas === [] || in_array(0, $quotas, true)) ? 0 : max($quotas) * self::MB;
    }

    /**
     * The bytes of all files the user created, with their variants
     */
    public function getUsage(): int
    {
        return (int)File::find()->where(['created_by' => $this->user->id])->sum('total_size');
    }

    /**
     * Whether the user may store another `$size` bytes
     */
    public function allows(int $size): bool
    {
        $limit = $this->getLimit();

        return $limit === 0 || $this->getUsage() + $size <= $limit;
    }
}
