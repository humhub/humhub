<?php

namespace tests\codeception\unit;

use humhub\modules\content\models\Content;
use humhub\modules\post\models\Post;
use humhub\modules\space\models\Space;
use humhub\modules\stream\actions\Stream;
use humhub\modules\stream\models\filters\DefaultStreamFilter;
use humhub\modules\stream\models\StreamQuery;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;
use yii\base\Exception;

class StreamQueryTest extends HumHubDbTestCase
{
    public $space;

    public function _before()
    {
        parent::_before();

        // Clear fixture content
        foreach (Content::find()->all() as $content) {
            $content->delete();
        }

        $this->space = Space::findOne(['id' => 1]);
    }

    /**
     * @param $text
     * @param $creation
     * @param $update
     * @return Post
     * @throws Exception
     */
    protected function createPost($text, $streamSort = null)
    {
        $this->becomeUser('Admin');

        $post = new Post(['message' => $text]);
        $post->save();

        if ($streamSort) {
            $post->content->updateAttributes(['stream_sort_date' => $streamSort]);
        }

        return $post;
    }

    private function removeArrayValue(array $array, $value): array
    {
        $i = array_search($value, $array);
        if ($i === false) {
            return $array;
        }

        unset($array[$i]);
        return array_values($array);
    }

    private function arrayValuesAsClassName(array $array): array
    {
        foreach ($array as $i => $item) {
            if (is_object($item)) {
                $array[$i] = $item::class;
            }
        }

        return $array;
    }

    /**
     * Tests Stream::SORT_CREATED_AT query order. The result should ignore the stream sort date.
     * @throws Exception
     */
    public function testCreatedAtOrder()
    {
        $this->createPost('Test1', '2020-02-20 10:00:00');
        $this->createPost('Test2', '2020-02-19 10:00:00');
        $this->createPost('Test3', '2020-02-16 10:00:00');
        $this->createPost('Test4', '2020-02-18 10:00:00');


        $result = (new StreamQuery())->sort(Stream::SORT_CREATED_AT)->all();
        $this->assertCount(4, $result);

        $this->assertEquals('Test4', $result[0]->getModel()->message);
        $this->assertEquals('Test3', $result[1]->getModel()->message);
        $this->assertEquals('Test2', $result[2]->getModel()->message);
        $this->assertEquals('Test1', $result[3]->getModel()->message);
    }

    /**
     * Tests Stream::SORT_UPDATED_AT query order. The result should respect the stream sort date.
     * @throws Exception
     */
    public function testUpdatedAtOrder()
    {
        $this->createPost('Test1', '2020-02-20 10:00:00');
        $this->createPost('Test2', '2020-02-19 10:00:00');
        $this->createPost('Test4', '2020-02-18 10:00:00');
        $this->createPost('Test3', '2020-02-16 10:00:00');

        $result = (new StreamQuery())->sort(Stream::SORT_UPDATED_AT)->all();
        $this->assertCount(4, $result);

        $this->assertEquals('Test1', $result[0]->getModel()->message);
        $this->assertEquals('Test2', $result[1]->getModel()->message);
        $this->assertEquals('Test4', $result[2]->getModel()->message);
        $this->assertEquals('Test3', $result[3]->getModel()->message);
    }

    /**
     * Tests Stream::SORT_UPDATED_AT in combination with from filter.
     * @throws Exception
     */
    public function testFromUpdatedAt()
    {
        $p1 = $this->createPost('Test1', '2020-02-20 10:00:00');
        $p2 = $this->createPost('Test2', '2020-02-19 10:00:00');
        $p4 = $this->createPost('Test4', '2020-02-18 10:00:00');
        $p3 = $this->createPost('Test3', '2020-02-16 10:00:00');

        $result = (new StreamQuery())->sort(Stream::SORT_UPDATED_AT)->from($p2->content->id)->all();
        $this->assertCount(2, $result);

        $this->assertEquals($p4->message, $result[0]->getModel()->message);
        $this->assertEquals($p3->message, $result[1]->getModel()->message);
    }

    /**
     * Tests Stream::SORT_UPDATED_AT in combination with from filter while having entries with equal stream sort date.
     * This test should ensure that only content which were created before the given search content are included in
     * the result.
     * @throws Exception
     */
    public function testFromUpdatedAtWithEqualDate()
    {
        $p1 = $this->createPost('Test1', '2020-02-18 10:00:00');
        $p2 = $this->createPost('Test2', '2020-02-18 10:00:00');
        $p4 = $this->createPost('Test4', '2020-02-18 10:00:00');
        $p3 = $this->createPost('Test3', '2020-02-16 10:00:00');

        $result = (new StreamQuery())->sort(Stream::SORT_UPDATED_AT)->from($p2->content->id)->all();
        // Result should include p1 and p3 whereas p1,p2,p4 have the same sort date but p4 was created after p2
        $this->assertCount(2, $result);

        $this->assertEquals($p1->message, $result[0]->getModel()->message);
        $this->assertEquals($p3->message, $result[1]->getModel()->message);
    }

    /**
     * Tests that paging through a stream sorted by Stream::SORT_UPDATED_AT returns every content exactly once,
     * also when all entries have the same stream sort date.
     * @throws Exception
     */
    public function testPagingUpdatedAtWithEqualDate()
    {
        $expectedIds = [];
        for ($i = 1; $i <= 10; $i++) {
            $expectedIds[] = $this->createPost('Test' . $i, '2020-02-18 10:00:00')->content->id;
        }

        $loadedIds = [];
        $lastContentId = null;
        // One page more than required, to be sure that the end of the stream is reached
        for ($page = 1; $page <= 5; $page++) {
            $result = (new StreamQuery())->sort(Stream::SORT_UPDATED_AT)->from($lastContentId)->limit(3)->all();
            foreach ($result as $content) {
                $loadedIds[] = $lastContentId = $content->id;
            }
        }

        $this->assertEquals(array_reverse($expectedIds), $loadedIds);
    }

    /**
     * Tests Stream::SORT_CREATED_AT in combination with from filter.
     * @throws Exception
     */
    public function testFromCreatedAt()
    {
        $p1 = $this->createPost('Test1', '2020-02-20 10:00:00');
        $p2 = $this->createPost('Test2', '2020-02-19 10:00:00');
        $p3 = $this->createPost('Test3', '2020-02-16 10:00:00');
        $p4 = $this->createPost('Test4', '2020-02-18 10:00:00');

        $result = (new StreamQuery())->from($p3->content->id)->sort(Stream::SORT_CREATED_AT)->all();
        $this->assertCount(2, $result);

        $this->assertEquals($p2->message, $result[0]->getModel()->message);
        $this->assertEquals($p1->message, $result[1]->getModel()->message);
    }

    /**
     * Tests Stream::SORT_CREATED_AT in combination with to filter.
     * @throws Exception
     */
    public function testToCreatedAt()
    {
        $p1 = $this->createPost('Test1', '2020-02-20 10:00:00');
        $p2 = $this->createPost('Test2', '2020-02-19 10:00:00');
        $p3 = $this->createPost('Test3', '2020-02-16 10:00:00');
        $p4 = $this->createPost('Test4', '2020-02-18 10:00:00');

        $result = (new StreamQuery())->sort(Stream::SORT_CREATED_AT)->to($p2->content->id)->all();
        $this->assertCount(2, $result);

        $this->assertEquals($p4->message, $result[0]->getModel()->message);
        $this->assertEquals($p3->message, $result[1]->getModel()->message);
    }

    /**
     * Tests Stream::SORT_UPDATED_AT in combination with to filter.
     * @throws Exception
     */
    public function testToUpdatedAt()
    {
        $p1 = $this->createPost('Test1', '2020-02-20 10:00:00');
        $p2 = $this->createPost('Test2', '2020-02-19 10:00:00');
        $p4 = $this->createPost('Test4', '2020-02-18 10:00:00');
        $p3 = $this->createPost('Test3', '2020-02-16 10:00:00');

        $result = (new StreamQuery())->sort(Stream::SORT_UPDATED_AT)->to($p4->content->id)->all();
        $this->assertCount(2, $result);

        $this->assertEquals($p1->message, $result[0]->getModel()->message);
        $this->assertEquals($p2->message, $result[1]->getModel()->message);
    }

    /**
     * Tests Stream::SORT_UPDATED_AT in combination with to filter while having entries with the same stream sort date.
     * This test should make sure that only content which was created after the search content is included in the result.
     * @throws Exception
     */
    public function testToUpdatedAtWithEqualDate()
    {
        $p1 = $this->createPost('Test1', '2020-02-18 10:00:00');
        $p2 = $this->createPost('Test2', '2020-02-18 10:00:00');
        $p4 = $this->createPost('Test4', '2020-02-18 10:00:00');
        $p3 = $this->createPost('Test3', '2020-02-16 10:00:00');

        $result = (new StreamQuery())->sort(Stream::SORT_UPDATED_AT)->to($p2->content->id)->all();
        // Result should include p4 only whereas p1,p2,p4 have the same sort date but p1 was created prior to p2
        $this->assertCount(1, $result);

        $this->assertEquals($p4->message, $result[0]->getModel()->message);
    }

    /**
     * Tests that the limit of a web request is between 1 and StreamQuery::MAX_LIMIT.
     * @throws Exception
     */
    public function testLimitOfWebRequest()
    {
        for ($i = 1; $i <= StreamQuery::MAX_LIMIT + 5; $i++) {
            $this->createPost('Test' . $i);
        }

        // Codeception runs as console request, where the limit is not restricted
        Yii::$app->request->setIsConsoleRequest(false);

        try {
            $this->assertCount(5, (new StreamQuery())->limit(5)->all());
            $this->assertCount(StreamQuery::MAX_LIMIT, (new StreamQuery())->limit(StreamQuery::MAX_LIMIT + 1)->all());
            $this->assertCount(StreamQuery::MAX_LIMIT, (new StreamQuery())->limit(-1)->all());
            $this->assertCount(StreamQuery::MAX_LIMIT, (new StreamQuery())->limit('-1')->all());
            $this->assertCount(StreamQuery::MAX_LIMIT, (new StreamQuery())->limit('-100')->all());
        } finally {
            Yii::$app->request->setIsConsoleRequest(null);
        }
    }

    /**
     * Test methods to add/remove/exclude filter handlers
     */
    public function testFilterHandlers()
    {
        $streamQuery = new StreamQuery();
        $defaultFilterHandlers = $streamQuery->filterHandlers;

        $this->assertEquals([], $streamQuery->excludedFilterHandlers);

        // Remove a handler but don't exclude(allow to add it later)
        $streamQuery->removeFilterHandler(DefaultStreamFilter::class, false);
        $customFilterHandlers = $this->removeArrayValue($defaultFilterHandlers, DefaultStreamFilter::class);
        $this->assertEquals($customFilterHandlers, $streamQuery->filterHandlers);
        $this->assertEquals([], $streamQuery->excludedFilterHandlers);

        // Add the same handler removed before
        $streamQuery->addFilterHandler(DefaultStreamFilter::class);
        $customFilterHandlers[] = DefaultStreamFilter::class;
        $this->assertEquals($customFilterHandlers, $this->arrayValuesAsClassName($streamQuery->filterHandlers));

        // Remove a handler with excluding completely(deny adding it later)
        $streamQuery->removeFilterHandler(DefaultStreamFilter::class, true);
        $customFilterHandlers = $this->removeArrayValue($defaultFilterHandlers, DefaultStreamFilter::class);
        $this->assertEquals($customFilterHandlers, $streamQuery->filterHandlers);
        $this->assertEquals([DefaultStreamFilter::class], $streamQuery->excludedFilterHandlers);

        // Try to add the same handler which was excluded completely(without possibility further adding)
        $streamQuery->addFilterHandler(DefaultStreamFilter::class);
        $this->assertEquals($customFilterHandlers, $this->arrayValuesAsClassName($streamQuery->filterHandlers));
    }
}
