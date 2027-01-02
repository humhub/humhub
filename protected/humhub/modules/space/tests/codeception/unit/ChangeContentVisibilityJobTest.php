<?php

declare(strict_types=1);

namespace tests\codeception\unit\modules\space;

use humhub\modules\content\models\Content;
use humhub\modules\post\models\Post;
use humhub\modules\space\models\Space;
use humhub\modules\space\modules\manage\jobs\ChangeContentVisibilityJob;
use tests\codeception\_support\HumHubDbTestCase;

class ChangeContentVisibilityJobTest extends HumHubDbTestCase
{
    private const DATE = '2020-02-18 10:00:00';

    public function testChangeVisibilityKeepsDates(): void
    {
        $this->becomeUser('Admin');
        $space = Space::findOne(['id' => 3]);

        $public = $this->createContent($space, Content::VISIBILITY_PUBLIC);
        $private = $this->createContent($space, Content::VISIBILITY_PRIVATE);

        (new ChangeContentVisibilityJob([
            'contentContainerId' => $space->contentcontainer_id,
            'visibility' => Content::VISIBILITY_PRIVATE,
        ]))->run();

        foreach ([$public, $private] as $content) {
            $content->refresh();
            $this->assertTrue($content->isPrivate());
            $this->assertEquals(self::DATE, $content->updated_at);
            $this->assertEquals(self::DATE, $content->stream_sort_date);
            $this->assertFalse($content->isUpdated());
        }
    }

    private function createContent(Space $space, int $visibility): Content
    {
        $post = new Post($space, $visibility, ['message' => 'Test']);
        $this->assertTrue($post->save());
        $this->assertEquals($visibility, $post->content->visibility);

        $post->content->updateAttributes([
            'created_at' => self::DATE,
            'updated_at' => self::DATE,
            'stream_sort_date' => self::DATE,
        ]);

        return $post->content;
    }
}
