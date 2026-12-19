<?php

declare(strict_types=1);

namespace tests\codeception\unit\modules\space;

use humhub\modules\space\models\Space;
use tests\codeception\_support\HumHubDbTestCase;

class SpaceSaveWithoutCreatorTest extends HumHubDbTestCase
{
    public function testSpaceOfADeletedCreatorCanBeSaved(): void
    {
        $space = Space::findOne(['id' => 1]);
        $space->updateAttributes(['created_by' => 999999]);

        $space->description = 'Saved after its creator was deleted';

        $this->assertTrue($space->save());
        $this->assertSame('Saved after its creator was deleted', Space::findOne(['id' => 1])->description);
    }

    public function testSpaceWithoutCreatorCanBeCreated(): void
    {
        $space = new Space([
            'name' => 'Space without creator',
            'visibility' => Space::VISIBILITY_ALL,
            'join_policy' => Space::JOIN_POLICY_FREE,
        ]);

        $this->assertTrue($space->save(false));
        $this->assertNull(Space::findOne(['id' => $space->id])->created_by);
    }
}
