<?php

return [

    // Extra time the server allows past `seconds_per_question` to absorb network latency.
    'grace_ms' => (int) env('QUIZ_GRACE_MS', 1500),

    'rate_limits' => [
        'start_run_per_minute' => 30,
    ],

];
