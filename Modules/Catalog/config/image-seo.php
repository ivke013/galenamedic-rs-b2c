<?php

return [
    'alt_min' => (int) env('CATALOG_IMAGE_ALT_MIN', 10),
    'alt_max' => (int) env('CATALOG_IMAGE_ALT_MAX', 125),
    'title_max' => 255,
    'forbid_generic' => ['slika', 'image', 'photo', 'img', 'picture', 'fotografija'],
    'require_unique_alt_per_product' => true,
    'content_images_require_alt' => true,
    'generic_alt_equals_product_name' => true,

    'ai' => [
        'enabled' => env('CATALOG_IMAGE_SEO_AI', true),
        'use_vision' => env('CATALOG_IMAGE_SEO_AI_VISION', true),
        /** Vision + text model — podrazumevano isti kao OPENAI_MODEL (gpt-5.5). */
        'vision_model' => env('OPENAI_VISION_MODEL', env('OPENAI_MODEL', 'gpt-5.5')),
        'text_model' => env('OPENAI_IMAGE_SEO_MODEL', env('OPENAI_MODEL', 'gpt-5.5')),
        'vision_detail' => env('CATALOG_IMAGE_SEO_VISION_DETAIL', 'high'),
        'gallery_use_full_image' => env('CATALOG_IMAGE_SEO_GALLERY_FULL', true),
        'timeout' => (int) env('OPENAI_IMAGE_SEO_TIMEOUT', 90),
        /** gpt-5.x troši deo budžeta na reasoning — 400 je premalo i vraća prazan content. */
        'max_completion_tokens' => (int) env('OPENAI_IMAGE_SEO_MAX_COMPLETION_TOKENS', 2048),
        'max_retries_generic' => (int) env('CATALOG_IMAGE_SEO_AI_RETRIES', 1),
        'excerpt_max_chars' => (int) env('CATALOG_IMAGE_SEO_EXCERPT_MAX', 1200),
        'system_prompt' => env('OPENAI_IMAGE_SEO_SYSTEM_PROMPT'),
        'default_system_prompt' => include __DIR__.'/ai-image-seo-prompt.php',
        'output_locale' => env('CATALOG_IMAGE_SEO_LOCALE', 'sr'),
    ],
];
