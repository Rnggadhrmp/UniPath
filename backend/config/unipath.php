<?php

return [
    // Provisional local default; confirm the threshold before production deployment.
    'auth_login_attempts_per_minute' => (int) env('UNIPATH_AUTH_LOGIN_ATTEMPTS_PER_MINUTE', 5),

    // Provisional per-IP QR lookup limit; confirm the threshold before deployment.
    'qr_lookup_attempts_per_minute' => (int) env('UNIPATH_QR_LOOKUP_ATTEMPTS_PER_MINUTE', 30),
];
