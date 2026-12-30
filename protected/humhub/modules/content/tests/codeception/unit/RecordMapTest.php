<?php

/*
 * @link      https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license   https://www.humhub.com/licences
 */

declare(strict_types=1);

namespace humhub\modules\content\tests\codeception\unit;

use humhub\models\RecordMap;
use humhub\modules\post\models\Post;
use PDO;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;
use yii\base\Event;
use yii\base\ModelEvent;
use yii\db\BaseActiveRecord;
use yii\db\Exception;
use yii\db\IntegrityException;

/**
 * In the content suite, since it does not wrap the tests in a transaction: a row another
 * connection commits can be removed again at the end of the test.
 */
class RecordMapTest extends HumHubDbTestCase
{
    /**
     * @dataProvider transactionProvider
     */
    public function testGetIdOfRecordMappedByAnotherProcessMeanwhile(bool $inTransaction): void
    {
        $post = Post::findOne(1);
        // Not mapped yet, e.g. by an earlier test (nothing is rolled back in this suite)
        RecordMap::deleteAll(['model' => $post::class, 'pk' => $post->id]);

        // A second process, e.g. another request, with a connection of its own: a plain PDO, since a
        // Yii connection with the persistent PDO of the test config would reuse the one of Yii::$app->db
        $db = Yii::$app->db;
        $other = new PDO($db->dsn, $db->username, $db->password);
        $otherId = null;

        // It maps the record after getId() looked for it, before getId() inserts it
        $mapMeanwhile = function () use ($other, $post, &$otherId): void {
            $other->prepare('INSERT INTO record_map (model, pk) VALUES (?, ?)')->execute([$post::class, $post->id]);
            $otherId = (int)$other->lastInsertId();
        };
        Event::on(RecordMap::class, BaseActiveRecord::EVENT_BEFORE_INSERT, $mapMeanwhile);

        // In a transaction, the snapshot of getId() predates the row of the other process
        $transaction = $inTransaction ? $db->beginTransaction() : null;
        try {
            $id = RecordMap::getId($post);
        } finally {
            $transaction?->rollBack();
            Event::off(RecordMap::class, BaseActiveRecord::EVENT_BEFORE_INSERT, $mapMeanwhile);
            $other->prepare('DELETE FROM record_map WHERE model = ? AND pk = ?')->execute([$post::class, $post->id]);
        }

        $this->assertNotNull($otherId);
        $this->assertSame($otherId, $id);
    }

    public static function transactionProvider(): array
    {
        return [
            'without transaction' => [false],
            'in a transaction' => [true],
        ];
    }

    public function testGetIdOfRecordThatCannotBeMapped(): void
    {
        $post = Post::findOne(1);
        RecordMap::deleteAll(['model' => $post::class, 'pk' => $post->id]);

        $cancelInsert = function (ModelEvent $event): void {
            $event->isValid = false;
        };
        Event::on(RecordMap::class, BaseActiveRecord::EVENT_BEFORE_INSERT, $cancelInsert);

        try {
            $this->expectException(Exception::class);
            $this->expectExceptionMessage('Could not map');
            RecordMap::getId($post);
        } finally {
            Event::off(RecordMap::class, BaseActiveRecord::EVENT_BEFORE_INSERT, $cancelInsert);
        }
    }

    public function testGetIdDoesNotHideAnIntegrityErrorAfterTheInsert(): void
    {
        $post = Post::findOne(1);
        RecordMap::deleteAll(['model' => $post::class, 'pk' => $post->id]);

        $failAfterInsert = function (): void {
            throw new IntegrityException('Duplicate entry in another table');
        };
        Event::on(RecordMap::class, BaseActiveRecord::EVENT_AFTER_INSERT, $failAfterInsert);

        try {
            $this->expectException(IntegrityException::class);
            $this->expectExceptionMessage('Duplicate entry in another table');
            RecordMap::getId($post);
        } finally {
            Event::off(RecordMap::class, BaseActiveRecord::EVENT_AFTER_INSERT, $failAfterInsert);
            RecordMap::deleteAll(['model' => $post::class, 'pk' => $post->id]);
        }
    }
}
