<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2018 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\post\widgets;

use humhub\modules\content\components\ContentContainerActiveRecord;
use humhub\modules\content\widgets\WallCreateContentForm;
use humhub\modules\post\models\Post;
use humhub\modules\space\models\Space;
use humhub\widgets\form\ActiveForm;
use yii\helpers\Url;

/**
 * This widget is used include the post form.
 * It normally should be placed above a steam.
 *
 * @since 0.5
 */
class Form extends WallCreateContentForm
{
    /**
     * @inheritdoc
     */
    public $submitUrl = '/post/post/post';

    /**
     * The route of the Space's mention search
     */
    private const SPACE_MENTIONING_ROUTE = '/user/mentioning/space';

    /**
     * @var string
     */
    public $mentioningUrl = self::SPACE_MENTIONING_ROUTE;

    /**
     * Get params for form rendering
     *
     * @param array $additionalParams
     * @return array
     */
    public function getRenderParams(array $additionalParams = []): array
    {
        return array_merge([
            'post' => new Post($this->contentContainer),
            'wallCreateContentForm' => $this,
            'mentioningUrl' => static::getSpaceMentioningUrl($this->contentContainer, $this->mentioningUrl),
        ], $additionalParams);
    }

    /**
     * The URL of the mention search of a post form in the container: the members of the Space when the current user
     * may create posts in it, else `null` (the editor's default search). Used by the create and the edit form.
     *
     * @param ContentContainerActiveRecord|null $container
     * @param string $route the route of the Space's mention search
     * @return string|null
     * @since 1.19.6
     */
    public static function getSpaceMentioningUrl(?ContentContainerActiveRecord $container, string $route = self::SPACE_MENTIONING_ROUTE): ?string
    {
        if (!$container instanceof Space || !(new Post($container))->content->canEdit()) {
            return null;
        }

        return Url::to([$route, 'id' => $container->id]);
    }

    /**
     * @inheritdoc
     */
    public function renderForm(): string
    {
        return $this->render('form', $this->getRenderParams());
    }

    /**
     * @inheritdoc
     */
    public function renderActiveForm(ActiveForm $form): string
    {
        return $this->render('form', $this->getRenderParams(['form' => $form]));
    }

    /**
     * @inheritdoc
     */
    public function run()
    {
        if (!(new Post($this->contentContainer))->content->canEdit()) {
            return '';
        }

        return parent::run();
    }

}
