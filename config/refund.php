<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Bukti refund
    |--------------------------------------------------------------------------
    |
    | File bukti refund disimpan di disk privat. Hanya Admin Master yang
    | boleh memproses refund.
    |
    */

    'evidence_disk' => env('REFUND_EVIDENCE_DISK', 'local'),

    'evidence_max_kb' => (int) env('REFUND_EVIDENCE_MAX_KB', 2048),

];
