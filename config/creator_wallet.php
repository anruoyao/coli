<?php

return [
    'enabled' => env('CREATOR_WALLET_ENABLED', true),
    'minimum_minor' => (int) env('CREATOR_WITHDRAWAL_MINIMUM_MINOR', 1000),
    'maximum_minor' => (int) env('CREATOR_WITHDRAWAL_MAXIMUM_MINOR', 5000000),
    'fee_percent' => (float) env('CREATOR_WITHDRAWAL_FEE_PERCENT', 0),
];
