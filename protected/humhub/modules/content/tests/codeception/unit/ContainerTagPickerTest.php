<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\content\tests\codeception\unit;

use humhub\modules\content\models\ContentContainerTagRelation;
use humhub\modules\content\widgets\ContainerTagPicker;
use humhub\modules\space\models\Space;
use humhub\modules\user\models\User;
use tests\codeception\_support\HumHubDbTestCase;

class ContainerTagPickerTest extends HumHubDbTestCase
{
    public function testSpaceTagsOfInvisibleSpacesAreNotSuggested(): void
    {
        // Space 1 is visible for registered users, Space 5 is private: User1 is a member, User2 is not
        ContentContainerTagRelation::updateByContainer(Space::findOne(1), ['tag-public', 'tag-shared']);
        ContentContainerTagRelation::updateByContainer(Space::findOne(5), ['tag-private', 'tag-shared']);

        $this->becomeUser('User2');
        $this->assertEquals(['tag-public', 'tag-shared'], $this->searchTags(Space::class, 'tag-'));
        // The given container defines only the type of the tags
        $this->assertEquals(['tag-public', 'tag-shared'], $this->searchTagsByContainer(Space::findOne(5), 'tag-'));

        $this->becomeUser('User1');
        $this->assertEquals(['tag-private', 'tag-public', 'tag-shared'], $this->searchTags(Space::class, 'tag-'));
    }

    public function testUserTagsOfInvisibleUsersAreNotSuggested(): void
    {
        ContentContainerTagRelation::updateByContainer(User::findOne(['username' => 'User1']), ['tag-visible']);
        ContentContainerTagRelation::updateByContainer(User::findOne(['username' => 'User3']), ['tag-hidden']);
        ContentContainerTagRelation::updateByContainer(User::findOne(['username' => 'DisabledUser']), ['tag-disabled']);
        User::findOne(['username' => 'User3'])->updateAttributes(['visibility' => User::VISIBILITY_HIDDEN]);

        $this->becomeUser('User2');
        $this->assertEquals(['tag-visible'], $this->searchTags(User::class, 'tag-'));

        // Users can find the tags of their own profile
        $this->becomeUser('User3');
        $this->assertEquals(['tag-hidden', 'tag-visible'], $this->searchTags(User::class, 'tag-'));
    }

    public function testUnusedTagsAreNotSuggested(): void
    {
        $space = Space::findOne(1);
        ContentContainerTagRelation::updateByContainer($space, ['tag-removed', 'tag-kept']);
        ContentContainerTagRelation::updateByContainer($space, ['tag-kept']);

        $this->becomeUser('User2');
        $this->assertEquals(['tag-kept'], $this->searchTags(Space::class, 'tag-'));
    }

    public function testKeywordIsSuggested(): void
    {
        $this->becomeUser('User2');
        $this->assertEquals([['id' => 'tag-new', 'text' => 'tag-new']], ContainerTagPicker::searchTagsByContainerClass(Space::class, 'tag-new'));
    }

    private function searchTags(string $containerClass, string $keyword): array
    {
        $tags = array_column(ContainerTagPicker::searchTagsByContainerClass($containerClass, $keyword, false), 'text');
        sort($tags);

        return $tags;
    }

    private function searchTagsByContainer(Space|User $container, string $keyword): array
    {
        // Without the given keyword which is always suggested first
        $tags = array_column(array_slice(ContainerTagPicker::searchTagsByContainer($container, $keyword), 1), 'text');
        sort($tags);

        return $tags;
    }
}
