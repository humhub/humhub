<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2017 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\queue;

use humhub\components\Module as BaseModule;

/**
 * Queue base module
 *
 * @author Lucas Bartholemy <lucas@bartholemy.com>
 * @since 1.3
 */
class Module extends BaseModule
{
    /**
     * @var int default ttr for Long Running Jobs
     *
     * @since 1.15
     */
    public $longRunningJobTtr = 60 * 60;
}
