<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2018 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 *
 */

namespace humhub\modules\content\helpers;

use humhub\modules\content\components\ContentContainerActiveRecord;
use humhub\modules\space\models\Space;
use humhub\modules\user\models\User;
use yii\helpers\Url;

class StreamHelper
{
    public static function createDashboardUrl(array $options = []): string
    {
        return Url::to(['/dashboard/dashboard'] + $options);
    }

    /**
     * @param ContentContainerActiveRecord $container
     * @param array $options
     * @param bool|string $scheme absolute URL (`true`, or the scheme) instead of a relative one, since 1.20
     * @since 1.3
     */
    public static function createUrl(ContentContainerActiveRecord $container, $options = [], $scheme = false)
    {
        if ($container instanceof Space) {
            return $container->createUrl('/space/space/home', $options, $scheme);
        } elseif ($container instanceof User) {
            return $container->createUrl('/user/profile/home', $options, $scheme);
        }
    }
}
