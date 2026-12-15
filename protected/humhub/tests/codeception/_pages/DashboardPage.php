<?php

declare(strict_types=1);

namespace tests\codeception\_pages;

use tests\codeception\_support\BasePage;

/**
 * Represents login page
 * @property \AcceptanceTester|\FunctionalTester $actor
 */
class DashboardPage extends BasePage
{
    public $route = 'dashboard/dashboard';

}
