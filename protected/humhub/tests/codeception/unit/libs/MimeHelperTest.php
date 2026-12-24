<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2018 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\tests\codeception\unit;

use Codeception\Attribute\DataProvider;
use Codeception\Test\Unit;
use humhub\libs\MimeHelper;
use humhub\modules\file\models\File;

/**
 * Class MimeHelperTest
 */
class MimeHelperTest extends Unit
{
    /**
     * Test valid extension
     */
    #[DataProvider('dataValidExtension')]
    public function testValidExtension(string $expected, string $actual): void
    {
        $this->assertEquals($expected, MimeHelper::getMimeIconClassByExtension($actual));
    }

    /**
     * Test valid extension
     */
    #[DataProvider('dataValidExtension')]
    public function testValidExtensionFileObject(string $expected, string $actual): void
    {
        $temp = new File();
        $temp->file_name = uniqid() . '.' . $actual;

        $this->assertEquals($expected, MimeHelper::getMimeIconClassByExtension($temp));
    }

    /**
     * Testcases for valid extension
     */
    public static function dataValidExtension(): array
    {
        return [
            'word' => [MimeHelper::ICON_WORD, 'doc'],
            'excel' => [MimeHelper::ICON_EXCEL, 'xls'],
            'powerpoint' => [MimeHelper::ICON_POWERPOINT, 'ppt'],
            'pdf' => [MimeHelper::ICON_PDF, 'pdf'],
            'image' => [MimeHelper::ICON_IMAGE, 'jpg'],
            'audio' => [MimeHelper::ICON_AUDIO, 'mp3'],
            'video' => [MimeHelper::ICON_VIDEO, 'avi'],
            'zip' => [MimeHelper::ICON_ZIP, 'zip'],
        ];
    }

    /**
     * Test unknown extension
     */
    public function testUnknownExtension(): void
    {
        $this->assertEquals(MimeHelper::ICON_FILE, MimeHelper::getMimeIconClassByExtension('unknown'));
    }

    /**
     * Test unknown extension
     */
    public function testUnknownExtensionFileObject(): void
    {
        $temp = new File();
        $temp->file_name = 'test.unknown';

        $this->assertEquals(MimeHelper::ICON_FILE, MimeHelper::getMimeIconClassByExtension($temp));
    }

    #[DataProvider('dataIconNames')]
    public function testIconNameByExtension(string $expected, string $extension): void
    {
        $this->assertSame($expected, MimeHelper::getIconNameByExtension($extension));
    }

    public function testIconNameByFileObject(): void
    {
        $file = new File();
        $file->file_name = 'Report.PDF';

        $this->assertSame('file-type-pdf', MimeHelper::getIconNameByExtension($file));
    }

    public static function dataIconNames(): array
    {
        return [
            ['file-type-pdf', 'pdf'],
            ['file-type-pdf', 'PDF'],
            ['file-type-doc', 'docx'],
            ['file-type-doc', 'odt'],
            ['file-type-xls', 'xlsx'],
            ['file-type-csv', 'tsv'],
            ['file-type-ppt', 'key'],
            ['file-type-txt', 'log'],
            ['file-type-svg', 'svg'],
            ['file-type-jpg', 'jpeg'],
            ['file-type-png', 'png'],
            ['file-type-bmp', 'bmp'],
            ['photo', 'webp'],
            ['photo', 'heic'],
            ['file-music', 'flac'],
            ['movie', 'mkv'],
            ['file-zip', '7z'],
            ['file-type-html', 'htm'],
            ['file-type-css', 'scss'],
            ['file-type-js', 'mjs'],
            ['file-type-jsx', 'jsx'],
            ['file-type-ts', 'ts'],
            ['file-type-tsx', 'tsx'],
            ['file-type-vue', 'vue'],
            ['file-type-sql', 'sql'],
            ['file-type-rs', 'rs'],
            ['file-type-php', 'php'],
            ['file-type-xml', 'xml'],
            ['file-text', 'md'],
            ['file-code', 'py'],
            ['file-code', 'json'],
            ['file-settings', 'env'],
            ['file', 'unknown'],
            ['file', ''],
        ];
    }
}
