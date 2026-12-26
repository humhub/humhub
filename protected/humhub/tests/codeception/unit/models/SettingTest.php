<?php

/*
 * @link      https://www.humhub.org/
 * @copyright Copyright (c) 2023 HumHub GmbH & Co. KG
 * @license   https://www.humhub.com/licences
 */

declare(strict_types=1);

namespace humhub\tests\codeception\unit\models;

use humhub\models\Setting;
use humhub\tests\codeception\unit\components\SettingActiveRecordTest;

class SettingTest extends SettingActiveRecordTest
{
    protected $fixtureConfig = ['default'];

    public function testGetCacheKeyFormat(): void
    {
        /** @noinspection PhpClassConstantAccessedViaChildClassInspection */
        $this->assertSame('settings-%s', Setting::CACHE_KEY_FORMAT, 'Cache key format changed!');
    }

    public function testGetCacheKeyFields(): void
    {
        /** @noinspection PhpClassConstantAccessedViaChildClassInspection */
        $this->assertSame(['module_id'], Setting::CACHE_KEY_FIELDS, 'Cache key format changed!');
    }

    public function testDeleteAll(): void
    {
        $settingBefore = Setting::findAll(['module_id' => 'base', 'name' => 'testSetting']);
        $this->assertNotEmpty($settingBefore, "Setting 'testSetting' for 'base' not found.");

        Setting::deleteAll(['module_id' => 'base', 'name' => 'testSetting']);

        $settingAfter = Setting::findAll(['module_id' => 'base', 'name' => 'testSetting']);
        $this->assertCount(0, $settingAfter, "Setting 'testSetting' for 'base' was not deleted.");
    }
}
