<?php

return [
    'default_currency' => env('WALLET_DEFAULT_CURRENCY', 'USD'),

    'agency' => [
        // Comisión de la agencia sobre el monto del booking (0–100).
        'commission_percent' => (float) env('AGENCY_COMMISSION_PERCENT', 10),
        // Usuario que recibe la comisión (idealmente cuenta plataforma). Si es null, se usa el primer admin.
        'wallet_user_id' => env('AGENCY_WALLET_USER_ID'),
    ],

    'bookings' => [
        // Minutos para que la modelo acepte antes de liberar el escrow al cliente.
        'request_ttl_minutes' => (int) env('BOOKING_REQUEST_TTL_MINUTES', 60),
        'verification_code_length' => 6,
    ],

    'gateways' => [
        'stripe' => [
            'enabled' => env('STRIPE_ENABLED', false),
            'secret_key' => env('STRIPE_SECRET_KEY'),
            'publishable_key' => env('STRIPE_PUBLISHABLE_KEY'),
            'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
            'currency' => env('STRIPE_CURRENCY', 'usd'),
        ],
        'paypal' => [
            'enabled' => env('PAYPAL_ENABLED', false),
            'client_id' => env('PAYPAL_CLIENT_ID'),
            'client_secret' => env('PAYPAL_CLIENT_SECRET'),
            'webhook_id' => env('PAYPAL_WEBHOOK_ID'),
            'mode' => env('PAYPAL_MODE', 'sandbox'), // sandbox|live
            'currency' => env('PAYPAL_CURRENCY', 'USD'),
        ],
        'crypto' => [
            'enabled' => env('CRYPTO_ENABLED', false),
            'provider' => env('CRYPTO_PROVIDER', 'binance_pay'),
            'api_key' => env('CRYPTO_API_KEY'),
            'api_secret' => env('CRYPTO_API_SECRET'),
            'webhook_secret' => env('CRYPTO_WEBHOOK_SECRET'),
            'accepted_assets' => ['USDT', 'BTC'],
        ],
        'zelle' => [
            'enabled' => env('ZELLE_ENABLED', true),
            'destination_email' => env('ZELLE_DESTINATION_EMAIL'),
            'destination_name' => env('ZELLE_DESTINATION_NAME', 'Agencia Modelaje'),
            'requires_admin_approval' => true,
        ],
        'pago_movil' => [
            'enabled' => env('PAGO_MOVIL_ENABLED', true),
            'bank' => env('PAGO_MOVIL_BANK', 'Banesco'),
            'phone' => env('PAGO_MOVIL_PHONE'),
            'id_number' => env('PAGO_MOVIL_ID'), // V-XXXXXXXX
            'account_holder' => env('PAGO_MOVIL_HOLDER', 'Agencia Modelaje'),
            'requires_admin_approval' => true,
            'currency' => 'VES', // referencia; el crédito interno puede convertirse a USD
            'credit_currency' => 'USD',
        ],
    ],
];
