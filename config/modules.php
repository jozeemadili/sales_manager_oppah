<?php

/*
 * Business modules that can be switched off without deleting anything.
 * Off = hidden, its pages and APIs refused, its figures left out of totals
 * and alerts. Change in .env, then php artisan optimize:clear.
 */
return [
    // Magari / Logistics in the PORTAL (and the drivers' app): trucks, trips,
    // drivers, truck deposits and expenses. On unless set to false.
    'trucks' => (bool) env('MODULE_TRUCKS', true),

    // Magari in the Oppah staff APP only (admin Magari screen, truck figures
    // in the app's totals, truck push alerts, drivers signing in to the app).
    // Off unless set to true; never on while the portal module is off.
    'trucks_app' => (bool) env('MODULE_TRUCKS', true) && (bool) env('MODULE_TRUCKS_APP', false),
];
