<!DOCTYPE html>
<html lang="en">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>{{ $r['title'] }} {{ $r['from'] }} - {{ $r['to'] }}</title>
    @php
        $color = optional($company)->color ?: '#4c73aa';
        $logo = $company ? public_path('assets/images/logo/'.strtolower($company->short_form).'.png') : null;
        $cell = fn ($v, $num) => $num && is_numeric($v) ? number_format((float) $v, floor((float) $v) == (float) $v ? 0 : 2) : $v;
    @endphp
    <style>
        @page { margin: 26px 28px 50px 28px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #222; }
        .header { width: 100%; border-bottom: 2px solid {{ $color }}; padding-bottom: 6px; }
        .header td { vertical-align: middle; }
        .company-name { font-size: 14px; font-weight: bold; }
        .muted { color: #666; }
        h1 { text-align: center; font-size: 14px; margin: 12px 0 2px; color: {{ $color }}; letter-spacing: 1px; }
        h2 { font-size: 10.5px; margin: 14px 0 5px; padding: 4px 6px; background: #eef2f8; border-left: 4px solid {{ $color }}; }
        .meta { text-align: center; margin-bottom: 6px; }
        table.t { width: 100%; border-collapse: collapse; }
        table.t th { background: {{ $color }}; color: #fff; padding: 4px 5px; font-weight: normal; text-align: left; }
        table.t td { padding: 3px 5px; border-bottom: 1px solid #e3e3e3; }
        table.t tfoot td { font-weight: bold; border-top: 1.5px solid #999; border-bottom: none; }
        .num, table.t th.num { text-align: right; white-space: nowrap; }
        .empty { color: #888; font-style: italic; padding: 4px 0; }
        .footer { position: fixed; bottom: -32px; left: 0; right: 0; text-align: center; font-size: 8px; color: #777; border-top: 1px solid #ccc; padding-top: 3px; }
    </style>
</head>
<body>
    <div class="footer">{{ optional($company)->name }} &middot; {{ $r['title'] }} &middot; Generated {{ $r['generated'] }}</div>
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

    <h1>{{ strtoupper($r['title']) }}</h1>
    <div class="meta">
        <strong>{{ $r['module'] === 'hardware' ? 'Hardware' : 'Mbao - '.$r['store_name'] }}</strong>
        @if($r['type'] !== 'stock')
            &middot; {{ \Carbon\Carbon::parse($r['from'])->format('d M Y') }} &ndash; {{ \Carbon\Carbon::parse($r['to'])->format('d M Y') }}
        @else
            &middot; as at / hadi {{ $r['generated'] }}
        @endif
    </div>

    @foreach($tables as $t)
        <h2>{{ $t['title'] }}</h2>
        @if(!$t['rows'])
            <div class="empty">None / Hakuna</div>
        @else
            <table class="t">
                <thead><tr>
                    @foreach($t['cols'] as [$label, $num])<th class="{{ $num ? 'num' : '' }}">{{ $label }}</th>@endforeach
                </tr></thead>
                <tbody>
                    @foreach($t['rows'] as $row)
                        <tr>@foreach($row as $i => $v)<td class="{{ $t['cols'][$i][1] ? 'num' : '' }}">{{ $cell($v, $t['cols'][$i][1]) }}</td>@endforeach</tr>
                    @endforeach
                </tbody>
                @if($t['foot'])
                    <tfoot><tr>@foreach($t['foot'] as $i => $v)<td class="{{ $t['cols'][$i][1] ? 'num' : '' }}">{{ $cell($v, $t['cols'][$i][1]) }}</td>@endforeach</tr></tfoot>
                @endif
            </table>
        @endif
    @endforeach
</body>
</html>
