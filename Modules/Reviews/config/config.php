<?php

return [
    'name' => 'Reviews',
    'submit_rate_limit' => env('REVIEWS_SUBMIT_RATE_LIMIT', '5,10'),
    'body_min_length' => (int) env('REVIEWS_BODY_MIN_LENGTH', 10),
    'body_max_length' => (int) env('REVIEWS_BODY_MAX_LENGTH', 5000),
    'schema_reviews_max' => (int) env('REVIEWS_SCHEMA_MAX', 5),

    // Review invitation emails (verified purchase): send 7 days after delivery, token valid 30 days
    'invitation_email_delay_days' => (int) env('REVIEWS_INVITATION_EMAIL_DELAY_DAYS', 7),
    'invitation_token_ttl_days' => (int) env('REVIEWS_INVITATION_TOKEN_TTL_DAYS', 30),
];
