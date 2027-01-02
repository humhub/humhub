<?php

use humhub\components\View;
use humhub\widgets\LoaderWidget;
use humhub\widgets\modal\Modal;

/**
 * @var View $this
 * @var string $title
 * @var string $body
 * @var string $footer
 * @var string $size
 * @var boolean $closable
 * @var boolean $backdrop
 * @var boolean $keyboard
 * @var boolean $show
 * @var boolean|null $initialLoader
 * @var array $options
 */
?>

<?php Modal::begin([
    'options' => $options,
    'clientOptions' => false, //disable bs modal initialization as modal will be controlled by `ui.modal.Modal`
    'title' => $title,
    'size' => $size,
    'closable' => $closable,
    'backdrop' => $backdrop,
    'keyboard' => $keyboard,
    'show' => $show,
    'footer' => $footer,
]); ?>
<?= $body ?>
<?= ($initialLoader ?? ($body === null) ? LoaderWidget::widget() : '') ?>
<?php Modal::end() ?>
