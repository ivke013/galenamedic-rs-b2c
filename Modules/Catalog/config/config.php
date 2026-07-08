<?php

return [
    'name' => 'Catalog',

    /*
    | API ključ za scraper aplikaciju. Postavi u .env:
    | CATALOG_SCRAPER_API_KEY=your-secret-key
    */
    'scraper_api_key' => env('CATALOG_SCRAPER_API_KEY', ''),

    /*
    | Product Q&A
    */
    'qa' => [
        'notify_email' => env('CATALOG_QA_NOTIFY_EMAIL', ''),
        'recaptcha_enabled' => env('CATALOG_QA_RECAPTCHA_ENABLED', false),
    ],

    /*
    | OpenAI – generisanje SEO opisa proizvoda na storefrontu (admin drawer).
    | OPENAI_API_KEY=sk-...
    */
    'openai' => [
        'api_key' => env('OPENAI_API_KEY', ''),
        'model' => env('OPENAI_MODEL', 'gpt-5.5'),
        'timeout' => (int) env('OPENAI_TIMEOUT', 120),
        'max_tokens' => (int) env('OPENAI_MAX_TOKENS', 16000),
        /** Puni override iz .env; inače ai-product-prompt.php (menjajte taj fajl). */
        'system_prompt' => env('OPENAI_SYSTEM_PROMPT'),
        'default_system_prompt' => include __DIR__.'/ai-product-prompt.php',
        /** Povećajte kada menjate ai-product-prompt.php da pregledač učita novi tekst. */
        'prompt_version' => env('OPENAI_PROMPT_VERSION', 'sr-ortopedika-v5'),
    ],

    'image_seo' => include __DIR__.'/image-seo.php',
];
