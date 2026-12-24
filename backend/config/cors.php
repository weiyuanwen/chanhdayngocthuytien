<?php

return [
    'paths' => ['api/*', 'sanctum/csrf-cookie'],
    'allowed_methods' => ['*'],
    'allowed_origins' => explode(',', env('CORS_ALLOWED_ORIGINS', 'http://localhost:3000,http://127.0.0.1:3000')),
    // Chrome extensions (Banana One Messenger CRM) call the token-protected API from chrome-extension:// pages.
    // No cookies are sent (supports_credentials is false), so this grants nothing a plain HTTP client lacks.
    'allowed_origins_patterns' => ['#^chrome-extension://[a-p]{32}$#'],
    'allowed_headers' => ['*'],
    'exposed_headers' => [],
    'max_age' => 0,
    'supports_credentials' => false,
];
