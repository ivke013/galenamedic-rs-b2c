<?php

return [
    'name' => 'UserManager',
    'user_model' => \Modules\UserManager\App\Models\User::class,
    'user_session_model' => \Modules\UserManager\App\Models\UserSession::class,
    'role_hierarchy' => require __DIR__ . '/role_hierarchy.php',

    /*
    |--------------------------------------------------------------------------
    | Default users (DefaultUsersSeeder)
    |--------------------------------------------------------------------------
    | Pri seed-u kreira se 1 Super Admin, 1 Admin, 1 Manager, 1 User.
    | Vrednosti mogu da se override-uju putem env (DEFAULT_SUPER_ADMIN_EMAIL, itd.).
    */
    'default_super_admin_email' => env('DEFAULT_SUPER_ADMIN_EMAIL', 'super@example.com'),
    'default_super_admin_password' => env('DEFAULT_SUPER_ADMIN_PASSWORD', 'password'),
    'default_admin_email' => env('DEFAULT_ADMIN_EMAIL', 'admin@example.com'),
    'default_admin_password' => env('DEFAULT_ADMIN_PASSWORD', 'password'),
    'default_manager_email' => env('DEFAULT_MANAGER_EMAIL', 'manager@example.com'),
    'default_user_email' => env('DEFAULT_USER_EMAIL', 'user@example.com'),
    'default_demo_password' => env('DEFAULT_DEMO_PASSWORD', 'password'),
];
