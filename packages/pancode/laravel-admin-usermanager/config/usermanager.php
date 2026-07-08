<?php

return [
    'name' => 'UserManager',

    'models' => [
        'user' => env('USERMANAGER_USER_MODEL', \App\Models\User::class),
        'user_session' => env('USERMANAGER_USER_SESSION_MODEL', \App\Models\UserSession::class),
    ],

    'users_table' => env('USERMANAGER_USERS_TABLE', 'users'),

    'role_hierarchy' => require __DIR__ . '/role_hierarchy.php',

    'route_prefix' => env('USERMANAGER_ROUTE_PREFIX', 'admin'),
    'route_name_prefix' => env('USERMANAGER_ROUTE_NAME_PREFIX', 'admin.'),

    'activity_log_name' => env('USERMANAGER_ACTIVITY_LOG_NAME', 'usermanager'),

    'user_profile_overview_route' => env('USERMANAGER_USER_PROFILE_ROUTE', 'admin.user-profile.overview.user'),

    'default_super_admin_email' => env('DEFAULT_SUPER_ADMIN_EMAIL', 'super@example.com'),
    'default_super_admin_password' => env('DEFAULT_SUPER_ADMIN_PASSWORD', 'password'),
    'default_admin_email' => env('DEFAULT_ADMIN_EMAIL', 'admin@example.com'),
    'default_admin_password' => env('DEFAULT_ADMIN_PASSWORD', 'password'),
    'default_manager_email' => env('DEFAULT_MANAGER_EMAIL', 'manager@example.com'),
    'default_user_email' => env('DEFAULT_USER_EMAIL', 'user@example.com'),
    'default_demo_password' => env('DEFAULT_DEMO_PASSWORD', 'password'),
];
