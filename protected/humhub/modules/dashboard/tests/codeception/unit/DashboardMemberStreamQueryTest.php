<?php

declare(strict_types=1);

namespace dashboard\unit;

use dashboard\DashboardStreamTest;
use humhub\modules\content\models\Content;
use humhub\modules\friendship\models\Friendship;
use humhub\modules\space\models\Space;
use humhub\modules\user\models\User;

class DashboardMemberStreamQueryTest extends DashboardStreamTest
{
    /**
     * SPACE MEMBER TESTS
     */
    public function testSpaceMemberDoesSeePublicContentOnPublicSpace(): void
    {
        $this->assertSpaceMemberDoesSee(Space::VISIBILITY_ALL, Content::VISIBILITY_PUBLIC);
    }

    public function testSpaceMemberDoesSeePrivateContentOnPublicSpace(): void
    {
        $this->assertSpaceMemberDoesSee(Space::VISIBILITY_ALL, Content::VISIBILITY_PRIVATE);
    }

    public function testSpaceMemberDoesSeePublicContentOnUsersOnlySpace(): void
    {
        $this->assertSpaceMemberDoesSee(Space::VISIBILITY_REGISTERED_ONLY, Content::VISIBILITY_PUBLIC);
    }

    public function testSpaceMemberDoesSeePrivateContentOnUsersOnlySpace(): void
    {
        $this->assertSpaceMemberDoesSee(Space::VISIBILITY_REGISTERED_ONLY, Content::VISIBILITY_PRIVATE);
    }

    public function testSpaceMemberDoesSeePublicContentOnPrivateSpace(): void
    {
        $this->assertSpaceMemberDoesSee(Space::VISIBILITY_NONE, Content::VISIBILITY_PUBLIC);
    }

    public function testSpaceMemberDoesSeePrivateContentOnPrivateSpace(): void
    {
        $this->assertSpaceMemberDoesSee(Space::VISIBILITY_NONE, Content::VISIBILITY_PRIVATE);
    }

    public function testSpaceMemberDoesNotSeeContentOnSpaceWithoutShowAtDashboard(): void
    {
        $this->assertSpaceMemberDoesNotSee(Space::VISIBILITY_ALL, Content::VISIBILITY_PUBLIC, 0);
    }

    public function testSpaceMemberDoesNotSeePublicContentOfArchivedSpace(): void
    {
        $this->assertSpaceMemberDoesNotSee(Space::VISIBILITY_ALL, Content::VISIBILITY_PUBLIC, 1, Space::STATUS_ARCHIVED);
    }

    public function testSpaceMemberDoesNotSeePublicContentOfDisabledSpace(): void
    {
        $this->assertSpaceMemberDoesNotSee(Space::VISIBILITY_ALL, Content::VISIBILITY_PUBLIC, 1, Space::STATUS_DISABLED);
    }

    private function assertSpaceMemberDoesSee($spaceVisibility, $contentVisibility, $showAtDashboard = 1, $state = Space::STATUS_ENABLED): void
    {
        $user = User::findOne(['id' => 3]);
        $space = Space::findOne(['id' => 1]);
        $space->updateAttributes(['status' => $state, 'visibility' => $spaceVisibility]);

        $membership = $space->getMembership($user->id);
        $membership->updateAttributes(['show_at_dashboard' => $showAtDashboard]);

        static::assertTrue($space->isMember($user->id));

        $content = $this->createContent($contentVisibility, $space);
        $stream = $this->fetchDashboardContent($user);
        static::assertCount(1, $stream);
        static::assertEquals($content->id, $stream[0]->id);
    }

    private function assertSpaceMemberDoesNotSee($spaceVisibility, $contentVisibility, int $show_at_dahsboard = 1, $state = Space::STATUS_ENABLED): void
    {
        $user = User::findOne(['id' => 3]);
        $space = Space::findOne(['id' => 1]);
        $space->updateAttributes(['status' => $state, 'visibility' => $spaceVisibility]);

        $membership = $space->getMembership($user->id);
        $membership->updateAttributes(['show_at_dashboard' => $show_at_dahsboard]);

        static::assertTrue($space->isMember($user->id));

        $this->createContent($contentVisibility, $space);
        $stream = $this->fetchDashboardContent($user);
        static::assertCount(0, $stream);
    }

    /**
     * SPACE NON MEMBER TESTS
     */
    public function testNonSpaceMemberDoesNotSeePublicContentOnPublicSpace(): void
    {
        $this->assertNonSpaceMemberDoesNotSee(Space::VISIBILITY_ALL, Content::VISIBILITY_PUBLIC);
    }

    public function testNonSpaceMemberDoesNotSeePrivateContentOnPublicSpace(): void
    {
        $this->assertNonSpaceMemberDoesNotSee(Space::VISIBILITY_ALL, Content::VISIBILITY_PRIVATE);
    }

    public function testNonSpaceMemberDoesSeePublicContentOnUsersOnlySpace(): void
    {
        $this->assertNonSpaceMemberDoesNotSee(Space::VISIBILITY_REGISTERED_ONLY, Content::VISIBILITY_PUBLIC);
    }

    public function testNonSpaceMemberDoesNotSeePrivateContentOnUsersOnlySpace(): void
    {
        $this->assertNonSpaceMemberDoesNotSee(Space::VISIBILITY_REGISTERED_ONLY, Content::VISIBILITY_PRIVATE);
    }

    public function testNonSpaceMemberDoesNotSeePublicContentOnPrivateSpace(): void
    {
        $this->assertNonSpaceMemberDoesNotSee(Space::VISIBILITY_NONE, Content::VISIBILITY_PUBLIC);
    }

    public function testNonSpaceMemberDoesNotSeePrivateContentOnPrivateSpace(): void
    {
        $this->assertNonSpaceMemberDoesNotSee(Space::VISIBILITY_NONE, Content::VISIBILITY_PRIVATE);
    }

    private function assertNonSpaceMemberDoesNotSee($spaceVisibility, $contentVisibility): void
    {
        $user = User::findOne(['id' => 2]);
        $space = Space::findOne(['id' => 1]);
        $space->updateAttributes(['visibility' => $spaceVisibility]);

        $this->createContent($contentVisibility, $space);
        $stream = $this->fetchDashboardContent($user);
        static::assertCount(0, $stream);
    }

    /**
     * SPACE FOLLOWER TESTS
     */
    public function testSpaceFollowerDoesSeePublicContentOnPublicSpace(): void
    {
        $this->assertSpaceFollowerDoesSee(Space::VISIBILITY_ALL, Content::VISIBILITY_PUBLIC);
    }

    public function testSpaceFollowerDoesNotSeePrivateContentOnPublicSpace(): void
    {
        $this->assertSpaceFollowerDoesNotSee(Space::VISIBILITY_ALL, Content::VISIBILITY_PRIVATE);
    }

    public function testSpaceFollowerDoesSeePublicContentOnUsersOnlySpace(): void
    {
        $this->assertSpaceFollowerDoesSee(Space::VISIBILITY_REGISTERED_ONLY, Content::VISIBILITY_PUBLIC);
    }

    public function testSpaceFollowerDoesNotSeePrivateContentOnUsersOnlySpace(): void
    {
        $this->assertSpaceFollowerDoesNotSee(Space::VISIBILITY_REGISTERED_ONLY, Content::VISIBILITY_PRIVATE);
    }

    public function testSpaceFollowerDoesNotSeePublicContentOnPrivateSpace(): void
    {
        $this->assertSpaceFollowerDoesNotSee(Space::VISIBILITY_NONE, Content::VISIBILITY_PUBLIC);
    }

    public function testSpaceFollowerDoesNotSeePrivateContentOnPrivateSpace(): void
    {
        $this->assertSpaceFollowerDoesNotSee(Space::VISIBILITY_NONE, Content::VISIBILITY_PRIVATE);
    }

    public function testSpaceFollowerDoesNotSeePublicContentOnArchivedSpace(): void
    {
        $this->assertSpaceFollowerDoesNotSee(Space::VISIBILITY_ALL, Content::VISIBILITY_PUBLIC, Space::STATUS_ARCHIVED);
    }

    public function testSpaceFollowerDoesNotSeePublicContentOnDisabledSpace(): void
    {
        $this->assertSpaceFollowerDoesNotSee(Space::VISIBILITY_ALL, Content::VISIBILITY_PUBLIC, Space::STATUS_ARCHIVED);
    }

    private function assertSpaceFollowerDoesSee($spaceVisibility, $contentVisibility, $state = Space::STATUS_ENABLED): void
    {
        $user = User::findOne(['id' => 2]);
        $space = Space::findOne(['id' => 1]);
        $this->assertTrue($space->follow($user->id));
        $space->updateAttributes(['visibility' => $spaceVisibility, 'status' => $state]);

        $content = $this->createContent($contentVisibility, $space);
        $stream = $this->fetchDashboardContent($user);
        static::assertCount(1, $stream);
        static::assertEquals($content->id, $stream[0]->id);
    }

    private function assertSpaceFollowerDoesNotSee($spaceVisibility, $contentVisibility, $state = Space::STATUS_ENABLED): void
    {
        $user = User::findOne(['id' => 2]);
        $space = Space::findOne(['id' => 1]);
        $this->assertTrue($space->follow($user->id));
        $space->updateAttributes(['visibility' => $spaceVisibility, 'status' => $state]);

        $this->createContent($contentVisibility, $space);
        $stream = $this->fetchDashboardContent($user);
        static::assertCount(0, $stream);
    }

    /**
     * USER PROFILE TESTS -> By default user do not see other users content unless he follows him/her
     */
    public function testUserDoesNotSeePublicContentOnPublicProfile(): void
    {
        $this->assertUserDoesNotSeeProfileContent(User::VISIBILITY_ALL, Content::VISIBILITY_PUBLIC);
    }

    public function testUserDoesNotSeePrivateContentOnPublicProfile(): void
    {
        $this->assertUserDoesNotSeeProfileContent(User::VISIBILITY_ALL, Content::VISIBILITY_PRIVATE);
    }

    public function testUserDoesNotSeePublicContentOnMembersOnlyProfile(): void
    {
        $this->assertUserDoesNotSeeProfileContent(User::VISIBILITY_REGISTERED_ONLY, Content::VISIBILITY_PUBLIC);
    }

    public function testUserDoesNotSeePrivateContentOnMembersOnlyProfile(): void
    {
        $this->assertUserDoesNotSeeProfileContent(User::VISIBILITY_REGISTERED_ONLY, Content::VISIBILITY_PRIVATE);
    }

    /**
     * USER PROFILE TESTS WITH INCLUDE ALL PROFILES
     */
    public function testUserDoesSeePublicContentOnPublicProfileWithIncludeAll(): void
    {
        $this->enableAutoIncludeProfilePostsAll();
        $this->assertUserDoesSeeProfileContent(User::VISIBILITY_ALL, Content::VISIBILITY_PUBLIC);
    }

    public function testUserDoesNotSeePrivateContentOnPublicProfileWithIncludeAll(): void
    {
        $this->enableAutoIncludeProfilePostsAll();
        $this->assertUserDoesNotSeeProfileContent(User::VISIBILITY_ALL, Content::VISIBILITY_PRIVATE);
    }

    public function testUserDoesSeePublicContentOnMembersOnlyProfileWithIncludeAll(): void
    {
        $this->enableAutoIncludeProfilePostsAll();
        $this->assertUserDoesSeeProfileContent(User::VISIBILITY_REGISTERED_ONLY, Content::VISIBILITY_PUBLIC);
    }

    public function testUserDoesNotSeePrivateContentOnMembersOnlyProfileWithIncludeAll(): void
    {
        $this->enableAutoIncludeProfilePostsAll();
        $this->assertUserDoesNotSeeProfileContent(User::VISIBILITY_REGISTERED_ONLY, Content::VISIBILITY_PRIVATE);
    }

    public function testUserDoesNotSeeContentOfDisabledProfileWithIncludeAll(): void
    {
        $this->enableAutoIncludeProfilePostsAll();
        $this->assertUserDoesNotSeeProfileContent(User::VISIBILITY_ALL, Content::VISIBILITY_PUBLIC, null, User::STATUS_DEACTIVATED);
    }

    /**
     * USER PROFILE TESTS WITH INCLUDE ALL PROFILES ADMIN ONLY
     */
    public function testUserDoesNotSeePublicContentOnPublicProfileWithIncludeAllAdminOnly(): void
    {
        $this->enableAutoIncludeProfilePostsAdmin();
        $this->assertUserDoesNotSeeProfileContent(User::VISIBILITY_ALL, Content::VISIBILITY_PUBLIC);
    }

    public function testUserDoesNotSeePrivateContentOnPublicProfileWithIncludeAdminOnly(): void
    {
        $this->enableAutoIncludeProfilePostsAdmin();
        $this->assertUserDoesNotSeeProfileContent(User::VISIBILITY_ALL, Content::VISIBILITY_PRIVATE);
    }

    public function testUserDoesNotSeePublicContentOnMembersOnlyProfileWithIncludeAdminOnly(): void
    {
        $this->enableAutoIncludeProfilePostsAdmin();
        $this->assertUserDoesNotSeeProfileContent(User::VISIBILITY_REGISTERED_ONLY, Content::VISIBILITY_PUBLIC);
    }

    public function testUserDoesNotSeePrivateContentOnMembersOnlyProfileWithIncludeAdminOnly(): void
    {
        $this->enableAutoIncludeProfilePostsAdmin();
        $this->assertUserDoesNotSeeProfileContent(User::VISIBILITY_REGISTERED_ONLY, Content::VISIBILITY_PRIVATE);
    }

    public function testAdminDoesSeePublicContentOnPublicProfileWithIncludeAdminOnly(): void
    {
        $this->enableAutoIncludeProfilePostsAdmin();
        $this->assertUserDoesSeeProfileContent(User::VISIBILITY_ALL, Content::VISIBILITY_PUBLIC, User::findOne(['id' => 1]));
    }

    public function testAdminDoesNotSeePrivateContentOnPublicProfileWithIncludeAdminOnly(): void
    {
        $this->enableAutoIncludeProfilePostsAdmin();
        $this->assertUserDoesNotSeeProfileContent(User::VISIBILITY_ALL, Content::VISIBILITY_PRIVATE, User::findOne(['id' => 1]));
    }

    public function testAdminDoesSeePublicContentOnMembersOnlyProfileWithIncludeAdminOnly(): void
    {
        $this->enableAutoIncludeProfilePostsAdmin();
        $this->assertUserDoesSeeProfileContent(User::VISIBILITY_REGISTERED_ONLY, Content::VISIBILITY_PUBLIC, User::findOne(['id' => 1]));
    }

    public function testAdminDoesNotSeePrivateContentOnMembersOnlyProfileWithIncludeAdminOnly(): void
    {
        $this->enableAutoIncludeProfilePostsAdmin();
        $this->assertUserDoesNotSeeProfileContent(User::VISIBILITY_REGISTERED_ONLY, Content::VISIBILITY_PRIVATE, User::findOne(['id' => 1]));
    }

    public function testAdminDoesNotSeeContentOnDisabledProfileWithIncludeAdminOnly(): void
    {
        $this->enableAutoIncludeProfilePostsAdmin();
        $this->assertUserDoesNotSeeProfileContent(User::VISIBILITY_ALL, Content::VISIBILITY_PUBLIC, User::findOne(['id' => 1]), User::STATUS_DEACTIVATED);
    }

    private function assertUserDoesSeeProfileContent($userVisibility, $contentVisibility, $user = null, $status = User::STATUS_ENABLED): void
    {
        $user1 = User::findOne(['id' => 2]);
        $user2 = $user ?? User::findOne(['id' => 3]);

        $user1->updateAttributes(['visibility' => $userVisibility, 'status' => $status]);

        $content = $this->createContent($contentVisibility, $user1, $user1->username);
        $stream = $this->fetchDashboardContent($user2);
        static::assertCount(1, $stream);
        static::assertEquals($content->id, $stream[0]->id);
    }

    private function assertUserDoesNotSeeProfileContent($userVisibility, $contentVisibility, $user = null, $status = User::STATUS_ENABLED): void
    {
        $user1 = User::findOne(['id' => 2]);
        $user2 = $user ?? User::findOne(['id' => 3]);

        $user1->updateAttributes(['visibility' => $userVisibility, 'status' => $status]);

        $this->createContent($contentVisibility, $user1, $user1->username);
        $stream = $this->fetchDashboardContent($user2);
        static::assertCount(0, $stream);
    }

    /**
     * USER PROFILE FOLLOW TESTS
     */
    public function testFollowingUserDoesSeePublicContentOnPublicProfile(): void
    {
        $this->assertFollowingUserDoesSeeProfileContent(User::VISIBILITY_ALL, Content::VISIBILITY_PUBLIC);
    }

    public function testFollowingUserDoesNotSeePrivateContentOnPublicProfile(): void
    {
        $this->assertFollowingUserDoesNotSeeProfileContent(User::VISIBILITY_ALL, Content::VISIBILITY_PRIVATE);
    }

    public function testFollowingUserDoesSeePublicContentOnUsersOnlyProfile(): void
    {
        $this->assertFollowingUserDoesSeeProfileContent(User::VISIBILITY_REGISTERED_ONLY, Content::VISIBILITY_PUBLIC);
    }

    public function testFollowingUserDoesNotSeePrivateContentOnUsersOnlyProfile(): void
    {
        $this->assertFollowingUserDoesNotSeeProfileContent(User::VISIBILITY_REGISTERED_ONLY, Content::VISIBILITY_PRIVATE);
    }

    public function testFollowingUserDoesNotSeeContentOfDisabledProfile(): void
    {
        $this->assertFollowingUserDoesNotSeeProfileContent(User::VISIBILITY_ALL, Content::VISIBILITY_PUBLIC, User::STATUS_DEACTIVATED);
    }

    private function assertFollowingUserDoesSeeProfileContent($userVisibility, $contentVisibility, $status = User::STATUS_ENABLED): void
    {
        $user1 = User::findOne(['id' => 2]);
        $user2 = User::findOne(['id' => 3]);

        // User2 follows user1
        static::assertTrue($user1->follow($user2));

        $user1->updateAttributes(['visibility' => $userVisibility, 'status' => $status]);

        $content = $this->createContent($contentVisibility, $user1, $user1->username);
        $stream = $this->fetchDashboardContent($user2);
        static::assertCount(1, $stream);
        static::assertEquals($content->id, $stream[0]->id);
    }

    private function assertFollowingUserDoesNotSeeProfileContent($userVisibility, $contentVisibility, $status = User::STATUS_ENABLED): void
    {
        $user1 = User::findOne(['id' => 2]);
        $user2 = User::findOne(['id' => 3]);

        // User2 follows user1
        static::assertTrue($user1->follow($user2));

        $user1->updateAttributes(['visibility' => $userVisibility, 'status' => $status]);

        $this->createContent($contentVisibility, $user1, $user1->username);
        $stream = $this->fetchDashboardContent($user2);
        static::assertCount(0, $stream);
    }

    /**
     * USER PROFILE FRIENDSHIP TESTS
     */
    public function testFriendUserDoesSeePublicContent(): void
    {
        $this->assertFriendUserDoesSeeProfileContent(Content::VISIBILITY_PUBLIC);
    }

    public function testFriendUserDoesSeePrivateContent(): void
    {
        $this->assertFriendUserDoesSeeProfileContent(Content::VISIBILITY_PRIVATE);
    }

    public function testFriendUserDoesNotSeeContentOfDisabledProfile(): void
    {
        $this->assertFriendUserDoesNotSeeProfileContent(Content::VISIBILITY_PUBLIC, false, User::STATUS_DEACTIVATED);
    }

    public function testFriendRequestedUserDoesSeePublicContent(): void
    {
        $this->assertFriendUserDoesSeeProfileContent(Content::VISIBILITY_PUBLIC, true);
    }

    public function testFriendRequestedUserDoesNotSeePrivateContent(): void
    {
        $this->assertFriendUserDoesNotSeeProfileContent(Content::VISIBILITY_PRIVATE, true);
    }

    private function assertFriendUserDoesSeeProfileContent($contentVisibility, bool $requested = false, $status = User::STATUS_ENABLED): void
    {
        $this->enableFriendships();

        $user1 = User::findOne(['id' => 2]);

        $user1->updateAttributes(['status' => $status]);

        $user2 = User::findOne(['id' => 3]);

        static::assertTrue(Friendship::add($user2, $user1));

        if (!$requested) {
            static::assertTrue(Friendship::add($user1, $user2));
        }

        $content = $this->createContent($contentVisibility, $user1, $user1->username);

        $stream = $this->fetchDashboardContent($user2);

        static::assertCount(1, $stream);
        static::assertEquals($content->id, $stream[0]->id);
    }

    private function assertFriendUserDoesNotSeeProfileContent($contentVisibility, bool $requested = false, $status = User::STATUS_ENABLED): void
    {
        $this->enableFriendships();

        $user1 = User::findOne(['id' => 2]);

        $user1->updateAttributes(['status' => $status]);

        $user2 = User::findOne(['id' => 3]);

        static::assertTrue(Friendship::add($user2, $user1));

        if (!$requested) {
            static::assertTrue(Friendship::add($user1, $user2));
        }

        $this->createContent($contentVisibility, $user1, $user1->username);

        $stream = $this->fetchDashboardContent($user2);

        static::assertCount(0, $stream);
    }

    // TODO: TEST VISIBILITY AS AUTHOR, author should see his content in any case
}
