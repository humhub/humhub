<?php

namespace tests\codeception\unit;

use humhub\modules\stream\actions\StreamResponse;
use humhub\modules\stream\models\StreamQuery;
use tests\codeception\_support\HumHubDbTestCase;

class StreamResponseTest extends HumHubDbTestCase
{
    public function testSkippedEntryDoesNotEndTheStream()
    {
        $response = new StreamResponse(StreamQuery::find()->limit(3));
        $response->addEntry(['id' => 9]);
        $response->addEntry(['id' => 8]);
        $response->skipEntry(7);

        $result = $response->asArray();
        $this->assertFalse($result['isLast']);
        $this->assertSame([9, 8], $result['contentOrder']);
        $this->assertSame(7, $result['lastContentId']);
    }

    public function testIsLast()
    {
        $response = new StreamResponse(StreamQuery::find()->limit(3));
        $response->addEntry(['id' => 9]);
        $response->skipEntry(8);

        $this->assertTrue($response->asArray()['isLast']);
    }
}
