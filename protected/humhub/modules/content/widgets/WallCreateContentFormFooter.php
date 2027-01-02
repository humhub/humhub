<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2022 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\content\widgets;

use humhub\components\Widget;
use humhub\modules\content\components\ContentContainerActiveRecord;
use humhub\modules\content\models\Content;
use humhub\modules\content\permissions\CreatePublicContent;
use humhub\modules\file\handler\FileHandlerCollection;
use humhub\modules\space\models\Space;
use humhub\modules\topic\services\TopicService;
use Yii;
use yii\web\HttpException;

/**
 * WallCreateContentFormFooter is the footer options widget under create content forms on Stream/Wall.
 *
 * @author luke
 */
class WallCreateContentFormFooter extends Widget
{
    /**
     * @var WallCreateContentForm null (required)
     */
    public ?WallCreateContentForm $wallCreateContentForm = null;

    /**
     * @var string form submit route/url (automatically set if `wallCreateContentForm` is provided)
     */
    public $submitUrl;

    /**
     * @var string submit button text
     */
    public $submitButtonText;

    /**
     * @var ContentContainerActiveRecord this content will belong to
     */
    public $contentContainer;

    /**
     * @inheritdoc
     */
    public function init(): void
    {
        if ($this->submitButtonText == '') {
            $this->submitButtonText = Yii::t('ContentModule.base', 'Submit');
        }

        if (!($this->contentContainer instanceof ContentContainerActiveRecord)) {
            throw new HttpException(500, 'No Content Container given!');
        }

        if ($this->wallCreateContentForm instanceof WallCreateContentForm) {
            $this->submitUrl = $this->wallCreateContentForm->submitUrl;
        }

        parent::init();
    }

    /**
     * @inheritdoc
     */
    public function run()
    {
        $canSwitchVisibility = $this->contentContainer->visibility !== Space::VISIBILITY_NONE && $this->contentContainer->can(CreatePublicContent::class);

        return $this->render('@humhub/modules/content/widgets/views/wallCreateContentFormFooter', [
            'contentContainer' => $this->contentContainer,
            'fileList' => $this->wallCreateContentForm?->fileList ?? [],
            'isModal' => $this->wallCreateContentForm?->isModal ?? false,
            'submitUrl' => $this->contentContainer->createUrl($this->submitUrl),
            'submitButtonText' => $this->submitButtonText,
            'canSwitchVisibility' => $canSwitchVisibility,
            // Rendered as the JS sets it (content.form setDefaultVisibility()): the form state saved for the
            // "Unsaved changes" check must not differ from it, also when the form is loaded into a dialog
            'isPublicByDefault' => $canSwitchVisibility && $this->contentContainer->getDefaultContentVisibility() == Content::VISIBILITY_PUBLIC,
            'fileHandlers' => FileHandlerCollection::getByType([FileHandlerCollection::TYPE_IMPORT, FileHandlerCollection::TYPE_CREATE]),
            'pickerUrl' => $this->contentContainer instanceof Space ? $this->contentContainer->createUrl('/space/membership/search') : null,
            'scheduleUrl' => $this->contentContainer->createUrl('/content/content/schedule-options'),
            'isTopicInputHidden' => TopicService::instance($this->contentContainer)->isHidden(),
        ]);
    }
}
