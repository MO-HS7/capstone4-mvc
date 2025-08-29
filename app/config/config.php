<?php

return [
    'app_name' => 'Sheba Admin API',
    'app_version' => '1.0.0',
    'debug' => true,
    'timezone' => 'UTC',
    'jwt_secret' => 'your-secret-key-here-change-in-production',
    'jwt_expiry' => 86400, // 24 hours
    'cors' => [
        'allowed_origins' => ['*'],
        'allowed_methods' => ['GET', 'POST', 'PUT', 'DELETE', 'OPTIONS'],
        'allowed_headers' => ['Content-Type', 'Authorization', 'X-Requested-With']
    ],
    'upload' => [
        'max_size' => 10485760, // 10MB
        'allowed_types' => ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'doc', 'docx'],
        'upload_path' => 'uploads/'
    ]
];

