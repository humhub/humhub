<?php

declare(strict_types=1);

namespace humhub\tests\codeception\unit\components\icon;

use humhub\components\icon\LegacyIconMap;
use humhub\components\icon\TablerIconProvider;
use humhub\widgets\Icon;
use tests\codeception\_support\HumHubDbTestCase;

class LegacyIconMapTest extends HumHubDbTestCase
{
    public function testResolvesRenamedNames(): void
    {
        $this->assertSame('settings', LegacyIconMap::resolve('cog'));
        $this->assertSame('x', LegacyIconMap::resolve('times'));
        $this->assertSame('star-filled', LegacyIconMap::resolve('star'));
        $this->assertSame('star', LegacyIconMap::resolve('star-o'));
        $this->assertSame('trash', LegacyIconMap::resolve('trash-o'));
    }

    public function testUnknownNameIsReturnedUnchanged(): void
    {
        $this->assertSame('pencil', LegacyIconMap::resolve('pencil'));
        $this->assertSame('no-such-icon', LegacyIconMap::resolve('no-such-icon'));
    }

    public function testNameWithoutCounterpartIsReturnedUnchanged(): void
    {
        $this->assertTrue(LegacyIconMap::isLegacyName('adn'));
        $this->assertSame('adn', LegacyIconMap::resolve('adn'));
    }

    public function testEveryFontAwesomeNameHasAnEntry(): void
    {
        foreach (Icon::$names as $name) {
            $this->assertTrue(LegacyIconMap::isLegacyName($name), "Missing legacy map entry for '$name'");
        }
    }

    public function testEveryTargetExistsInThePackage(): void
    {
        foreach (LegacyIconMap::MAP as $name => $target) {
            if ($target !== null) {
                $this->assertTrue(TablerIconProvider::hasName($target), "'$name' maps to unknown Tabler icon '$target'");
            }
        }
    }
}
