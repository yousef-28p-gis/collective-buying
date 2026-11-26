<?php

return [
    'enabled' => env('PASSWORD_RECOVERY_ENABLED', true),

    'token_expiration_minutes' => (int) env(
        'PASSWORD_RESET_EXPIRATION',
        60
    ),

    'token_throttle_seconds' => (int) env(
        'PASSWORD_RESET_THROTTLE',
        60
    ),

    'generic_response' => true,

    'require_strong_password' => true,

    'prevent_password_reuse' => true,
];
