<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 *
 */

namespace tests\codeception\unit\modules\content;

use humhub\modules\content\helpers\ContentHelper;
use tests\codeception\_support\HumHubDbTestCase;
use humhub\modules\post\models\Post;

class ContentHelperTest extends HumHubDbTestCase
{
    public function testGetContentInfoWithPreview(): void
    {
        $post = Post::findOne(['id' => 1]);

        $this->assertEquals('Post "' . $post->message . '"', ContentHelper::getContentInfo($post));
        $this->assertEquals($post->message, ContentHelper::getContentInfo($post, false));
    }

    public function testGetContentInfoFallsBackToContentNameOnEmptyPreview(): void
    {
        $post = Post::findOne(['id' => 1]);
        $post->updateAttributes(['message' => '']);

        $this->assertEquals('Post', ContentHelper::getContentInfo($post));
        $this->assertEquals('Post', ContentHelper::getContentInfo($post, false));
    }

    public function testGetContentPlainTextInfoFallsBackToContentNameOnEmptyPreview(): void
    {
        $post = Post::findOne(['id' => 1]);
        $post->updateAttributes(['message' => '']);

        $this->assertEquals('Post', ContentHelper::getContentPlainTextInfo($post));
        $this->assertEquals('Post', ContentHelper::getContentPlainTextInfo($post, false));
    }
}
