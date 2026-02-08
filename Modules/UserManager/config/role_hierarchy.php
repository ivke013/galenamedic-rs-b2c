<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Role hierarchy (highest = most privileged).
    | Ne možeš menjati korisnika koji ima ISTU ili VIŠU rolu od tebe.
    |--------------------------------------------------------------------------
    */
    'levels' => [
        'Super Admin' => 400,
        'Admin'       => 300,
        'Manager'     => 200,
        'User'        => 100,
        // Legacy / alias (case-insensitive fallback)
        'super_admin' => 400,
        'admin'       => 300,
        'manager'     => 200,
        'user'        => 100,
        'customer'    => 100,
    ],

    /** Kanonska imena uloga (redosled od najvišeg). Koristi se za assignable i prikaz. */
    'role_order' => ['Super Admin', 'Admin', 'Manager', 'User'],

    /** Uloge koje samo Super Admin sme da menja (edit/update/delete). */
    'super_admin_role_names' => ['Super Admin', 'super_admin'],

    /** Uloge koje samo Super Admin sme da obriše (Admin može da ih menja, ali ne briše). */
    'protected_from_delete_role_names' => ['Super Admin', 'super_admin', 'Admin', 'admin'],
];
