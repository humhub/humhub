<?php

declare(strict_types=1);

/*
 * @link      https://www.humhub.org/
 * @copyright Copyright (c) 2023 HumHub GmbH & Co. KG
 * @license   https://www.humhub.com/licences
 */

namespace humhub\tests\codeception\unit\components;

use humhub\components\SettingActiveRecord;
use humhub\models\Setting;
use tests\codeception\_support\HumHubDbTestCase;
use yii\base\InvalidCallException;

class SettingActiveRecordTest extends HumHubDbTestCase
{
    public function testGetCacheKeyFormat(): void
    {
        $this->assertSame('settings-%s', SettingActiveRecord::CACHE_KEY_FORMAT, "Cache key format changed!");
    }

    public function testGetCacheKeyFields(): void
    {
        $this->assertSame(['module_id'], SettingActiveRecord::CACHE_KEY_FIELDS, "Cache key format changed!");
    }

    public function testGetCacheKey(): void
    {
        $cacheKey = Setting::getCacheKey('test');
        $this->assertSame('settings-test', $cacheKey, "Cache key malformed!");

        $cacheKey = Setting::getCacheKey('test', 'more');
        $this->assertSame('settings-test', $cacheKey, "Cache key malformed!");
    }

    public function testDeleteAll(): void
    {
        $this->expectException(InvalidCallException::class);
        $this->expectExceptionMessageRegExp(sprintf('@%s@', str_replace('\\', '\\\\', SettingActiveRecord::class)));

        SettingActiveRecord::deleteAll();
    }
}
