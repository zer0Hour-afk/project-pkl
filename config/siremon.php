<?php

return [
    'backup' => [
        'enabled' => env('SIREMON_BACKUP_ENABLED', true),
        'time' => env('SIREMON_BACKUP_TIME', '02:00'),
        'retention' => (int) env('SIREMON_BACKUP_RETENTION', 30),
        'path' => env('SIREMON_BACKUP_PATH') ?: storage_path('app/backups'),
    ],
    'reminders' => [
        'enabled' => env('SIREMON_REMINDER_ENABLED', true),
        'time' => env('SIREMON_REMINDER_TIME', '08:00'),
        'email' => env('SIREMON_REMINDER_EMAIL_ENABLED', true),
    ],
];
