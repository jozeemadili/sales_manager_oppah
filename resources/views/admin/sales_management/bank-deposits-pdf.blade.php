<!DOCTYPE html>
<html lang="en">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Bank Deposits Report</title>
    @php
        $color = optional($company)->color ?: '#4c73aa';
        $logo = $company ? public_path('assets/images/logo/'.strtolower($company->short_form).'.png') : null;
        $m = fn ($v) => number_format((float) $v, 2);
        $typeName = ['logistics' => 'Logistics', 'mbao' => 'Mbao', 'all' => 'All'][$type];
        $total = $deposits->sum('deposited_amount');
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
        .sign td { padding-top: 32px; width: 50%; }
        .footer { position: fixed; bottom: -32px; left: 0; right: 0; text-align: center; font-size: 8px; color: #777; border-top: 1px solid #ccc; padding-top: 3px; }
    </style>
</head>
<body>
    <div class="footer">
        {{ optional($company)->name }} &middot; Bank Deposits &middot; Printed by {{ Auth::user()->first_name }} on {{ now()->format('d M Y H:i') }}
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

    <h1>BANK DEPOSITS REPORT &mdash; {{ strtoupper($typeName) }}</h1>

    <table class="info">
        <tr>
            <td class="label">Period</td><td><strong>{{ $period }}</strong></td>
            <td class="label">Bank / Account</td><td>{{ $bank ?: 'All banks' }} / {{ $account ?: 'All accounts' }}</td>
        </tr>
        <tr>
            <td class="label">Driver / Source</td><td colspan="3"><strong>{{ $names ?: 'All' }}</strong></td>
        </tr>
        <tr>
            <td class="label">Deposits</td><td>{{ $deposits->count() }}</td>
            <td class="label">Total</td><td><strong>{{ $m($total) }} TZS</strong></td>
        </tr>
    </table>

    @if($byName->count() > 1)
    <h2>Total by name</h2>
    <table class="t">
        <thead><tr><th style="width: 24px;">#</th><th>Driver / Source</th><th class="num">Deposits</th><th class="num">Amount (TZS)</th></tr></thead>
        <tbody>
            @foreach($byName as $n)
            <tr><td>{{ $loop->iteration }}</td><td>{{ $n['name'] }}</td><td class="num">{{ $n['count'] }}</td><td class="num">{{ $m($n['total']) }}</td></tr>
            @endforeach
            <tr class="total"><td></td><td>TOTAL</td><td class="num">{{ $deposits->count() }}</td><td class="num">{{ $m($total) }}</td></tr>
        </tbody>
    </table>
    @endif

    <h2>Deposits</h2>
    <table class="t">
        <thead>
            <tr>
                <th style="width: 24px;">#</th><th>Date</th><th>Ref</th>@if($type === 'all')<th>Type</th>@endif
                <th>Driver / Source</th><th>Bank</th><th>Account</th><th>Status</th><th>Slip</th><th class="num">Amount (TZS)</th>
            </tr>
        </thead>
        <tbody>
            @forelse($deposits as $d)
            <tr>
                <td>{{ $loop->iteration }}</td>
                <td style="white-space: nowrap;">{{ optional($d->deposited_date)->format('d M Y') }}</td>
                <td>{{ $d->id }}</td>
                @if($type === 'all')<td>{{ $d->isMbao() ? 'Mbao' : 'Logistics' }}</td>@endif
                <td>{{ $d->deposit_origin }}</td>
                <td>{{ strtoupper(trim($d->bank_name)) }}</td>
                <td>{{ $d->account_number ?: '-' }}</td>
                <td>{{ ucfirst($d->status) }}</td>
                <td>{{ $d->files_count ? 'Yes' : 'No' }}</td>
                <td class="num">{{ $m($d->deposited_amount) }}</td>
            </tr>
            @empty
            <tr><td colspan="10" class="muted">No deposits found.</td></tr>
            @endforelse
            <tr class="total"><td colspan="{{ $type === 'all' ? 9 : 8 }}">TOTAL</td><td class="num">{{ $m($total) }}</td></tr>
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
