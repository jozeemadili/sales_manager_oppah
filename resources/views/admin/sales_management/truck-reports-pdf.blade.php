<!DOCTYPE html>
<html lang="en">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Truck Routes Report</title>
    @php
        $color = optional($company)->color ?: '#4c73aa';
        $logo = $company ? public_path('assets/images/logo/'.strtolower($company->short_form).'.png') : null;
        $m = fn ($v) => number_format((float) $v, 2);
    @endphp
    <style>
        @page { margin: 26px 28px 50px 28px; }
        body { font-family: Helvetica, Arial, sans-serif; font-size: 9.5px; color: #222; }
        .header { width: 100%; border-bottom: 2px solid {{ $color }}; padding-bottom: 6px; }
        .header td { vertical-align: middle; }
        .company-name { font-size: 14px; font-weight: bold; }
        .muted { color: #666; }
        h1 { text-align: center; font-size: 14px; margin: 12px 0 6px; color: {{ $color }}; letter-spacing: 1px; }
        h2 { font-size: 11px; margin: 16px 0 5px; padding: 4px 6px; background: #eef2f8; border-left: 4px solid {{ $color }}; }
        table.info { width: 100%; border-collapse: collapse; }
        table.info td { padding: 5px 7px; border: 1px solid #ddd; }
        table.info .label { color: #666; width: 16%; }
        table.t { width: 100%; border-collapse: collapse; }
        table.t th { background: {{ $color }}; color: #fff; padding: 4px 5px; font-weight: normal; text-align: left; }
        table.t td { padding: 4px 5px; border-bottom: 1px solid #e3e3e3; }
        table.t tr { page-break-inside: avoid; }
        table.t tr.total td { font-weight: bold; font-size: 11px; border-top: 1.5px solid #999; border-bottom: none; }
        .num, table.t th.num { text-align: right; white-space: nowrap; }
        .neg { color: #c0392b; }
        .sign td { padding-top: 32px; width: 50%; }
        .footer { position: fixed; bottom: -32px; left: 0; right: 0; text-align: center; font-size: 8px; color: #777; border-top: 1px solid #ccc; padding-top: 3px; }
    </style>
</head>
<body>
    <div class="footer">
        {{ optional($company)->name }} &middot; Truck Routes &middot; Printed by {{ Auth::user()->first_name }} on {{ now()->format('d M Y H:i') }}
    </div>

    <table class="header">
        <tr>
            <td style="width: 80px;">
                @if($logo && file_exists($logo))<img src="{{ $logo }}" style="width: 70px;">@endif
            </td>
            <td>
                <div class="company-name">{{ strtoupper(optional($company)->name) }}</div>
                @if($company)
                    <div class="muted">+255{{ $company->phone_number }} | {{ $company->email_address }} | P.O.BOX {{ $company->postal_address }}</div>
                @endif
            </td>
        </tr>
    </table>

    <h1>TRUCK ROUTES REPORT</h1>

    <table class="info">
        <tr>
            <td class="label">Truck</td><td><strong>{{ $truckName }}</strong></td>
            <td class="label">Month</td><td><strong>{{ $monthName }}</strong></td>
            <td class="label">Trips</td><td><strong>{{ $trips->count() }}</strong></td>
        </tr>
    </table>

    @if($byTruck->count() > 1)
    <h2>Total by truck</h2>
    <table class="t">
        <thead><tr><th>Truck</th><th>Driver</th><th class="num">Trips</th><th class="num">Fee</th><th class="num">Fuel</th><th class="num">Expenses</th><th class="num">Balance (TZS)</th></tr></thead>
        <tbody>
            @foreach($byTruck as $rows)
            <tr>
                <td><strong>{{ $rows->first()['plate'] }}</strong></td><td>{{ $rows->first()['driver'] }}</td><td class="num">{{ $rows->count() }}</td>
                <td class="num">{{ $m($rows->sum('fee')) }}</td><td class="num">{{ $m($rows->sum('fuel')) }}</td><td class="num">{{ $m($rows->sum('expenses')) }}</td>
                <td class="num {{ $rows->sum('balance') < 0 ? 'neg' : '' }}">{{ $m($rows->sum('balance')) }}</td>
            </tr>
            @endforeach
            <tr class="total">
                <td colspan="2">TOTAL</td><td class="num">{{ $trips->count() }}</td>
                <td class="num">{{ $m($totals['fee']) }}</td><td class="num">{{ $m($totals['fuel']) }}</td><td class="num">{{ $m($totals['expenses']) }}</td>
                <td class="num {{ $totals['balance'] < 0 ? 'neg' : '' }}">{{ $m($totals['balance']) }}</td>
            </tr>
        </tbody>
    </table>
    @endif

    <h2>Trips</h2>
    <table class="t">
        <thead>
            <tr>
                <th style="width: 24px;">#</th><th>Trip</th><th>Date</th><th>Truck</th><th>Driver</th><th>Going</th><th>Return</th>
                <th class="num">Fee</th><th class="num">Fuel</th><th class="num">Expenses</th><th class="num">Balance (TZS)</th>
            </tr>
        </thead>
        <tbody>
            @forelse($trips as $t)
            <tr>
                <td>{{ $loop->iteration }}</td>
                <td>{{ $t['trip_no'] }}</td>
                <td style="white-space: nowrap;">{{ $t['date'] }}</td>
                <td style="white-space: nowrap;">{{ $t['plate'] }}</td>
                <td>{{ $t['driver'] }}</td>
                <td>{{ $t['going'] }}</td>
                <td>{{ $t['return'] ?: '-' }}</td>
                <td class="num">{{ $m($t['fee']) }}</td>
                <td class="num">{{ $m($t['fuel']) }}</td>
                <td class="num">{{ $m($t['expenses']) }}</td>
                <td class="num {{ $t['balance'] < 0 ? 'neg' : '' }}">{{ $m($t['balance']) }}</td>
            </tr>
            @empty
            <tr><td colspan="11" class="muted">No trips found.</td></tr>
            @endforelse
            <tr class="total">
                <td colspan="7">TOTAL</td>
                <td class="num">{{ $m($totals['fee']) }}</td><td class="num">{{ $m($totals['fuel']) }}</td><td class="num">{{ $m($totals['expenses']) }}</td>
                <td class="num {{ $totals['balance'] < 0 ? 'neg' : '' }}">{{ $m($totals['balance']) }}</td>
            </tr>
        </tbody>
    </table>

    <table class="sign" style="width: 100%;">
        <tr>
            <td>Prepared by: ______________________________</td>
            <td>Checked by: ______________________________</td>
        </tr>
    </table>
</body>
</html>
