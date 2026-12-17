<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\tests\codeception\unit\libs;

use humhub\libs\EmojiMap;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;
use yii\caching\DummyCache;

class EmojiMapTest extends HumHubDbTestCase
{
    public function testDataIsLoadedOnceWithoutRuntimeCache()
    {
        // Like in console applications, e.g. the queue runner
        $runtimeCache = Yii::$app->get('runtimeCache');
        $counter = new class () extends DummyCache {
            public int $calls = 0;

            public function getOrSet($key, $callable, $duration = null, $dependency = null)
            {
                $this->calls++;
                return parent::getOrSet($key, $callable, $duration, $dependency);
            }
        };
        Yii::$app->set('runtimeCache', $counter);

        $data = new \ReflectionProperty(EmojiMap::class, 'data');
        $data->setValue(null, null);

        try {
            $this->assertSame('😀', EmojiMap::getUnicode('grinning face'));
            $this->assertSame('😀', EmojiMap::getUnicode('grinning face'));
            $this->assertNull(EmojiMap::getUnicode('no such emoji'));
            $this->assertSame(1, $counter->calls);
        } finally {
            Yii::$app->set('runtimeCache', $runtimeCache);
        }
    }
}
