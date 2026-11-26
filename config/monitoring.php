<?php

return [
    'alert_email' => env('MONITORING_ALERT_EMAIL'),

    'alert_cooldown_minutes' => 360,

    'critical_alerts_enabled' => env('MONITORING_ALERTS_ENABLED', false),
];
