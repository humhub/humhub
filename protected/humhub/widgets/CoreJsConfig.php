<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2015 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\widgets;

use humhub\components\api\ApiRules;
use humhub\components\VueRuntime;
use humhub\helpers\EmojiHelper;
use humhub\modules\admin\libs\CacheHelper;
use humhub\modules\file\converter\DisplayImage;
use humhub\modules\file\serializers\FileHandlerSerializer;
use humhub\modules\file\validators\FileValidator;
use humhub\widgets\Icon;
use humhub\modules\user\models\User;
use humhub\modules\user\models\UserPicker;
use Yii;
use yii\base\Widget;
use yii\helpers\Url;

/**
 * JSConfig LayoutAddition used to configure core js modules.
 *
 * @author buddha
 */
class CoreJsConfig extends Widget
{
    public function run()
    {

        if (!Yii::$app->user->isGuest) {
            $identity = Yii::$app->user->getIdentity();
            $userConfig = UserPicker::asJSON($identity);
            $userConfig['isGuest'] = false;
            $userConfig['email'] = $identity->email;
            $userConfig['id'] = $identity->id;
            // The viewer's own block list — drives client-side blocked-author masking
            // (e.g. the comment island; the API deliberately serves unmasked payloads, see
            // docs/develop/concept-api.md). @since 1.20
            $userConfig['blockedUserIds'] = array_map('intval', $identity->getBlockedUserIds());
        } else {
            $userConfig = ['isGuest' => true];
        }
        $userConfig['locale'] = Yii::$app->formatter->locale;
        $userConfig['loginUrl'] = Url::to(Yii::$app->user->loginUrl);

        // The size limit an upload is validated against: the file module's setting, capped by PHP's limits
        $maxFileSize = (int)(new FileValidator())->getSizeLimit();

        $this->getView()->registerJsConfig(
            [
                'user' => $userConfig,
                'user.session' => $this->getSessionConfig(),
                'live' => [
                    'client' => Yii::$app->live->driver->getJsConfig(),
                    'isActive' => Yii::$app->getModule('live')->isActive && !Yii::$app->user->isGuest,
                ],
                'client' => [
                    'baseUrl' => Yii::$app->settings->get('baseUrl'),
                    // Base of the HTTP API the Vue islands consume (see `apiUrl()` of `@humhub/vue` and
                    // docs/develop/concept-api.md). Relative to the host the page is served from, not the configured base URL: a request to another host is
                    // cross-origin, which the Content Security Policy (`default-src 'self'`)
                    // blocks - and the two differ whenever the site is reached under a second
                    // name, an IP, or through a proxy. @since 1.20
                    'apiUrl' => ApiRules::url(),
                    'reloadableScripts' => CacheHelper::getReloadableScriptUrls(),
                    'syncScriptOrigins' => $this->getAssetOrigins(),
                ],
                // Where the Vue bundles of the modules are, see VueRuntime
                'vue' => VueRuntime::getJsConfig(),
                'core' => [
                    'debug' => YII_DEBUG,
                    'systemRevision' => Yii::$app->systemRevision->getPublicSignature(),
                ],
                'i18n' => [
                    'language' => Yii::$app->language,
                    'translationUrl' => Url::to(['/i18n/translations']),
                ],
                'file' => [
                    'upload' => [
                        'url' => Url::to(['/file/file/upload']),
                        'deleteUrl' => Url::to(['/file/file/delete']),
                        // The most files a content's form may attach (`UploadField`'s `max`).
                        // @since 1.20
                        'maxAttachedFiles' => (int)Yii::$app->getModule('content')->maxAttachedFiles,
                        // The largest file in bytes the server takes, so the upload widgets refuse a larger one
                        // before sending it; 0 if unknown. @since 1.20
                        'maxFileSize' => max(0, $maxFileSize),
                        // Whether the file rows of a form ask to describe an image (off, optional or required, as
                        // the editor's `image.altText`). @since 1.20
                        'altText' => Yii::$app->getModule('content')->getImageAltTextMode(),
                    ],
                    // The file handlers the user may add a file with, for the Vue islands'
                    // upload and editor menus (see FileHandlerSerializer). Taken per page, not
                    // per island: they depend on the user only. @since 1.20
                    'handlers' => Yii::$app->user->isGuest ? [] : FileHandlerSerializer::addHandlers(),
                    // Whether a content's attachment list leaves out what its media preview
                    // shows (the file module's `excludeMediaFilesPreview`). @since 1.20
                    'excludeMediaFilesPreview' => Yii::$app->getModule('file')->getExcludeMediaFilesPreview(),
                    'url' => [
                        'download' => Url::to(['/file/file/download', 'download' => true, 'guid' => '-guid-'], true),
                        'load' => Url::to(['/file/file/download', 'guid' => '-guid-'], true),
                        // What the media viewer shows of an image. @since 1.20
                        'display' => Url::to(['/file/file/download', 'guid' => '-guid-', 'variant' => DisplayImage::VARIANT], true),
                        'view' => Url::to(['/file/view', 'guid' => '-guid-'], true),
                    ],
                    'text' => [
                        'error.unknown' => Yii::t('base', 'An unexpected error occurred. Please check whether your file exceeds the allowed upload limit of {maxUploadSize}.', ['maxUploadSize' => Yii::$app->formatter->asShortSize($maxFileSize)]) . (Yii::$app->user->isAdmin()
                                ? '(' . Yii::t('base', 'verify your upload_max_filesize and post_max_size php settings.') . ')' : ''),
                    ],
                ],
                'topic' => [
                    'icon' => Icon::get(Yii::$app->getModule('topic')->icon)->asString(),
                ],
                'ui.richtext' => [
                    'text' => [
                        'info.minInput' => Yii::t('base', 'Please type at least 3 characters'),
                        'info.loading' => Yii::t('base', 'Loading...'),
                    ],
                ],
                'ui.richtext.prosemirror' => [
                    'emoji' => [
                        'dataUrl' => EmojiHelper::getDataUrl(),
                        'locale' => EmojiHelper::getDataLocale(),
                    ],
                    'oembed' => [
                        'max' => Yii::$app->getModule('content')->maxOembeds,
                    ],
                    // Whether the editor asks for the alt text of an uploaded image (its
                    // `image.altText` option: off, optional or required). @since 1.20
                    'image' => [
                        'altText' => Yii::$app->getModule('content')->getImageAltTextMode(),
                    ],
                    'markdownEditorMode' => Yii::$app->user->getIdentity()
                        ? Yii::$app->user->getIdentity()->settings->get('markdownEditorMode')
                        : User::EDITOR_RICH_TEXT,
                    'mention' => [
                        'minInput' => 0,
                    ],
                ],
                'oembed' => [
                    'loadUrl' => Url::to(['/oembed']),
                    'displayUrl' => Url::to(['/oembed/display']),
                    'text' => [
                        'brokenUrl' => Yii::t('base', 'The URLs cannot be embedded: {urls}'),
                    ],
                ],
                'ui.markdown', [
                    'text' => [
                        'Bold' => Yii::t('base', 'Bold'),
                        'Italic' => Yii::t('base', 'Italic'),
                        'Heading' => Yii::t('base', 'Heading'),
                        'URL/Link' => Yii::t('base', 'URL/Link'),
                        'Image/File' => Yii::t('base', 'Image/File'),
                        'Image' => Yii::t('base', 'Image'),
                        'List' => Yii::t('base', 'List'),
                        'Preview' => Yii::t('base', 'Preview'),
                        'strong text' => Yii::t('base', 'strong text'),
                        'emphasized text' => Yii::t('base', 'emphasized text'),
                        'heading text' => Yii::t('base', 'heading text'),
                        'enter link description here' => Yii::t('base', 'enter link description here'),
                        'Insert Hyperlink' => Yii::t('base', 'Insert Hyperlink'),
                        'enter image description here' => Yii::t('base', 'enter image description here'),
                        'Insert Image Hyperlink' => Yii::t('base', 'Insert Image Hyperlink'),
                        'enter image title here' => Yii::t('base', 'enter image title here'),
                        'list text here' => Yii::t('base', 'list text here'),
                        'Quote' => Yii::t('base', 'Quote'),
                        'quote here' => Yii::t('base', 'quote here'),
                        'Code' => Yii::t('base', 'Code'),
                        'code text here' => Yii::t('base', 'code text here'),
                        'Unordered List' => Yii::t('base', 'Unordered List'),
                        'Ordered List' => Yii::t('base', 'Ordered List'),
                    ],
                ],
                'log' => [
                    'traceLevel' => (YII_DEBUG) ? 'DEBUG' : 'INFO',
                    'text' => [
                        'error.default' => Yii::t('base', 'An unexpected error occurred. If this keeps happening, please contact a site administrator.'),
                        'success.saved' => Yii::t('base', 'Saved'),
                        'saved' => Yii::t('base', 'Saved'),
                        'success.edit' => Yii::t('base', 'Saved'),
                        0 => Yii::t('base', 'An unexpected error occurred. If this keeps happening, please contact a site administrator.'),
                        403 => Yii::t('base', 'You are not allowed to run this action.'),
                        404 => Yii::t('base', 'The requested resource could not be found.'),
                        405 => Yii::t('base', 'Error while running your last action (Invalid request method).'),
                        500 => Yii::t('base', 'An unexpected server error occurred. If this keeps happening, please contact a site administrator.'),
                    ],
                ],
                'ui.gallery' => [
                    'text' => [
                        'dialog' => Yii::t('base', 'Media viewer'),
                        'close' => Yii::t('base', 'Close'),
                        'prev' => Yii::t('base', 'Previous'),
                        'next' => Yii::t('base', 'Next'),
                        'zoom' => Yii::t('base', 'Zoom'),
                        'download' => Yii::t('base', 'Download'),
                        'open' => Yii::t('base', 'Open'),
                        'position' => Yii::t('base', '{index} of {count}'),
                        'imageError' => Yii::t('base', 'The image cannot be loaded.'),
                        'videoError' => Yii::t('base', 'The video cannot be played in this browser.'),
                    ],
                ],
                'ui.status' => [
                    'showMore' => Yii::$app->user->isAdmin() || YII_DEBUG,
                    'text' => [
                        'showMore' => Yii::t('base', 'Show more'),
                        'showLess' => Yii::t('base', 'Show less'),
                    ],
                ],
                'ui.picker' => [
                    'addImage' => Yii::getAlias($this->view->theme->getBaseUrl() . '/img/picker_add.png'),
                ],
                'ui.panel' => [
                    'icon' => [
                        'up' => Icon::get('minus-square')->asString(),
                        'down' => Icon::get('plus-square')->asString(),
                    ],
                ],
                'content' => [
                    'modal' => [
                        'permalink' => [
                            'head' => Yii::t('ContentModule.base', '<strong>Permalink</strong> to this post'),
                            'info' => Yii::t('base', 'Copy to clipboard'),
                            'buttonOpen' => Yii::t('base', 'Open'),
                            'buttonClose' => Yii::t('base', 'Close'),
                        ],
                        'deleteConfirm' => [
                            'header' => Yii::t('ContentModule.base', '<strong>Delete</strong> content?'),
                            'body' => Yii::t('ContentModule.base', 'Do you want to delete this content, including all comments and attachments?<br><br>Please note: If a stream entry was created using a module, the original content that this entry is linked to will also be deleted.'),
                            'confirmText' => Yii::t('ContentModule.base', 'Delete'),
                            'cancelText' => Yii::t('ContentModule.base', 'Cancel'),
                        ],
                    ],
                    'reloadUrl' => Url::to(['/content/content/reload']),
                    'deleteUrl' => Url::to(['/content/content/delete-id']),
                    'adminDeleteModalUrl' => Url::to(['/content/content/get-admin-delete-modal']),
                ],
                'stream' => [
                    'defaultSort' => Yii::$app->getModule('content')->settings->get('defaultStreamSort', 'c'),
                ],
                'url' => [
                    'template' => Url::to(['/__route__']),
                ],
            ],
        );
    }

    /**
     * The time limit of the session, for the warning before it ends (`humhub.user.session.js`, WCAG 2.2.1). None
     * for a remembered login: its cookie signs the user in again.
     *
     * @since 1.20
     */
    private function getSessionConfig(): array
    {
        $user = Yii::$app->user;
        if ($user->isGuest || !$user->enableSession || !$user->authTimeout
            || ($user->enableAutoLogin && Yii::$app->request->cookies->has($user->identityCookie['name'] ?? '_identity'))) {
            return ['timeout' => 0];
        }

        return [
            'timeout' => (int)$user->authTimeout,
            'keepAliveUrl' => Url::to(['/user/session/keep-alive']),
            'text' => [
                'warningTitle' => Yii::t('UserModule.auth', 'Are you still there?'),
                'warning' => Yii::t('UserModule.auth', 'Nothing has happened for a while. For your security, you will be signed out in {time} minutes.'),
                'stay' => Yii::t('UserModule.auth', 'Stay signed in'),
                'endedTitle' => Yii::t('UserModule.auth', 'You have been signed out'),
                'ended' => Yii::t('UserModule.auth', 'Nothing has happened for a while, so you have been signed out for your security.'),
                'signIn' => Yii::t('UserModule.auth', 'Sign in again'),
            ],
        ];
    }

    /**
     * Returns the origins assets are published to when they differ from the
     * site origin (e.g. an S3 bucket or CDN configured for the `assets`
     * mount). Announced to the client so module scripts injected with
     * ajax/pjax responses can be loaded synchronously from these hosts (see
     * humhub.client.js) — the hosts have to answer with CORS headers for
     * this to work.
     */
    private function getAssetOrigins(): array
    {
        $origins = [];

        foreach ([Yii::$app->assetManager->baseUrl] as $url) {
            $parts = parse_url((string) $url);
            if (empty($parts['host'])) {
                continue; // relative URL, assets are served same-origin
            }

            $origins[] = ($parts['scheme'] ?? 'https') . '://' . $parts['host']
                . (isset($parts['port']) ? ':' . $parts['port'] : '');
        }

        return array_values(array_unique($origins));
    }
}
