<?php

declare(strict_types=1);

namespace tests\codeception\unit;

use humhub\modules\post\models\Post;
use humhub\modules\space\models\Space;
use humhub\modules\topic\models\Topic;
use humhub\modules\user\models\User;
use tests\codeception\_support\HumHubDbTestCase;
use yii\base\Exception;

class TopicTest extends HumHubDbTestCase
{
    /**
     * Make sure space admin is allowed to create content by default
     * @throws Exception
     */
    public function testSpaceAdminCanCreateTopic(): void
    {
        // User2 is moderator in Space3
        $space = Space::findOne(3);
        $this->becomeUser('Admin');

        $post = new Post($space, ['message' => 'Test Post']);
        $this->assertTrue($post->save());

        Topic::attach($post->content, ['_add:NewTopic']);

        $topics = Topic::findByContent($post->content)->all();
        $this->assertCount(1, $topics);
        $this->assertEquals('NewTopic', $topics[0]->name);
    }

    /**
     * Make sure moderator is allowed to create content by default
     * @throws Exception
     */
    public function testSpaceModeratorCanCreateTopic(): void
    {
        // User2 is moderator in Space3
        $space = Space::findOne(3);
        $this->becomeUser('User2');

        $post = new Post($space, ['message' => 'Test Post']);
        $this->assertTrue($post->save());

        Topic::attach($post->content, ['_add:NewTopic']);

        $topics = Topic::findByContent($post->content)->all();
        $this->assertCount(1, $topics);
        $this->assertEquals('NewTopic', $topics[0]->name);
    }

    /**
     * Make sure user is not allowed to create content by default
     * @throws Exception
     */
    public function testSpaceMemberCanNotCreateTopic(): void
    {
        // User1 is member in Space3
        $space = Space::findOne(3);
        $this->becomeUser('User1');

        $post = new Post($space, ['message' => 'Test Post']);
        $this->assertTrue($post->save());

        Topic::attach($post->content, ['_add:NewTopic']);

        $topics = Topic::findByContent($post->content)->all();
        $this->assertEmpty($topics);
    }

    /**
     * Make sure the profile owner is allowed to create topics on the own profile
     * @throws Exception
     */
    public function testProfileOwnerCanCreateTopic(): void
    {
        $profile = User::findOne(['username' => 'User1']);
        $this->becomeUser('User1');
        $this->assertTrue(Topic::isAllowedToCreate($profile));

        $post = new Post($profile, ['message' => 'Test Post']);
        $this->assertTrue($post->save());

        Topic::attach($post->content, ['_add:NewTopic']);

        $topics = Topic::findByContent($post->content)->all();
        $this->assertCount(1, $topics);
        $this->assertEquals('NewTopic', $topics[0]->name);
    }

    /**
     * Make sure other users are not allowed to create topics on a profile, e.g. friends posting on it
     * @throws Exception
     */
    public function testOtherUserCanNotCreateTopicOnProfile(): void
    {
        $profile = User::findOne(['username' => 'User1']);
        $this->becomeUser('User2');
        $this->assertFalse(Topic::isAllowedToCreate($profile));

        $post = new Post($profile, ['message' => 'Test Post']);
        $this->assertTrue($post->save());

        Topic::attach($post->content, ['_add:NewTopic']);

        $this->assertEmpty(Topic::findByContent($post->content)->all());
    }

    /**
     * Make sure user is not allowed to create content by default
     * @throws Exception
     */
    public function testAttachTopicByInstance(): void
    {
        // User2 is moderator in Space3
        $space = Space::findOne(3);
        $this->becomeUser('User2');

        $post = new Post($space, ['message' => 'Test Post']);
        $this->assertTrue($post->save());

        $topic = new Topic($space);
        $topic->name = 'NewTopic';
        $this->assertTrue($topic->save());

        Topic::attach($post->content, [$topic]);

        $topics = Topic::findByContent($post->content)->all();
        $this->assertCount(1, $topics);
        $this->assertEquals('NewTopic', $topics[0]->name);
    }

    /**
     * Make sure user is not allowed to create content by default
     * @throws Exception
     */
    public function testAttachTopicById(): void
    {
        // User2 is moderator in Space3
        $space = Space::findOne(3);
        $this->becomeUser('User2');

        $post = new Post($space, ['message' => 'Test Post']);
        $this->assertTrue($post->save());

        $topic = new Topic($space);
        $topic->name = 'NewTopic';
        $this->assertTrue($topic->save());

        Topic::attach($post->content, [$topic->id]);

        $topics = Topic::findByContent($post->content)->all();
        $this->assertCount(1, $topics);
        $this->assertEquals('NewTopic', $topics[0]->name);
    }
}
