<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\file\controllers\api;

use humhub\components\api\BaseController;
use humhub\modules\file\handler\FileHandlerCollection;
use humhub\modules\file\libs\FileVariants;
use humhub\modules\file\libs\ImageHelper;
use humhub\modules\file\models\File;
use humhub\modules\file\models\FileHistory;
use humhub\modules\file\models\FileUpload;
use humhub\modules\file\serializers\FileHandlerSerializer;
use humhub\modules\file\serializers\FileSerializer;
use LengthException;
use Yii;
use yii\base\DynamicModel;
use yii\filters\VerbFilter;
use yii\helpers\ArrayHelper;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;
use yii\web\UploadedFile;

/**
 * The file API (see `docs/develop/concept-api.md`): uploads files, describes an image (`PATCH`, its alternative
 * text), deletes files again and lists the versions and the variants of one (see {@see FileVariants}).
 *
 * This is what the Vue `UploadField` posts to (see `docs/develop/ui-js-vuejs-forms.md`), and
 * the API counterpart of the legacy {@see \humhub\modules\file\actions\UploadAction} the
 * jQuery upload widget uses — same model, same validation, same image downscaling, so both
 * paths produce identical files.
 *
 * ## An upload is a batch, and reports per file
 *
 * A single request carries any number of files, and one invalid file among them must not
 * discard the valid ones — the user picked all of them in one go and would have to repeat the
 * whole selection. The response therefore reports outcomes per file:
 *
 * ```json
 * { "results": [ <file>, … ], "errors": [ { "fileName": "big.pdf", "messages": ["…"] } ] }
 * ```
 *
 * `200` whenever the request carried at least one file, even if every single one was
 * rejected: the request itself was processed, and a client showing per-file errors takes the
 * same code path either way. This is the one **deliberate deviation** from the platform's
 * `422 {"errors": …}` validation convention, which describes a request whose *fields* are
 * invalid — the case here is a batch item, not a field. A request with no file at all IS such
 * a malformed request, and answers `422`.
 *
 * ## Files arrive unattached
 *
 * Nothing is attached to a record here (no `objectModel`/`objectId` as in `UploadAction`): a
 * client uploads, keeps the returned guids, and submits them with its own form
 * (`fileList`) — which is also what makes removing a file before saving a purely client-side
 * operation. Unattached files are cleaned up by the file module's own cron job, exactly as
 * for the legacy path.
 *
 * @since 1.20
 */
class FileController extends BaseController
{
    /**
     * @inheritdoc
     */
    protected bool $allowSessionAuth = true;

    /**
     * @inheritdoc
     */
    protected array $scopes = ['versions' => 'content:read', 'variants' => 'content:read', 'handlers' => 'content:read', '*' => 'content:write'];

    /**
     * @inheritdoc
     */
    protected array $guestAllowedActions = ['versions', 'variants'];

    /**
     * @var string the request field name carrying the uploaded files
     */
    public const UPLOAD_FIELD = 'files';

    /**
     * @inheritdoc
     */
    public function behaviors()
    {
        return ArrayHelper::merge(parent::behaviors(), [
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'create' => ['POST'],
                    'delete' => ['DELETE'],
                    'update' => ['PATCH'],
                    'versions' => ['GET', 'HEAD'],
                    'variants' => ['GET', 'HEAD'],
                    'handlers' => ['GET', 'HEAD'],
                ],
            ],
        ]);
    }

    /**
     * Stores the uploaded files of the caller.
     */
    public function actionCreate()
    {
        $uploads = UploadedFile::getInstancesByName(self::UPLOAD_FIELD);

        if ($uploads === []) {
            Yii::$app->response->statusCode = 422;

            return ['errors' => [
                self::UPLOAD_FIELD => [Yii::t('FileModule.base', 'No file was uploaded.')],
            ]];
        }

        $results = [];
        $errors = [];

        foreach ($uploads as $upload) {
            $file = new FileUpload();
            $file->setUploadedFile($upload);

            if ($file->save()) {
                // Same post-processing the legacy upload action applies, so an image uploaded
                // through either path is stored at the same dimensions.
                ImageHelper::downscaleImage($file);
                $results[] = FileSerializer::file($file);
                continue;
            }

            $errors[] = [
                // The name as sent, not as stored: the client has to match the entry against
                // the file the user picked, and `FileValidator` may have rewritten
                // `file_name` (see its `validateFileName()`).
                'fileName' => $upload->name,
                'messages' => array_values(ArrayHelper::flatten($file->getErrors())),
            ];
        }

        return ['results' => $results, 'errors' => $errors];
    }

    /**
     * The versions of a file the caller may see, newest first (see
     * {@see FileSerializer::versions()}).
     *
     * Only for a file of a record that keeps a history ({@see FileHistory::isEnabled()}): any
     * other file has no versions, and the list would only name who uploaded it.
     */
    public function actionVersions($id)
    {
        $file = File::findOne(['id' => (int)$id]);

        if ($file === null) {
            throw new NotFoundHttpException();
        }

        if (!$file->canView()) {
            throw new ForbiddenHttpException();
        }

        if (!FileHistory::isEnabled($file)) {
            throw new NotFoundHttpException();
        }

        return ['results' => FileSerializer::versions($file)];
    }

    /**
     * All variants of a file the caller may see, ordered by name (see {@see FileSerializer::variants()}).
     * Read-only: variants are written by the features that know their content.
     */
    public function actionVariants($id)
    {
        return ['results' => FileSerializer::variants($this->findViewableFile($id))];
    }

    /**
     * The edit handlers of a file, as its "Open file" dialog has them (e.g. the subtitles of a video), for whoever may
     * edit it; none for anyone else. `{label, icon, attributes}` as {@see FileHandlerSerializer::handler()}: a client
     * runs one through its attributes, e.g. the editor of a rich text for a file in the text.
     *
     * @since 1.20
     */
    public function actionHandlers($id)
    {
        $file = $this->findViewableFile($id);
        $handlers = $file->canDelete() ? FileHandlerCollection::getByType(FileHandlerCollection::TYPE_EDIT, $file) : [];

        return ['results' => array_values(array_map([FileHandlerSerializer::class, 'handler'], $handlers))];
    }

    /**
     * A file the caller may see, by its id or its guid (a file of a rich text is known by its guid)
     */
    private function findViewableFile($id): File
    {
        $file = ctype_digit((string)$id) ? File::findOne(['id' => (int)$id]) : File::findOne(['guid' => (string)$id]);

        if ($file === null) {
            throw new NotFoundHttpException();
        }

        if (!$file->canView()) {
            throw new ForbiddenHttpException();
        }

        return $file;
    }

    /**
     * Changes what the author tells about a file: `altText`, the description of an image for people who cannot see it
     * (empty removes it). Allowed to whoever may delete the file.
     *
     * @since 1.20
     */
    public function actionUpdate($id)
    {
        $file = File::findOne(['id' => (int)$id]);

        if ($file === null) {
            throw new NotFoundHttpException();
        }

        if (!$file->canDelete()) {
            throw new ForbiddenHttpException();
        }

        $params = Yii::$app->request->getBodyParams();
        if (array_key_exists('altText', $params)) {
            $model = DynamicModel::validateData(['altText' => trim((string)$params['altText'])], [
                ['altText', 'string', 'max' => File::ALT_TEXT_MAX_LENGTH],
            ]);
            if ($model->hasErrors()) {
                return $this->validationErrors($model);
            }

            try {
                $file->setAltText($model->altText);
            } catch (LengthException) {
                // The metadata column counts bytes: e.g. emoji take four each
                return $this->validationErrors(['altText' => [Yii::t('FileModule.base', 'The description is too long.')]]);
            }
        }

        return FileSerializer::file($file);
    }

    /**
     * Deletes a file the caller is allowed to delete.
     */
    public function actionDelete($id)
    {
        $file = File::findOne(['id' => (int)$id]);

        if ($file === null) {
            throw new NotFoundHttpException();
        }

        // Covers all three ownership cases (standalone, unattached, attached to a record) -
        // see File::canDelete().
        if (!$file->canDelete()) {
            throw new ForbiddenHttpException();
        }

        $file->delete();

        Yii::$app->response->setStatusCode(204);

        return null;
    }
}
