<?php

return [
    'demo_mode' => env('GLOW_DEMO_MODE', false),
    'web_control_enabled' => false,

    'device_online_seconds' => (int) env('GLOW_DEVICE_ONLINE_SECONDS', 30),

    'default_irrigation_seconds' => (int) env('GLOW_DEFAULT_IRRIGATION_SECONDS', 2),

    'dry_threshold' => (float) env('GLOW_DRY_THRESHOLD', 20),
    'wet_threshold' => (float) env('GLOW_WET_THRESHOLD', 70),

    'dry_adc_threshold' => 3450,
    'wet_adc_threshold' => 1875,
];