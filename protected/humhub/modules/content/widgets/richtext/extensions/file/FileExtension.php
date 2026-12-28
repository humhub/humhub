<?php

namespace humhub\modules\content\widgets\richtext\extensions\file;

use Exception;
use humhub\libs\UUID;
use humhub\modules\content\widgets\richtext\extensions\link\LinkParserBlock;
use humhub\modules\content\widgets\richtext\extensions\link\RichTextLinkExtension;
use humhub\modules\content\widgets\richtext\extensions\link\RichTextLinkExtensionMatch;
use humhub\modules\file\libs\FileHelper;
use humhub\modules\file\models\File;
use humhub\modules\file\models\FileUpload;
use Throwable;
use Yii;
use humhub\components\ActiveRecord;
use yii\web\UploadedFile;

/**
 * This LinkExtension is used to represent mentionings in the richtext as:
 *
 * [<name>](mention:<guid> "<url>")
 */
class FileExtension extends RichTextLinkExtension
{
    public $key = 'file-guid';

    /**
     * @var array<string, File|null> the files linked in the text which is converted, see [[findFiles()]]
     */
    private array $files = [];

    /**
     * @inheritDoc
     */
    public function onBeforeConvertLink(LinkParserBlock $linkBlock): void
    {
        $guid = $this->cutExtensionKeyFromUrl($linkBlock->getUrl());

        $file = self::findFile($guid, $this->files);

        if (!$file instanceof File) {
            $linkBlock->setResult($linkBlock->getParsedText());
            return;
        }

        // The text of an image is its alt attribute, which is encoded when the tag is rendered
        $text = $linkBlock->isImage() ? (string) $linkBlock->getText() : $linkBlock->getParsedText();

        $linkBlock->setBlock($text, $file->getUrl(), null, $file->id);
    }

    /**
     * Returns the GUIDs of the files a rich text references
     *
     * @param string|null $text rich text
     * @return string[]
     * @since 1.20
     */
    public static function getFileGuids(?string $text): array
    {
        $guids = [];
        if (!empty($text)) {
            foreach (static::scanLinkExtension($text, 'file-guid') as $match) {
                if ($match->getExtensionId()) {
                    $guids[] = $match->getExtensionId();
                }
            }
        }

        return array_values(array_unique($guids));
    }

    /**
     * Returns the GUIDs of the files an edit removed from a rich text. A GUID the new text still contains in any form
     * is not one of them, as the files are deleted then.
     *
     * @return string[]
     * @since 1.20
     */
    public static function getRemovedFileGuids(?string $oldText, ?string $newText): array
    {
        return array_values(array_filter(
            static::getFileGuids($oldText),
            static fn(string $guid): bool => stripos((string) $newText, $guid) === false,
        ));
    }

    public static function buildFileLink(File $file): string
    {

        return static::buildLink($file->file_name, 'file-guid:' . $file->guid, $file->getUrl([], true));
    }

    public static function buildFileNotFound($name, $guid): string
    {
        return '[' . $name . '](mention:' . $guid . ' "#")';
    }

    public function onBeforeConvert(string $text, string $format, array $options = []): string
    {
        $this->files = self::findFiles($this->scanExtension($text));

        return $text;
    }

    /**
     * @inheritDoc
     */
    public function onAfterConvert(string $text, string $format, array $options = []): string
    {
        $this->files = [];

        return parent::onAfterConvert($text, $format, $options);
    }

    /**
     * Finds a linked file: from the ones of the text if given, a value which is no GUID not at all
     *
     * @param array<string, File|null> $files the ones of the text, see [[findFiles()]]
     */
    private static function findFile(string $guid, array $files): ?File
    {
        if (UUID::validate($guid) === null) {
            return null;
        }

        $guid = strtolower($guid);
        if (array_key_exists($guid, $files)) {
            return $files[$guid];
        }

        return File::findOne(['guid' => $guid]);
    }

    /**
     * Finds the files linked in a text together, with one query, as a text can contain thousands of file links
     *
     * @param RichTextLinkExtensionMatch[] $matches
     * @return array<string, File|null> by lower case GUID, null if none was found
     */
    private static function findFiles(array $matches): array
    {
        $files = [];
        foreach ($matches as $match) {
            $guid = strtolower((string) $match->getExtensionId());
            if (UUID::validate($guid) !== null) {
                $files[$guid] = null;
            }
        }

        if ($files === []) {
            return [];
        }

        foreach (File::find()->andWhere(['guid' => array_keys($files)])->all() as $file) {
            $files[strtolower((string) $file->guid)] = $file;
        }

        return $files;
    }

    public function onPostProcess(string $text, ActiveRecord $record, ?string $attribute, array &$result): string
    {
        if ($record->isNewRecord) {
            // We can't attach files to unpersisted records
            return $text;
        }

        $result[$this->key] = [];
        foreach ($this->scanExtension($text) as $match) {
            if ($match->getExtensionId()) {
                if ($this->attach($record, $match->getExtensionId())) {
                    $result[$this->key][] = $match->getExtensionId();
                }
            }
        }

        $text = static::replaceLinkExtension($text, 'data', function (RichTextLinkExtensionMatch $match) use ($record, &$result) {
            if ($match->getExtensionId()) {
                $file = $this->parseBase64Data($match->getExtensionId(), $record);
                if ($file && $file->guid) {
                    $result[$this->key][] = $file->guid;
                    // return '['.$file->file_name.'](file-guid:'.$file->guid.' "'.$file->file_name.'"'.(isset($match[4]) ? $match[4] : '').')';
                    return $this->buildExtensionLink($file->file_name, $file->guid, $file->file_name, $match->getAddition());
                }
            }

            return Yii::t('ContentModule.richtexteditor', '[Invalid file]');
        });

        // Compatibility with HumHub < 1.8
        $result['files'] = $result[$this->key];

        return $text;
    }

    private function attach(ActiveRecord $record, $fileGuid): bool
    {
        try {
            $file = File::findOne(['guid' => $fileGuid]);

            if (!$file) {
                return false;
            }

            $record->fileManager->attach($file);

            // A file the text shows is not listed as an attachment as well
            if ($file->show_in_stream && $file->isAssignedTo($record)) {
                $file->updateAttributes(['show_in_stream' => 0]);
            }

            return true;
        } catch (Exception $e) {
            Yii::error($e);
            return false;
        }
    }

    /**
     * Parses the base64 data string and creates and attaches the file to the record
     * @return bool|FileUpload
     */
    private function parseBase64Data($dataStr, ActiveRecord $record)
    {
        try {
            preg_match('/^([-\w.]+\/[-\w.+]+);([^,]+),([a-zA-Z0-9\/\r\n+]*={0,2})$/s', (string) $dataStr, $matches);

            if (!isset($matches[1]) || !isset($matches[3])) {
                return false;
            }

            $mime = $matches[1];
            $extensions = FileHelper::getExtensionsByMimeType($mime);

            if (empty($extensions)) {
                return false;
            }

            $extension = end($extensions);
            $data = $this->decode_base64($matches[3]);

            if (!$data) {
                return false;
            }

            $uploadedFile = new UploadedFile([
                'name' => 'someFile.' . $extension,
                'tempName' => $this->createTmpFile($data),
                'size' => strlen($data),
                'type' => $mime,
            ]);

            $fileUpload = new FileUpload(['show_in_stream' => 0]);
            $fileUpload->setUploadedFile($uploadedFile);

            if (!$fileUpload->save()) {
                return false;
            }

            $fileUpload->updateAttributes(['file_name' => $fileUpload->guid . '.' . $extension]);

            // Since the file is not a real upload, FileUpload won't set the content automatically
            $fileUpload->setStoredFileContent($data);
            $this->attach($record, $fileUpload);
            return $fileUpload;
        } catch (Throwable $e) {
            Yii::error($e);
        }

        return false;
    }

    /**
     * Decodes and validates base64 string
     *
     * @return bool|string
     */
    private function decode_base64($s)
    {
        // Decode the string in strict mode and check the results
        $decoded = base64_decode((string) $s, true);

        if ($decoded === false) {
            return false;
        }

        // Encode the string again
        if (base64_encode($decoded) != $s) {
            return false;
        }

        return $decoded;
    }

    /**
     * Creates a temp file with the given data
     *
     * @return bool|string
     */
    private function createTmpFile($data)
    {
        $temp = tempnam(sys_get_temp_dir(), 'tmp');
        $hanlde = fopen($temp, 'wb');
        fwrite($hanlde, (string) $data);
        fclose($hanlde);
        return $temp;
    }
}
