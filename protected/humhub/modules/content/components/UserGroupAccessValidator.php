<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2017 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 *
 */

namespace humhub\modules\content\components;

use Yii;
use humhub\components\access\ActionAccessValidator;
use humhub\modules\admin\permissions\ManageSpaces;
use humhub\modules\space\models\Space;
use humhub\modules\user\components\PermissionManager;
use humhub\modules\user\models\User;
use yii\base\InvalidArgumentException;

class UserGroupAccessValidator extends ActionAccessValidator
{
    public $name = 'userGroup';

    /**
     * @var ContentContainerActiveRecord
     */
    public $contentContainer;

    public $strict = false;

    private array $spaceGroupLevel = [
        Space::USERGROUP_GUEST,
        Space::USERGROUP_USER,
        Space::USERGROUP_MEMBER,
        Space::USERGROUP_MODERATOR,
        Space::USERGROUP_ADMIN,
        Space::USERGROUP_OWNER,
    ];

    private array $profileGroupLevel = [
        User::USERGROUP_GUEST,
        User::USERGROUP_USER,
        User::USERGROUP_FRIEND,
        User::USERGROUP_SELF,
    ];

    protected function validate($rule)
    {
        if ($this->globalPermissionCheck()) {
            return true;
        }

        if (isset($rule[$this->name]) && !empty($rule[$this->name])) {
            $allowedGroups = is_string($rule[$this->name]) ? [$rule[$this->name]] : $rule[$this->name];
            $userGroup = $this->contentContainer->getUserGroup($this->access->user);

            if (isset($rule['strict']) && $rule['strict'] == true) {
                return in_array($userGroup, $allowedGroups);
            }

            // getUserGroupLevel() ranks unknown groups highest, which is intended for the
            // allowed groups of a rule but must never grant access to an unknown user group.
            if (!in_array($userGroup, $this->getUserGroupLevels(), true)) {
                return false;
            }

            foreach ($allowedGroups as $allowedUserGroup) {
                if ($this->getUserGroupLevel($userGroup) >= $this->getUserGroupLevel($allowedUserGroup)) {
                    return true;
                }
            }

            return false;
        }

        throw new InvalidArgumentException('Invalid userGroup rule provided for action ' . $this->access->action);
    }

    /**
     * Checks if the current user has the default permission to access contentcontainer related actions.
     *
     * @return bool
     */
    protected function globalPermissionCheck()
    {
        if (!$this->access->user) {
            return false;
        }

        $userPermissionManager = new PermissionManager(['subject' => $this->access->user]);
        return $this->access->user->isSystemAdmin()
            || ($this->contentContainer instanceof Space && $userPermissionManager->can(ManageSpaces::class));
    }

    public function getUserGroupLevel($userGroup)
    {
        $userGroupLevelArr = $this->getUserGroupLevels();

        if (!in_array($userGroup, $userGroupLevelArr, true)) {
            return PHP_INT_MAX;
        }

        return array_search($userGroup, $userGroupLevelArr, true);
    }

    /**
     * Returns the known user groups of the current content container, ordered by level.
     *
     * @return string[]
     * @since 1.18.5
     */
    public function getUserGroupLevels(): array
    {
        return ($this->contentContainer instanceof Space) ? $this->spaceGroupLevel : $this->profileGroupLevel;
    }

    protected function extractActions($rule)
    {
        $actions = null;

        if (isset($rule['actions'])) {
            $actions = $rule['actions'];
        }

        return $actions;
    }

    public function getReason()
    {
        return Yii::t('error', 'You are not permitted to access this section.');
    }
}
