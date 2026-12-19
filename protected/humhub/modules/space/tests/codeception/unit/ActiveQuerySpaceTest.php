<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace tests\codeception\unit\modules\space;

use humhub\modules\space\models\Space;
use humhub\modules\space\widgets\NewSpaces;
use tests\codeception\_support\HumHubDbTestCase;

class ActiveQuerySpaceTest extends HumHubDbTestCase
{
    public function testGuestSeesOnlySpacesVisibleForAll(): void
    {
        // Space 1 is visible for registered users only, Spaces 2-4 for all, Space 5 is private
        $this->allowGuestAccess();
        $this->logout();

        $this->assertEquals([2, 3, 4], $this->getVisibleSpaceIds());
    }

    public function testUserSeesRegisteredOnlySpaces(): void
    {
        // User2 is not a member of the private Space 5, User1 is
        $this->becomeUser('User2');
        $this->assertEquals([1, 2, 3, 4], $this->getVisibleSpaceIds());

        $this->becomeUser('User1');
        $this->assertEquals([1, 2, 3, 4, 5], $this->getVisibleSpaceIds());
    }

    public function testNewSpacesShowsGuestOnlySpacesVisibleForAll(): void
    {
        $this->allowGuestAccess();
        $this->logout();

        $html = NewSpaces::widget();

        $this->assertStringNotContainsString('alt="Space 1"', $html);
        $this->assertStringContainsString('alt="Space 2"', $html);
        $this->assertStringNotContainsString('alt="Space 5"', $html);
    }

    public function testNewSpacesShowsUserRegisteredOnlySpaces(): void
    {
        $this->becomeUser('User2');

        $html = NewSpaces::widget();

        $this->assertStringContainsString('alt="Space 1"', $html);
        $this->assertStringContainsString('alt="Space 2"', $html);
        $this->assertStringNotContainsString('alt="Space 5"', $html);
    }

    private function getVisibleSpaceIds(): array
    {
        $ids = array_map('intval', Space::find()->visible()->select('space.id')->column());
        sort($ids);

        return $ids;
    }
}
