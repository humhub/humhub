<?php

namespace activity\unit;

use humhub\modules\activity\controllers\ActivityBoxController;
use humhub\modules\activity\models\Activity;
use humhub\modules\space\activities\MemberAddedActivity;
use humhub\modules\space\models\Space;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;

class ActivityBoxTest extends HumHubDbTestCase
{
    public function testPagingThroughGroupedActivities()
    {
        $this->becomeUser('User2');
        Activity::deleteAll();

        $ids = [];
        for ($i = 0; $i < 30; $i++) {
            $activity = new Activity([
                'class' => MemberAddedActivity::class,
                'contentcontainer_id' => Space::findOne(['id' => 4])->contentcontainer_id,
            ]);
            $activity->save(false);
            $activity->updateAttributes(['created_by' => 1, 'grouping_key' => $activity->id]);
            $ids[] = $activity->id;
        }

        // A group at the end of the first page, which also contains much older activities
        $group = [$ids[5], $ids[12], $ids[20]];
        Activity::updateAll(['grouping_key' => $ids[20]], ['id' => $group]);

        $expectedKeys = array_reverse(array_values(array_diff($ids, [$ids[5], $ids[12]])));
        $this->assertSame($expectedKeys, $this->loadAllGroupingKeys());
    }

    /**
     * Loads all pages like the activity box does it while scrolling
     *
     * @return int[]
     */
    private function loadAllGroupingKeys(): array
    {
        $controller = new ActivityBoxController('activity-box', Yii::$app->getModule('activity'));
        $keys = [];

        for ($page = 0; $page < 10; $page++) {
            Yii::$app->request->setQueryParams($keys ? ['lastGroupingKey' => end($keys)] : []);
            $data = $controller->actionLoad()->data;

            foreach ($data['activities'] as $html) {
                $this->assertSame(1, preg_match('/data-activity-grouping-key="(\d+)"/', $html, $match));
                $keys[] = (int)$match[1];
            }

            if ($data['isLast']) {
                break;
            }
        }

        return $keys;
    }
}
