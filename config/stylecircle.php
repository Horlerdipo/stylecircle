<?php

return [

    'extract' => [
        // Clothsy credits are scarce: keep per-person and per-circle budgets low.
        'per_hour' => (int) env('EXTRACT_PER_HOUR', 3),
        'per_group' => (int) env('EXTRACT_PER_GROUP', 20),
    ],

];
