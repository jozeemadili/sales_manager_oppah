<?php

namespace App\Services;

use App\Http\Controllers\Tuli\TuliProfitReportController;

/**
 * Hardware Daily Profit for the staff app. Reuses the portal report's own
 * queries (TuliProfitReportController), so the app and the website always
 * show the same numbers.
 */
class HardwareProfit extends TuliProfitReportController
{
    // report() and day() live in Stock\ProfitReportController (shared with Mbao).
}
