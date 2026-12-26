<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\content\tests\codeception\unit;

use humhub\libs\UUID;
use humhub\modules\content\components\ContentContainerActiveRecord;
use humhub\modules\content\components\ContentContainerModule;
use humhub\modules\content\components\ContentContainerModuleManager;
use humhub\modules\content\models\ContentContainerModuleState;
use humhub\modules\space\models\Space;
use ReflectionProperty;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;

class ContentContainerModuleManagerStateTest extends HumHubDbTestCase
{
    private const MODULE_ID = 'module-manager-test';

    private ContentContainerModuleManager $moduleManager;

    protected function setUp(): void
    {
        parent::setUp();
        $this->becomeUser('Admin');

        $module = new class (self::MODULE_ID, Yii::$app) extends ContentContainerModule {
            public function getContentContainerTypes(): array
            {
                return [Space::class];
            }

            public function enableContentContainer(ContentContainerActiveRecord $container): void
            {
            }

            public function disableContentContainer(ContentContainerActiveRecord $container): void
            {
            }
        };
        Yii::$app->setModule(self::MODULE_ID, $module);

        $this->moduleManager = Space::findOne(1)->moduleManager;
        // The test module is not installed, so make it available to the space directly
        (new ReflectionProperty(ContentContainerModuleManager::class, '_available'))
            ->setValue($this->moduleManager, [self::MODULE_ID => $module]);
    }

    protected function tearDown(): void
    {
        Yii::$app->setModule(self::MODULE_ID, null);
        parent::tearDown();
    }

    public function testIsEnabledRightAfterEnable(): void
    {
        $this->assertFalse($this->moduleManager->isEnabled(self::MODULE_ID));

        $this->assertTrue($this->moduleManager->enable(self::MODULE_ID));

        $this->assertTrue($this->moduleManager->isEnabled(self::MODULE_ID));
        $this->assertContains(self::MODULE_ID, $this->moduleManager->getEnabled());
    }

    public function testIsDisabledRightAfterDisable(): void
    {
        $this->assertTrue($this->moduleManager->enable(self::MODULE_ID));

        $this->assertTrue($this->moduleManager->disable(self::MODULE_ID));

        $this->assertFalse($this->moduleManager->isEnabled(self::MODULE_ID));
        $this->assertNotContains(self::MODULE_ID, $this->moduleManager->getEnabled());
    }

    public function testDisableModuleSkipsOrphanedContainer(): void
    {
        $this->assertTrue($this->moduleManager->enable(self::MODULE_ID));

        // A container record whose space no longer exists, with the module enabled in it
        Yii::$app->db->createCommand()->insert('contentcontainer', [
            'guid' => UUID::v4(),
            'class' => Space::class,
            'pk' => 999999,
        ])->execute();
        $state = new ContentContainerModuleState([
            'contentcontainer_id' => (int)Yii::$app->db->getLastInsertID(),
            'module_id' => self::MODULE_ID,
            'module_state' => ContentContainerModuleState::STATE_ENABLED,
        ]);
        $this->assertTrue($state->save());

        Yii::$app->getModule(self::MODULE_ID)->disable();

        $this->assertSame(0, (int)ContentContainerModuleState::find()->where(['module_id' => self::MODULE_ID])->count());
    }
}
