<?php
/**
 * ContentDesk – Web-Based Social Media Content Management System
 * Configuration file.
 *
 * XAMPP defaults are used below (user "root", empty password).
 * Change them if your MySQL setup is different.
 */
date_default_timezone_set('Africa/Lagos');

return [
    'app_name' => 'ContentDesk',

    // 'mysql' (as specified in Chapter Three) or 'sqlite' (zero-setup demo mode)
    'driver'   => getenv('SMCMS_DRIVER') ?: 'mysql',

    // MySQL settings (XAMPP defaults)
    'host' => 'localhost',
    'port' => 3306,
    'name' => 'smcms_db',
    'user' => 'root',
    'pass' => '',

    // Only used when driver = 'sqlite'
    'sqlite_path' => getenv('SMCMS_SQLITE') ?: __DIR__ . '/data/smcms.sqlite',

    // Controlled value sets (Chapter 3.10.3)
    'statuses'  => ['Planned', 'Pending', 'Published'],
    'platforms' => ['Instagram', 'Facebook', 'X', 'TikTok', 'LinkedIn', 'YouTube', 'WhatsApp', 'Other'],

    // Soft character guides shown while typing a caption (guidance only, not enforced)
    'char_limits' => [
        'X' => 280, 'Instagram' => 2200, 'TikTok' => 2200,
        'LinkedIn' => 3000, 'Facebook' => 63206, 'YouTube' => 5000,
    ],

    'per_page' => 12,
];
