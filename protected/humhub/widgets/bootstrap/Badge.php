<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2018 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\widgets\bootstrap;

use humhub\helpers\Html;
use yii\base\InvalidConfigException;
use yii\bootstrap5\Widget;

/**
 * Badge renders a bootstrap badge component.
 *
 * Usage example: `Badge::danger('New')->icon('user')->right()`.
 *
 * A tone (`accent()`, `success()`, `info()`, `warning()`, `danger()`) is the pale badge `.badge-<tone>`, any other
 * colour the neutral `.badge` (docs/ui/badges.md).
 *
 * @since 1.18
 * @see https://getbootstrap.com/docs/5.3/components/badge/
 */
class Badge extends Widget
{
    use BootstrapVariationsTrait;

    /**
     * The colours that are badge tones (`.badge-<tone>`)
     * @since 1.20
     */
    public const TONES = ['accent', 'success', 'info', 'warning', 'danger'];

    /**
     * @var string|null the label of the badge.
     */
    public ?string $label = null;

    /**
     * @var bool whether to encode the label.
     */
    public bool $encodeLabel = true;

    public int $sortOrder = 1000;
    public ?Button $link = null;

    /**
     * Initializes the widget.
     * If you override this method, make sure you call the parent implementation first.
     * @throws InvalidConfigException
     */
    public function init(): void
    {
        parent::init();
        $this->clientOptions = [];
        Html::addCssClass($this->options, ['widget' => 'badge']);
    }

    /**
     * {@inheritdoc}
     */
    public function run(): string
    {
        $text
            = ($this->icon ? $this->icon . ' ' : '')
            . ($this->encodeLabel ? Html::encode($this->label) : $this->label);

        $result = Html::tag('span', $text, $this->options);

        if ($this->link) {
            // The link wraps the rendered badge, so its label is always HTML.
            // $this->encodeLabel only applies to the label inside the badge, above.
            $result = (string) $this->link->encodeLabel(false)->setLabel($result);
        }

        return $result;
    }

    /**
     * Adds a pill variation to the badge.
     * @return $this
     */
    public function pill(): static
    {
        $this->cssClass(['rounded' => 'rounded-pill']);

        return $this;
    }

    /**
     * @inerhitdoc
     * @throws \Throwable
     */
    public static function instance(?string $text = null, ?string $color = null): static
    {
        $toneClass = static::toneClass($color);

        return new static([
            'label' => $text,
            'options' => $toneClass ? ['class' => [$toneClass]] : [],
        ]);
    }

    /**
     * @return string|null the class of the colour's tone, `null` for the neutral badge
     * @since 1.20
     */
    public static function toneClass(?string $color): ?string
    {
        return in_array($color, self::TONES, true) ? 'badge-' . $color : null;
    }

    public function sortOrder($sortOrder): static
    {
        $this->sortOrder = $sortOrder;
        return $this;
    }

    public static function sort(&$labels)
    {
        usort($labels, function ($a, $b) {
            if ($a->sortOrder == $b->sortOrder) {
                return 0;
            }

            if ($a->sortOrder < $b->sortOrder) {
                return - 1;
            }

            return 1;
        });

        return $labels;
    }

    /**
     * Wraps the badge in a link with a data-action-click handler.
     * @param $handler
     * @param null $url
     * @param null $target
     * @return static
     */
    public function action($handler, $url = null, $target = null)
    {
        // The label of the link is the rendered badge, set in run()
        $this->link = Link::withAction(null, $handler, $url, $target);
        return $this;
    }

    public function withLink($link)
    {
        if ($link instanceof Link) {
            $this->link = $link;
        }

        return $this;
    }
}
