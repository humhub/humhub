<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2024 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\content\commands;

use humhub\modules\content\jobs\SearchRebuildIndex;
use humhub\modules\content\models\Content;
use humhub\modules\content\Module;
use humhub\modules\content\search\SearchRequest;
use humhub\modules\content\services\ContentSearchService;
use humhub\modules\content\services\SearchDriverService;
use humhub\modules\queue\helpers\QueueHelper;
use humhub\modules\user\models\Group;
use Yii;
use yii\console\Controller;

class SearchController extends Controller
{
    /**
     * Optimizes the search index
     */
    public function actionOptimize(): void
    {
        print 'Optimizing search index: ';
        $driver = (new SearchDriverService())->getDriver();
        $driver->optimize();
        print "OK!\n\n";
    }

    /**
     * Rebuilds the search index
     */
    public function actionRebuild(): void
    {
        $driver = (new SearchDriverService())->getDriver();
        $driver->purge();
        foreach (Content::find()->each() as $content) {
            (new ContentSearchService($content))->update(false);
            print '.';
        }
        ContentSearchService::flushCache();
        print "OK!\n\n";
    }

    /**
     * Queue search index rebuild
     */
    public function actionQueueRebuild(): void
    {
        $job = new SearchRebuildIndex();
        if (QueueHelper::isQueued($job)) {
            print "Rebuild process is already queued or running!\n";
            return;
        }

        Yii::$app->queue->push($job);
    }

    /**
     * Search the index
     *
     * @param string $searchString
     */
    public function actionFind($keyword): void
    {
        /** @var Module $module */
        $module = Yii::$app->getModule('content');

        $options = new SearchRequest([
            'keyword' => $keyword,
            'user' => Group::getAdminGroup()->getUsers()->one(),
            'orderBy' => $module->searchOrderBy,
        ]);

        $searchResultSet = (new SearchDriverService())->getDriver()->search($options);

        print 'Number of hits: ' . $searchResultSet->pagination->totalCount . "\n";

        print "Results:\n";
        foreach ($searchResultSet->results as $content) {
            print "\t - " . $content->object_model . ' ' . $content->object_id . "\n";
        }
    }
}
