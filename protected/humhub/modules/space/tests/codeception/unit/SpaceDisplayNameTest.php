<?php

declare(strict_types=1);

namespace tests\codeception\unit\modules\space;

use humhub\modules\space\models\Space;
use tests\codeception\_support\HumHubDbTestCase;

class SpaceDisplayNameTest extends HumHubDbTestCase
{
    public function testDisplayNameSubWithoutDescription(): void
    {
        $this->becomeUser('Admin');

        $space = new Space(['name' => 'Space without description']);
        $this->assertTrue($space->save());

        $space = Space::findOne(['id' => $space->id]);
        $this->assertNull($space->description);
        $this->assertSame('', $space->getDisplayNameSub());

        $space->description = 'Space description';
        $this->assertSame('Space description', $space->getDisplayNameSub());
    }
}
