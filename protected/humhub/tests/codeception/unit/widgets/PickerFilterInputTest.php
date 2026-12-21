<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\tests\codeception\unit\widgets;

use humhub\modules\space\models\Space;
use humhub\modules\space\widgets\SpacePickerField;
use humhub\widgets\filter\PickerFilterInput;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;

class PickerFilterInputTest extends HumHubDbTestCase
{
    protected $fixtureConfig = ['default'];

    public function testSpaceFilterSelectsOnlyVisibleSpaces(): void
    {
        // Space 1 is visible for registered users, Space 5 is private: User1 is a member, User2 not
        Yii::$app->request->setQueryParams(['spaces' => [Space::findOne(['id' => 1])->guid, Space::findOne(['id' => 5])->guid]]);

        $this->becomeUser('User2');
        $this->assertEquals([1], $this->getSelectedSpaceIds());

        $this->becomeUser('User1');
        $this->assertEquals([1, 5], $this->getSelectedSpaceIds());
    }

    private function getSelectedSpaceIds(): array
    {
        $filter = new PickerFilterInput(['category' => 'spaces', 'picker' => SpacePickerField::class]);
        $ids = array_map(fn(Space $space) => $space->id, $filter->pickerOptions['selection']);
        sort($ids);

        return $ids;
    }
}
