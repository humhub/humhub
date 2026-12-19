<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace tests\codeception\unit\modules\space;

use humhub\modules\space\models\Space;
use humhub\modules\space\widgets\SpacePickerField;
use tests\codeception\_support\HumHubDbTestCase;
use yii\base\DynamicModel;

class SpacePickerFieldTest extends HumHubDbTestCase
{
    public function testLoadItemsReturnsOnlyVisibleSpaces(): void
    {
        // Space 1 is visible for registered users, Space 5 is private: User1 is a member, User2 not
        $guids = [Space::findOne(['id' => 1])->guid, Space::findOne(['id' => 5])->guid];

        $this->becomeUser('User2');
        $this->assertEquals([1], $this->loadSpaceIds($guids));

        $this->becomeUser('User1');
        $this->assertEquals([1, 5], $this->loadSpaceIds($guids));
    }

    public function testLoadItemsOfModelAttribute(): void
    {
        $model = new DynamicModel(['spaces' => [Space::findOne(['id' => 5])->guid]]);

        $this->becomeUser('User2');
        $html = SpacePickerField::widget(['model' => $model, 'attribute' => 'spaces']);
        $this->assertStringNotContainsString('Space 5', $html);

        $this->becomeUser('User1');
        $html = SpacePickerField::widget(['model' => $model, 'attribute' => 'spaces']);
        $this->assertStringContainsString('Space 5', $html);
    }

    private function loadSpaceIds(array $guids): array
    {
        $ids = array_map(fn(Space $space) => $space->id, (new SpacePickerField())->loadItems($guids));
        sort($ids);

        return $ids;
    }
}
