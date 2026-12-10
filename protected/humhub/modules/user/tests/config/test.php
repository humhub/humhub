<?php

declare(strict_types=1);

return [
    'fixtures' => [
        'default',
        'user_follow' => \humhub\modules\user\tests\codeception\fixtures\UserFollowFixture::class,
        'user_mentioning' => \humhub\modules\user\tests\codeception\fixtures\UserMentioningFixture::class,
    ],
];
