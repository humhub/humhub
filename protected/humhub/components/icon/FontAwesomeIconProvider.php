<?php

namespace humhub\components\icon;

use humhub\helpers\Html;
use humhub\widgets\Icon;

/**
 * Renders icons as Font Awesome 4 markup, `<i class="fa fa-<name>">`.
 *
 * @deprecated since 1.20, Font Awesome is no longer shipped; the markup only keeps rendering through
 * the compatibility layer `css/icon-legacy.css`. Use the default [[TablerIconProvider]]. Will be removed in 1.21.
 * @since 1.4
 */
class FontAwesomeIconProvider implements IconProvider
{
    /**
     * @return string
     */
    public function getId()
    {
        return 'fa';
    }

    /**
     * @param Icon $icon
     * @return string
     */
    public function render($icon, $options = [])
    {
        $icon = Icon::get($icon, $options);

        $options = $icon->htmlOptions;

        Html::addCssClass($options, 'fa fa-' . $icon->name);

        if ($icon->size) {
            Html::addCssClass($options, $this->getIconSizeClass($icon));
        }

        if ($icon->fixedWidth) {
            Html::addCssClass($options, 'fa-fw');
        }

        if ($icon->listItem) {
            Html::addCssClass($options, 'fa-li');
        }

        if ($icon->right) {
            Html::addCssClass($options, 'fa-pull-right');
        }

        if ($icon->left) {
            Html::addCssClass($options, 'fa-pull-left');
        }

        if ($icon->border) {
            Html::addCssClass($options, 'fa-border');
        }

        $ariaElement = '';

        if ($icon->tooltip && $icon->focusable) {
            // A tab stop of its own, so keyboard users get the tooltip too (WCAG 1.4.13)
            $options['role'] = 'img';
            $options['tabindex'] = 0;
            $options['aria-label'] = $icon->ariaLabel ?? $icon->tooltip;
            Html::addTooltip($options, $icon->tooltip);
        } elseif ($icon->tooltip) {
            $options['aria-hidden'] = 'true';
            $options['role'] = 'img';
            Html::addTooltip($options, $icon->tooltip);
            $ariaLabel = $icon->ariaLabel ?? $icon->tooltip;
            $ariaElement = Html::tag('span', $ariaLabel, ['class' => 'visually-hidden']);
        } elseif (!isset($options['aria-label'])) {
            // Decorative. An icon its caller names (`aria-label`: an icon that is a control itself) stays perceivable
            $options['aria-hidden'] = 'true';
        }

        if ($icon->color) {
            Html::addCssStyle($options, ['color' => $icon->color]);
        }

        return Html::beginTag('i', $options) . Html::endTag('i') . $ariaElement;
    }

    /**
     * @param array $listDefinition
     * @return $
     */
    public function renderList($listDefinition)
    {
        $items = [];
        foreach ($listDefinition as $listItem) {
            $text = reset($listItem);
            $iconName = key($listItem);
            $options = $listItem['options'] ?? [];
            $options['listItem'] = true;
            $items[] = $this->render($iconName, $options) . $text;
        }

        return Html::ul($items, ['class' => 'fa-ul', 'encode' => false]);
    }

    private function getIconSizeClass(Icon $icon)
    {
        return match ($icon->size) {
            Icon::SIZE_SM => 'fa-sm',
            Icon::SIZE_LG => 'fa-lg',
            Icon::SIZE_2x => 'fa-2x',
            Icon::SIZE_3x => 'fa-3x',
            Icon::SIZE_4x => 'fa-4x',
            Icon::SIZE_5x => 'fa-5x',
            Icon::SIZE_6x => 'fa-6x',
            Icon::SIZE_7x => 'fa-7x',
            Icon::SIZE_8x => 'fa-8x',
            Icon::SIZE_9x => 'fa-9x',
            Icon::SIZE_10x => 'fa-10x',
            default => null,
        };
    }

    /**
     * @inheritdoc
     */
    public function getNames()
    {
        return Icon::$names;
    }
}
