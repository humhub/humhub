<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2021 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace tests\codeception\unit\modules\file;

use humhub\modules\file\models\File;
use humhub\modules\file\models\FileHistory;
use humhub\modules\post\models\Post;
use tests\codeception\_support\HumHubDbTestCase;

class FileHistoryTest extends HumHubDbTestCase
{
    public function testRecordWithEnabledHistory(): void
    {
        $file = $this->prepareFile();
        $file->getPolymorphicRelation()->fileManagerEnableHistory = true;

        $file->setStoredFileContent('V1');
        $file->setStoredFileContent('V2');
        $file->setStoredFileContent('V3');

        // Test History creation
        $this->assertCount(2, $file->historyFiles);
        $this->assertSame('V3', $file->store->getContent());
    }

    public function testRollback(): void
    {
        $file = $this->prepareFile();
        $file->getPolymorphicRelation()->fileManagerEnableHistory = true;

        $file->setStoredFileContent('V1');
        $file->setStoredFileContent('V2');
        $file->setStoredFileContent('V3');

        /** @var FileHistory $previousVersion */
        $previousVersion = $file->getHistoryFiles()->one();

        // Test Rollback
        $file->setStoredFile($previousVersion->getFileStorePath());
        $this->assertSame('V2', $file->store->getContent());
    }


    public function testANewVersionFromAPathOnDiskIsAVersionLikeAnyOther(): void
    {
        $file = $this->prepareFile();
        $file->getPolymorphicRelation()->fileManagerEnableHistory = true;
        $file->setStoredFileContent('V1');

        $path = tempnam(sys_get_temp_dir(), 'history');
        file_put_contents($path, 'Version 2');
        $file->setStoredFileByPath($path);
        unlink($path);

        $this->assertSame('Version 2', $file->store->getContent());
        $this->assertSame(9, (int)$file->size);
        $this->assertSame(sha1('Version 2'), $file->hash_sha1);
        $this->assertCount(1, $file->historyFiles);
    }

    public function testDeletingAVersionKeepsTheFileAndTheOtherVersions(): void
    {
        $file = $this->prepareFile();
        $file->getPolymorphicRelation()->fileManagerEnableHistory = true;

        $file->setStoredFileContent('V1');
        $file->setStoredFileContent('V2');
        $file->setStoredFileContent('V3');

        [$newest, $oldest] = $file->getHistoryFiles()->orderBy(['id' => SORT_DESC])->all();
        $oldest->delete();

        $this->assertFalse($file->store->has($oldest->getFileVariantId()));
        $this->assertSame('V2', $file->store->getContent($newest->getFileVariantId()));
        $this->assertSame('V3', $file->store->getContent());
    }

    public function testRecordWithDisabledHistory(): void
    {
        $file = $this->prepareFile();

        $file->setStoredFileContent('V1');
        $file->setStoredFileContent('V2');
        $file->setStoredFileContent('V3');

        $this->assertCount(0, $file->historyFiles);
        $this->assertSame('V3', $file->store->getContent());
    }


    /**
     * @return File
     */
    private function prepareFile(): File
    {
        // A file can only be attached by its own creator, so we need an authenticated
        // user in context for both creating and attaching the file (see FileManager::attach()).
        self::becomeUser('Admin');

        $post = Post::findOne(['id' => 1]);

        $file = new File();
        $file->file_name = "Test";
        $file->save();

        $post->fileManager->attach($file);

        return $file;
    }

}
