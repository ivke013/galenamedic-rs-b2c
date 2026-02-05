<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Minimalna dužina upita za pretragu
    |--------------------------------------------------------------------------
    */
    'min_length' => 2,

    /*
    |--------------------------------------------------------------------------
    | Maksimalan broj rezultata po tipu entiteta
    |--------------------------------------------------------------------------
    */
    'per_type' => 5,

    /*
    |--------------------------------------------------------------------------
    | Pretraživi entiteti (model, kolone, label, URL)
    |--------------------------------------------------------------------------
    | type_key: ključ za frontend (npr. grupa u dropdownu)
    | label: naziv tipa u dropdownu (npr. "Korisnici")
    | model: puna klasa modela
    | search_columns: niz kolona za LIKE pretragu (ili callback kao string 'closure')
    | title: atribut za prikaz (string) ili closure($model) => string
    | url: closure($model) => string za link ka rezultatu
    */
    'entities' => [
        'users' => [
            'label' => 'Korisnici',
            'model' => \Modules\UserManager\App\Models\User::class,
            'search_columns' => ['name', 'email', 'first_name', 'last_name'],
            'title' => 'full_name', // accessor
            'url' => null, // optional: closure; null = dashboard sa ?q=
        ],
        'products' => [
            'label' => 'Proizvodi',
            'model' => \Modules\Catalog\App\Models\Product::class,
            'search_columns' => ['sku', 'name->en', 'name->sr'],
            'title' => 'getName',
            'url' => null,
        ],
        'orders' => [
            'label' => 'Porudžbine',
            'model' => \Modules\Orders\App\Models\Order::class,
            'search_columns' => ['order_number'],
            'title' => 'order_number',
            'url' => null,
        ],
    ],

];
