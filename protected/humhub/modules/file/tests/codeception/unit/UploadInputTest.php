<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace tests\codeception\unit\modules\file;

use humhub\models\RecordMap;
use humhub\modules\file\widgets\UploadInput;
use humhub\modules\post\models\Post;
use humhub\modules\user\models\User;
use tests\codeception\_support\HumHubDbTestCase;

class UploadInputTest extends HumHubDbTestCase
{
    public function testHiddenInputIsNamedByAriaLabel(): void
    {
        $html = UploadInput::widget(['name' => 'files[]', 'url' => '/upload']);

        // Accessibility checkers (WAVE) inspect hidden inputs too, and warn of one named only by its title
        $this->assertStringContainsString('aria-label="Upload file"', $html);
        $this->assertStringNotContainsString('title=', $html);
    }

    public function testContentIsAddressedByItsRecordId(): void
    {
        $post = Post::findOne(['id' => 1]);

        $html = UploadInput::widget(['name' => 'files[]', 'model' => $post]);

        $this->assertStringContainsString('data-upload-record-id="' . RecordMap::getId($post) . '"', $html);
        $this->assertStringNotContainsString('data-upload-model', $html);
    }

    public function testNoRecordIdForAnUnsavedContentOrARecordThatIsNoContent(): void
    {
        $this->assertStringNotContainsString(
            'data-upload-record-id',
            UploadInput::widget(['name' => 'files[]', 'model' => new Post()]),
        );
        $this->assertStringNotContainsString(
            'data-upload-record-id',
            UploadInput::widget(['name' => 'files[]', 'model' => User::findOne(['id' => 1])]),
        );
        $this->assertStringNotContainsString(
            'data-upload-record-id',
            UploadInput::widget(['name' => 'files[]', 'model' => Post::findOne(['id' => 1]), 'attach' => false]),
        );
    }
}
