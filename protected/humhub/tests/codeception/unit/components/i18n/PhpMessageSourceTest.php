<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

declare(strict_types=1);

namespace humhub\tests\codeception\unit\components\i18n;

use humhub\components\i18n\PhpMessageSource;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;
use yii\helpers\FileHelper;

class PhpMessageSourceTest extends HumHubDbTestCase
{
    private string $path;

    protected function setUp(): void
    {
        parent::setUp();

        $this->path = Yii::getAlias('@runtime/test-message-source');
        FileHelper::createDirectory($this->path . '/messages/de');
        file_put_contents($this->path . '/messages/de/base.php', "<?php return ['Hello' => 'Hallo'];");
        file_put_contents($this->path . '/outside.php', "<?php return ['Hello' => 'Outside'];");
    }

    protected function tearDown(): void
    {
        FileHelper::removeDirectory($this->path);
        parent::tearDown();
    }

    public function testTranslatesFromMessageFolder(): void
    {
        $this->assertSame('Hallo', $this->createSource()->translate('base', 'Hello', 'de'));
    }

    public function testNoMessageFileOutsideMessageFolder(): void
    {
        // false: no translation found
        foreach (['../../outside', '..\\..\\outside', 'de/../../../outside'] as $category) {
            $this->assertFalse($this->createSource()->translate($category, 'Hello', 'de'), $category);
        }

        $this->assertFalse($this->createSource()->translate('outside', 'Hello', '../..'));
    }

    public function testIsPathSafe(): void
    {
        foreach (['base', 'UserModule.base', 'de', 'pt-BR'] as $name) {
            $this->assertTrue(PhpMessageSource::isPathSafe($name), $name);
        }
        foreach (['', '..', '../base', 'base/base', 'base\\base', "base\0", 'UserModule...', null, ['base']] as $name) {
            $this->assertFalse(PhpMessageSource::isPathSafe($name), var_export($name, true));
        }
    }

    private function createSource(): PhpMessageSource
    {
        return new PhpMessageSource(['basePath' => $this->path . '/messages', 'sourceLanguage' => 'en-US']);
    }
}
