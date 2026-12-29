<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace tests\codeception\unit\modules\file;

use humhub\modules\file\libs\FileQuota;
use humhub\modules\file\models\File;
use humhub\modules\file\validators\FileValidator;
use humhub\modules\post\models\Post;
use humhub\modules\user\models\Group;
use humhub\modules\user\models\GroupUser;
use humhub\modules\user\models\User;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;
use yii\web\UploadedFile;

/**
 * The file quota per group and `file.total_size` (docs/develop/concept-file-quota.md)
 *
 * Fixture groups: 1 Administrator, 2 Users (default), 3 Moderators, 4 Editors (subgroup of 3).
 * Fixture users: User1 (2) in Users, User2 (3) in Moderators, User3 (4) without a group.
 */
class FileQuotaTest extends HumHubDbTestCase
{
    private const MB = FileQuota::MB;

    private array $tempFiles = [];

    protected function _after(): void
    {
        array_map('unlink', array_filter($this->tempFiles, 'is_file'));

        parent::_after();
    }

    public function testTheHighestQuotaOfTheGroupsApplies(): void
    {
        $this->setQuotas([2 => 100, 3 => 200]);
        $this->addToGroup(3, 2);

        $this->assertSame(200 * self::MB, (new FileQuota(User::findOne(3)))->getLimit());
    }

    public function testAGroupWithoutQuotaMakesTheUserUnlimited(): void
    {
        $this->setQuotas([2 => 100, 3 => 0]);
        $this->addToGroup(3, 2);

        $this->assertSame(0, (new FileQuota(User::findOne(3)))->getLimit());
    }

    public function testTheParentGroupOfASubgroupCounts(): void
    {
        $this->setQuotas([3 => 50, 4 => 10]);
        $this->addToGroup(4, 4);

        $this->assertSame(50 * self::MB, (new FileQuota(User::findOne(4)))->getLimit());
    }

    public function testAUserWithoutGroupGetsTheQuotaOfTheDefaultGroup(): void
    {
        $this->setQuotas([2 => 30]);

        $this->assertSame([], User::findOne(4)->groups);
        $this->assertSame(30 * self::MB, (new FileQuota(User::findOne(4)))->getLimit());
    }

    public function testTheUsageSumsTheFilesOfTheUser(): void
    {
        $this->becomeUser('User1');
        $this->createStoredFile('12345');
        $this->createStoredFile('123');

        $this->becomeUser('User2');
        $this->createStoredFile('1234567');

        $this->assertSame(8, (new FileQuota(User::findOne(2)))->getUsage());
        $this->assertSame(7, (new FileQuota(User::findOne(3)))->getUsage());
    }

    public function testTheTotalSizeFollowsTheContentAndTheVariants(): void
    {
        $this->becomeUser('Admin');
        $file = $this->createStoredFile('abc');
        $this->assertSame(3, $this->totalSize($file));

        $file->store->setContent('xy', 'preview-image');
        $this->assertSame(5, $this->totalSize($file));

        $file->store->delete('preview-image');
        $this->assertSame(3, $this->totalSize($file));

        // A new content drops the derived variants and keeps the old content as a version
        Post::findOne(1)->fileManager->attach($file);
        $file->getPolymorphicRelation()->fileManagerEnableHistory = true;
        $file->store->setContent('xy', 'preview-image');
        $file->setStoredFileContent('abcd');
        $this->assertSame(7, $this->totalSize($file));
        $this->assertFalse($file->store->has('preview-image'));

        $this->assertSame(1, $file->delete());
    }

    public function testTheValidatorRefusesAFileAboveTheQuota(): void
    {
        $this->setQuotas([2 => 1]);
        $this->becomeUser('User1');
        $this->createStoredFile('used')->updateAttributes(['total_size' => self::MB / 2]);

        $this->assertTrue((new FileValidator())->validate($this->upload(self::MB / 2), $error));

        $this->assertFalse((new FileValidator())->validate($this->upload(self::MB / 2 + 1), $error));
        $this->assertSame('Not enough storage space for this file. You are using 500.0 kB of 1.0 MB.', $error);

        $this->assertTrue((new FileValidator(['checkQuota' => false]))->validate($this->upload(self::MB / 2 + 1)));
    }

    public function testTheValidatorDoesNotCheckGuestsAndUnlimitedUsers(): void
    {
        $this->setQuotas([2 => 1]);
        $this->becomeUser('User1');
        $this->createStoredFile('used')->updateAttributes(['total_size' => self::MB]);

        Yii::$app->user->logout();
        $this->assertTrue((new FileValidator())->validate($this->upload(11)));

        $this->setQuotas([2 => 0]);
        $this->becomeUser('User1');
        $this->assertTrue((new FileValidator())->validate($this->upload(11)));
    }

    /**
     * @param int[] $quotas
     */
    private function setQuotas(array $quotas): void
    {
        foreach ($quotas as $groupId => $quota) {
            Group::updateAll(['file_quota' => $quota], ['id' => $groupId]);
        }
    }

    private function addToGroup(int $userId, int $groupId): void
    {
        $groupUser = new GroupUser(['user_id' => $userId, 'group_id' => $groupId]);
        $this->assertTrue($groupUser->save());
    }

    private function createStoredFile(string $content): File
    {
        $file = new File(['file_name' => 'test.txt']);
        $this->assertTrue($file->save());
        $file->setStoredFileContent($content);

        return $file;
    }

    private function totalSize(File $file): int
    {
        return (int)File::find()->select('total_size')->where(['id' => $file->id])->scalar();
    }

    private function upload(int $size): UploadedFile
    {
        $path = $this->tempFiles[] = tempnam(sys_get_temp_dir(), 'quota');
        file_put_contents($path, str_repeat('a', $size));

        return new UploadedFile([
            'name' => 'test.txt',
            'tempName' => $path,
            'type' => 'text/plain',
            'size' => $size,
            'error' => UPLOAD_ERR_OK,
        ]);
    }
}
