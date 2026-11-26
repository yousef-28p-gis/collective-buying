<?php

return [
    'login' => [
        'max_attempts' => (int) env('SECURITY_LOGIN_MAX_ATTEMPTS', 5),
        'decay_seconds' => (int) env('SECURITY_LOGIN_DECAY_SECONDS', 900),
    ],

    'login_history' => [
        'retention_days' => (int) env('SECURITY_LOGIN_RETENTION_DAYS', 90),
    ],

    'headers' => [
        'enabled' => true,
    ],
];
