<?php

return [

    'assistant' => [
        'driver' => env('ASSISTANT_DRIVER', 'knowledge_base'),
        'openai_key' => env('OPENAI_API_KEY'),
        'openai_model' => env('OPENAI_MODEL', 'gpt-4o-mini'),
        'timeout' => (int) env('ASSISTANT_TIMEOUT', 20),
    ],

    'plant_health' => [
        'url' => env('PLANT_HEALTH_URL', 'http://127.0.0.1:5000/predict'),
        'timeout' => (int) env('PLANT_HEALTH_TIMEOUT', 30),
    ],

];
