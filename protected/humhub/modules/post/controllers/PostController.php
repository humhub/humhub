<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2015 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\post\controllers;

use humhub\modules\content\components\ContentContainerController;
use humhub\modules\content\widgets\richtext\converter\RichTextToPlainTextConverter;
use humhub\modules\content\widgets\stream\StreamEntryOptions;
use humhub\modules\content\widgets\stream\StreamEntryWidget;
use humhub\modules\content\widgets\stream\WallStreamEntryOptions;
use humhub\modules\content\widgets\WallCreateContentForm;
use humhub\modules\file\handler\FileHandlerCollection;
use humhub\modules\file\libs\FileHelper;
use humhub\modules\post\models\forms\PostEditForm;
use humhub\modules\post\models\Post;
use humhub\modules\post\widgets\Form;
use Throwable;
use Yii;
use yii\base\Exception;
use yii\base\InvalidConfigException;
use yii\web\ForbiddenHttpException;
use yii\web\HttpException;
use yii\web\NotFoundHttpException;

/**
 * @since 0.5
 */
class PostController extends ContentContainerController
{
    /**
     * @return string
     * @throws HttpException
     * @throws Throwable
     * @throws Exception
     */
    public function actionView($id)
    {
        /** @var Post $post */
        $post = Post::find()
            ->contentContainer($this->contentContainer)
            ->readable()->where(['post.id' => (int)$id])->one();

        if ($post === null) {
            throw new HttpException(404);
        }

        $this->view->setPageTitle(Yii::t('PostModule.base', 'Post'), true);
        $this->view->meta->setContent($post);
        $this->view->meta->setDescription(RichTextToPlainTextConverter::process($post->message));
        $this->view->meta->setImages($post->fileManager->findAll());

        return $this->render('view', [
            'post' => $post,
            'contentContainer' => $this->contentContainer,
            'renderOptions' => new StreamEntryOptions(['viewContext' => WallStreamEntryOptions::VIEW_CONTEXT_DETAIL]),
        ]);
    }


    /**
     * @return array|mixed
     * @throws Throwable
     * @throws Exception
     * @throws InvalidConfigException
     */
    public function actionPost()
    {
        $post = new Post($this->contentContainer);

        // Check createPost Permission
        if (!$post->content->canEdit()) {
            return [];
        }

        $post->load(Yii::$app->request->post(), 'Post');

        if (FileHelper::existsStreamFile(Yii::$app->request->post('fileList'))) {
            $post->scenario = Post::SCENARIO_HAS_FILES;
        }

        // Files hidden in the stream (uploaded by the rich text editor) are attached only when the message references them
        $fileList = FileHelper::filterStreamFiles(Yii::$app->request->post('fileList'));

        return Post::getDb()->transaction(fn($db) => WallCreateContentForm::create($post, $this->contentContainer, $fileList));
    }

    public function actionEdit($id)
    {
        $post = Post::findOne(['id' => $id]);
        if (!$post) {
            throw new NotFoundHttpException();
        }

        $model = new PostEditForm(['post' => $post]);

        if (!$post->content->canEdit()) {
            $this->forbidden();
        }

        if ($model->load(Yii::$app->request->post())) {
            // Reload record to get populated updated_at field
            if ($model->save()) {
                $post = Post::findOne(['id' => $id]);
                return $this->renderAjaxContent(StreamEntryWidget::renderStreamEntry($post, WallStreamEntryOptions::getInstanceFromRequest()));
            }
            Yii::$app->response->statusCode = 400;
        }

        return $this->renderAjax('edit', [
            'model' => $model,
            'fileHandlers' => FileHandlerCollection::getByType([FileHandlerCollection::TYPE_IMPORT, FileHandlerCollection::TYPE_CREATE]),
            'submitUrl' => $post->content->container->createUrl('/post/post/edit', ['id' => $post->id]),
            'viewContext' => Yii::$app->request->get('viewContext'),
            'mentioningUrl' => Form::getSpaceMentioningUrl($post->content->container),
        ]);
    }

    public function actionCreateForm()
    {
        if (!(new Post($this->contentContainer))->content->canEdit()) {
            throw new ForbiddenHttpException();
        }

        return $this->renderAjaxPartial(Form::widget([
            'contentContainer' => $this->contentContainer,
        ]));
    }

}
