<?php

use humhub\components\Migration;
use yii\db\Query;

/**
 * The cached list of all tags of a user or Space can be longer than 255 characters
 */
class m270101_220000_container_tags_cached_text extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->alterColumn('contentcontainer', 'tags_cached', $this->text()->null());

        // Rebuild the lists which were cut or could not be saved
        $containerIds = (new Query())
            ->select('cc.id')
            ->distinct()
            ->from(['cc' => 'contentcontainer'])
            ->innerJoin(['r' => 'contentcontainer_tag_relation'], 'r.contentcontainer_id = cc.id')
            ->where(['or', ['cc.tags_cached' => null], 'CHAR_LENGTH(cc.tags_cached) >= 255'])
            ->column($this->db);

        foreach ($containerIds as $containerId) {
            $names = (new Query())
                ->select('t.name')
                ->from(['t' => 'contentcontainer_tag'])
                ->innerJoin(['r' => 'contentcontainer_tag_relation'], 'r.tag_id = t.id')
                ->where(['r.contentcontainer_id' => $containerId])
                ->column($this->db);

            $this->update('contentcontainer', ['tags_cached' => implode(', ', $names)], ['id' => $containerId]);
        }
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        echo "m270101_220000_container_tags_cached_text cannot be reverted.\n";

        return false;
    }
}
