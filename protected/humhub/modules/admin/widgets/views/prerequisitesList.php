<?php

use humhub\widgets\Icon;

/** @var array $checks */

?>
<div class="installer">
    <div class="prerequisites-list">
        <ul>
            <?php foreach ($checks as $check): ?>
                <li>

                    <?php if ($check['state'] == 'OK') : ?>
                        <?= Icon::get('circle-check')->class('check-ok') ?>
                    <?php elseif ($check['state'] == 'WARNING') : ?>
                        <?= Icon::get('alert-triangle')->class('check-warning') ?>
                    <?php else : ?>
                        <?= Icon::get('circle-minus')->class('check-error') ?>
                    <?php endif; ?>

                    <strong><?= $check['title']; ?></strong>

                    <?php if (isset($check['hint'])): ?>
                        <span>(Hint: <?= $check['hint']; ?>)</span>
                    <?php endif; ?>

                </li>
            <?php endforeach; ?>

        </ul>
    </div>
</div>