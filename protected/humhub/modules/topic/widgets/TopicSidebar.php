<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\topic\widgets;

use humhub\components\Widget;
use humhub\modules\content\components\ContentContainerActiveRecord;
use humhub\modules\content\models\Content;
use humhub\modules\space\models\Space;
use humhub\modules\topic\models\Topic;
use Yii;
use yii\db\Expression;

class TopicSidebar extends Widget
{
    public ?ContentContainerActiveRecord $contentContainer = null;
    public int $limit = 10;

    /**
     * @var Topic[]
     */
    private ?array $_topics = null;

    /**
     * @inheritdoc
     */
    public function beforeRun()
    {
        return parent::beforeRun() && $this->isVisible() && $this->hasTopics();
    }

    /**
     * @inheritdoc
     */
    public function run()
    {
        return $this->render('topic-sidebar', [
            'topics' => $this->getTopics(),
        ]);
    }

    protected function isGlobal(): bool
    {
        return !$this->contentContainer instanceof ContentContainerActiveRecord;
    }

    public function isVisible(): bool
    {
        if ($this->isGlobal()) {
            return (bool) Yii::$app->getModule('dashboard')->settings->get('showTopicSidebar');
        }

        if ($this->contentContainer instanceof Space) {
            return (bool) $this->contentContainer->getAdvancedSettings()->showTopicSidebar;
        }

        return false;
    }

    public function hasTopics(): bool
    {
        return $this->getTopics() !== [];
    }

    /**
     * @return Topic[]
     */
    public function getTopics(): array
    {
        if ($this->_topics === null) {
            // Only topics the current user may see, as the topic picker does
            $query = Topic::findByContainer($this->contentContainer, true)->readable();

            // Sort topics by usage count in the container or globally
            $query->innerJoin('content_tag_relation', 'content_tag_relation.tag_id = content_tag.id')
                ->groupBy('content_tag.id')
                ->orderBy([
                    'usages_count' => SORT_DESC,
                    'name' => SORT_ASC,
                ]);

            // Count only content the stream shows when filtered by a topic: published and not archived
            $contentCondition = [
                'and',
                'content.id = content_tag_relation.content_id',
                ['content.state' => Content::STATE_PUBLISHED],
                ['content.archived' => 0],
            ];

            // Topics without any content in this specific container (e.g. global topics only used elsewhere)
            // are excluded instead of showing up with a usage count of zero.
            if (!$this->isGlobal()) {
                $contentCondition[] = ['content.contentcontainer_id' => $this->contentContainer->contentcontainer_id];

                // Count only content the current user may read in the stream of the container,
                // see ContentContainerStreamFilter
                if (!$this->contentContainer->canAccessPrivateContent()) {
                    if (Yii::$app->user->isGuest) {
                        $contentCondition[] = ['content.visibility' => Content::VISIBILITY_PUBLIC];
                    } elseif (!Yii::$app->user->getIdentity()?->canManageAllContent()) {
                        $contentCondition[] = [
                            'or',
                            ['content.visibility' => Content::VISIBILITY_PUBLIC],
                            ['content.created_by' => Yii::$app->user->id],
                        ];
                    }
                }
            }

            $query->addSelect(['usages_count' => new Expression('COUNT(content.id)')]);
            $query->innerJoin('content', $contentCondition);

            $this->_topics = $query->limit($this->limit)->all();
        }

        return $this->_topics;
    }
}
