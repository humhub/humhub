<?php

use humhub\modules\space\models\Space;

/** @var \humhub\modules\user\models\User $user */
/** @var string $url */
/** @var \humhub\modules\content\models\Content $content */
/** @var \humhub\modules\content\interfaces\ContentProvider $contentAddon */
/** @var \humhub\modules\content\models\ContentContainer $contentContainer */
/** @var string $createdAt */
/** @var string $message */

?>

---

<?= $message ?>
<?php if ($contentContainer?->polymorphicRelation instanceof Space) : ?>
    (<?= Yii::t('ActivityModule.base', 'via') ?> <?= $contentContainer->polymorphicRelation->displayName ?>)
<?php endif; ?>

<?php if ($url != '') : ?>
    <?= Yii::t('ActivityModule.base', 'View online:') ?> <?= urldecode((string) $url) ?>
<?php endif; ?>
