<?php

return [

    'name' => 'UserProfile',

    'models' => [
        'user' => \Modules\UserManager\App\Models\User::class,
        'user_session' => \Modules\UserManager\App\Models\UserSession::class,
    ],

];
