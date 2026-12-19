@extends('layouts.admin.master')
@section('title')
Excess
@endsection

@section('content')
  @component('components.breadcrumb')
    @slot('breadcrumb_title')
      <h3>Excess &mdash; Mzigo uliolipiwa haujachukuliwa</h3>
    @endslot
    @slot('breadcrumb_action_buttons')
    @endslot
    <li class="breadcrumb-item">Reports</li>
    <li class="breadcrumb-item active">Excess</li>
  @endcomponent

  @php
    $fx = fn ($v) => number_format((float) $v, 2);
    $qx = fn ($v) => rtrim(rtrim(number_format((float) $v, 2), '0'), '.');
  @endphp

  <div class="container-fluid">
    @if($stores->count())
    <form method="get" class="mb-3 d-flex gap-2 align-items-center">
      <label class="mb-0">Store</label>
      <select name="store" class="form-select form-select-sm" style="max-width: 260px;" onchange="this.form.submit()">
        <option value="">All stores</option>
        @foreach($stores as $st)
          <option value="{{ $st->id }}" {{ (string) $storeId === (string) $st->id ? 'selected' : '' }}>{{ $st->name }}</option>
        @endforeach
      </select>
    </form>
    @endif

    <div class="row">
      <div class="col-md-4"><div class="card"><div class="card-body">
        <div class="text-muted">Excess (pesa iliyoshikiliwa)</div>
        <h4 class="mb-0">{{ $fx($excess['money']) }} TZS</h4>
      </div></div></div>
      <div class="col-md-4"><div class="card"><div class="card-body">
        <div class="text-muted">Thamani ya mzigo uliobaki yadi</div>
        <h4 class="mb-0">{{ $fx($excess['goods_value']) }} TZS</h4>
      </div></div></div>
      <div class="col-md-4"><div class="card"><div class="card-body">
        <div class="text-muted">Ankara / Wateja</div>
        <h4 class="mb-0">{{ $excess['count'] }}</h4>
      </div></div></div>
    </div>

    <div class="card">
      <div class="card-body">
        <div class="table-responsive">
          <table class="table table-sm table-hover align-middle">
            <thead><tr><th>Invoice</th><th>Date</th><th>Customer</th>@if($stores->count())<th>Store</th>@endif<th>Goods not collected</th><th class="text-end">Goods value</th><th class="text-end">Paid</th><th class="text-end">Unpaid</th><th class="text-end">Excess</th></tr></thead>
            <tbody>
              @forelse($excess['rows'] as $r)
              <tr>
                <td><a href="{{ route('invoice-preview', $r['id']) }}">{{ $r['number'] }}</a></td>
                <td>{{ $r['date'] }} @if($r['age_days'])<small class="text-muted">({{ $r['age_days'] }} days)</small>@endif</td>
                <td>{{ $r['customer'] }}</td>
                @if($stores->count())<td>{{ $r['store'] }}</td>@endif
                <td>@foreach($r['lines'] as $l)<div>{{ $l['name'] }} &times; <strong>{{ $qx($l['qty']) }}</strong> <small class="text-muted">({{ $fx($l['value']) }})</small></div>@endforeach</td>
                <td class="text-end">{{ $fx($r['goods_value']) }}</td>
                <td class="text-end">{{ $fx($r['paid']) }}</td>
                <td class="text-end">{{ $fx($r['remained']) }}</td>
                <td class="text-end fw-bold">{{ $fx($r['money']) }}</td>
              </tr>
              @empty
              <tr><td colspan="9" class="text-center text-muted py-4">Hakuna mzigo uliolipiwa ambao haujachukuliwa. / Nothing waiting in the yard.</td></tr>
              @endforelse
            </tbody>
            @if(count($excess['rows']))
            <tfoot><tr class="fw-bold"><td colspan="{{ $stores->count() ? 5 : 4 }}">Total</td><td class="text-end">{{ $fx($excess['goods_value']) }}</td><td></td><td></td><td class="text-end">{{ $fx($excess['money']) }}</td></tr></tfoot>
            @endif
          </table>
        </div>
      </div>
    </div>

    @foreach(['held' => 'Haujachukuliwa leo (Left today)', 'released' => 'Umechukuliwa leo (Collected today)'] as $key => $title)
      @if(count($today[$key]))
      <div class="card">
        <div class="card-header py-2"><strong>{{ $title }}: {{ $fx($today[$key.'_value']) }} TZS</strong></div>
        <div class="card-body p-0">
          <table class="table table-sm mb-0">
            <thead><tr><th>Time</th><th>Invoice</th><th>Customer</th><th>Item</th><th class="text-end">Qty</th><th class="text-end">Value</th><th>By</th></tr></thead>
            <tbody>
              @foreach($today[$key] as $m)
              <tr><td>{{ $m['time'] }}</td><td>{{ $m['number'] }}</td><td>{{ $m['customer'] }}</td><td>{{ $m['name'] }}</td><td class="text-end">{{ $qx($m['qty']) }}</td><td class="text-end">{{ $fx($m['value']) }}</td><td>{{ $m['by'] }}</td></tr>
              @endforeach
            </tbody>
          </table>
        </div>
      </div>
      @endif
    @endforeach
  </div>
@endsection
