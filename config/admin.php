<?php

return [
    'email' => env('ADMIN_EMAIL'),
    'password' => env('ADMIN_PASSWORD'),
    'team_size' => (int) env('RELOOP_ADMIN_TEAM_SIZE', 3),
];
