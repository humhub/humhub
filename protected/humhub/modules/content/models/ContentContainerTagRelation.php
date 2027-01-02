<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2021 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\content\models;

use humhub\components\ActiveRecord;
use humhub\modules\content\components\ContentContainerActiveRecord;

/**
 * Class ContentContainerTagRelation
 *
 * @property int $contentcontainer_id
 * @property int $tag_id
 *
 * @since 1.9
 */
class ContentContainerTagRelation extends ActiveRecord
{
    public static function tableName()
    {
        return 'contentcontainer_tag_relation';
    }

    /**
     * @inheritdoc
     */
    public function rules()
    {
        return [
            [['contentcontainer_id', 'tag_id'], 'required'],
            [['contentcontainer_id', 'tag_id'], 'integer'],
        ];
    }

    /**
     * Get tag names of the Content Container
     *
     * @param ContentContainerActiveRecord $contentContainer
     * @return string[]
     */
    public static function getNamesByContainer($contentContainer)
    {
        return ContentContainerTag::find()
            ->select('name')
            ->leftJoin('contentcontainer_tag_relation', 'id = tag_id')
            ->where(['contentcontainer_id' => $contentContainer->contentcontainer_id])
            ->andWhere(['contentcontainer_class' => $contentContainer->contentContainerRecord->class])
            ->column();
    }

    /**
     * Update tag relations of the Content Container
     *
     * @param ContentContainerActiveRecord $contentContainer
     * @param string[]|null $newTags
     */
    public static function updateByContainer($contentContainer, $newTags = null)
    {
        self::deleteByContainer($contentContainer);

        if (empty($newTags)) {
            return;
        }

        $newTags = array_unique($newTags);

        $containerClass = $contentContainer->contentContainerRecord->class;
        $tagIds = [];

        foreach ($newTags as $newTagName) {
            // Let the database compare the names, because its collation can ignore the case and accents
            $tag = ContentContainerTag::findOne(['name' => $newTagName, 'contentcontainer_class' => $containerClass]);

            if ($tag === null) {
                $tag = new ContentContainerTag();
                $tag->name = $newTagName;
                $tag->contentcontainer_class = $containerClass;
                if (!$tag->save()) {
                    continue;
                }
            }

            if (in_array($tag->id, $tagIds)) {
                continue;
            }
            $tagIds[] = $tag->id;

            $newTagRelation = new ContentContainerTagRelation();
            $newTagRelation->contentcontainer_id = $contentContainer->contentcontainer_id;
            $newTagRelation->tag_id = $tag->id;
            $newTagRelation->save();
        }

        $contentContainer->contentContainerRecord->updateAttributes([
            'tags_cached' => implode(', ', ContentContainerTagRelation::getNamesByContainer($contentContainer)),
        ]);
    }


    /**
     * Delete tag relations of the Content Container
     *
     * @param ContentContainerActiveRecord $contentContainer
     */
    public static function deleteByContainer($contentContainer)
    {
        $tagRelations = self::find()
            ->where(['contentcontainer_id' => $contentContainer->contentcontainer_id])
            ->all();

        foreach ($tagRelations as $tagRelation) {
            $tagRelation->delete();
        }

        $contentContainer->contentContainerRecord->updateAttributes([
            'tags_cached' => null,
        ]);
    }
}
