<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2017 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\queue\interfaces;

use yii\queue\Job;

/**
 * @inheritdoc
 * @see Job
 * @since 1.3
 * @author Luke
 */
interface JobInterface extends Job
{
}
