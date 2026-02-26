<?php

return [
    'name' => 'Reviews',
    'submit_rate_limit' => env('REVIEWS_SUBMIT_RATE_LIMIT', '5,10'),
    'body_min_length' => (int) env('REVIEWS_BODY_MIN_LENGTH', 10),
    'body_max_length' => (int) env('REVIEWS_BODY_MAX_LENGTH', 5000),
    'schema_reviews_max' => (int) env('REVIEWS_SCHEMA_MAX', 5),
];
