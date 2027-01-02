<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\tests\codeception\unit\components\access;

use humhub\components\access\DelegateAccessValidator;
use PHPUnit\Framework\Assert;
use yii\web\Controller;

class TestOwnerController extends Controller
{
    public function validateTestRule(array $rule, DelegateAccessValidator $access): bool
    {
        Assert::assertSame($this, $access->owner);
        if (!$rule['return']) {
            $access->code = 404;
            $access->reason = 'Not you again!';
            return false;
        }

        return true;
    }
}
