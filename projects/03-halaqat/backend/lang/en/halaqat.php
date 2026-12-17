<?php

return [
    'errors' => [
        'invalid_credentials' => 'Wrong phone number or password.',
        'inactive_account' => 'This account is disabled or cannot use the app.',
        'quran_not_imported' => 'Quran metadata is not imported. Run: php artisan halaqat:import-quran',
        'invalid_ayah' => 'Ayah :ayah does not exist in surah #:surah.',
        'range_reversed' => 'The start of the recitation must come before its end in mushaf order.',
        'invalid_grade' => 'Grade must be between 1 and 5.',
        'future_date' => 'A recitation cannot be recorded in the future.',
        'uuid_conflict' => 'This client_uuid is already used by another record.',
        'not_your_student' => 'This student is not in your circle.',
        'no_circle' => 'No circle is assigned to you.',
    ],
    'absence' => [
        'title' => ':name was absent today',
        'body' => ':name was absent from :circle on :date.',
        'whatsapp' => 'Assalamu alaikum. :name was absent from :circle today (:date). Please follow up.',
    ],
];
