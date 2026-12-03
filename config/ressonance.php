<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Refresh Reverb URL
    |--------------------------------------------------------------------------
    |
    | The webservice will call this url from ressonance websocket server
    | This URL refresh all websocket applications without restarting the server
    | Should be called when any application is updated, created or deleted
    |
    */

    'refresh_reverb_url' => env('REFRESH_REVERB_URL', 'http://localhost:8080/refresh-applications'),

    // Internal address used by the API when querying Reverb's management API.
    'reverb_api_url' => env('REVERB_API_URL'),

    /*
    |--------------------------------------------------------------------------
    | Ressonance Single Page Application URL
    |--------------------------------------------------------------------------
    |
    */

    'spa_url' => env('RESSONANCE_SPA_URL', 'http://localhost:5173'),

    /*
    |--------------------------------------------------------------------------
    | Disable websocket integration
    |--------------------------------------------------------------------------
    |
    | Sometime for local environment you want to test
    | the api without keet the websockets running.
    | This config avoid requests to the websocket servers if disabled
    |
    */

    'websocket_integration' => env(
        'RESSONANCE_WEBSOCKET_INTEGRATION_ENABLED',
        true
    ),

    /*
    |--------------------------------------------------------------------------
    | Toggle self hosted mode
    |--------------------------------------------------------------------------
    |
    | Ressonance is an open source project that can be self hosted
    | But also have a cloud hosted version for a affordable price
    | This configuration toggle the self hosted and cloud features
    |
    */

    'self_hosted' => env(
        'RESSONANCE_SELF_HOSTED',
        true
    ),

    /*
    |--------------------------------------------------------------------------
    | Organization Invitation Expiration (hours)
    |--------------------------------------------------------------------------
    */
    'organization_invitation_expiration_hours' => env(
        'RESSONANCE_ORGANIZATION_INVITATION_EXPIRATION_HOURS',
        48
    ),

    /*
    |--------------------------------------------------------------------------
    | Maximum Organizations Per User
    |--------------------------------------------------------------------------
    */
    'max_organizations_per_user' => env(
        'RESSONANCE_MAX_ORGANIZATIONS_PER_USER',
        20
    ),

    /*
    |--------------------------------------------------------------------------
    | Provisioned Admin User
    |--------------------------------------------------------------------------
    |
    | Admin user created by the ressonance:install command on the first run.
    | Empty values fall back to the defaults, and a random password is
    | generated and printed when no password is provided.
    |
    */
    'provision' => [
        'user' => [
            'name' => env('RESSONANCE_PROVISION_USER_NAME'),
            'email' => env('RESSONANCE_PROVISION_USER_EMAIL'),
            'password' => env('RESSONANCE_PROVISION_USER_PASSWORD'),
        ],
    ],
];
