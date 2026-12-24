<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2016 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\file\models;

use humhub\components\ActiveRecord;
use humhub\components\behaviors\GUID;
use humhub\components\behaviors\PolymorphicRelation;
use humhub\interfaces\ViewableInterface;
use humhub\libs\BasePermission;
use humhub\libs\StdClass;
use humhub\libs\UUIDValidator;
use humhub\modules\admin\permissions\ManageGroups;
use humhub\modules\admin\permissions\ManageUsers;
use humhub\modules\content\components\ContentActiveRecord;
use humhub\modules\content\components\ContentAddonActiveRecord;
use humhub\modules\content\interfaces\ContentProvider;
use humhub\modules\file\components\StorageManager;
use humhub\modules\file\components\StorageManagerInterface;
use humhub\modules\file\libs\FileMetadata;
use humhub\modules\file\libs\Metadata;
use humhub\modules\space\models\Space;
use humhub\modules\user\components\PermissionManager;
use humhub\modules\user\helpers\AuthHelper;
use humhub\modules\user\helpers\UserHelper;
use humhub\modules\user\models\Profile;
use humhub\modules\user\models\User;
use humhub\modules\user\permissions\ViewAboutPage;
use Throwable;
use Yii;
use yii\base\InvalidArgumentException;
use yii\base\InvalidConfigException;
use yii\db\ActiveQuery;
use yii\db\AfterSaveEvent;
use yii\db\Exception;
use yii\db\IntegrityException;
use yii\db\StaleObjectException;
use yii\helpers\Url;
use yii\web\UploadedFile;

/**
 * This is the model class for table "file".
 *
 * The following are the available columns in table 'file':
 *
 * @property int $id
 * @property string $guid
 * @property int $state
 * @property int $public whether the file is viewable by everyone, including guests (since 1.18.4)
 * @property int $standalone whether the file may exist without an attached record; the owning code
 *      holds the reference (e.g. by file id or guid), keeps it alive and is responsible for deleting it (since 1.18.4)
 * @property int|null $category Note, categories are still experimental. Expect changes in v1.16 (ToDo)
 * @property string $file_name
 * @property string $title
 * @property string $mime_type
 * @property string $size
 * @property int $total_size the bytes of the content and all variants in the storage (since 1.20, see {@see self::refreshTotalSize()})
 * @property-read Metadata $metadata since 1.15. Note, $metadata is still experimental. Expect changes in v1.16 (ToDo).
 *      This property is read-only in the sense that no new instance be assigned to the model.
 *      Edit data always by working on the object itself.
 *      You best retrieve is using `static::getMetadata()`.
 *      E.g, to set a value you could do:
 * ```
 *      // setting a single value
 *      $model->getMetadata()->property1 = "some value";
 *      // or
 *      $model->getMetadata()['property2'] = "some other value";
 *
 *      // setting multiple values
 *      $metadata = $model->getMetadata();
 *      $metadata->property1 = "some value";
 *      $metadata['property2'] = "some other value";
 *
 *      // alternatively, the `Metadata::addValues()` method can be used:
 *      $model->getMetadata()->addValues(['property1' => "some value", 'property2' => "some other value"] = "some other value";
 * ```
 *
 * @property string|null $object_model
 * @property int|null $object_id
 * @property int|null $content_id
 * @property int $sort_order
 * @property string|null $created_at
 * @property int|null $created_by
 * @property string|null $updated_at
 * @property int|null $updated_by
 * @property int|null $show_in_stream
 * @property string|null $hash_sha1
 *
 * @property StorageManager $store
 * @property FileHistory[] $historyFiles
 *
 * @mixin PolymorphicRelation
 * @mixin GUID
 *
 * Following properties are optional and for module-dependent use:
 * - title
 *
 * @since 0.5
 * @noinspection PropertiesInspection
 */
class File extends ActiveRecord implements ViewableInterface
{
    /**
     * @event Event that is triggered after a new file content has been stored.
     */
    public const EVENT_AFTER_NEW_STORED_FILE = 'afterNewStoredFile';

    /**
     * The numeric value of the published state is not yet finalized. Use with caution and expect a change of value in later versions.
     *
     * @deprecated since 1.15
     * @since 1.15
     */
    public const STATE_PUBLISHED = 1;

    /**
     * The longest description of an image (its alternative text, see [[getAltText()]])
     *
     * @since 1.20
     */
    public const ALT_TEXT_MAX_LENGTH = 1000;

    /**
     * @var int $old_updated_by
     */
    public $old_updated_by;

    /**
     * @var string $old_updated_at
     */
    public $old_updated_at;

    /**
     * @var StorageManagerInterface the storage manager
     *
     * @codingStandardsIgnoreStart PSR2.Methods.MethodDeclaration.Underscore
     */
    private $_store;
    /* @codingStandardsIgnoreEnd PSR2.Methods.MethodDeclaration.Underscore */

    /**
     * @inheritdoc
     */
    public static function tableName()
    {
        return 'file';
    }

    /**
     * @inheritdoc
     */
    public function rules()
    {
        return [
            [['mime_type'], 'string', 'max' => 150],
            [
                ['mime_type'],
                'match',
                'not' => true,
                'pattern' => '/[^a-zA-Z0-9\.ä\/\-\+]/',
                'message' => Yii::t('FileModule.base', 'Invalid Mime-Type'),
            ],
            [['category', 'size', 'state', 'sort_order'], 'integer'],
            [['file_name', 'title'], 'string', 'max' => 255],
            [['guid'], UUIDValidator::class],
            [['guid'], 'unique'],
        ];
    }

    /**
     * @inheritdoc
     */
    public function behaviors()
    {
        return [
            [
                'class' => PolymorphicRelation::class,
                'mustBeInstanceOf' => [ActiveRecord::class],
            ],
            [
                'class' => GUID::class,
            ],
        ];
    }

    public function __get($name)
    {
        if ($name === 'metadata') {
            return $this->getMetadata();
        }

        return parent::__get($name);
    }

    /**
     * Gets a query for [[FileHistory]].
     *
     * @return ActiveQuery
     */
    public function getHistoryFiles()
    {
        /** @noinspection MissedFieldInspection */
        return $this->hasMany(FileHistory::class, ['file_id' => 'id'])->orderBy(['created_at' => SORT_DESC, 'id' => SORT_DESC]);
    }

    /**
     * @inheritdoc
     */
    public function beforeSave($insert)
    {
        /**
         * Used for file history
         *
         * @see FileHistory::createEntryForFile()
         */
        $this->old_updated_by = $this->getOldAttribute('updated_by');
        $this->old_updated_at = $this->getOldAttribute('updated_at');

        $this->state ??= self::STATE_PUBLISHED;

        $this->sort_order ??= 0;

        $metadata = $this->getAttribute('metadata');

        if (($metadata instanceof StdClass) && !$metadata->isModified()) {
            $this->setAttribute('metadata', null);
        }

        return parent::beforeSave($insert);
    }

    /**
     * @inheritdoc
     */
    public function beforeDelete()
    {
        $this->getStore()->delete();
        FileHistory::deleteAll(['file_id' => $this->id]);

        return parent::beforeDelete();
    }

    /**
     * Returns the url to this file
     *
     * Available params (see also: DownloadAction)
     * - variant: the requested file variant
     * - download: force download option (default: false)
     *
     * @param array $params the params
     * @param bool $absolute
     * @return string the url to the file download
     */
    public function getUrl($params = [], $absolute = true)
    {
        // Handle old 'suffix' attribute for HumHub prior 1.1 versions
        if (is_string($params)) {
            $suffix = $params;
            $params = [];
            if ($suffix !== '') {
                $params['variant'] = $suffix;
            }
        }

        $params['guid'] = $this->guid;
        $params['hash_sha1'] = $this->getHash(8);
        array_unshift($params, '/file/file/download');
        return Url::to($params, $absolute);
    }

    /**
     * Get hash
     *
     * @param int $length Return number of first chars of the file hash, 0 - unlimited
     *
     * @return string
     * @throws InvalidConfigException
     */
    public function getHash($length = 0)
    {
        $store = $this->getStore();

        if (empty($this->hash_sha1) && $store->has()) {
            $checksum = $store->fs->checksum($store->get(), ['checksum_algo' => 'sha1']);
            $this->updateAttributes(['hash_sha1' => $checksum]);
        }

        return $length
            ? substr($this->hash_sha1 ?: '', 0, $length)
            : $this->hash_sha1;
    }

    /**
     * @inheritdoc
     */
    public function canView($user = null): bool
    {
        if ($this->public) {
            return true;
        }

        // File is not attached to any record: only viewable by its creator
        if (empty($this->object_model)) {
            $user = UserHelper::getUserByParam($user);
            return $user instanceof User && $this->created_by == $user->id;
        }

        $object = $this->getPolymorphicRelation();

        if ($object instanceof ViewableInterface) {
            return $object->canView($user);
        }

        // Content and content addons such as comments
        if ($object instanceof ContentProvider) {
            return $object->content->canView($user);
        }

        // Files embedded in the Space about text
        if ($object instanceof Space) {
            $user = UserHelper::getUserByParam($user);
            if (!$user instanceof User) {
                return AuthHelper::isGuestAccessEnabled() && $object->visibility == Space::VISIBILITY_ALL;
            }

            return $object->visibility != Space::VISIBILITY_NONE || $object->canAccessPrivateContent($user);
        }

        // Files embedded in a Markdown field of a user profile
        if ($object instanceof Profile) {
            return $this->canViewProfileFile($object, UserHelper::getUserByParam($user));
        }

        return true;
    }

    /**
     * Checks if the user may view a file attached to a user profile: with the About page of the profile, where its
     * Markdown fields are shown. The user managers, who edit the profile in the administration, may always.
     */
    private function canViewProfileFile(Profile $profile, ?User $user): bool
    {
        $owner = $profile->user;
        if ($owner === null) {
            return false;
        }

        if ($user instanceof \humhub\modules\user\models\User && ($owner->is($user)
            || (new PermissionManager(['subject' => $user]))->can([ManageUsers::class, ManageGroups::class]))) {
            return true;
        }

        if (!$owner->isActive()) {
            return false;
        }

        if (!$user instanceof \humhub\modules\user\models\User) {
            return AuthHelper::isGuestAccessEnabled()
                && $owner->visibility == User::VISIBILITY_ALL
                && $owner->getPermissionManager()->getGroupState(User::USERGROUP_GUEST, new ViewAboutPage())
                    == BasePermission::STATE_ALLOW;
        }

        return !$owner->isBlockedForUser($user) && $owner->getPermissionManager($user)->can(ViewAboutPage::class);
    }

    /**
     * Checks if given file can be deleted.
     *
     * If the file is not an instance of ContentActiveRecord or ContentAddonActiveRecord
     * the file is readable for all unless there is method canEdit or canDelete implemented.
     *
     * @param User|int|null $user the User (see UserHelper::getUserByParam())
 *
     * @throws IntegrityException
     * @throws InvalidConfigException
     * @throws Throwable
     * @throws \yii\base\Exception
     */
    public function canDelete($user = null): bool
    {
        // Standalone files are managed by the code that created them and cannot
        // be deleted through the generic file API
        if ($this->standalone) {
            return false;
        }

        $user = UserHelper::getUserByParam($user);

        $object = $this->getPolymorphicRelation();

        // File is not bound to an object: only its creator may delete it,
        // matching the ownership check enforced by canView()
        if ($object === null) {
            return $user instanceof User && $this->created_by == $user->id;
        }

        if ($object instanceof ContentAddonActiveRecord) {
            /** @var ContentAddonActiveRecord $object */
            // The files of a comment belong to the comment, not to the content it comments on. Moderators, who
            // may delete the whole comment but not edit it, may not remove its files one by one either.
            return $object->canEdit($user);
        }

        if ($object instanceof ContentActiveRecord) {
            /** @var ContentActiveRecord $object */
            return $object->content->canEdit($user);
        }

        if ($object instanceof ActiveRecord && method_exists($object, 'canEdit')) {
            /** @var ActiveRecord $object */
            return $object->canEdit($user);
        }

        return false;
    }

    /**
     * Checks if this file record is already attached to record.
     *
     * @return bool is whether in use or not
     */
    public function isAssigned()
    {
        return !empty($this->object_model);
    }

    /**
     * Checks if this file is attached to the given record
     *
     * @return bool
     */
    public function isAssignedTo(ActiveRecord $record)
    {
        return $this->object_model === PolymorphicRelation::getObjectModel($record) && $this->object_id == $record->getPrimaryKey();
    }

    /**
     * The description of an image for people who cannot see it (its alternative text, WCAG 1.1.1), given by its author;
     * null if there is none. Kept in the metadata (`altText`).
     *
     * @since 1.20
     */
    public function getAltText(): ?string
    {
        $text = $this->getMetadata()->altText ?? null;

        return is_string($text) && $text !== '' ? $text : null;
    }

    /**
     * Stores the description of an image, see [[getAltText()]]; an empty one removes it. At most
     * [[ALT_TEXT_MAX_LENGTH]] characters, which the caller validates.
     *
     * The metadata is written without `save()` (see [[FileMetadata]]), so a changed description of a stored file
     * triggers [[EVENT_AFTER_UPDATE]] here, with `metadata` as the changed attribute: whoever keeps something built
     * from the file learns of it as of any other update (e.g. the cached payloads of a comment, which carry the
     * description).
     *
     * @since 1.20
     */
    public function setAltText(?string $text): void
    {
        $text = trim((string)$text);
        $before = $this->getAltText();
        $stored = $this->getOldAttribute('metadata');

        FileMetadata::update($this, static function (Metadata $metadata) use ($text): void {
            if ($text === '') {
                unset($metadata->altText);
            } else {
                $metadata->altText = $text;
            }
        });

        if (!$this->isNewRecord && $this->getAltText() !== $before) {
            $this->trigger(self::EVENT_AFTER_UPDATE, new AfterSaveEvent(['changedAttributes' => ['metadata' => $stored]]));
        }
    }

    public function getMetadata(): Metadata
    {
        /** @var Metadata|null $metadata */
        $metadata = $this->getAttribute('metadata');

        if ($metadata instanceof Metadata) {
            return $metadata;
        }

        $metadata = new Metadata($metadata);

        $this->setAttribute('metadata', $metadata);

        return $metadata;
    }

    /**
     * @param string|array $metadata
     */
    public function setMetadata($metadata): File
    {
        /** @var Metadata|null $md */
        $md = $this->metadata;

        $md->addValues($metadata);

        return $this;
    }

    /**
     * Returns the StorageManager
     *
     * @return StorageManagerInterface
     * @throws InvalidConfigException
     */
    public function getStore()
    {
        if ($this->_store === null) {
            $this->_store = Yii::createObject(Yii::$app->getModule('file')->storageManagerClass);
            $this->_store->setFile($this);
        }

        return $this->_store;
    }

    /**
     * Returns all attached Files of the given $record.
     *
     * @return File[]
     */
    public static function findByRecord(ActiveRecord $record): array
    {
        return self::findAll(['object_model' => PolymorphicRelation::getObjectModel($record), 'object_id' => $record->getPrimaryKey()]);
    }

    /**
     * Get File History by ID
     *
     * @param int $fileHistoryId
     */
    public function getFileHistoryById($fileHistoryId): ?FileHistory
    {
        if (empty($fileHistoryId) || $this->isNewRecord) {
            return null;
        }

        return FileHistory::findOne(['id' => $fileHistoryId, 'file_id' => $this->id]);
    }

    /**
     * Sets a new file content based on an UploadedFile, new File or a file path.
     *
     * @param UploadedFile|File|string $file File object or path
     * @param bool $skipHistoryEntry Skipping the creation of a history entry, even if enabled by the record
     *
     * @throws Exception
     * @throws IntegrityException
     * @throws InvalidConfigException
     * @throws Throwable
     * @throws StaleObjectException
     * @since 1.10
     */
    public function setStoredFile($file, $skipHistoryEntry = false)
    {
        $this->beforeNewStoredFile($skipHistoryEntry);

        $store = $this->getStore();

        if ($file instanceof UploadedFile) {
            $store->set($file);
        } elseif ($file instanceof self) {
            if ($file->isAssigned()) {
                throw new InvalidArgumentException('Already assigned File records cannot stored as another File record.');
            }
            $store->setContent($file->store->getContent());
            $file->delete();
        } elseif (is_string($file) && $this->store->fs->has($file)) {
            $store->setContent($this->store->fs->read($file));
        } else {
            throw new InvalidArgumentException('Invalid parameter type.');
        }

        $this->afterNewStoredFile();
    }

    /**
     * Sets a new file content from a file on the local disk, streamed: a large file is never
     * read into memory. Unlike [[setStoredFile()]] with an `UploadedFile`, the file need not
     * come from an HTTP upload (e.g. the body of a WebDAV `PUT`).
     *
     * The caller validates the file (type, size) before, e.g. with the `FileValidator`.
     *
     * @param string $path a readable file
     * @param bool $skipHistoryEntry Skipping the creation of a history entry, even if enabled by the record
     *
     * @throws Exception
     * @throws IntegrityException
     * @throws InvalidConfigException
     * @since 1.20
     */
    public function setStoredFileByPath(string $path, bool $skipHistoryEntry = false): void
    {
        if (!is_file($path) || !is_readable($path)) {
            throw new InvalidArgumentException('Not a readable file: ' . $path);
        }

        $this->beforeNewStoredFile($skipHistoryEntry);
        $this->getStore()->setByPath($path);
        $this->afterNewStoredFile();
    }

    /**
     * Sets a new file content by a given string.
     *
     * @param string $content
     * @param bool $skipHistoryEntry Skipping the creation of a history entry, even if enabled by the record
     *
     * @throws Exception
     * @throws IntegrityException
     * @throws \yii\base\Exception
     * @since 1.10
     */
    public function setStoredFileContent($content, $skipHistoryEntry = false)
    {
        $this->beforeNewStoredFile($skipHistoryEntry);
        $this->getStore()->setContent($content);
        $this->afterNewStoredFile();
    }

    /**
     * Updates [[total_size]] from the storage: the content and all variants (versions, previews, subtitles …).
     *
     * Called by the storage manager after each change. A failing listing leaves the value unchanged.
     *
     * @since 1.20
     */
    public function refreshTotalSize(): void
    {
        if ($this->isNewRecord) {
            return;
        }

        try {
            $store = $this->getStore();
            $size = $store->has() ? $store->fileSize() : 0;
            foreach ($store->listVariants() as $variant) {
                $size += $variant['size'];
            }
        } catch (Throwable $e) {
            Yii::warning('Could not determine the size of file ' . $this->id . ': ' . $e->getMessage(), 'file');
            return;
        }

        if ((int)$this->total_size !== $size) {
            $this->updateAttributes(['total_size' => $size]);
        }
    }

    /**
     * Steps that must be executed before a new file content is set.
     *
     * @param bool $skipHistoryEntry Skipping the creation of a history entry, even if enabled by the record
     *
     * @throws Exception|IntegrityException|InvalidConfigException
     */
    private function beforeNewStoredFile(bool $skipHistoryEntry): void
    {
        if ($this->isNewRecord) {
            throw new Exception('File Record must be saved before setting a new file content.');
        }

        $store = $this->getStore();

        if ($store->has() && FileHistory::isEnabled($this) && !$skipHistoryEntry) {
            FileHistory::createEntryForFile($this);
        }

        $store->delete(null, ['file', ...Yii::$app->getModule('file')->persistentVariants]);
    }

    /**
     * Steps that must be performed after a new file content has been set.
     */
    private function afterNewStoredFile(): void
    {
        $store = $this->getStore();

        if ($store->has()) {
            // Make sure to update updated_by & updated_at and avoid save()
            $this->beforeSave(false);

            $this->updateAttributes([
                'hash_sha1' => $store->checksum(),
                'size' => $store->fileSize(),
                'updated_by' => $this->updated_by,
                'updated_at' => $this->updated_at,
            ]);
            $this->trigger(self::EVENT_AFTER_NEW_STORED_FILE);
        }
    }
}
