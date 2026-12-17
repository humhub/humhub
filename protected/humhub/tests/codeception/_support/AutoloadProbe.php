<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\tests\codeception\_support;

/**
 * A class that neither the application nor any test loads.
 *
 * Tests that a class name or a class constant taken from request input is never handed to the autoloader check that
 * this class is still not loaded afterwards. A class of the application could already be loaded by an earlier test
 * of the same run.
 *
 * @since 1.18.9
 */
class AutoloadProbe
{
    public const X = 1;
}
