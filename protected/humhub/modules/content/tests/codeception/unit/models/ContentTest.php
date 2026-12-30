<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2017 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 *
 */

declare(strict_types=1);

namespace tests\codeception\unit\modules\content;

use Exception;
use humhub\modules\content\tests\codeception\unit\TestContent;
use modules\content\tests\codeception\_support\ContentModelTest;
use humhub\modules\space\models\Space;
use humhub\modules\content\models\Content;
use Yii;

class ContentTest extends ContentModelTest
{
    public function testContentDefaults(): void
    {
        $this->assertNotEmpty($this->testContent->id);
        $this->assertNotEmpty($this->testContent->guid);
        $this->assertEquals(TestContent::class, $this->testContent->object_model);
        $this->assertEquals($this->testContent->object_id, $this->testModel->id);
        $this->assertEquals(Content::VISIBILITY_PUBLIC, $this->testContent->visibility);
        $this->assertEquals(0, $this->testContent->pinned);
        $this->assertEquals(0, $this->testContent->archived);
        $this->assertNotEmpty($this->testContent->created_at);
        $this->assertEquals($this->testContent->created_by, Yii::$app->user->id);
        $this->assertIsString($this->testContent->updated_at);
        $this->assertEquals($this->testContent->updated_by, Yii::$app->user->id);
        $this->assertEquals($this->testContent->updated_at, $this->testContent->created_at);
        $this->assertEquals(Content::STREAM_CHANNEL_DEFAULT, $this->testContent->stream_channel);
        $this->assertEquals($this->testContent->contentcontainer_id, $this->space->contentcontainer_id);
    }

    public function testInvalidPolymorphicRelation1(): void
    {
        $testContent = new TestContent($this->space, Content::VISIBILITY_PUBLIC, [
            'message' => 'Test',
        ]);

        $testContent->content->object_model = null;

        try {
            $testContent->save();
            $this->assertTrue(false, 'Content should not be saved!');
        } catch (Exception) {
            $this->assertTrue(true);
        }
    }

    public function testInvalidPolymorphicRelation2(): void
    {
        $testContent = new TestContent($this->space, Content::VISIBILITY_PUBLIC, [
            'message' => 'Test',
        ]);

        $testContent->content->object_id = null;

        try {
            $testContent->save();
            $this->assertTrue(false, 'Content should not be saved!');
        } catch (Exception) {
            $this->assertTrue(true);
        }
    }

    public function testContentRelation(): void
    {
        $loadedContent = Content::Get(TestContent::class, $this->testModel->id);
        $this->assertInstanceOf(Content::class, $loadedContent->content);
        $this->assertEquals($loadedContent->content->id, $this->testModel->content->id);
        $this->assertInstanceOf(Space::class, $loadedContent->content->container);
        $this->assertEquals($loadedContent->content->container->id, $this->space->id);
        $this->assertEquals($loadedContent->content->contentContainer->id, $this->space->contentcontainer_id);
    }

    public function testContentGet(): void
    {
        $loadedContent = Content::Get(TestContent::class, $this->testModel->id);
        $this->assertEquals($loadedContent->id, $this->testModel->id);
        $this->assertEquals($loadedContent->content->id, $this->testModel->content->id);
    }

    public function testContentGetNotFound(): void
    {
        $loadedContent = Content::Get(TestContent::class, 300);
        $this->assertNull($loadedContent);
    }

    public function testContentGetInvalidClass(): void
    {
        $loadedContent = Content::Get('SomeNonExistingClass', 300);
        $this->assertNull($loadedContent);
    }
}
