<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\file\controllers\api;

use humhub\components\ActiveRecord;
use humhub\components\api\BaseController;
use humhub\components\behaviors\PolymorphicRelation;
use humhub\helpers\DataTypeHelper;
use humhub\interfaces\ViewableInterface;
use humhub\modules\content\components\ContentActiveRecord;
use humhub\modules\file\handler\FileHandlerCollection;
use humhub\modules\file\libs\FileHelper;
use humhub\modules\file\libs\FileVariants;
use humhub\modules\file\libs\ImageHelper;
use humhub\modules\file\models\File;
use humhub\modules\file\models\FileHistory;
use humhub\modules\file\models\FileUpload;
use humhub\modules\file\serializers\FileHandlerSerializer;
use humhub\modules\file\serializers\FileSerializer;
use humhub\modules\space\models\Space;
use LengthException;
use Throwable;
use Yii;
use yii\base\DynamicModel;
use yii\filters\VerbFilter;
use yii\helpers\ArrayHelper;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;
use yii\web\UploadedFile;

/**
 * The file API (see `docs/develop/concept-api.md`): uploads files, describes an image (`PATCH`, its alternative
 * text), deletes files again, lists the files of a record and the versions and the variants of a file (see
 * {@see FileVariants}).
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
    protected array $scopes = ['index' => 'content:read', 'versions' => 'content:read', 'variants' => 'content:read', 'handlers' => 'content:read', '*' => 'content:write'];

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
                    'index' => ['GET', 'HEAD'],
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
     * The files of a record (`GET file?objectModel=<class>&objectId=<id>`): those it lists as its attachments, the
     * files shown in the stream (`show_in_stream`, see {@see FileSerializer::forRecord()}). The files its rich text
     * embeds are not among them: they are taken out of the stream when the text is saved, and stay with the text.
     * `{"results": [<file>, …]}`, each file with its `viewUrl` when a file handler offers one (as in the `files` of a
     * comment).
     *
     * An edit form lists the attached files of its record from here (the comment's) and deletes one the user removes
     * with `DELETE file/<id>`.
     *
     * Whoever may see the files of the record may list them: the record's rule in {@see File::canView()}, which is
     * checked once for all of them, so also for a record without files. A record that has no such rule is refused:
     * its files are open to whoever knows their guid, and a list by the id of the record would hand the guids out.
     *
     * `422` without `objectModel` or `objectId`, `404` when the class is no record or the record does not exist
     * (see {@see self::findRecord()} for a name that is no class at all), `403` when the caller may not see its files.
     *
     * @since 1.20
     */
    public function actionIndex()
    {
        // Anything but one value each (`objectModel[]=…`) counts as missing
        $objectModel = Yii::$app->request->get('objectModel');
        $objectModel = is_string($objectModel) ? ltrim(trim($objectModel), '\\') : '';
        $objectId = Yii::$app->request->get('objectId');
        $objectId = is_scalar($objectId) ? (int)$objectId : 0;

        if ($objectModel === '') {
            return $this->missingParameter('objectModel');
        }

        if ($objectId <= 0) {
            return $this->missingParameter('objectId');
        }

        $record = $this->findRecord($objectModel, $objectId);

        // A file of the record that is not stored: File::canView() answers for the record
        $file = new File();
        $file->setPolymorphicRelation($record);

        if (!$this->hasViewRule($record) || !$file->canView()) {
            throw new ForbiddenHttpException();
        }

        return [
            'results' => array_map(static function (File $file) {
                $data = FileSerializer::file($file);
                $viewUrl = FileHelper::getViewUrl($file);

                return $viewUrl === null ? $data : $data + ['viewUrl' => $viewUrl];
            }, $record->fileManager->findStreamFiles()),
        ];
    }

    /**
     * The record a request names by its class and its id; `404` when the name is not the class of a record or there
     * is no such record.
     *
     * The name reaches the autoloader, as in {@see \humhub\modules\file\actions\UploadAction::loadRecord()}: only
     * its syntax is checked before. A name the autoloader finds a file for that holds no such class (a config, a
     * view) is included, and answers `404` as long as loading it fails with an exception; a file that fails fatally
     * (it declares a class that exists already) is not caught. A guard that keeps request input away from the
     * autoloader, for this action and the upload action together, is a change of its own.
     */
    private function findRecord(string $objectModel, int $objectId): ActiveRecord
    {
        $class = null;

        if (preg_match('/^[A-Za-z_]\w*(\\\\[A-Za-z_]\w*)*$/', $objectModel)) {
            // What an included file prints is none of the answer
            ob_start();
            try {
                $class = DataTypeHelper::matchClassType($objectModel, ActiveRecord::class);
            } catch (Throwable) {
                $class = null;
            } finally {
                ob_end_clean();
            }
        }

        $record = $class === null ? null : PolymorphicRelation::loadActiveRecord($class, $objectId);

        if (!$record instanceof ActiveRecord) {
            throw new NotFoundHttpException();
        }

        return $record;
    }

    /**
     * Whether {@see File::canView()} has a rule for the files of the record. Without one it lets everybody open
     * them, which protects a file only as long as its guid is not known.
     */
    private function hasViewRule(ActiveRecord $record): bool
    {
        return $record instanceof ViewableInterface
            || $record instanceof ContentActiveRecord
            || $record instanceof Space;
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
