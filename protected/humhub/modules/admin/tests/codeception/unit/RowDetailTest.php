<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace tests\codeception\unit\modules\admin;

use humhub\helpers\Html;
use humhub\modules\admin\components\GroupTable;
use humhub\modules\admin\components\UserTable;
use humhub\modules\admin\permissions\ManageGroups;
use humhub\modules\admin\permissions\ManageUsers;
use humhub\modules\admin\widgets\ApprovalDetail;
use humhub\modules\admin\widgets\GroupDetail;
use humhub\modules\admin\widgets\SpaceDetail;
use humhub\modules\admin\widgets\UserDetail;
use humhub\modules\space\models\Membership;
use humhub\modules\space\models\Space;
use humhub\modules\space\modules\manage\widgets\ApplicantDetail;
use humhub\modules\user\models\Group;
use humhub\modules\user\models\GroupSpace;
use humhub\modules\user\models\GroupUser;
use humhub\modules\user\models\ProfileField;
use humhub\modules\user\models\User;
use humhub\modules\user\serializers\UserSerializer;
use humhub\widgets\DataTableRecordDetail;
use humhub\widgets\modal\ListModal;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;
use yii\base\Event;
use yii\helpers\Url;

/**
 * The row details of the administration's tables (`DataTableRecordDetail` and its subclasses,
 * `ListModal`)
 *
 * @since 1.20
 */
class RowDetailTest extends HumHubDbTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->becomeUser('Admin');
        Yii::$app->settings->set('people.detail1', 'firstname');
        Yii::$app->settings->set('people.detail2', 'mobile');
        Yii::$app->settings->set('people.detail3', '');
        Yii::$app->settings->set('displayNameSubFormat', 'lastname');
    }

    protected function tearDown(): void
    {
        Event::off(UserDetail::class, UserDetail::EVENT_INIT);
        parent::tearDown();
    }

    public function testRendersFactsAndLeavesOutEmptyOnes(): void
    {
        $html = DataTableRecordDetail::widget([
            'facts' => [
                ['label' => 'City', 'value' => 'Llanfairpwllgwyngyllgogerychwyrndrobwllllantysiliogogogoch'],
                ['label' => 'Empty', 'value' => ''],
                ['label' => 'Message', 'value' => 'A long message', 'wide' => true],
                ['label' => 'Site', 'value' => 'Example', 'url' => 'https://example.com'],
                ['label' => '2FA', 'html' => '<span class="badge">On</span>'],
            ],
            'recordUrl' => '/u/sara',
            'recordLabel' => 'Open account',
        ]);

        $this->assertStringContainsString('<dt>City</dt>', $html);
        $this->assertStringNotContainsString('<dt>Empty</dt>', $html);
        // Cut off with an ellipsis, the full text in the DOM and in the tooltip
        $this->assertStringContainsString('<span class="data-table-record-value" data-tooltip="overflow">Llanfairpwllgwyngyllgogerychwyrndrobwllllantysiliogogogoch</span>', $html);
        $this->assertStringContainsString('<div class="is-wide">', $html);
        $this->assertStringContainsString('<a class="data-table-record-value" href="https://example.com" data-tooltip="overflow">Example</a>', $html);
        $this->assertStringContainsString('<span class="badge">On</span>', $html);
        $this->assertStringContainsString('Open account', $html);
    }

    public function testListShowsFiveItemsAndShowAllAboveThem(): void
    {
        $items = array_map(static fn(int $i): array => ['label' => 'Sample Group ' . $i], range(1, 7));
        $list = ['title' => 'Groups', 'items' => $items, 'total' => 7, 'showAllUrl' => '/groups'];

        $html = DataTableRecordDetail::widget(['lists' => [$list]]);
        $this->assertSame(5, substr_count($html, 'data-table-record-item-name'));
        $this->assertStringContainsString('Show all 7', $html);
        $this->assertStringContainsString('aria-label="Show all 7: Groups"', $html);
        $this->assertMatchesRegularExpression('/<section class="data-table-record-list" aria-labelledby="([^"]+)">\s*<h4 id="\1">Groups<\/h4>/', $html);

        $html = DataTableRecordDetail::widget(['lists' => [['title' => 'Groups', 'items' => array_slice($items, 0, 5), 'total' => 5, 'showAllUrl' => '/groups']]]);
        $this->assertStringNotContainsString('Show all', $html);

        $html = DataTableRecordDetail::widget(['lists' => [['title' => 'Groups', 'items' => [], 'total' => 0, 'empty' => 'No group']]]);
        $this->assertStringContainsString('No group', $html);
    }

    public function testUserDetailShowsThePeopleCardFieldsAndModuleFacts(): void
    {
        $user = User::findOne(['username' => 'User2']);
        Event::on(UserDetail::class, UserDetail::EVENT_INIT, static function (Event $event): void {
            $event->sender->facts[] = ['label' => '2FA', 'value' => 'On'];
        });

        $widget = new UserDetail(['user' => $user]);
        $labels = array_column($widget->facts, 'label');

        $this->assertSame(['profile.firstname', 'profile.mobile', 'email', 'username', 'language', 'timezone', 'storage', 0], array_keys($widget->facts));
        $this->assertSame('First name', $widget->facts['profile.firstname']['label']);
        $this->assertSame('Sara', $widget->facts['profile.firstname']['value']);
        // No mobile number: the fact is there, its value empty, so the widget leaves it out
        $this->assertSame('', $widget->facts['profile.mobile']['value']);
        $this->assertStringNotContainsString('<dt>Mobile</dt>', $widget->run());
        $this->assertContains('Username', $labels);
        $this->assertContains('2FA', $labels);
        $this->assertSame(['/admin/user/edit', 'id' => $user->id], $widget->recordUrl);
    }

    public function testApplicantDetailShowsTheSubtitleInFullOnce(): void
    {
        $user = User::findOne(['username' => 'User2']);
        $facts = UserSerializer::cardFacts($user, false);
        $this->assertSame(['profile.firstname', 'profile.mobile'], array_keys($facts));
        $this->assertSame(['First name', 'Mobile'], array_column($facts, 'label'));

        Yii::$app->settings->set('displayNameSubFormat', 'firstname');
        $this->assertSame(['Mobile'], array_column(UserSerializer::cardFacts($user, false), 'label'));

        // A field set invisible is left out
        $field = ProfileField::findOne(['internal_name' => 'mobile']);
        $field->visible = 0;
        $field->save(false);
        $this->assertSame(['First name'], array_column(UserSerializer::cardFacts($user, true), 'label'));

        $space = Space::findOne(['id' => 1]);
        $space->requestMembership($user->id, 'Sample join request message');
        $widget = new ApplicantDetail(['membership' => Membership::findOne(['space_id' => 1, 'user_id' => $user->id])]);
        $this->assertSame('Message', $widget->facts['message']['label']);
        $this->assertTrue($widget->facts['message']['wide']);
        // The table's subtitle (the field under the name), in full, once
        $this->assertSame(['message', 'profile.firstname'], array_keys($widget->facts));
        $this->assertSame($user->profile->firstname, $widget->facts['profile.firstname']['value']);

        // Without a field under the name, the subtitle is the e-mail address
        Yii::$app->settings->set('displayNameSubFormat', '');
        $widget = new ApplicantDetail(['membership' => Membership::findOne(['space_id' => 1, 'user_id' => $user->id])]);
        $this->assertSame($user->email, $widget->facts['email']['value']);
    }

    public function testUserListsGroupsWithManagerChipAndHiddenSpaces(): void
    {
        $user = User::findOne(['username' => 'User3']);
        $group = Group::findOne(['name' => 'Moderators']);
        $group->addUser($user, true);
        $space = Space::findOne(['id' => 1]);
        $space->visibility = Space::VISIBILITY_NONE;
        $space->save(false);
        $space->addMember($user->id, 1, true);

        $widget = new UserDetail(['user' => $user]);
        ['groups' => $groups, 'spaces' => $spaces] = $widget->lists;

        $manager = array_values(array_filter($groups['items'], static fn(array $item): bool => $item['label'] === 'Moderators'));
        $this->assertSame('Manager', $manager[0]['badge']);
        $this->assertContains($space->name, array_column($spaces['items'], 'label'));
        $this->assertSame(['/admin/user/spaces', 'id' => $user->id], $spaces['showAllUrl']);
    }

    public function testSpaceMembersStartWithTheOwnerAndExplainTheGroups(): void
    {
        $this->becomeUser('Admin');
        $space = Space::findOne(['id' => 1]);
        $space->addMember(3);
        $members = SpaceDetail::members($space);

        $this->assertSame('Owner', $members[0]['role']);
        $this->assertSame($space->ownerUser->id, $members[0]['user']->id);
        // A plain member has no role chip, and comes after those in charge
        $plain = array_values(array_filter($members, static fn(array $member): bool => $member['user']->id === 3));
        $this->assertNull($plain[0]['role']);
        $this->assertSame(array_filter(array_column($members, 'role')), array_slice(array_column($members, 'role'), 0, count(array_filter(array_column($members, 'role')))));
        $this->assertCount(2, SpaceDetail::members($space, 2));

        ['members' => $people, 'groups' => $groups] = (new SpaceDetail(['space' => $space]))->lists;
        $this->assertSame('Members', $people['title']);
        $this->assertSame((int)SpaceDetail::memberQuery($space)->count(), $people['total']);
        $this->assertSame('Owner', $people['items'][0]['badge']);
        $this->assertSame('Groups', $groups['title']);
        $this->assertSame('Members of these groups are added to this Space automatically', $groups['help']);

        // The help: an info icon after the title, a tab stop named by its tooltip
        $html = SpaceDetail::widget(['space' => $space]);
        // The members' names keep room beside their role chip; the groups list is a normal one
        $this->assertSame(1, substr_count($html, 'class="data-table-record-list is-wide"'));
        $this->assertMatchesRegularExpression('/<h4 id="[^"]+">Groups<\/h4>\s*<i [^>]*tabindex="0" aria-label="Members of these groups are added to this Space automatically" data-bs-title="Members of these groups are added to this Space automatically" data-bs-toggle="tooltip">/', $html);
    }

    public function testGroupDetailShowsTheSettingsAndTheSubgroups(): void
    {
        $this->becomeUser('Admin');
        $group = Group::findOne(['id' => 2]);
        $group->notify_users = 1;
        $group->show_at_directory = 0;
        $group->file_quota = 250;
        $group->show_at_registration = 1;
        $group->save(false);
        $manager = User::findOne(['id' => 4]);
        $group->addUser($manager, true);
        $subgroup = new Group(['name' => 'Sample subgroup', 'description' => 'Sample subgroup description', 'parent_group_id' => $group->id, 'sort_order' => 100]);
        $subgroup->save(false);

        $widget = new GroupDetail(['group' => $group]);
        $facts = array_column($widget->facts, 'value', 'label');
        $this->assertSame('Enabled', $facts['Notifications']);
        $this->assertSame('No', $facts['Filter in People']);
        $this->assertSame('250 MB per member', $facts['File storage quota']);
        $this->assertSame('Yes', $facts['Selectable at registration']);
        $this->assertSame('', $facts['Parent group']);
        ['managers' => $managers, 'spaces' => $spaces, 'subgroups' => $subgroups] = $widget->lists;
        $this->assertSame('Group managers', $managers['title']);
        $this->assertContains($manager->displayName, array_column($managers['items'], 'label'));
        $this->assertSame((int)GroupDetail::managerQuery($group)->count(), $managers['total']);
        $this->assertSame('Default Spaces', $spaces['title']);
        // The fixtures make Space 1 a default Space of the users' group
        $this->assertTrue(GroupSpace::find()->where(['group_id' => $group->id, 'space_id' => 1])->exists());
        $this->assertContains(Space::findOne(1)->name, array_column($spaces['items'], 'label'));
        $this->assertSame('Subgroups', $subgroups['title']);
        $this->assertContains('Sample subgroup', array_column($subgroups['items'], 'label'));

        // Three lists: facts and lists in one grid; a subgroup (two lists) and a Space keep the
        // facts beside the lists
        $this->assertStringContainsString('data-table-record-detail-body has-many-lists', GroupDetail::widget(['group' => $group]));
        $this->assertStringNotContainsString('has-many-lists', GroupDetail::widget(['group' => $subgroup]));
        $this->assertStringNotContainsString('has-many-lists', SpaceDetail::widget(['space' => Space::findOne(1)]));

        // A subgroup: its parent group, no list
        $widget = new GroupDetail(['group' => $subgroup]);
        $this->assertSame($group->name, array_column($widget->facts, 'value', 'label')['Parent group']);
        $this->assertSame('Unlimited', array_column($widget->facts, 'value', 'label')['File storage quota']);
        $this->assertSame(['Group managers', 'Default Spaces'], array_column($widget->lists, 'title'));
    }

    public function testEncodesEveryText(): void
    {
        $script = '<script>alert(1)</script>';
        $encoded = '&lt;script&gt;alert(1)&lt;/script&gt;';
        $html = DataTableRecordDetail::widget([
            'facts' => ['bio' => ['label' => $script, 'value' => $script]],
            'lists' => [
                'items' => [
                    'title' => $script,
                    'help' => $script,
                    'items' => [['label' => $script, 'badge' => $script, 'value' => $script, 'url' => '/x']],
                ],
                'empty' => ['title' => 'Empty', 'items' => [], 'empty' => $script],
            ],
            'recordUrl' => '/x',
            'recordLabel' => $script,
        ]);
        $this->assertStringNotContainsString('<script>', $html);
        // Fact label and value, list title (also in the help's tooltip), item, badge, value, empty text, record link
        $this->assertGreaterThanOrEqual(8, substr_count($html, $encoded));

        $html = ListModal::widget([
            // A translated title, its parameters encoded by the caller
            'title' => Yii::t('AdminModule.space', '<strong>Members</strong> of {name}', ['name' => Html::encode($script)]),
            'entries' => [['label' => $script, 'meta' => $script, 'badge' => $script, 'value' => $script]],
            'total' => 101,
            'more' => ['label' => $script, 'url' => '/x'],
        ]);
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('<strong>Members</strong> of ' . $encoded, $html);
        $this->assertGreaterThanOrEqual(6, substr_count($html, $encoded));
    }

    public function testListButtonOpensItsDialogBelowTheItems(): void
    {
        $button = ['label' => 'Manage <groups>', 'url' => '/manage-groups', 'icon' => 'pencil'];

        $html = DataTableRecordDetail::widget(['lists' => [['title' => 'Groups', 'items' => [['label' => 'Sample Group']], 'button' => $button]]]);
        $this->assertMatchesRegularExpression('#</ul>\s*<div class="data-table-record-list-buttons">\s*<button[^>]*data-action-click="ui\.modal\.load" data-action-click-url="/manage-groups"[^>]*><i class="[^"]*ti-pencil"[^>]*></i>\s*Manage &lt;groups&gt;</button>#', $html);

        // An empty list keeps it: the first item is added there
        $html = DataTableRecordDetail::widget(['lists' => [['title' => 'Groups', 'items' => [], 'empty' => 'No group', 'button' => $button]]]);
        $this->assertMatchesRegularExpression('#<p>No group</p>\s*<div class="data-table-record-list-buttons">#', $html);

        $html = DataTableRecordDetail::widget(['lists' => [['title' => 'Groups', 'items' => [['label' => 'Sample Group']]]]]);
        $this->assertStringNotContainsString('data-table-record-list-buttons', $html);
    }

    public function testListWithoutDialogSaysHowManyMore(): void
    {
        $items = array_map(static fn(int $i): array => ['label' => 'Sample Group ' . $i], range(1, 8));

        // No `total`, no `showAllUrl`: five items, then how many more
        $html = DataTableRecordDetail::widget(['lists' => ['groups' => ['title' => 'Groups', 'items' => $items]]]);
        $this->assertSame(5, substr_count($html, 'data-table-record-item-name'));
        $this->assertStringContainsString('<p class="data-table-record-list-more">and 3 more</p>', $html);
        $this->assertStringNotContainsString('Show all', $html);

        // The first items and the total of a query
        $html = DataTableRecordDetail::widget(['lists' => [['title' => 'Groups', 'items' => array_slice($items, 0, 5), 'total' => 12]]]);
        $this->assertStringContainsString('and 7 more', $html);

        // With a dialog: "Show all", no count below
        $html = DataTableRecordDetail::widget(['lists' => [['title' => 'Groups', 'items' => $items, 'showAllUrl' => '/groups']]]);
        $this->assertStringContainsString('Show all 8', $html);
        $this->assertStringNotContainsString('more', $html);
    }

    public function testModulesInsertFactsByKey(): void
    {
        Event::on(UserDetail::class, UserDetail::EVENT_INIT, static function (Event $event): void {
            // As the docblock of UserDetail shows
            $event->sender->facts = DataTableRecordDetail::insertAfter($event->sender->facts, 'username', ['twofa' => ['label' => '2FA', 'value' => 'On']]);
            unset($event->sender->facts['storage']);
        });

        $widget = new UserDetail(['user' => User::findOne(['username' => 'User2'])]);
        $this->assertSame(['profile.firstname', 'profile.mobile', 'email', 'username', 'twofa', 'language', 'timezone'], array_keys($widget->facts));
        $html = $widget->run();
        $this->assertMatchesRegularExpression('/<dt>Username<\/dt>.*<dt>2FA<\/dt>.*<dt>Language<\/dt>/s', $html);
        $this->assertStringNotContainsString('Storage used', $html);
    }

    public function testUserManagerGetsNoDetailOfAnAdministrator(): void
    {
        self::setGroupPermission(3, ManageUsers::class);
        $this->becomeUser('User2');

        $table = new UserTable();
        $this->assertArrayNotHasKey('detailUrl', $table->row(User::findOne(['username' => 'Admin'])));
        $this->assertSame(Url::to(['/admin/user/detail', 'id' => 4]), $table->row(User::findOne(['username' => 'User3']))['detailUrl']);
    }

    public function testHiddenSpacesOnlyForThoseWhoMaySeeThem(): void
    {
        $hidden = Space::findOne(['id' => 2]);
        $hidden->visibility = Space::VISIBILITY_NONE;
        $hidden->save(false);
        $user = User::findOne(['username' => 'User3']);
        $hidden->addMember($user->id);
        $group = Group::findOne(['id' => 3]);
        // The fixtures make Space 2 a default Space of the moderators' group
        $this->assertTrue(GroupSpace::find()->where(['group_id' => $group->id, 'space_id' => $hidden->id])->exists());

        $spaceNames = static fn(): array => array_column(UserDetail::spaceQuery($user)->asArray()->all(), 'name');
        $defaultSpaceNames = static fn(): array => array_column(GroupDetail::defaultSpaceQuery($group)->asArray()->all(), 'name');

        // The administrator sees them
        $this->assertContains($hidden->name, $spaceNames());
        $this->assertContains($hidden->name, $defaultSpaceNames());
        $this->assertContains($hidden->name, array_column((new UserDetail(['user' => $user]))->lists['spaces']['items'], 'label'));

        // Who may manage users and groups, but not Spaces, and is no member: not
        self::setGroupPermission(3, ManageUsers::class);
        self::setGroupPermission(3, ManageGroups::class);
        $this->becomeUser('User2');
        $this->assertNotContains($hidden->name, $spaceNames());
        $this->assertNotContains($hidden->name, $defaultSpaceNames());
        $widget = new UserDetail(['user' => $user]);
        $this->assertNotContains($hidden->name, array_column($widget->lists['spaces']['items'], 'label'));
        $this->assertSame(count($spaceNames()), $widget->lists['spaces']['total']);
        $this->assertNotContains($hidden->name, array_column((new GroupDetail(['group' => $group]))->lists['spaces']['items'], 'label'));
    }

    public function testApplicantGroupsOnlyThoseShownInPeopleForASpaceAdmin(): void
    {
        $user = User::findOne(['username' => 'User3']);
        Group::updateAll(['show_at_directory' => 1], ['id' => 2]);
        Group::updateAll(['show_at_directory' => 0], ['id' => 3]);
        Group::findOne(['id' => 2])->addUser($user);
        Group::findOne(['id' => 3])->addUser($user);
        $space = Space::findOne(['id' => 1]);
        $space->requestMembership($user->id, 'Sample join request message');
        $membership = Membership::findOne(['space_id' => 1, 'user_id' => $user->id]);

        // The administrator: all groups
        $groups = array_column((new ApplicantDetail(['membership' => $membership]))->lists['groups']['items'], 'label');
        $this->assertContains('Users', $groups);
        $this->assertContains('Moderators', $groups);

        // A Space admin without user or group management: those shown in People only
        $space->addMember(2);
        $space->setAdmin(2);
        $this->becomeUser('User1');
        $groups = array_column((new ApplicantDetail(['membership' => $membership]))->lists['groups']['items'], 'label');
        $this->assertContains('Users', $groups);
        $this->assertNotContains('Moderators', $groups);
    }

    public function testDialogShowsAtMostTheLimit(): void
    {
        $entries = array_map(static fn(int $i): array => ['label' => 'Sample entry ' . $i], range(1, ListModal::LIMIT + 5));

        // All entries given: cut to the limit, the rest counted
        $html = ListModal::widget(['title' => 'Members of Sample Space', 'entries' => $entries]);
        $this->assertSame(ListModal::LIMIT, substr_count($html, 'list-modal-name'));
        $this->assertStringContainsString('and 5 more', $html);
        $this->assertStringContainsString('Members of Sample Space', $html);

        // The first entries and the total, with the page listing all
        $html = ListModal::widget([
            'entries' => array_slice($entries, 0, ListModal::LIMIT),
            'total' => 250,
            'more' => ['label' => 'All 250 members', 'url' => '/members'],
        ]);
        $this->assertStringContainsString('All 250 members', $html);
        $this->assertStringNotContainsString('more</li>', $html);

        // All shown: neither
        $html = ListModal::widget(['entries' => array_slice($entries, 0, 3), 'more' => ['label' => 'All members', 'url' => '/members']]);
        $this->assertSame(3, substr_count($html, 'list-modal-name'));
        $this->assertStringNotContainsString('All members', $html);
    }

    public function testInsertAfterAKey(): void
    {
        $entries = ['a' => [1], 'b' => [2], 'c' => [3]];

        $this->assertSame(['a', 'x', 'y', 'b', 'c'], array_keys(DataTableRecordDetail::insertAfter($entries, 'a', ['x' => [9], 'y' => [8]])));
        $this->assertSame(['a', 'b', 'c', 'x'], array_keys(DataTableRecordDetail::insertAfter($entries, 'c', ['x' => [9]])));
        // A missing key: at the end
        $this->assertSame(['a', 'b', 'c', 'x'], array_keys(DataTableRecordDetail::insertAfter($entries, 'missing', ['x' => [9]])));
        $this->assertSame([9], DataTableRecordDetail::insertAfter($entries, 'a', ['x' => [9]])['x']);
        // An existing key keeps its entry and its place
        $this->assertSame(['a' => [1], 'b' => [2], 'c' => [3]], DataTableRecordDetail::insertAfter($entries, 'c', ['a' => [9]]));
    }

    public function testProfileFactsAreKeyedApartFromTheDetailsOwnKeys(): void
    {
        $this->becomeUser('Admin');
        $field = ProfileField::findOne(['internal_name' => 'mobile']);
        $field->show_at_registration = 1;
        $field->save(false);

        $keys = array_keys((new ApprovalDetail(['user' => User::findOne(['username' => 'User2'])]))->facts);

        $this->assertContains('profile.mobile', $keys);
        $this->assertSame('email', $keys[0], 'The table\'s subtitle, in full');
        $this->assertSame(['invitedBy', 'messagesSent'], array_slice($keys, -2));
        $this->assertSame([], array_filter($keys, static fn(string $key): bool => !str_starts_with($key, 'profile.') && !in_array($key, ['email', 'invitedBy', 'messagesSent'], true)));
    }

    public function testAnHtmlValueIsNotCutOff(): void
    {
        $html = DataTableRecordDetail::widget(['facts' => [
            'twofa' => ['label' => '2FA', 'html' => '<span class="badge">On</span>'],
            'name' => ['label' => 'Name', 'value' => 'Sara'],
        ]]);

        $this->assertStringContainsString('<dd><span class="data-table-record-value is-html"><span class="badge">On</span></span></dd>', $html);
        $this->assertStringContainsString('<span class="data-table-record-value" data-tooltip="overflow">Sara</span>', $html);
        $this->assertSame(1, substr_count($html, 'data-tooltip'));
    }

    public function testManageableSubgroupsAsCanManageInOneQuery(): void
    {
        $parent = new Group(['name' => 'Sample parent group', 'sort_order' => 100]);
        $parent->save(false);
        $managed = new Group(['name' => 'Sample managed subgroup', 'parent_group_id' => $parent->id, 'sort_order' => 100]);
        $managed->save(false);
        $other = new Group(['name' => 'Sample other subgroup', 'parent_group_id' => $parent->id, 'sort_order' => 110]);
        $other->save(false);
        $user2 = User::findOne(['username' => 'User2']);
        GroupUser::updateAll(['is_group_manager' => 0], ['user_id' => $user2->id]);
        $managed->addUser($user2, true);
        // Inherited: a subgroup of a group User2 manages
        GroupUser::updateAll(['is_group_manager' => 1], ['user_id' => $user2->id, 'group_id' => 3]);
        $groups = [Group::findOne(1), Group::findOne(3), Group::findOne(4), $managed, $other];
        $table = new GroupTable();

        foreach (['User2', 'Admin', 'User1'] as $viewer) {
            $this->becomeUser($viewer);
            $expected = array_values(array_map(
                static fn(Group $group): int => (int)$group->id,
                array_filter($groups, static fn(Group $group): bool => $table->canManage($group)),
            ));
            $actual = $table->manageableIds($groups);
            sort($actual);
            sort($expected);
            $this->assertSame($expected, $actual, $viewer);
        }

        $this->becomeUser('User2');
        $this->assertSame([3, 4, $managed->id], (static function (array $ids): array {
            sort($ids);
            return $ids;
        })($table->manageableIds($groups)));

        // One query for all of them (the viewer's permissions already known)
        $questions = static fn(): int => (int)Yii::$app->db->createCommand("SHOW SESSION STATUS LIKE 'Questions'")->queryOne()['Value'];
        $baseline = -$questions() + $questions();
        $before = $questions();
        $table->manageableIds($groups);
        $this->assertSame(1, $questions() - $before - $baseline);
    }

    public function testItemsShowAValueAtTheEnd(): void
    {
        $html = DataTableRecordDetail::widget(['lists' => ['items' => ['title' => 'Items', 'wide' => true, 'items' => [
            ['label' => 'Sample product', 'value' => '2 × 19.00 €'],
            ['label' => 'Sample service'],
        ]]]]);
        $this->assertMatchesRegularExpression('/>Sample product<\/span>\s*<span class="data-table-record-item-value">2 × 19.00 €<\/span>/', $html);
        $this->assertSame(1, substr_count($html, 'data-table-record-item-value'));

        $html = ListModal::widget(['entries' => [['label' => 'Sample product', 'value' => '2 × 19.00 €']]]);
        $this->assertStringContainsString('<span class="list-modal-value">2 × 19.00 €</span>', $html);
    }
}
