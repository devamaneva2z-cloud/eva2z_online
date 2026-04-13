<?php

return [
    'env' => env('PHONEPE_ENV', 'production'),
    'client_id' => env('PHONEPE_CLIENT_ID', ''),
    'client_secret' => env('PHONEPE_CLIENT_SECRET', ''),
    'client_version' => env('PHONEPE_CLIENT_VERSION', '1.0'),
    'merchant_id' => env('PHONEPE_MERCHANT_ID', ''),

    
    'token_url' => 'https://api.phonepe.com/apis/identity-manager/v1/oauth/token',
    'create_order_url' => 'https://api.phonepe.com/apis/pg/checkout/v2/sdk/order',
];
