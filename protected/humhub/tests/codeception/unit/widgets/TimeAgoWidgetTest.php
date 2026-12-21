<?php

declare(strict_types=1);

namespace humhub\tests\codeception\unit\models;

use DateTime;
use humhub\widgets\TimeAgo;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;

class TimeAgoWidgetTest extends HumHubDbTestCase
{
    public function _before(): void
    {
        Yii::$app->params['formatter']['timeAgoStatic'] = false;
        Yii::$app->params['formatter']['timeAgoBefore'] = 172800;
        Yii::$app->params['formatter']['timeAgoHideTimeAfter'] = 259200;
    }

    // DateTime::createFromFormat("Y-m-d H:i:s", $timestamp)

    public function testDefaultSettingsTimeAgoBeforeActiveInIntveral(): void
    {
        // TS within default timAgoBefore interval (172800 s)
        $ts = time() - 60;
        $result = TimeAgo::widget(['timestamp' => $ts]);
        $this->assertTimeAgoActive($result);
    }

    public function testOverwriteDefaultTimeAgoBefore(): void
    {
        // TS outside of overwritten ts (50 s)
        $ts = time() - 60;
        $result = TimeAgo::widget(['timestamp' => $ts, 'timeAgoBefore' => 50]);
        $this->assertTimeAgoNotActive($result);
    }

    public function testDeactivateTimeAgoBeforeInWidget(): void
    {
        // TS outside of default but overwritten
        $ts = time() - (172800 + 10);
        $result = TimeAgo::widget(['timestamp' => $ts, 'timeAgoBefore' => false]);
        $this->assertTimeAgoActive($result);
    }

    public function testActivateDefaultTimeAgoStatic(): void
    {
        Yii::$app->params['formatter']['timeAgoStatic'] = true;
        $ts = time() - (172800 + 10);
        $result = TimeAgo::widget(['timestamp' => $ts]);
        $this->assertTimeAgoNotActive($result);
    }

    public function testActivateTimeAgoStaticInWidget(): void
    {
        Yii::$app->params['formatter']['timeAgoStatic'] = false;
        $ts = time() - (172800 + 10);
        $result = TimeAgo::widget(['timestamp' => $ts, 'staticTimeAgo' => true]);
        $this->assertTimeAgoNotActive($result);
    }

    public function testDefaultSettingsTimeAgoBeforeActiveOutOfInterval(): void
    {
        // TS outside of default timAgoBefore (172800 s)
        $ts = time() - (172800 + 10);
        $result = TimeAgo::widget(['timestamp' => $ts]);
        $this->assertTimeAgoNotActive($result);
    }

    public function testDefaultSettingsTimeAgoBeforeNotActiveOutOfInterval(): void
    {
        // TS outside of default 172800 but default deactivated
        Yii::$app->params['formatter']['timeAgoBefore'] = false;
        $ts = time() - (172800 + 10);
        $result = TimeAgo::widget(['timestamp' => $ts]);
        $this->assertTimeAgoActive($result);
    }

    public function testHideTimeAfterMatches(): void
    {
        // TS outside of default 172800 but default deactivated
        $ts = DateTime::createFromFormat('Y-m-d H:i:s', '2018-10-12 12:00:00')->getTimestamp();
        $result = TimeAgo::widget(['timestamp' => $ts]);
        $this->assertStringContainsString('Oct 12, 2018</time>', $result);
    }

    public function testHideTimeAfterNotMatches(): void
    {
        // TS outside of default 172800 but default deactivated
        $ts = (new DateTime())->setTime(12, 00, 00)->getTimestamp();
        $result = TimeAgo::widget(['timestamp' => $ts, 'timeAgoBefore' => 1]);
        $this->assertStringContainsString('12:00 PM</time>', $result);
    }

    public function testHideTimeAfterDeactivated(): void
    {
        // TS outside of default 172800 but default deactivated
        $ts = DateTime::createFromFormat('Y-m-d H:i:s', '2018-10-12 12:00:00')->getTimestamp();
        $result = TimeAgo::widget(['timestamp' => $ts, 'hideTimeAfter' => false]);
        $this->assertStringContainsString('Oct 12, 2018 - 12:00 PM</time>', $result);
    }

    private function assertTimeAgoActive($result): void
    {
        $this->assertStringContainsString('data-ui-addition="timeago"', $result);
    }

    private function assertTimeAgoNotActive($result): void
    {
        $this->assertStringNotContainsString('data-ui-addition="timeago"', $result);
    }

}
