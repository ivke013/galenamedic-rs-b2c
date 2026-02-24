<?php

return [
    'name' => 'Catalog',

    /*
    | API ključ za scraper aplikaciju. Postavi u .env:
    | CATALOG_SCRAPER_API_KEY=your-secret-key
    */
    'scraper_api_key' => env('CATALOG_SCRAPER_API_KEY', ''),
];
