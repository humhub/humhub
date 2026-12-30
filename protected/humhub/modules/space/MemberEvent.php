<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2017 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\space;

use humhub\modules\space\models\Space;
use humhub\modules\user\models\User;
use yii\base\Event;

/**
 * @since 1.2
 * @author Luke
 */
class MemberEvent extends Event
{
    /**
     * @var Space
     */
    public $space;

    /**
     * @var User
     */
    public $user;

}
