<?php

return [
    'categories' => [
        'order_updates',
        'payment_updates',
        'security_alerts',
        'marketing',
    ],

    'channels' => [
        'email',
        'in_app',
    ],

    'defaults' => [
        'order_updates' => [
            'email' => true,
            'in_app' => true,
        ],
        'payment_updates' => [
            'email' => true,
            'in_app' => true,
        ],
        'security_alerts' => [
            'email' => true,
            'in_app' => true,
        ],
        'marketing' => [
            'email' => false,
            'in_app' => false,
        ],
    ],
];
