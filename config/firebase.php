<?php
return [
    'credentials' => [
        'file' => base_path(env('FIREBASE_CREDENTIALS')),
    ],
    'projects' => [
        'app' => [
            'project_id' => env('FIREBASE_PROJECT_ID'),
        ],
    ],
];
