<?php

return [
    // default country code for local mobile numbers in WhatsApp links (20 = Egypt)
    'country_code' => env('SECRETARY_COUNTRY_CODE', '20'),

    // document text indexing (search inside files)
    'ocr' => env('SECRETARY_OCR', false),          // needs the `tesseract` binary (+ ara language data)
    'ocr_lang' => env('SECRETARY_OCR_LANG', 'ara+eng'),
    'pdftotext' => env('SECRETARY_PDFTOTEXT', 'pdftotext'),
    'tesseract' => env('SECRETARY_TESSERACT', 'tesseract'),

    // reports cache (seconds)
    'report_cache' => 300,

    // backups: folder (can be an external drive or a network share), retention and daily times
    // (comma-separated 24h times, e.g. 08:00,16:00 — change in .env: SECRETARY_BACKUP_TIMES;
    // the schedule itself is in routes/console.php)
    'backup_path' => env('SECRETARY_BACKUP_PATH'),          // default: storage/app/private/backups
    'backup_keep_days' => (int) env('SECRETARY_BACKUP_DAYS', 14),
    'backup_times' => array_values(array_filter(array_map('trim',
        explode(',', (string) env('SECRETARY_BACKUP_TIMES', '08:00,16:00'))))),

    // Excel import limits
    'import_max_rows' => 5000,
    'import_max_kb' => 5120,
];
