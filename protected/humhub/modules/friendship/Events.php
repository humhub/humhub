<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2016 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\friendship;

use humhub\components\VueExtensions;
use humhub\events\VueExtensionsEvent;
use humhub\helpers\ControllerHelper;
use humhub\modules\friendship\assets\FriendshipVueAsset;
use humhub\widgets\menu\MenuLink;
use humhub\modules\user\widgets\AccountMenu;
use Yii;
use yii\base\BaseObject;
use yii\base\Event;

/**
 * Events provides callbacks for all defined module events.
 *
 * @author luke
 */
class Events extends BaseObject
{
    /**
     * Add friends navigation entry to account menu
     *
     * @param Event $event
     */
    public static function onAccountMenuInit($event): void
    {
        if (Yii::$app->getModule('friendship')->isFriendshipEnabled()) {
            /** @var AccountMenu $menu */
            $menu = $event->sender;

            $menu->addEntry(new MenuLink([
                'label' => Yii::t('FriendshipModule.base', 'Friends'),
                'url' => ['/friendship/manage'],
                'icon' => 'group',
                'sortOrder' => 600,
                'isActive' => ControllerHelper::isActivePath('friendship'),
            ]));
        }
    }

    /**
     * User cards (`UserCard`) on the page: the friendship action of their `user.card-actions` slot (the
     * entry `friendship`, `UserCardFriendshipAction`) is in the module's bundle — registered
     * also while the friendship system is off, when the action renders nothing.
     *
     * @since 1.20
     */
    public static function onVueExtensionsRegister(VueExtensionsEvent $event): void
    {
        if ($event->is(VueExtensions::USER_CARD)) {
            FriendshipVueAsset::register($event->view);
        }
    }
}
