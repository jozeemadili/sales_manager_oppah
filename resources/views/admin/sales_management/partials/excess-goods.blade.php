{{--
    Excess: goods paid for but not yet collected (App\Services\ExcessGoods::dayReport).
    Used by the End Day preview and the End Day PDF.
    $excess, $tableClass, $titleTag (h2 in the PDF)
--}}
@php
    $titleTag = $titleTag ?? 'h6';
    $out = $excess['outstanding'] ?? ['rows' => [], 'count' => 0, 'goods_value' => 0, 'money' => 0];
    $fx = fn ($v) => number_format((float) $v, 2);
    $qx = fn ($v) => rtrim(rtrim(number_format((float) $v, 2), '0'), '.');
@endphp
<div class="excess-goods">
    <{{ $titleTag }}>Excess &mdash; Mzigo uliolipiwa haujachukuliwa: <strong>{{ $fx($out['money']) }} TZS</strong>
        ({{ $out['count'] }} invoice(s), goods value {{ $fx($out['goods_value']) }})</{{ $titleTag }}>

    @if(count($out['rows']))
    <table class="{{ $tableClass }}">
        <thead><tr><th>Invoice</th><th>Date</th><th>Customer</th><th>Goods not collected</th><th class="num text-end">Goods value</th><th class="num text-end">Paid</th><th class="num text-end">Excess (money held)</th></tr></thead>
        <tbody>
            @foreach($out['rows'] as $r)
            <tr>
                <td>{{ $r['number'] }}</td>
                <td>{{ $r['date'] }}@if($r['age_days']) <small>({{ $r['age_days'] }}d)</small>@endif</td>
                <td>{{ $r['customer'] }}</td>
                <td>@foreach($r['lines'] as $l){{ $l['name'] }} &times; {{ $qx($l['qty']) }}@if(!$loop->last), @endif @endforeach</td>
                <td class="num text-end">{{ $fx($r['goods_value']) }}</td>
                <td class="num text-end">{{ $fx($r['paid']) }}</td>
                <td class="num text-end"><strong>{{ $fx($r['money']) }}</strong></td>
            </tr>
            @endforeach
        </tbody>
        <tfoot><tr><td colspan="4">Total</td><td class="num text-end">{{ $fx($out['goods_value']) }}</td><td></td><td class="num text-end">{{ $fx($out['money']) }}</td></tr></tfoot>
    </table>
    @else
    <p class="text-muted muted">No paid goods waiting in the yard. / Hakuna mzigo uliolipiwa ambao haujachukuliwa.</p>
    @endif

    @foreach(['held' => 'Left in the yard today / Haujachukuliwa leo', 'released' => 'Collected today (earlier excess) / Umechukuliwa leo'] as $key => $title)
        @if(count($excess[$key] ?? []))
        <p style="margin: 8px 0 4px;"><strong>{{ $title }}: {{ $fx($excess[$key.'_value']) }} TZS</strong></p>
        <table class="{{ $tableClass }}">
            <thead><tr><th>Time</th><th>Invoice</th><th>Customer</th><th>Item</th><th class="num text-end">Qty</th><th class="num text-end">Value</th><th>By</th></tr></thead>
            <tbody>
                @foreach($excess[$key] as $m)
                <tr><td>{{ $m['time'] }}</td><td>{{ $m['number'] }}</td><td>{{ $m['customer'] }}</td><td>{{ $m['name'] }}</td><td class="num text-end">{{ $qx($m['qty']) }}</td><td class="num text-end">{{ $fx($m['value']) }}</td><td>{{ $m['by'] }}</td></tr>
                @endforeach
            </tbody>
        </table>
        @endif
    @endforeach
</div>
