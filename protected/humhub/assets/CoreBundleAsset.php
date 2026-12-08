<?php

namespace humhub\assets;

use humhub\components\assets\AssetBundle;
use humhub\modules\comment\assets\CommentAsset;
use humhub\modules\content\assets\ContentContainerAsset;
use humhub\modules\content\assets\ProseMirrorRichTextAsset;
use humhub\modules\live\assets\LiveAsset;
use humhub\modules\post\assets\PostAsset;
use humhub\modules\space\assets\SpaceAsset;
use humhub\modules\content\assets\StreamAsset;
use humhub\modules\topic\assets\TopicAsset;
use humhub\assets\FilterAsset;
use humhub\modules\user\assets\UserAsset;

/**
 * This asset bundle contains core script dependencies which should be compatible with defer script loading.
 * In a production build, all scripts will be bundled within `static/js/humhub-bundle.js` and deally be loaded with
 * defer script loading.
 *
 * > Note: this class should not depend on any style assets, otherwise an extra humhub-bundle.css will be created which
 * will triggers an extra asset request. All core style assets should be part of the `AppAsset` class.
 */
class CoreBundleAsset extends AssetBundle
{
    /**
     * @inheritdoc
     */
    public $sourcePath = '@humhub/resources';

    public const BUNDLE_NAME = 'defer';

    public const STATIC_DEPENDS = [
        AppAsset::class,
        JqueryHighlightAsset::class,
        JqueryAutosizeAsset::class,
        JqueryWidgetAsset::class,
        NProgressAsset::class,
        PhotoSwipeAsset::class,
        ClipboardJsAsset::class,
        ImagesLoadedAsset::class,
        HighlightJsAsset::class,
        SwipedEventsAssets::class,
        CoreExtensionAsset::class,
        ProsemirrorEditorAsset::class,
        ProseMirrorRichTextAsset::class,
        JqueryCookieAsset::class,
        UserAsset::class,
        LiveAsset::class,
        ContentContainerAsset::class,
        PostAsset::class,
        SpaceAsset::class,
        TopicAsset::class,
        FilterAsset::class,
        CommentAsset::class,
        StreamAsset::class,
    ];

    /**
     * @inheritdoc
     * The Vue runtime and the core components are ES modules: no part of the compressed bundle.
     */
    public $depends = [...self::STATIC_DEPENDS, CoreVueAsset::class];
}
