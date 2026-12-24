<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2023 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\content\jobs;

use humhub\modules\content\models\Content;
use humhub\modules\queue\LongRunningActiveJob;
use Yii;

class PurgeDeletedContents extends LongRunningActiveJob
{
    /**
     * @inheritdoc
     */
    public function run(): void
    {
        foreach (Content::findAll(['content.state' => Content::STATE_DELETED]) as $content) {
            $record = $content->getPolymorphicRelation();
            if (!($record === null ? $content->hardDeleteInternal() : $record->hardDelete())) {
                Yii::error('Purge deleted contents job: Unable to delete content ID ' . $content->id . '. Error: ' . implode(' ', $content->getErrorSummary(true)), 'content');
            }
        }
    }

}
