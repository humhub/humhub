<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\topic\tests\codeception\functional;

use humhub\modules\content\helpers\ContentContainerHelper;
use humhub\modules\space\models\Space;
use humhub\modules\topic\models\Topic;
use humhub\modules\user\models\User;
use PHPUnit\Framework\Assert;
use topic\FunctionalTester;

class TopicFilterCest
{
    public function testTopicFiltersShowOnlyReadableTopics(FunctionalTester $I): void
    {
        $I->wantTo('ensure the topic filters of streams and search show only topics I may see');

        // Space 5 is private: User1 is a member, User2 is not
        $topic = new Topic(['name' => 'PrivateSpaceTopic', 'contentcontainer_id' => Space::findOne(5)->contentcontainer_id]);
        Assert::assertTrue($topic->save());

        $I->amUser1();
        $this->seeTopicInFilters($I, $topic, true);

        $I->amUser2(true);
        $this->seeTopicInFilters($I, $topic, false);
    }

    public function testStreamFilterOfProfileShowsTopicsOfProfile(FunctionalTester $I): void
    {
        $I->wantTo('ensure the topic filter of a profile stream shows the topics of this profile');

        $user1 = User::findOne(['username' => 'User1']);
        $profileTopic = new Topic(['name' => 'ProfileTopic', 'contentcontainer_id' => $user1->contentcontainer_id]);
        Assert::assertTrue($profileTopic->save());
        $spaceTopic = new Topic(['name' => 'PrivateSpaceTopic', 'contentcontainer_id' => Space::findOne(5)->contentcontainer_id]);
        Assert::assertTrue($spaceTopic->save());

        // Link of a topic of a post on the profile, see Topic::getUrl()
        $I->amUser2();
        // The current container is kept for the whole PHP process, here from a page of a previous test
        ContentContainerHelper::setCurrent(null);
        $I->amOnRoute('/user/profile/home', ['cguid' => $user1->guid, 'topics' => [$profileTopic->id, $spaceTopic->id]]);
        $I->seeResponseCodeIs(200);
        $I->seeInSource($profileTopic->name);
        $I->dontSeeInSource($spaceTopic->name);
    }

    private function seeTopicInFilters(FunctionalTester $I, Topic $topic, bool $see): void
    {
        // Stream of the dashboard with a preselected topic
        $I->amOnRoute('/dashboard/dashboard', ['topicId' => $topic->id]);
        $I->seeResponseCodeIs(200);
        $see ? $I->seeInSource($topic->name) : $I->dontSeeInSource($topic->name);

        // Topic filter of a space stream
        $I->amOnSpace1('/space/space/home', ['topics' => [$topic->id]]);
        $I->seeResponseCodeIs(200);
        $see ? $I->seeInSource($topic->name) : $I->dontSeeInSource($topic->name);

        // Topic filter of the content search
        $I->amOnRoute('/content/search', ['topic' => [$topic->id]]);
        $I->seeResponseCodeIs(200);
        $see ? $I->seeInSource($topic->name) : $I->dontSeeInSource($topic->name);
    }
}
