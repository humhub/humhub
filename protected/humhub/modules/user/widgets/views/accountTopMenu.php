<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2017 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

use humhub\components\View;
use humhub\helpers\Html;
use humhub\widgets\menu\MenuEntry;
use humhub\widgets\menu\DropdownMenu;
use humhub\modules\user\widgets\Image;
use humhub\widgets\FooterMenu;

/** @var View $this */
/** @var DropdownMenu $menu */
/** @var MenuEntry[] $entries */
/** @var array $options */

/** @var \humhub\modules\user\models\User $userModel */

$userModel = Yii::$app->user->identity;

?>

<?php if (Yii::$app->user->isGuest): ?>
    <?php if (!empty($entries)) : ?>
        <?= $entries[0]->render() ?>
    <?php endif; ?>
<?php else: ?>
    <?= Html::beginTag('ul', $options) ?>
    <li class="dropdown account">
        <a href="#" id="account-dropdown-link" class="dropdown-toggle" data-bs-toggle="dropdown"
           aria-label="<?= Html::encode(implode(', ', array_filter([
               $userModel->displayName,
               $this->context->showUserName ? $userModel->displayNameSub : '',
               Yii::t('base', 'Profile dropdown'),
           ]))) ?>">

            <?php if ($this->context->showUserName): ?>
                <div class="user-title float-start d-none d-sm-block" data-tooltip="overflow">
                    <strong><?= Html::encode($userModel->displayName); ?></strong><br/><span
                        class="truncate"><?= Html::encode($userModel->displayNameSub); ?></span>
                </div>
            <?php endif; ?>

            <?= Image::widget([
                'user' => $userModel,
                'link' => false,
                'width' => 40,
                'htmlOptions' => ['id' => 'user-account-image'],
                'showSelfOnlineStatus' => true,
            ]) ?>
        </a>
        <ul class="dropdown-menu dropdown-menu-end dropdown-menu-topbar">
            <?php foreach ($entries as $entry): ?>
                <li><?= $entry->render(['class' => 'dropdown-item']) ?></li>
            <?php endforeach; ?>
            <?= FooterMenu::widget(['location' => FooterMenu::LOCATION_ACCOUNT_MENU]); ?>
        </ul>
    </li>
    <?= Html::endTag('ul') ?>
<?php endif; ?>
