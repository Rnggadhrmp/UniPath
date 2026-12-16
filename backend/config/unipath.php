<?php

return [
    'recovery_minutes' => (int) env('UNIPATH_RECOVERY_MINUTES', 10),
    // Provisional local default; confirm the threshold before production deployment.
    'auth_login_attempts_per_minute' => (int) env('UNIPATH_AUTH_LOGIN_ATTEMPTS_PER_MINUTE', 5),
    'auth_login_ip_attempts_per_minute' => (int) env('UNIPATH_AUTH_LOGIN_IP_ATTEMPTS_PER_MINUTE', 20),

    'mobile_token_ttl_minutes' => (int) env('UNIPATH_MOBILE_TOKEN_TTL_MINUTES', 43200),
    'mobile_legacy_token_ttl_minutes' => (int) env('UNIPATH_MOBILE_LEGACY_TOKEN_TTL_MINUTES', 0),

    // Provisional per-IP QR lookup limit; confirm the threshold before deployment.
    'qr_lookup_attempts_per_minute' => (int) env('UNIPATH_QR_LOOKUP_ATTEMPTS_PER_MINUTE', 30),
];
