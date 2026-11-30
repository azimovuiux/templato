<?php
/**
 * Templato configuration.
 * Copy this file to config.php (same folder) and fill in your values.
 * config.php is not in git, so `git pull` never overwrites it.
 */
return [
    // Public address of the site, without a trailing slash
    'site_url' => 'https://templato.cv',

    // MySQL database (Plesk: Websites & Domains -> Databases)
    'db' => [
        'host' => 'localhost',
        'port' => 3306,
        'name' => 'templato',
        'user' => 'templato',
        'pass' => 'CHANGE_ME',
    ],

    // Needed once, to create the first admin account at /admin/setup.
    // Use a long random phrase. You can delete it after the account exists.
    'setup_key' => 'CHANGE_ME_TO_A_LONG_RANDOM_PHRASE',

    // Contact form: where messages are sent, and the sender address
    // (use an address on your own domain so mail is not marked as spam)
    'mail_to' => 'maxmudazimov001@gmail.com',
    'mail_from' => 'Templato <hello@templato.cv>',

    // Time zone for dates in the admin and statistics
    'timezone' => 'Asia/Tashkent',

    // Upload limits in megabytes
    'max_image_mb' => 8,
    'max_video_mb' => 60,

    // Show PHP errors in the browser (only for debugging)
    'debug' => false,
];
