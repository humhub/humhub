<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\admin\widgets;

use humhub\helpers\ControllerHelper;
use humhub\modules\user\models\User;
use humhub\widgets\menu\MenuLink;
use humhub\widgets\menu\PillTabs;
use Yii;

/**
 * The pills of the card "Edit user" in the administration: Account and Profile
 *
 * Both are pages of the action `admin/user/edit`, the profile with `?tab=profile`. Modules add pills on `EVENT_INIT`
 * with sort orders from 1000.
 *
 * @since 1.20
 */
class UserEditMenu extends PillTabs
{
    public const TAB_ACCOUNT = 'account';
    public const TAB_PROFILE = 'profile';

    /**
     * @inheritdoc
     */
    public string $variant = self::VARIANT_SECONDARY;

    /**
     * @var User the edited user
     */
    public User $user;

    /**
     * @var bool whether the pill "Profile" is shown: the user has profile fields, and the current user may edit them
     */
    public bool $showProfile = true;

    /**
     * @inheritdoc
     */
    public function init(): void
    {
        $isEdit = ControllerHelper::isActivePath('admin', 'user', 'edit');
        $tab = Yii::$app->request->get('tab', self::TAB_ACCOUNT);

        $this->addEntry(new MenuLink([
            'label' => Yii::t('AdminModule.user', 'Account'),
            'url' => ['/admin/user/edit', 'id' => $this->user->id],
            'sortOrder' => 100,
            'isActive' => $isEdit && $tab === self::TAB_ACCOUNT,
        ]));

        if ($this->showProfile) {
            $this->addEntry(new MenuLink([
                'label' => Yii::t('AdminModule.user', 'Profile'),
                'url' => ['/admin/user/edit', 'id' => $this->user->id, 'tab' => self::TAB_PROFILE],
                'sortOrder' => 200,
                'isActive' => $isEdit && $tab === self::TAB_PROFILE,
            ]));
        }

        parent::init();
    }
}
