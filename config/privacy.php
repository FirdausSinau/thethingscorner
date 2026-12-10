<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Versi dan kontak kebijakan privasi
    |--------------------------------------------------------------------------
    |
    | Client adalah data controller. Nilai ini wajib diganti setelah client
    | memberikan kebijakan final, masa retensi, dan kontak DPO.
    |
    */

    'version' => env('PRIVACY_POLICY_VERSION', '2026-12-draft'),

    'is_draft' => filter_var(env('PRIVACY_POLICY_IS_DRAFT', true), FILTER_VALIDATE_BOOL),

    'dpo_email' => env('PRIVACY_DPO_EMAIL', 'privacy@thethingscorner.test'),

    'dpo_name' => env('PRIVACY_DPO_NAME', 'Tim Privasi Thethingscorner'),

    'retention' => env('PRIVACY_RETENTION', 'Masa retensi belum ditetapkan client.'),

    'controller' => env('PRIVACY_CONTROLLER', 'Thethingscorner'),

];
