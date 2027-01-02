<?php

use humhub\components\View;
use humhub\modules\content\widgets\richtext\RichText;
use humhub\modules\space\models\Space;
use humhub\modules\space\widgets\AboutPageSidebar;
use humhub\modules\user\widgets\Image;
use humhub\widgets\Icon;

/** @var View $this */
/**
 * @var Space $space
 * @var array $userGroups
 */
?>

<div class="card content-card">
    <div class="card-header">
        <div class="card-title"><?= Yii::t('SpaceModule.base', '<strong>About</strong> the Space') ?></div>
    </div>
    <div class="card-body">
        <?php if ($space->about || $space->description): ?>
            <div>
                <div data-ui-markdown data-ui-show-more data-collapse-at="600">
                    <?= RichText::output(empty($space->about) ? $space->description : $space->about, ['contextId' => 'space.about']) ?>
                </div>
            </div>
            <br>
        <?php endif; ?>

        <div class="container gx-0 overflow-x-hidden">
            <div class="row">
                <div class="col-lg-4">
                    <?php if (!empty($userGroups[Space::USERGROUP_OWNER])): ?>
                        <div class="d-flex">
                            <h5 class="mt-0 fs-5"><p><strong><?= Yii::t('SpaceModule.base', 'Owner'); ?></strong>
                                </p></h5>
                            <div class="flex-grow-1">
                                <?php foreach ($userGroups[Space::USERGROUP_OWNER] as $user) : ?>
                                    <?= Image::widget([
                                        'showTooltip' => true,
                                        'user' => $user, 'width' => 40,
                                        'htmlOptions' => ['style' => 'padding: 3px'],
                                        'imageOptions' => ['style' => 'border:1px solid var(--bs-success)'],
                                    ]) ?>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <br/>
                    <?php endif; ?>
                </div>

                <div class="col-lg-8">
                    <?php if (!empty($userGroups[Space::USERGROUP_ADMIN])): ?>
                        <div class="d-flex">
                            <h4 class="mt-0 fs-5"><p><strong><?= Yii::t('SpaceModule.base', 'Admin'); ?></strong></p></h4>
                            <div class="flex-grow-1">
                                <?php foreach ($userGroups[Space::USERGROUP_ADMIN] as $user) : ?>
                                    <?= Image::widget([
                                        'showTooltip' => true,
                                        'user' => $user, 'width' => 40,
                                        'htmlOptions' => ['style' => 'padding: 3px'],
                                        'imageOptions' => ['style' => 'border:1px solid var(--bs-success)'],
                                    ]) ?>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                </div>
            </div>
        </div>

        <?php if (!empty($userGroups[Space::USERGROUP_MODERATOR])): ?>
            <div class="d-flex">
                <h4 class="mt-0 fs-5"><p><strong><?= Yii::t('SpaceModule.base', 'Moderator'); ?></strong></p></h4>
                <div class="flex-grow-1">
                    <?php foreach ($userGroups[Space::USERGROUP_MODERATOR] as $user) : ?>
                        <?= Image::widget([
                            'showTooltip' => true,
                            'user' => $user, 'width' => 40,
                            'htmlOptions' => ['style' => 'padding: 3px'],
                            'imageOptions' => ['style' => 'border:1px solid var(--bs-success)'],
                        ]) ?>
                    <?php endforeach; ?>
                </div>
            </div>
            <br/>
        <?php endif; ?>

        <br/>

        <div class="container gx-0 overflow-x-hidden">
            <div class="row">
                <div class="col-lg-4">
                    <p><strong><?= Yii::t('SpaceModule.base', 'Join Policy') ?></strong></p>
                    <p><?= Icon::get('users')->class('text-info') ?> <?= Space::joinPolicyOptions()[$space->join_policy] ?></p>
                    <br/>
                </div>
                <div class="col-lg-8">
                    <p><strong><?= Yii::t('SpaceModule.base', 'Space Visibility') ?></strong></p>
                    <p><?= Icon::get('world')->class('text-info') ?> <?= Space::visibilityOptions()[$space->visibility] ?></p>
                </div>
            </div>
        </div>

    </div>
</div>

<?php $this->beginBlock('sidebar');
echo AboutPageSidebar::widget(['space' => $space]);
$this->endBlock(); ?>
