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

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'https://api.mailgun.net'),
        'scheme' => 'https',
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    //     'cloudinary_roomtype' => [
    //     'cloud_name' => env('zzby4w9u'),
    //     'api_key' => env('694487652217498'),
    //     'api_secret' => env('2sAPFi3cFy2KGD-QmPIUQo0inHU'),
    // ],

    'cloudinary' => [
        'url' => env('CLOUDINARY_URL'),  //Saray's URL
        'team_1'  => env('CLOUDINARY_TEAM_1_URL'), //Makara's URL
    ],    
];
