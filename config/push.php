<?php

/*
 * Oppah app notifications. Push needs a Firebase service account JSON file
 * kept on the server OUTSIDE public_html and outside git; put its full path
 * in FCM_CREDENTIALS. Without it notifications still go to the in-app list.
 */
return [
    'credentials' => env('FCM_CREDENTIALS'),

    // Site address for links the phone opens itself (slip photo in a push).
    // Empty = APP_URL. Must be the real https site, e.g. https://oppah01.co.tz
    'public_url' => env('PUSH_PUBLIC_URL'),

    // An expense at or above this (TSh) is sent to the owner.
    'big_expense' => (float) env('PUSH_BIG_EXPENSE', 100000),

    // A store that sold today and has not done End Day by this time.
    'not_closed_at' => env('PUSH_NOT_CLOSED_AT', '20:00'),

    // Daily summary for the owner.
    'summary_at' => env('PUSH_SUMMARY_AT', '21:00'),

    // How far back the watcher looks for new events (minutes).
    'lookback' => (int) env('PUSH_LOOKBACK', 30),
];
