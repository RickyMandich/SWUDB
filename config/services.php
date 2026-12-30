<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'telegram' => [
        'bot_token' => env('TELEGRAM_BOT_TOKEN'),
        'admin_chat_id' => env('TELEGRAM_ADMIN_CHAT_ID'),
        'webhook_secret' => env('TELEGRAM_WEBHOOK_SECRET'),
        'message_prefix' => env('TELEGRAM_MESSAGE_PREFIX', ''),
    ],

    'swu' => [
        'api_url' => env('SWU_API_URL', 'https://back.starwarsunlimited.com/api/card-database/cards'),
        'page_limit' => (int) env('SWU_PAGE_LIMIT', 34),
        'sort' => env('SWU_SORT', '-set._order'),
        'variant_images' => env('SWU_VARIANT_IMAGES', true),
    ],

    // file pubblici di Cardmarket, gioco 21 = Star Wars Unlimited; aggiornati una volta al giorno
    'cardmarket' => [
        'products_url' => env('CARDMARKET_PRODUCTS_URL', 'https://downloads.s3.cardmarket.com/productCatalog/productList/products_singles_21.json'),
        'price_guide_url' => env('CARDMARKET_PRICE_GUIDE_URL', 'https://downloads.s3.cardmarket.com/productCatalog/priceGuide/price_guide_21.json'),
    ],

];
