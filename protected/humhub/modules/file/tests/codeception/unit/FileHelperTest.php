<?php

declare(strict_types=1);

/*
 * @link      https://www.humhub.org/
 * @copyright Copyright (c) 2023 HumHub GmbH & Co. KG
 * @license   https://www.humhub.com/licences
 */

namespace tests\codeception\unit\modules\file;

use Exception;
use humhub\components\fs\LocalMountConfig;
use humhub\modules\file\converter\PreviewImage;
use humhub\modules\file\libs\FileHelper;
use humhub\modules\file\models\File;
use SplFileInfo;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;

class FileHelperTest extends HumHubDbTestCase
{
    protected $fixtureConfig = false;

    protected function setUp(): void
    {
        parent::setUp();

        Yii::$app->fs->mounts['fsDataTest'] = [
            'class' => LocalMountConfig::class,
            'path' => '@tests/codeception/_data',
        ];
        Yii::$app->fs->mountData = 'fsDataTest';

    }

    public function testHasExtension(): void
    {
        static::assertFalse(FileHelper::hasExtension(''));
        static::assertFalse(FileHelper::hasExtension('someDocument'));
        static::assertFalse(FileHelper::hasExtension('path/someDocument'));

        static::assertTrue(FileHelper::hasExtension('someDocument.z'));
        static::assertTrue(FileHelper::hasExtension('someDocument.doc'));
    }

    public function testHasExtensionFalsePositives(): void
    {
        // ToDo: False Positives

        $file = '.htaccess';
        static::assertTrue(FileHelper::hasExtension($file));
        static::assertSame('htaccess', pathinfo($file, PATHINFO_EXTENSION));
        static::assertSame('', pathinfo($file, PATHINFO_FILENAME));
        // possible solution
        static::assertFalse(self::hasExtension1($file));
        static::assertFalse(self::hasExtension2($file));

        $file = 'doc.';
        static::assertTrue(FileHelper::hasExtension($file));
        // possible solution
        static::assertFalse(self::hasExtension1($file));
        static::assertFalse(self::hasExtension2($file));

        $file = 'som/doc.with/extension';
        static::assertTrue(FileHelper::hasExtension($file));
        // possible solution
        static::assertFalse(self::hasExtension1($file));
        static::assertFalse(self::hasExtension2($file));

        static::assertFalse(self::hasExtension1(''));
        static::assertFalse(self::hasExtension2(''));
        static::assertFalse(self::hasExtension1('someDocument'));
        static::assertFalse(self::hasExtension2('someDocument'));
        static::assertFalse(self::hasExtension1('path/someDocument'));
        static::assertFalse(self::hasExtension2('path/someDocument'));

        static::assertTrue(self::hasExtension1('someDocument.z'));
        static::assertTrue(self::hasExtension2('someDocument.z'));
        static::assertTrue(self::hasExtension1('someDocument.doc'));
        static::assertTrue(self::hasExtension2('someDocument.doc'));
    }

    public function testGetExtension(): void
    {
        static::assertEquals('', FileHelper::getExtension(null));
        static::assertEquals('', FileHelper::getExtension(null));
    }

    public function testGetExtensionNotSupported(): void
    {
        static::assertEquals('', FileHelper::getExtension(new SplFileInfo(__FILE__)));
    }

    public function testGetContentDispositionHeaderValue(): void
    {
        // Plain ASCII names need no RFC 5987 variant
        static::assertSame(
            'attachment; filename="report.pdf"',
            FileHelper::getContentDispositionHeaderValue('attachment', 'report.pdf'),
        );

        static::assertSame(
            'inline; filename="report.pdf"',
            FileHelper::getContentDispositionHeaderValue('inline', 'report.pdf'),
        );

        // Non-ASCII names get a transliterated fallback plus the RFC 5987 variant
        static::assertSame(
            'attachment; filename="Ubersicht.pdf"; filename*=utf-8\'\'%C3%9Cbersicht.pdf',
            FileHelper::getContentDispositionHeaderValue('attachment', 'Übersicht.pdf'),
        );

        // Path separators must not leak into the fallback name
        static::assertSame(
            'attachment; filename="_etc_passwd"; filename*=utf-8\'\'etcpasswd',
            FileHelper::getContentDispositionHeaderValue('attachment', '/etc/passwd'),
        );

        // Quotes must be escaped, they would otherwise terminate the quoted string
        static::assertSame(
            'attachment; filename="say \"hi\".txt"; filename*=utf-8\'\'say%20%22hi%22.txt',
            FileHelper::getContentDispositionHeaderValue('attachment', 'say "hi".txt'),
        );
    }

    public function testCreateLinkException(): void
    {
        $path = 'test_image.jpg';

        $file = new File();

        $file->file_name = $path;

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('File GUID empty!');

        static::assertNull(FileHelper::createLink($file));
    }

    public function testCreateLink(): void
    {
        $label = 'my label';
        $path = 'test_image.jpg';
        $target = '_top';
        $variant = 'test';

        $file = new File();

        $file->file_name = $path;
        $file->guid = $guid = 'e882f005-efd5-4b8f-aadb-2726621b960f'; // file does not exist
        $hash = '';

        static::assertEquals(
            '<a href="http://localhost/index-test.php?r=file%2Ffile%2Fdownload&amp;guid=' . $guid . '&amp;hash_sha1=' . $hash . '" target="_blank" data-pjax-prevent data-file-download data-file-url="http://localhost/index-test.php?r=file%2Ffile%2Fdownload&amp;download=1&amp;guid=' . $guid . '&amp;hash_sha1=' . $hash . '" data-file-name="' . $path . '">' . $path . '</a>',
            FileHelper::createLink($file),
        );

        $file->guid = $guid = 'e882f005-efd5-4b8f-aadb-2726621b960a'; // file does exist
        $hash = '638184a3';

        static::assertEquals(
            '<a href="http://localhost/index-test.php?r=file%2Ffile%2Fdownload&amp;guid=' . $guid . '&amp;hash_sha1=' . $hash . '" target="_blank" data-pjax-prevent data-file-download data-file-url="http://localhost/index-test.php?r=file%2Ffile%2Fdownload&amp;download=1&amp;guid=' . $guid . '&amp;hash_sha1=' . $hash . '" data-file-name="' . $path . '">' . $path . '</a>',
            FileHelper::createLink($file),
        );

        static::assertEquals(
            '<a href="http://localhost/index-test.php?r=file%2Ffile%2Fdownload&amp;guid=' . $guid . '&amp;hash_sha1=' . $hash . '" label="' . $label . '" target="_blank" data-pjax-prevent data-file-download data-file-url="http://localhost/index-test.php?r=file%2Ffile%2Fdownload&amp;download=1&amp;guid=' . $guid . '&amp;hash_sha1=' . $hash . '" data-file-name="' . $path . '">' . $label . '</a>',
            FileHelper::createLink($file, null, ['label' => $label]),
        );

        // target gets ignored for downloads
        static::assertEquals(
            '<a href="http://localhost/index-test.php?r=file%2Ffile%2Fdownload&amp;guid=' . $guid . '&amp;hash_sha1=' . $hash . '" target="_blank" data-pjax-prevent data-file-download data-file-url="http://localhost/index-test.php?r=file%2Ffile%2Fdownload&amp;download=1&amp;guid=' . $guid . '&amp;hash_sha1=' . $hash . '" data-file-name="' . $path . '">' . $path . '</a>',
            FileHelper::createLink($file, null, ['target' => $target]),
        );

        $file->mime_type = $mimeType = 'image/jpeg';

        static::assertEquals(
            '<a href="http://localhost/index-test.php?r=file%2Ffile%2Fdownload&amp;guid=' . $guid . '&amp;hash_sha1=' . $hash . '" target="_blank" data-pjax-prevent data-file-download data-file-url="http://localhost/index-test.php?r=file%2Ffile%2Fdownload&amp;download=1&amp;guid=' . $guid . '&amp;hash_sha1=' . $hash . '" data-file-name="' . $path . '" data-file-mime="' . $mimeType . '">' . $path . '</a>',
            FileHelper::createLink($file),
        );

        static::assertEquals(
            '<a href="http://localhost/index-test.php?r=file%2Ffile%2Fdownload&amp;guid=' . $guid . '&amp;hash_sha1=' . $hash . '" target="_blank" data-pjax-prevent data-file-download data-file-url="http://localhost/index-test.php?r=file%2Ffile%2Fdownload&amp;download=1&amp;guid=' . $guid . '&amp;hash_sha1=' . $hash . '" data-file-name="' . $path . '" data-file-mime="' . $mimeType . '">' . $path . '</a>',
            FileHelper::createLink($file, ['variant' => $variant]),
        );

        static::assertEquals(
            '<a href="http://localhost/index-test.php?r=file%2Ffile%2Fdownload&amp;guid=' . $guid . '&amp;hash_sha1=' . $hash . '" target="_blank" data-pjax-prevent data-file-download data-file-url="http://localhost/index-test.php?r=file%2Ffile%2Fdownload&amp;download=1&amp;guid=' . $guid . '&amp;hash_sha1=' . $hash . '" data-file-name="' . $path . '" data-file-mime="' . $mimeType . '">' . $path . '</a>',
            FileHelper::createLink($file, ['download' => true]),
        );

        static::assertEquals(
            '<a href="http://localhost/index-test.php?r=file%2Ffile%2Fdownload&amp;guid=' . $guid . '&amp;hash_sha1=' . $hash . '" target="_blank" data-pjax-prevent data-file-download data-file-url="http://localhost/index-test.php?r=file%2Ffile%2Fdownload&amp;download=1&amp;guid=' . $guid . '&amp;hash_sha1=' . $hash . '" data-file-name="' . $path . '" data-file-mime="' . $mimeType . '">' . $path . '</a>',
            FileHelper::createLink($file, ['variant' => $variant, 'download' => true]),
        );
    }

    public function testGetFileInfosException(): void
    {
        $path = 'test_image.jpg';

        $file = new File();

        $file->file_name = $path;

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('File GUID empty!');

        static::assertNull(FileHelper::getFileInfos($file));
    }

    public function testGetFileInfos(): void
    {
        $file = new File();

        $file->file_name = $path = 'test_image.jpg';
        $file->guid = $guid = 'e882f005-efd5-4b8f-aadb-2726621b960f';
        $hash = '';

        $expected = [
            'name' => $path,
            'guid' => $guid,
            'size' => null,
            'mimeType' => null,
            'mimeIcon' => 'mime-image',
            'size_format' => '<span class="not-set">(not set)</span>',
            'url' => 'http://localhost/index-test.php?r=file%2Ffile%2Fdownload&guid=' . $guid . '&hash_sha1=' . $hash,
            'relUrl' => '/index-test.php?r=file%2Ffile%2Fdownload&guid=' . $guid . '&hash_sha1=' . $hash,
            'openLink' => '<a href="http://localhost/index-test.php?r=file%2Ffile%2Fdownload&amp;guid=' . $guid . '&amp;hash_sha1=' . $hash . '" target="_blank" data-pjax-prevent data-file-download data-file-url="http://localhost/index-test.php?r=file%2Ffile%2Fdownload&amp;download=1&amp;guid=' . $guid . '&amp;hash_sha1=' . $hash . '" data-file-name="' . $path . '">' . $path . '</a>',
            'thumbnailUrl' => '',
            'icon' => 'file-type-jpg',
            'downloadUrl' => 'http://localhost/index-test.php?r=file%2Ffile%2Fdownload&download=1&guid=' . $guid . '&hash_sha1=' . $hash,
            'id' => null,
            'altText' => null,
        ];

        static::assertEquals($expected, FileHelper::getFileInfos($file));

        $file->file_name = $path = Yii::getAlias('default_user.jpg');
        $file->guid = $guid = 'e882f005-efd5-4b8f-aadb-2726621b960a';
        $hash = '638184a3';

        $expected = [
            'name' => $path,
            'guid' => $guid,
            'size' => null,
            'mimeType' => null,
            'mimeIcon' => 'mime-image',
            'size_format' => '<span class="not-set">(not set)</span>',
            'url' => 'http://localhost/index-test.php?r=file%2Ffile%2Fdownload&guid=' . $guid . '&hash_sha1=' . $hash,
            'relUrl' => '/index-test.php?r=file%2Ffile%2Fdownload&guid=' . $guid . '&hash_sha1=' . $hash,
            'openLink' => '<a href="http://localhost/index-test.php?r=file%2Ffile%2Fdownload&amp;guid=' . $guid . '&amp;hash_sha1=' . $hash . '" target="_blank" data-pjax-prevent data-file-download data-file-url="http://localhost/index-test.php?r=file%2Ffile%2Fdownload&amp;download=1&amp;guid=' . $guid . '&amp;hash_sha1=' . $hash . '" data-file-name="' . $path . '">' . $path . '</a>',
            'thumbnailUrl' => '',
            'icon' => 'file-type-jpg',
            'downloadUrl' => 'http://localhost/index-test.php?r=file%2Ffile%2Fdownload&download=1&guid=' . $guid . '&hash_sha1=' . $hash,
            'id' => null,
            'altText' => null,
        ];

        static::assertEquals($expected, FileHelper::getFileInfos($file));

        $file->mime_type = $mimeType = 'image/jpeg';

        $expected = [
            'name' => $path,
            'guid' => $guid,
            'size' => null,
            'mimeType' => $mimeType,
            'mimeIcon' => 'mime-image',
            'size_format' => '<span class="not-set">(not set)</span>',
            'url' => 'http://localhost/index-test.php?r=file%2Ffile%2Fdownload&guid=' . $guid . '&hash_sha1=' . $hash,
            'relUrl' => '/index-test.php?r=file%2Ffile%2Fdownload&guid=' . $guid . '&hash_sha1=' . $hash,
            'openLink' => '<a href="http://localhost/index-test.php?r=file%2Ffile%2Fdownload&amp;guid=' . $guid . '&amp;hash_sha1=' . $hash . '" target="_blank" data-pjax-prevent data-file-download data-file-url="http://localhost/index-test.php?r=file%2Ffile%2Fdownload&amp;download=1&amp;guid=' . $guid . '&amp;hash_sha1=' . $hash . '" data-file-name="' . $path . '" data-file-mime="' . $mimeType . '">' . $path . '</a>',
            'thumbnailUrl' => 'http://localhost/index-test.php?r=file%2Ffile%2Fdownload&variant=preview-image&guid=' . $guid . '&hash_sha1=' . $hash,
            'icon' => 'file-type-jpg',
            'downloadUrl' => 'http://localhost/index-test.php?r=file%2Ffile%2Fdownload&download=1&guid=' . $guid . '&hash_sha1=' . $hash,
            'id' => null,
            'altText' => null,
        ];

        static::assertEquals($expected, FileHelper::getFileInfos($file));

        $expected['url'] = 'http://localhost/index-test.php?r=file%2Ffile%2Fdownload&guid=' . $guid . '&hash_sha1=' . $hash;
        $expected['relUrl'] = '/index-test.php?r=file%2Ffile%2Fdownload&guid=' . $guid . '&hash_sha1=' . $hash;
        $expected['openLink'] = '<a href="http://localhost/index-test.php?r=file%2Ffile%2Fdownload&amp;guid=' . $guid . '&amp;hash_sha1=' . $hash . '" target="_blank" data-pjax-prevent data-file-download data-file-url="http://localhost/index-test.php?r=file%2Ffile%2Fdownload&amp;download=1&amp;guid=' . $guid . '&amp;hash_sha1=' . $hash . '" data-file-name="' . $path . '" data-file-mime="' . $mimeType . '">' . $path . '</a>';

        static::assertEquals($expected, FileHelper::getFileInfos($file));
    }

    public function testGetFileInfosDoesNotCreateThePreview(): void
    {
        $file = new File();
        $file->file_name = 'large.jpeg';
        $file->mime_type = 'image/jpeg';
        static::assertTrue($file->save());
        $file->setStoredFileContent($this->createJpeg(4000, 3000));

        $infos = FileHelper::getFileInfos($file);

        static::assertSame($file->getUrl(PreviewImage::VARIANT), $infos['thumbnailUrl']);
        static::assertStringContainsString('variant=' . PreviewImage::VARIANT, $infos['thumbnailUrl']);
        static::assertFalse($file->store->has(PreviewImage::VARIANT), 'The upload response creates no preview');

        // The first request of the URL creates it
        $preview = new PreviewImage();
        static::assertTrue($preview->applyFile($file));
        $preview->getUrl();
        static::assertTrue($file->store->has(PreviewImage::VARIANT));
    }

    private function createJpeg(int $width, int $height): string
    {
        $image = imagecreatetruecolor($width, $height);
        for ($i = 0; $i < 200; $i++) {
            imagefilledellipse($image, random_int(0, $width), random_int(0, $height), 300, 300, random_int(0, 0xFFFFFF));
        }
        ob_start();
        imagejpeg($image, null, 90);

        return (string)ob_get_clean();
    }

    public function testExistsStreamFile(): void
    {
        $hidden = $this->createStreamFile(['show_in_stream' => 0, 'created_by' => 3]);
        $visible = $this->createStreamFile(['show_in_stream' => 1, 'created_by' => 3]);

        static::assertFalse(FileHelper::existsStreamFile(null, 3));
        static::assertFalse(FileHelper::existsStreamFile([], 3));
        static::assertFalse(FileHelper::existsStreamFile('', 3));
        static::assertFalse(FileHelper::existsStreamFile([''], 3));
        static::assertFalse(FileHelper::existsStreamFile([$hidden->guid], 3));
        static::assertFalse(FileHelper::existsStreamFile($hidden->guid, 3));
        static::assertTrue(FileHelper::existsStreamFile([$hidden->guid, $visible->guid], 3));
        static::assertTrue(FileHelper::existsStreamFile($hidden->guid . ', ' . $visible->guid, 3));
    }

    public function testExistsStreamFileOfAnotherUserOrGuest(): void
    {
        $file = $this->createStreamFile(['show_in_stream' => 1, 'created_by' => 2]);

        static::assertTrue(FileHelper::existsStreamFile([$file->guid], 2));
        static::assertFalse(FileHelper::existsStreamFile([$file->guid], 3));
        // Without a user ID the current user is used, which is a guest here
        static::assertFalse(FileHelper::existsStreamFile([$file->guid]));
    }

    public function testFilterStreamFiles(): void
    {
        $hidden = $this->createStreamFile(['show_in_stream' => 0, 'created_by' => 3]);
        $visible = $this->createStreamFile(['show_in_stream' => 1, 'created_by' => 3]);
        $other = $this->createStreamFile(['show_in_stream' => 1, 'created_by' => 2]);

        static::assertSame([], FileHelper::filterStreamFiles(null, 3));
        static::assertSame([], FileHelper::filterStreamFiles([], 3));
        static::assertSame([], FileHelper::filterStreamFiles('', 3));
        static::assertSame([], FileHelper::filterStreamFiles([$hidden->guid, 'unknown'], 3));
        static::assertSame([$visible->guid], FileHelper::filterStreamFiles([$hidden->guid, $visible->guid, $other->guid], 3));
        static::assertSame([$visible->guid], FileHelper::filterStreamFiles($hidden->guid . ', ' . $visible->guid, 3));
        // Without a user ID the current user is used, which is a guest here
        static::assertSame([], FileHelper::filterStreamFiles([$visible->guid]));
    }

    /**
     * @param array<string, int> $attributes
     */
    private function createStreamFile(array $attributes): File
    {
        $file = new File();
        $file->file_name = 'test.txt';
        static::assertTrue($file->save());
        $file->updateAttributes($attributes);

        return $file;
    }

    public static function hasExtension1(string $file): bool
    {
        return pathinfo($file, PATHINFO_FILENAME) && pathinfo($file, PATHINFO_EXTENSION);
    }

    public static function hasExtension2(string $file): bool
    {
        $path_parts = pathinfo($file);
        return ($path_parts['filename'] ?? false) && ($path_parts['extension'] ?? false);
    }
}
