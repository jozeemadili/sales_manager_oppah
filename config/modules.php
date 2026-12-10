<?php

/*
 * Business modules that can be switched off without deleting anything.
 * Off = hidden in the portal and the app, its pages and APIs refused, its
 * figures left out of totals and alerts. Turn back on in .env.
 */
return [
    // Magari / Logistics: trucks, trips, drivers, truck deposits and expenses.
    'trucks' => (bool) env('MODULE_TRUCKS', false),
];
