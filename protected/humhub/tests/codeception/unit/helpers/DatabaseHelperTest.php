<?php

/*
 * @link      https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license   https://www.humhub.com/licences
 */

/**
 * @noinspection PhpIllegalPsrClassPathInspection
 */

declare(strict_types=1);

namespace humhub\tests\codeception\unit\helpers;

use Codeception\Test\Unit;
use humhub\helpers\DatabaseHelper;
use yii\db\Exception;

class DatabaseHelperTest extends Unit
{
    public function testHtmlMessageIsEncoded(): void
    {
        // The message of a failed query contains the executed SQL, including the bound request values
        $message = "SQLSTATE[42000]: Syntax error\nThe SQL being executed was: SELECT 1 WHERE x = '<img src=x onerror=alert(1)>'";

        // handleConnectionErrors() handles only the first exception of a request, so it is called only once here
        ob_start();
        $txtMessage = DatabaseHelper::handleConnectionErrors(new Exception($message), true, false);
        $htmlMessage = ob_get_clean();

        $this->assertStringContainsString($message, $txtMessage);
        $this->assertStringContainsString('<h1>Invalid database configuration</h1>', $htmlMessage);
        $this->assertStringNotContainsString('<img', $htmlMessage);
        $this->assertStringContainsString('&lt;img src=x onerror=alert(1)&gt;', $htmlMessage);
    }
}
