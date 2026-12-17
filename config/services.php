<?php

return [
    'google_sheets' => [
        'spreadsheet_id' => env('GOOGLE_SHEETS_SPREADSHEET_ID'),
        'range' => env('GOOGLE_SHEETS_RANGE', 'Dispatch!A1:O'),
        'credentials' => env('GOOGLE_SHEETS_CREDENTIALS', 'storage/app/google/service-account.json'),
        'url' => env('GOOGLE_SHEETS_URL'),
    ],
];
