<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2017 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 *
 */

namespace tests\codeception\unit\modules\content;

use humhub\modules\content\models\Content;
use humhub\modules\content\models\ContentContainer;
use humhub\modules\content\models\ContentType;
use humhub\modules\content\search\SearchRequest;
use humhub\modules\content\tests\codeception\unit\TestContent;
use humhub\modules\post\models\Post;
use humhub\modules\user\models\User;
use modules\content\tests\codeception\_support\ContentModelTest;
use yii\log\Logger;

class ContentTypeTest extends ContentModelTest
{
    public function _before()
    {
        parent::_before();
        ContentType::flush();

        // Make sure there is no content
        foreach (Content::find()->all() as $content) {
            $content->polymorphicRelation->hardDelete();
        };
    }

    public function testContainerContentTypes()
    {
        $user = User::findOne(['id' => 1]);
        $this->assertEmpty(ContentType::getContentTypes($user));

        $testContent = new TestContent($user, ['message' => 'TestContent']);
        $this->assertTrue($testContent->save());

        ContentType::flush();
        $contentTypes = ContentType::getContentTypes($user);
        $this->assertCount(1, $contentTypes);
        $this->assertEquals(TestContent::class, $contentTypes[0]->typeClass);
        $this->assertEquals($testContent->getContentName(), $contentTypes[0]->getContentName());

        $testPost = new Post($user, ['message' => 'TestPost']);
        $this->assertTrue($testPost->save());

        ContentType::flush();
        $contentTypes = ContentType::getContentTypes($user);
        $this->assertCount(2, $contentTypes);
        $this->assertEquals(TestContent::class, $contentTypes[0]->typeClass);
        $this->assertEquals($testContent->getContentName(), $contentTypes[0]->getContentName());
        $this->assertEquals($testContent->getIcon(), $contentTypes[0]->getIcon());

        $this->assertEquals(Post::class, $contentTypes[1]->typeClass);
        $this->assertEquals($testPost->getContentName(), $contentTypes[1]->getContentName());
        $this->assertEquals($testPost->getIcon(), $contentTypes[1]->getIcon());

        $select = ContentType::getContentTypeSelection($user);
        $this->assertEquals(TestContent::class, array_keys($select)[0]);
        $this->assertEquals($testContent->getContentName(), $select[TestContent::class]);
        $this->assertEquals(Post::class, array_keys($select)[1]);
        $this->assertEquals($testPost->getContentName(), $select[Post::class]);
    }

    public function testGlobalContentTypes()
    {
        $this->assertEmpty(ContentType::getContentTypes());

        $testContent = new TestContent(User::findOne(['id' => 1]), ['message' => 'TestContent']);
        $this->assertTrue($testContent->save());

        ContentType::flush();
        $contentTypes = ContentType::getContentTypes();
        $this->assertCount(1, $contentTypes);
        $this->assertEquals(TestContent::class, $contentTypes[0]->typeClass);
        $this->assertEquals($testContent->getContentName(), $contentTypes[0]->getContentName());

        $testPost = new Post(User::findOne(['id' => 2]), ['message' => 'TestPost']);
        $this->assertTrue($testPost->save());

        ContentType::flush();
        $contentTypes = ContentType::getContentTypes();
        $this->assertCount(2, $contentTypes);
        $this->assertEquals(TestContent::class, $contentTypes[0]->typeClass);
        $this->assertEquals($testContent->getContentName(), $contentTypes[0]->getContentName());
        $this->assertEquals(Post::class, $contentTypes[1]->typeClass);
        $this->assertEquals($testPost->getContentName(), $contentTypes[1]->getContentName());

        $select = ContentType::getContentTypeSelection();
        $this->assertEquals(TestContent::class, array_keys($select)[0]);
        $this->assertEquals($testContent->getContentName(), $select[TestContent::class]);
        $this->assertEquals(Post::class, array_keys($select)[1]);
        $this->assertEquals($testPost->getContentName(), $select[Post::class]);
    }

    public function testSkipContentTypeOfRemovedModule()
    {
        $user = User::findOne(['id' => 1]);

        $post = new Post($user, ['message' => 'TestPost']);
        $this->assertTrue($post->save());

        $orphaned = new Post($user, ['message' => 'Orphaned']);
        $this->assertTrue($orphaned->save());
        Content::updateAll(
            ['object_model' => 'humhub\\modules\\removed\\models\\Entry'],
            ['id' => $orphaned->content->id],
        );

        static::logInitialize();

        foreach ([$user, null] as $container) {
            ContentType::flush();
            $contentTypes = ContentType::getContentTypes($container);
            $this->assertCount(1, $contentTypes);
            $this->assertEquals(Post::class, $contentTypes[0]->typeClass);
        }

        static::assertLogRegexCount(
            2,
            '/^Content type "humhub\\\\modules\\\\removed\\\\models\\\\Entry" was skipped: /',
            Logger::LEVEL_WARNING,
            ['content'],
        );

        // The search filters are built from the content types
        ContentType::flush();
        $request = new SearchRequest(['keyword' => 'TestPost']);
        $this->assertTrue($request->validate());
    }
}
