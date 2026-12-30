<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

declare(strict_types=1);

namespace humhub\tests\codeception\unit\widgets;

use humhub\widgets\modal\Modal;
use tests\codeception\_support\HumHubDbTestCase;
use yii\web\View;

/**
 * `Modal::widget()` renders the dialog only (`.modal-dialog`), which is loaded into a modal driven by
 * `humhub.ui.modal`. A Bootstrap plugin registered for it targets an element that is never rendered and
 * throws in the browser.
 */
class ModalWidgetTest extends HumHubDbTestCase
{
    public function testDialogDoesNotRegisterTheBootstrapPlugin(): void
    {
        $view = new View();

        $html = Modal::widget([
            'view' => $view,
            'id' => 'test-dialog',
            'title' => 'Title',
            'body' => 'Content',
        ]);

        $this->assertStringContainsString('<div id="test-dialog" class="modal-dialog"', $html);
        $this->assertStringContainsString('Content', $html);

        $js = '';
        foreach ($view->js as $scripts) {
            $js .= implode("\n", $scripts);
        }

        $this->assertStringNotContainsString('bootstrap.Modal', $js);
    }
}
