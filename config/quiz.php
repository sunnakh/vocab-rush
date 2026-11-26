<?php

return [

    // Extra time the server allows past `seconds_per_question` to absorb network latency.
    'grace_ms' => (int) env('QUIZ_GRACE_MS', 1500),

    // Pass rate and average reached are shown only from this many counted runs.
    'min_counted_runs' => 10,

    'suggestions' => [
        'limit' => 12,
        'per_creator' => 3,
        'w_author' => 3.0,
        'w_stats' => 2.0,
        'w_votes' => 1.0,
    ],

    'rate_limits' => [
        'start_run_per_minute' => 30,
        'vote_per_minute' => 30,
    ],

];
