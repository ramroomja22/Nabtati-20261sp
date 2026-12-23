<?php

return [

    'assistant' => [
        'driver' => env('ASSISTANT_DRIVER', 'knowledge_base'),
        'url' => env('ASSISTANT_URL', 'http://127.0.0.1:5000/chat'),
        'timeout' => (int) env('ASSISTANT_TIMEOUT', 30),
    ],

    'plant_health' => [
        'url' => env('PLANT_HEALTH_URL', 'http://127.0.0.1:5000/predict'),
        'timeout' => (int) env('PLANT_HEALTH_TIMEOUT', 30),
    ],

];
