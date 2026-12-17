<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace tests\codeception\unit;

use humhub\modules\content\models\Content;
use humhub\modules\post\models\Post;
use humhub\modules\space\models\Space;
use humhub\modules\topic\models\Topic;
use humhub\modules\topic\widgets\TopicSidebar;
use humhub\modules\user\models\User;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;

class TopicSidebarTest extends HumHubDbTestCase
{
    public function testHiddenContentCountsButArchivedContentNot(): void
    {
        $this->becomeUser('User2');
        $space = Space::findOne(['id' => 2]);

        $this->createPostWithTopic($space, new Topic(['name' => 'Shown', 'contentcontainer_id' => $space->contentcontainer_id]));
        $this->createPostWithTopic($space, new Topic(['name' => 'Hidden', 'contentcontainer_id' => $space->contentcontainer_id]), ['hidden' => 1]);
        $this->createPostWithTopic($space, new Topic(['name' => 'Archived', 'contentcontainer_id' => $space->contentcontainer_id]), ['archived' => 1]);
        $this->createPostWithTopic($space, new Topic(['name' => 'Global Hidden']), ['hidden' => 1]);

        $this->assertSame(['Global Hidden', 'Hidden', 'Shown'], $this->topicNames(new TopicSidebar(['contentContainer' => $space])));
        $this->assertSame(['Global Hidden'], $this->topicNames(new TopicSidebar()), 'global sidebar');
    }

    public function testInvitedUserDoesNotSeeTopicsOfPrivateSpace(): void
    {
        // Space 5 is private: User1 is a member, User3 is invited only and may open the space page
        $space = Space::findOne(['id' => 5]);
        $this->becomeUser('User1');
        $this->createPostWithTopic($space, new Topic(['name' => 'Private', 'contentcontainer_id' => $space->contentcontainer_id]), ['visibility' => Content::VISIBILITY_PRIVATE]);
        $space->inviteMember(User::findOne(['username' => 'User3'])->id, Yii::$app->user->id, false);

        $this->assertSame(['Private'], $this->topicNames(new TopicSidebar(['contentContainer' => $space])));

        $this->becomeUser('User3');
        $this->assertSame([], $this->topicNames(new TopicSidebar(['contentContainer' => $space])));
    }

    public function testNonMemberSeesOnlyTopicsOfReadableContent(): void
    {
        // Space 3 is visible for all: User1 is a member, User3 is not
        $space = Space::findOne(['id' => 3]);
        $this->becomeUser('User1');
        $this->createPostWithTopic($space, new Topic(['name' => 'Private', 'contentcontainer_id' => $space->contentcontainer_id]), ['visibility' => Content::VISIBILITY_PRIVATE]);
        $this->createPostWithTopic($space, new Topic(['name' => 'Public', 'contentcontainer_id' => $space->contentcontainer_id]));
        $this->becomeUser('User3');
        $this->createPostWithTopic($space, new Topic(['name' => 'Own private', 'contentcontainer_id' => $space->contentcontainer_id]), ['visibility' => Content::VISIBILITY_PRIVATE]);

        $this->assertSame(['Own private', 'Public'], $this->topicNames(new TopicSidebar(['contentContainer' => $space])));

        $this->becomeUser('User1');
        $this->assertSame(['Own private', 'Private', 'Public'], $this->topicNames(new TopicSidebar(['contentContainer' => $space])));

        $this->allowGuestAccess();
        $this->logout();
        $this->assertSame(['Public'], $this->topicNames(new TopicSidebar(['contentContainer' => $space])));
    }

    private function createPostWithTopic(Space $space, Topic $topic, array $content = []): void
    {
        $this->assertTrue($topic->save(), $topic->name);

        $post = new Post(['message' => $topic->name]);
        $post->content->setContainer($space);
        $post->content->setAttributes($content + ['visibility' => Content::VISIBILITY_PUBLIC], false);
        $this->assertTrue($post->save(), $topic->name);

        Topic::attach($post->content, [$topic]);
    }

    /**
     * @return string[]
     */
    private function topicNames(TopicSidebar $sidebar): array
    {
        $names = array_map(static fn(Topic $topic) => $topic->name, $sidebar->getTopics());
        sort($names);

        return $names;
    }
}
