<?php

declare(strict_types=1);

/**
 * HumHub
 * Copyright © 2014 The HumHub Project
 *
 * The texts of the GNU Affero General Public License with an additional
 * permission and of our proprietary license can be found at and
 * in the LICENSE file you have received along with this program.
 *
 * According to our dual licensing model, this program can be used either
 * under the terms of the GNU Affero General Public License, version 3,
 * or under a proprietary license.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU Affero General Public License for more details.
 */
// The hashes use the lowest bcrypt cost, as the tests log in hundreds of times
return [
    // admin&humhub@PASS%worD!
    ['id' => '1', 'user_id' => '1', 'algorithm' => 'bcrypt', 'password' => '$2y$04$15NpTHdy7e1/H4bzf38.LOklRamHgVJf5fAiucM6GJEDJBOtBjrfK', 'salt' => 'dd5db262-4fe0-4654-a057-223cf918cf1e', 'created_at' => '2025-07-14 07:00:00'],
    // user^humhub@PASS%worD!
    ['id' => '2', 'user_id' => '2', 'algorithm' => 'bcrypt', 'password' => '$2y$04$SSXmspdD3O4VmmTM1tUlsupaDo1/kD2oDxR3whIIIAWiNeT1ojCT.', 'salt' => '0401e821-b554-4a94-a7ce-b3975470c860', 'created_at' => '2025-07-14 07:01:00'],
    ['id' => '3', 'user_id' => '3', 'algorithm' => 'bcrypt', 'password' => '$2y$04$SSXmspdD3O4VmmTM1tUlsupaDo1/kD2oDxR3whIIIAWiNeT1ojCT.', 'salt' => '0401e821-b554-4a94-a7ce-b3975470c860', 'created_at' => '2025-07-14 07:02:00'],
    ['id' => '4', 'user_id' => '4', 'algorithm' => 'bcrypt', 'password' => '$2y$04$SSXmspdD3O4VmmTM1tUlsupaDo1/kD2oDxR3whIIIAWiNeT1ojCT.', 'salt' => '0401e821-b554-4a94-a7ce-b3975470c860', 'created_at' => '2025-07-14 07:03:00'],
    ['id' => '5', 'user_id' => '5', 'algorithm' => 'bcrypt', 'password' => '$2y$04$SSXmspdD3O4VmmTM1tUlsupaDo1/kD2oDxR3whIIIAWiNeT1ojCT.', 'salt' => '0401e821-b554-4a94-a7ce-b3975470c860', 'created_at' => '2025-07-14 07:04:00'],
    ['id' => '6', 'user_id' => '6', 'algorithm' => 'bcrypt', 'password' => '$2y$04$SSXmspdD3O4VmmTM1tUlsupaDo1/kD2oDxR3whIIIAWiNeT1ojCT.', 'salt' => '0401e821-b554-4a94-a7ce-b3975470c860', 'created_at' => '2025-07-14 07:05:00'],
    ['id' => '7', 'user_id' => '7', 'algorithm' => 'bcrypt', 'password' => '$2y$04$SSXmspdD3O4VmmTM1tUlsupaDo1/kD2oDxR3whIIIAWiNeT1ojCT.', 'salt' => '0401e821-b554-4a94-a7ce-b3975470c860', 'created_at' => '2025-07-14 07:06:00'],
    ['id' => '8', 'user_id' => '8', 'algorithm' => 'bcrypt', 'password' => '$2y$04$SSXmspdD3O4VmmTM1tUlsupaDo1/kD2oDxR3whIIIAWiNeT1ojCT.', 'salt' => '0401e821-b554-4a94-a7ce-b3975470c860', 'created_at' => '2025-07-14 07:07:00'],
];
