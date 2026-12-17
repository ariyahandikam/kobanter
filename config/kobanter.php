<?php

return [
    'organization' => [
        'name' => 'Koperasi Bandung Tertib Baru (KOBANTER)',
        'short_name' => 'KOBANTER',
    ],

    'biometric' => [
        'encryption_key' => env('BIOMETRIC_ENCRYPTION_KEY'),
        'consent_notice_version' => 'v1.0-2026',
    ],

    'face_service' => [
        'enabled' => (bool) env('FACE_SERVICE_ENABLED', true),
        'url' => rtrim((string) env('FACE_SERVICE_URL', 'http://127.0.0.1:8090'), '/'),
        'token' => (string) env('FACE_SERVICE_TOKEN', ''),
        'timeout' => (int) env('FACE_SERVICE_TIMEOUT', 15),
        'poc_approved' => (bool) env('FACE_POC_APPROVED', false),
        'similarity_threshold' => 0.65,
        'antispoof_threshold' => 0.50,
        'max_consecutive_failures' => 5,
        'lockout_minutes' => 15,
    ],

    'attendance' => [
        'default_radius_meters' => 100,
        'max_gps_accuracy_meters' => 50,
        'max_gps_age_seconds' => 60,
        'max_boundary_retries' => 2,
        'boundary_policy' => 'pending_review', // pending_review | reject
        'geo_preflight_ttl_seconds' => 300,
        'face_challenge_ttl_seconds' => 120,
        'temp_password_ttl_hours' => 48,
        'impossible_travel_kmh' => 150,
    ],

    'trusted_proxies' => env('TRUSTED_PROXIES', ''),
];
