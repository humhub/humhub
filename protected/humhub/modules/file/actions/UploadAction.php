<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2016 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\file\actions;

use humhub\helpers\Html;
use humhub\models\RecordMap;
use humhub\modules\content\components\ContentAddonActiveRecord;
use humhub\modules\content\interfaces\ContentProvider;
use humhub\modules\file\libs\FileHelper;
use humhub\modules\file\libs\ImageHelper;
use humhub\modules\file\models\File;
use humhub\modules\file\models\FileUpload;
use Yii;
use yii\base\Action;
use yii\web\MethodNotAllowedHttpException;
use yii\web\UploadedFile;

/**
 * UploadAction provides an Ajax/JSON way to upload new files
 *
 * @since 1.2
 * @author Luke
 */
class UploadAction extends Action
{
    /**
     * The record to whom this files belongs to.
     * Optional, since "free" files can also attached to a record later.
     *
     * @var \humhub\components\ActiveRecord the records
     */
    public $record;

    /**
     * @var string the file model (you may want to overwrite this for own validations)
     */
    protected $fileClass = FileUpload::class;

    /**
     * @var string scenario for file upload validation
     */
    protected $scenario;

    /**
     * @var string
     */
    public $uploadName = 'files';

    /**
     * @inheritdoc
     */
    public function init(): void
    {
        Yii::$app->response->format = 'json';
    }

    /**
     * @inheritdoc
     */
    public function run()
    {
        // The record is resolved only here, after the access rules and the CSRF check of the controller
        if (!Yii::$app->request->isPost) {
            throw new MethodNotAllowedHttpException();
        }

        $this->loadRecord();

        $files = [];
        $hideInStream = $this->isHideInStreamRequest();
        foreach (UploadedFile::getInstancesByName($this->uploadName) as $cFile) {
            $files[] = $this->handleFileUpload($cFile, $hideInStream);
        }

        return ['files' => $files];
    }

    /**
     * Handles the file upload for are particular UploadedFile
     */
    protected function handleFileUpload(UploadedFile $uploadedFile, $hideInStream = false)
    {
        /** @var FileUpload $file */
        $file = Yii::createObject($this->fileClass);

        if ($this->scenario !== null) {
            $file->scenario = $this->scenario;
        }

        $file->setUploadedFile($uploadedFile);

        if ($hideInStream) {
            $file->show_in_stream = false;
        }

        if ($file->save()) {
            if ($this->record !== null) {
                $this->record->fileManager->attach($file);
            }
            $this->afterFileUpload($file);
            return array_merge(['error' => false], FileHelper::getFileInfos($file));
        }
        return $this->getErrorResponse($file);
    }

    protected function isHideInStreamRequest()
    {
        return (Yii::$app->request->post('hideInStream') == 1) || (Yii::$app->request->get('hideInStream') == 1);
    }

    /**
     * Is called after a file has been successfully uploaded and saved.
     *
     * @since 1.7
     */
    protected function afterFileUpload(File $file)
    {
        ImageHelper::downscaleImage($file);
    }

    /**
     * Loads the target record by request parameter if defined: an existing content or content addon (comment) the
     * user may edit, addressed by its platform-wide `recordId` (see {@see RecordMap}). The files are attached to it
     * right after the upload; any other record attaches them itself when it is saved.
     *
     * @since 1.20 `recordId` instead of `objectModel`/`objectId`
     */
    protected function loadRecord()
    {
        $recordId = Yii::$app->request->post('recordId', Yii::$app->request->get('recordId'));

        if (!is_scalar($recordId) || (int)$recordId <= 0) {
            return;
        }

        $record = RecordMap::getById((int)$recordId, ContentProvider::class, false);

        if ($record === null) {
            return;
        }

        // The files of a comment belong to the comment, not to the content it comments on
        $canEdit = $record instanceof ContentAddonActiveRecord ? $record->canEdit() : $record->content->canEdit();
        if ($canEdit) {
            $this->record = $record;
        }
    }

    /**
     * Returns the error response for a file upload as array
     *
     * @return array the upload error information
     */
    protected function getErrorResponse(File $file)
    {
        $errorMessage = Yii::t('FileModule.base', 'File {fileName} could not be uploaded!', ['fileName' => Html::encode($file->file_name)]);

        if ($file->getErrors()) {
            // The reasons of the uploaded file, else those of the other attributes (e.g. the name), as the file API
            $errorMessage = $file->getErrors('uploadedFile') ?: array_merge(...array_values($file->getErrors()));
        }

        return [
            'error' => true,
            'errors' => $errorMessage,
            'name' => Html::encode($file->file_name),
            'size' => Html::encode($file->size),
        ];
    }

}
