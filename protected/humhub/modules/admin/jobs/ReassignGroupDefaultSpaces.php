<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2020 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\admin\jobs;

use humhub\modules\queue\ActiveJob;
use humhub\modules\queue\interfaces\ExclusiveJobInterface;
use humhub\modules\user\models\Group;
use humhub\modules\user\models\GroupSpace;
use humhub\modules\user\models\GroupUser;

/**
 * Reassign default spaces to all users
 *
 * @since 1.8
 */
class ReassignGroupDefaultSpaces extends ActiveJob implements ExclusiveJobInterface
{
    /**
     * @var int group id
     */
    public $groupId;

    /**
     * @var int[]|null ids of the default spaces to update, null for all default spaces of the group
     * @since 1.20
     */
    public $spaceIds;

    /**
     * @inheritDoc
     */
    public function run(): void
    {
        $group = Group::findOne(['id' => $this->groupId]);
        if ($group === null) {
            return;
        }

        $groupSpaces = $group->groupSpaces;
        if ($this->spaceIds !== null) {
            $groupSpaces = array_filter($groupSpaces, fn(GroupSpace $groupSpace): bool => in_array($groupSpace->space_id, $this->spaceIds));
        }

        foreach ($group->getAllGroupUsers()->each() as $groupUser) {
            /** @var GroupUser $groupUser */
            foreach ($groupSpaces as $groupSpace) {
                $groupSpace->space->addMember($groupUser->user_id);
            }
        }
    }

    public function getExclusiveJobId()
    {
        if ($this->spaceIds !== null) {
            // Must neither replace nor be replaced by a job for all default spaces (the id has max. 50 characters)
            $spaceIds = $this->spaceIds;
            sort($spaceIds);
            return 'admin.reassign-default-spaces-' . substr(md5($this->groupId . ':' . implode(',', $spaceIds)), 0, 16);
        }

        return 'admin.reassign-default-spaces-for-group-id-' . $this->groupId;
    }
}
