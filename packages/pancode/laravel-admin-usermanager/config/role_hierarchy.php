<?php

return [
    'levels' => [
        'Super Admin' => 400,
        'Admin'       => 300,
        'Manager'     => 200,
        'User'        => 100,
        'super_admin' => 400,
        'admin'       => 300,
        'manager'     => 200,
        'user'        => 100,
        'customer'    => 100,
    ],
    'role_order' => ['Super Admin', 'Admin', 'Manager', 'User'],
    'super_admin_role_names' => ['Super Admin', 'super_admin'],
    'protected_from_delete_role_names' => ['Super Admin', 'super_admin', 'Admin', 'admin'],
];
