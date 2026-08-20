<?php

return [
    'default_rate_per_minute' => (float) env('VIDEO_RATE_PER_MINUTE', 2.00),
    'prepaid_minutes' => (int) env('VIDEO_PREPAID_MINUTES', 5),
    'min_tip' => (float) env('VIDEO_MIN_TIP', 1.00),
    'billing_interval_seconds' => (int) env('VIDEO_BILLING_INTERVAL_SECONDS', 60),
    // Comisión agencia sobre minuto/propina (0 = todo a la modelo en demo)
    'commission_percent' => (float) env('VIDEO_COMMISSION_PERCENT', 10),
];
