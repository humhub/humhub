<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\notification\components;

/**
 * A content-based attachment for a notification mail.
 *
 * @api
 * @since 1.20
 */
final readonly class NotificationAttachment
{
    private function __construct(
        public string $content,
        public string $fileName,
        public string $contentType,
    ) {
    }

    /**
     * Creates an attachment from its content.
     *
     * @api
     */
    public static function content(
        string $content,
        string $fileName,
        string $contentType,
    ): self {
        return new self($content, $fileName, $contentType);
    }
}
