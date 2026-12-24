<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2017 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\file\actions;

use DateTimeImmutable;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use humhub\components\fs\LocalMountConfig;
use humhub\components\fs\MountConfigInterface;
use humhub\modules\file\converter\DisplayImage;
use humhub\modules\file\converter\PreviewImage;
use humhub\modules\file\libs\FileHelper;
use humhub\modules\file\libs\FileVariants;
use humhub\modules\file\models\File;
use humhub\modules\file\Module;
use humhub\modules\user\models\User;
use Yii;
use yii\base\Action;
use yii\base\Exception;
use yii\filters\HttpCache;
use yii\web\BadRequestHttpException;
use yii\web\HttpException;

/**
 * DownloadAction
 *
 * @since 1.2
 *
 * @property-read string $storedFilePath
 * @property-read string $fileName
 * @property-read Module $module
 */
class DownloadAction extends Action
{
    /**
     * @see HttpCache
     * @var bool enable Http Caching
     */
    public bool $enableHttpCache = true;

    /**
     * @var File|null the requested file object
     */
    protected ?File $file = null;

    /**
     * @var string|null the requested file variant
     */
    protected ?string $variant = null;

    /**
     * @var bool force download response
     */
    protected bool $download = false;

    /**
     * @inheritdoc
     * @throws HttpException
     */
    public function init(): void
    {
        $guid = Yii::$app->request->get('guid');
        $token = Yii::$app->request->get('token');
        if (!is_string($guid) || ($token !== null && !is_string($token))) {
            throw new BadRequestHttpException('Invalid request parameter!');
        }

        $this->loadFile($guid, $token);
        $this->download = (bool)Yii::$app->request->get('download', false);
        $this->loadVariant($this->prepareVariant(Yii::$app->request->get('variant')));

        if (!$this->file->store->has($this->variant)) {
            throw new HttpException(404, Yii::t('FileModule.base', 'Could not find requested file!'));
        }
    }

    /**
     * @inheritdoc
     * @throws HttpException
     */
    public function beforeRun()
    {
        if (Yii::$app->request->isPjax) {
            throw new HttpException(400, 'File downloads are not allowed with pjax!');
        }

        if (!parent::beforeRun()) {
            return false;
        }

        if (!$this->enableHttpCache) {
            return true;
        }

        $httpCache = new HttpCache();
        // The response depends on the access check for the current user and carries its session cookies,
        // so by default only the user's browser may store it, never a shared cache (Yii's default is `public`)
        $httpCache->cacheControlHeader = $this->getModule()->downloadCacheControl;
        $httpCache->lastModified = (fn() => Yii::$app->formatter->asTimestamp($this->file->updated_at));
        $httpCache->etagSeed = (fn() => $this->file->store->checksum($this->variant, 'md5'));
        return (bool) $httpCache->beforeAction($this);
    }

    /**
     * @inheritdoc
     */
    public function run(): void
    {
        $fileName = $this->getFileName();
        $mimeType = $this->file->store->mimeType($this->variant);

        // The subtitles of a `<track>`: shown inline and streamed from here, a redirect to a storage URL would need CORS
        $variantContentType = $this->variant !== null ? FileVariants::getContentType($this->variant) : null;

        $options = [
            'inline' => $variantContentType !== null
                ? !$this->download
                : (!$this->download && in_array($mimeType, $this->getModule()->inlineMimeTypes, true)),
            'mimeType' => $variantContentType ?? $mimeType,
        ];

        $dataMountConfig = Yii::$app->fs->getDataMountConfig();
        if ($this->getModule()->settings->get('useXSendfile') && $dataMountConfig instanceof LocalMountConfig) {
            Yii::$app->response->xSendFile(
                Yii::getAlias($dataMountConfig->path) . DIRECTORY_SEPARATOR . $this->file->store->get($this->variant),
                $fileName,
                $options,
            );
        } elseif ($variantContentType === null && $dataMountConfig->useTemporaryUrls()) {
            // The object key ends in `file`, so the backend has to be told the real file name and
            // mime type - otherwise the browser derives both from the redirect target's path.
            $url = Yii::$app->fs->getDataMount()->temporaryUrl(
                $this->file->store->get($this->variant),
                new DateTimeImmutable('+1 hour'),
                [
                    MountConfigInterface::CONFIG_CONTENT_DISPOSITION => FileHelper::getContentDispositionHeaderValue(
                        $options['inline'] ? 'inline' : 'attachment',
                        $fileName,
                    ),
                    MountConfigInterface::CONFIG_CONTENT_TYPE => $mimeType,
                ],
            );
            Yii::$app->response->redirect($url);
        } else {
            $options['fileSize'] = $this->file->store->fileSize($this->variant);
            Yii::$app->response->sendStreamAsFile(
                $this->file->store->getContentStream($this->variant),
                $fileName,
                $options,
            );
        }
    }

    /**
     * Loads the file by given guid
     *
     * @param string $guid
     *
     * @throws HttpException
     */
    protected function loadFile(?string $guid, ?string $token = null)
    {
        $file = File::findOne(['guid' => $guid]);

        if ($file === null) {
            throw new HttpException(404, Yii::t('FileModule.base', 'Could not find requested file!'));
        }

        $user = $token !== null
            ? static::getUserByDownloadToken($token, $file)
            : Yii::$app->user->identity;

        if (!$this->checkAccess($file, $user)) {
            throw new HttpException(401, Yii::t('FileModule.base', 'Insufficient permissions!'));
        }

        $this->file = $file;
    }

    /**
     * Checks if the given user may download the file.
     *
     * Modules serving standalone files with custom access rules can subclass
     * this action and override this method.
     *
     * @since 1.18.4
     */
    protected function checkAccess(File $file, ?User $user): bool
    {
        return $file->canView($user);
    }

    /**
     * Creates a variant made on its first request: the display version of an image ([[DisplayImage]]) or its
     * preview ([[PreviewImage]]), or its original where it gets none
     *
     * @param string|null $variant the requested variant
     * @return string|null the variant to serve
     * @since 1.20
     */
    protected function prepareVariant(?string $variant): ?string
    {
        if ($variant === PreviewImage::VARIANT) {
            $preview = new PreviewImage();

            return $preview->applyFile($this->file) ? $preview->getFilename() : null;
        }

        if ($variant !== DisplayImage::VARIANT) {
            return $variant;
        }

        return (new DisplayImage(['file' => $this->file]))->prepare() ? $variant : null;
    }

    /**
     * Loads a variant and verifies
     *
     * @param string|null $variant
     *
     * @throws HttpException
     */
    protected function loadVariant($variant)
    {
        // For compatibility reasons (prior 1.1) check the old 'suffix' parameter
        $variant ??= Yii::$app->request->get('suffix');

        // Check if variant is available by file
        if (($variant !== null) && !in_array($variant, $this->file->store->getVariants(), true)) {
            throw new HttpException(404, Yii::t('FileModule.base', 'Could not find requested file variant!'));
        }

        $this->variant = $variant;
    }

    /**
     * Returns the file module
     */
    protected function getModule(): Module
    {
        return Yii::$app->getModule('file');
    }

    /**
     * Returns the filename
     *
     * @return string
     */
    protected function getFileName()
    {
        if (!$this->variant) {
            return $this->file->file_name;
        }

        // Build filename by variant
        if (FileHelper::hasExtension($this->variant)) {
            // Use extension of variant
            $variantParts = pathinfo($this->variant);
            $orgParts = pathinfo($this->file->file_name);
            return $orgParts['filename'] . '_' . $variantParts['filename'] . '.' . $variantParts['extension'];
        }
        if (FileHelper::hasExtension($this->file->file_name)) {
            // Use extension of original file
            $parts = pathinfo($this->file->file_name);
            return $parts['filename'] . '_' . $this->variant . '.' . $parts['extension'];
        }

        return $this->file->file_name . '_' . $this->variant;
    }

    /**
     * Returns the User model by given JWT token
     *
     * Only enabled users are returned, since the tokens do not expire.
     *
     * @return User|null
     */
    public static function getUserByDownloadToken(string $token, File $file)
    {
        try {
            $decoded = JWT::decode($token, new Key(static::getDownloadTokenKey(), 'HS256'));
        } catch (\Exception $ex) {
            Yii::warning('Could not decode provided JWT token. ' . $ex->getMessage());
        }
        if (!empty($decoded->sub) && !empty($decoded->aud) && $decoded->aud == $file->id) {
            return User::findOne(['id' => $decoded->sub, 'status' => User::STATUS_ENABLED]);
        }

        return null;
    }

    /**
     * Returns a token to access this file by JWT token
     *
     * @return string
     */
    public static function generateDownloadToken(File $file, User $user)
    {
        $token = [
            'iss' => 'dld-token-v1',
            'sub' => $user->id,
            'aud' => $file->id,
        ];
        return JWT::encode($token, static::getDownloadTokenKey(), 'HS256');
    }

    /**
     * @return string the secret key for file download tokens
     * @throws Exception
     */
    private static function getDownloadTokenKey()
    {
        /** @var Module $module */
        $module = Yii::$app->getModule('file');

        $key = $module->settings->get('downloadTokenKey');
        if (empty($key)) {
            $key = Yii::$app->security->generateRandomString(32);
            $module->settings->set('downloadTokenKey', $key);
        }

        return $key;
    }
}
