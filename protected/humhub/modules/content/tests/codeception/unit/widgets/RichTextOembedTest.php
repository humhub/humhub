<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2017 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 *
 */

namespace tests\codeception\unit\modules\content\widgets;

use humhub\models\UrlOembed;
use humhub\modules\content\widgets\richtext\extensions\oembed\OembedExtension;
use tests\codeception\_support\HumHubDbTestCase;
use yii\base\InvalidConfigException;

class RichTextOembedTest extends HumHubDbTestCase
{
    /*
     * Links
     */

    public function _before(): void
    {
        parent::_before();

    }

    public function testScanSingleOembed(): void
    {
        $result = OembedExtension::scanLinkExtension('[https://www.youtube.com/watch?v=yt1](oembed:https://www.youtube.com/watch?v=yt1)');
        static::assertCount(1, $result);
        static::assertEquals('https://www.youtube.com/watch?v=yt1', $result[0]->getExtensionId());
    }

    public function testLoadOembed(): void
    {
        static::assertTrue((new UrlOembed([
            'url' => 'https://www.youtube.com/watch?v=yt1',
            'preview' => 'yt1',
        ]))->save());

        static::assertTrue((new UrlOembed([
            'url' => 'https://www.youtube.com/watch?v=yt2',
            'preview' => 'yt2',
        ]))->save());

        $result = OembedExtension::scanLinkExtension('[https://www.youtube.com/watch?v=yt1](oembed:https://www.youtube.com/watch?v=yt1)');
        $oembed = UrlOembed::getOEmbed($result[0]->getExtensionId());
        static::assertNotNull($oembed);
        static::assertEquals('yt1', $oembed);
    }

    /**
     * @throws InvalidConfigException
     */
    public function testParseSingleOembed(): void
    {
        static::assertTrue((new UrlOembed([
            'url' => 'https://www.youtube.com/watch?v=yt1',
            'preview' => 'yt1',
        ]))->save());

        static::assertTrue((new UrlOembed([
            'url' => 'https://www.youtube.com/watch?v=yt2',
            'preview' => 'yt2',
        ]))->save());

        $text = "[https://www.youtube.com/watch?v=yt1](oembed:https://www.youtube.com/watch?v=yt1)";
        $oembeds = OembedExtension::parseOembeds($text);
        static::assertCount(1, $oembeds);
        static::assertEquals('yt1', $oembeds['https://www.youtube.com/watch?v=yt1']);
    }

    /**
     * @throws InvalidConfigException
     */
    public function testParseMultipleOembeds(): void
    {
        static::assertTrue((new UrlOembed([
            'url' => 'https://www.youtube.com/watch?v=yt1',
            'preview' => 'yt1',
        ]))->save());

        static::assertTrue((new UrlOembed([
            'url' => 'https://www.youtube.com/watch?v=yt2',
            'preview' => 'yt2',
        ]))->save());

        $text = "[https://www.youtube.com/watch?v=yt1](oembed:https://www.youtube.com/watch?v=yt1)\n\n[https://www.youtube.com/watch?v=yt2](oembed:https://www.youtube.com/watch?v=yt2)";
        $oembeds = OembedExtension::parseOembeds($text);
        static::assertCount(2, $oembeds);
        static::assertEquals('yt1', $oembeds['https://www.youtube.com/watch?v=yt1']);
        static::assertEquals('yt2', $oembeds['https://www.youtube.com/watch?v=yt2']);
    }

    /**
     * @throws InvalidConfigException
     */
    public function testParseOembedsWithMax(): void
    {
        static::assertTrue((new UrlOembed([
            'url' => 'https://www.youtube.com/watch?v=yt1',
            'preview' => 'yt1',
        ]))->save());

        static::assertTrue((new UrlOembed([
            'url' => 'https://www.youtube.com/watch?v=yt2',
            'preview' => 'yt2',
        ]))->save());

        $text = "[https://www.youtube.com/watch?v=yt1](oembed:https://www.youtube.com/watch?v=yt1)\n\n[https://www.youtube.com/watch?v=yt2](oembed:https://www.youtube.com/watch?v=yt2)";
        $oembeds = OembedExtension::parseOembeds($text, 1);
        static::assertCount(1, $oembeds);
        static::assertEquals('yt1', $oembeds['https://www.youtube.com/watch?v=yt1']);
    }

    /**
     * @throws InvalidConfigException
     */
    public function testParseOembedsWithZeroMax(): void
    {
        static::assertTrue((new UrlOembed([
            'url' => 'https://www.youtube.com/watch?v=yt1',
            'preview' => 'yt1',
        ]))->save());

        static::assertTrue((new UrlOembed([
            'url' => 'https://www.youtube.com/watch?v=yt2',
            'preview' => 'yt2',
        ]))->save());

        $text = "[https://www.youtube.com/watch?v=yt1](oembed:https://www.youtube.com/watch?v=yt1)\n\n[https://www.youtube.com/watch?v=yt2](oembed:https://www.youtube.com/watch?v=yt2)";
        $oembeds = OembedExtension::parseOembeds($text, 0);
        static::assertCount(0, $oembeds);
    }

}
