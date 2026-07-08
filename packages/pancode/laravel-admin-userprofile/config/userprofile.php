<?php

return [

    'name' => 'UserProfile',

    /*
    |--------------------------------------------------------------------------
    | Application bindings (override in your app config)
    |--------------------------------------------------------------------------
    | The package needs your User model, UserSession model, and optional
    | services. Publish this config and set your class names.
    */
    'models' => [
        'user' => \App\Models\User::class,
        'user_session' => \App\Models\UserSession::class,
    ],

    'users_table' => 'users',

    'services' => [
        'session' => \App\Services\UserSessionService::class,
        'locale' => \App\Services\Localization\LocaleService::class, // optional; null = no locale dropdown
    ],

    'base_controller' => \App\Http\Controllers\Controller::class,

    'password_changed_notification' => \App\Notifications\PasswordChangedNotification::class,

    /*
    |--------------------------------------------------------------------------
    | Routes
    |--------------------------------------------------------------------------
    */
    'route_prefix' => 'admin',
    'route_name_prefix' => 'admin.user-profile.',
    'login_route' => 'login',

    /*
    |--------------------------------------------------------------------------
    | Avatar
    |--------------------------------------------------------------------------
    */
    'avatar_path' => 'avatars',

];
