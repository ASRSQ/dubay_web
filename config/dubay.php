<?php

return [
    'homologation_enabled' => env('DUBAY_HOMOLOGATION_ENABLED', false),
    'homologation_admin_email' => env('DUBAY_HOMOLOGATION_ADMIN_EMAIL'),
    'production_enabled' => env('DUBAY_PRODUCTION_ENABLED', false),
    'production_admin_email' => env('DUBAY_PRODUCTION_ADMIN_EMAIL'),
    'data_driver' => env('DUBAY_DATA_DRIVER', env('APP_ENV', 'production') === 'production' ? 'real' : 'mock'),
    'real_export_path' => env('DUBAY_REAL_EXPORT_PATH'),
    'rankings_export_path' => env('DUBAY_RANKINGS_EXPORT_PATH'),
    'diagnostics_financial_path' => env('DUBAY_DIAGNOSTICS_FINANCIAL_PATH'),
    'diagnostics_operation_path' => env('DUBAY_DIAGNOSTICS_OPERATION_PATH'),
];
