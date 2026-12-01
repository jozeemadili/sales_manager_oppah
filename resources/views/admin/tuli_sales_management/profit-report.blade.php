@extends('layouts.admin.master')
@section('title')
Daily Profit (Hardware)
@endsection

@push('css')
<style>
    .kpi { border: 0; border-radius: 14px; box-shadow: 0 3px 14px rgba(15,26,40,.07); height: 100%; }
    .kpi .label { font-size: 11px; text-transform: uppercase; letter-spacing: .04em; color: #6c757d; }
    .kpi .value { font-size: 20px; font-weight: 700; color: #1d2733; }
    .kpi .value.pos { color: #198754; } .kpi .value.neg { color: #dc3545; }
    .profit-table td, .profit-table th { white-space: nowrap; vertical-align: middle; }
    .profit-table tr.empty td { color: #adb5bd; }
    .profit-table tr.active-day { background: #eef4ff; }
    .profit-table a.day-link { font-weight: 600; text-decoration: none; }
    .pos { color: #198754; } .neg { color: #dc3545; }
</style>
@endpush

@section('content')
  @component('components.breadcrumb')
    @slot('breadcrumb_title')
      <h3>Daily Profit <small class="text-muted">— Hardware</small></h3>
    @endslot
    @slot('breadcrumb_action_buttons')
      <li><a class="btn btn-outline-success" href="{{ route('profit-report-tuli', ['from' => $from, 'to' => $to, 'export' => 'csv']) }}"><i class="icofont icofont-download"></i> Export CSV</a></li>
    @endslot
    <li class="breadcrumb-item">Inventory (hard ware)</li>
    <li class="breadcrumb-item active">Daily Profit</li>
  @endcomponent

  @php
    $m = fn ($v) => number_format($v, 0);
    $cls = fn ($v) => $v < 0 ? 'neg' : ($v > 0 ? 'pos' : '');
  @endphp

  <div class="container-fluid">
      <div class="card">
          <div class="card-body">
              <form method="get" action="{{ route('profit-report-tuli') }}" class="row g-2 align-items-end">
                  <div class="col-sm-3 col-6">
                      <label class="form-label mb-1">From</label>
                      <input type="date" name="from" value="{{ $from }}" class="form-control" max="{{ date('Y-m-d') }}">
                  </div>
                  <div class="col-sm-3 col-6">
                      <label class="form-label mb-1">To</label>
                      <input type="date" name="to" value="{{ $to }}" class="form-control" max="{{ date('Y-m-d') }}">
                  </div>
                  <div class="col-sm-6 d-flex flex-wrap gap-2">
                      <button class="btn btn-primary" type="submit"><i class="icofont icofont-search-1"></i> Show</button>
                      <a class="btn btn-outline-secondary" href="{{ route('profit-report-tuli', ['from' => date('Y-m-d'), 'to' => date('Y-m-d'), 'day' => date('Y-m-d')]) }}">Today</a>
                      <a class="btn btn-outline-secondary" href="{{ route('profit-report-tuli', ['from' => now()->subDays(6)->toDateString(), 'to' => date('Y-m-d')]) }}">Last 7 days</a>
                      <a class="btn btn-outline-secondary" href="{{ route('profit-report-tuli') }}">This month</a>
                      <a class="btn btn-outline-secondary" href="{{ route('profit-report-tuli', ['from' => now()->subMonthNoOverflow()->startOfMonth()->toDateString(), 'to' => now()->subMonthNoOverflow()->endOfMonth()->toDateString()]) }}">Last month</a>
                  </div>
              </form>
              <small class="text-muted d-block mt-2">For one date, set From and To to the same day. Click a date in the table to see its products and expenses.</small>
          </div>
      </div>

      <div class="row g-3 mb-3">
          <div class="col-xl-2 col-md-4 col-6"><div class="card kpi"><div class="card-body"><div class="label">Sales value</div><div class="value">{{ $m($totals['sales']) }}</div></div></div></div>
          <div class="col-xl-2 col-md-4 col-6"><div class="card kpi"><div class="card-body"><div class="label">Cost of goods</div><div class="value">{{ $m($totals['cost']) }}</div></div></div></div>
          <div class="col-xl-2 col-md-4 col-6"><div class="card kpi"><div class="card-body"><div class="label">Gross profit</div><div class="value {{ $cls($totals['gross']) }}">{{ $m($totals['gross']) }}</div></div></div></div>
          <div class="col-xl-2 col-md-4 col-6"><div class="card kpi"><div class="card-body"><div class="label">Daily expenses</div><div class="value">{{ $m($totals['expenses']) }}</div></div></div></div>
          <div class="col-xl-2 col-md-4 col-6"><div class="card kpi"><div class="card-body"><div class="label">Net profit</div><div class="value {{ $cls($totals['net']) }}">{{ $m($totals['net']) }}</div></div></div></div>
          <div class="col-xl-2 col-md-4 col-6"><div class="card kpi"><div class="card-body"><div class="label">Net margin</div><div class="value {{ $cls($totals['net']) }}">{{ $totals['margin'] === null ? '—' : number_format($totals['margin'], 1).'%' }}</div></div></div></div>
      </div>

      @if($day)
      <div class="card border-primary">
          <div class="card-header d-flex justify-content-between align-items-center">
              <h5 class="mb-0">{{ \Carbon\Carbon::parse($day)->format('l, d M Y') }}
                  @if($dayRow) &mdash; Net profit <span class="{{ $cls($dayRow['net']) }}">{{ $m($dayRow['net']) }}</span>@endif
              </h5>
              <a class="btn btn-light btn-xs" href="{{ route('profit-report-tuli', ['from' => $from, 'to' => $to]) }}">Close</a>
          </div>
          <div class="card-body">
              <div class="row g-4">
                  <div class="col-lg-8">
                      <h6>Products sold</h6>
                      @if($dayProducts->isEmpty())
                          <p class="text-muted">No sales on this day.</p>
                      @else
                      <div class="table-responsive">
                          <table class="table table-sm">
                              <thead><tr><th>Product</th><th class="text-end">Qty</th><th class="text-end">Sales</th><th class="text-end">Cost</th><th class="text-end">Profit</th></tr></thead>
                              <tbody>
                              @foreach($dayProducts as $p)
                                  @php $pp = $p->sales - $p->cost; @endphp
                                  <tr>
                                      <td>{{ strtoupper($p->product_name) }}</td>
                                      <td class="text-end">{{ rtrim(rtrim(number_format($p->qty, 2), '0'), '.') }} {{ $p->unit_of_measuer }}</td>
                                      <td class="text-end">{{ $m($p->sales) }}</td>
                                      <td class="text-end">{{ $m($p->cost) }}</td>
                                      <td class="text-end {{ $cls($pp) }}">{{ $m($pp) }}</td>
                                  </tr>
                              @endforeach
                              </tbody>
                              <tfoot class="fw-bold"><tr><td>Total</td><td></td><td class="text-end">{{ $m($dayProducts->sum('sales')) }}</td><td class="text-end">{{ $m($dayProducts->sum('cost')) }}</td><td class="text-end">{{ $m($dayProducts->sum('sales') - $dayProducts->sum('cost')) }}</td></tr></tfoot>
                          </table>
                      </div>
                      @endif
                  </div>
                  <div class="col-lg-4">
                      <h6>Daily expenses</h6>
                      @if($dayExpenses->isEmpty())
                          <p class="text-muted">No daily expenses on this day.</p>
                      @else
                      <table class="table table-sm">
                          <tbody>
                          @foreach($dayExpenses as $e)
                              <tr><td>{{ strtoupper($e->name) }}@if($e->description && $e->description !== 'na')<br><small class="text-muted">{{ $e->description }}</small>@endif</td><td class="text-end">{{ $m($e->amount) }}</td></tr>
                          @endforeach
                          </tbody>
                          <tfoot class="fw-bold"><tr><td>Total</td><td class="text-end">{{ $m($dayExpenses->sum('amount')) }}</td></tr></tfoot>
                      </table>
                      @endif
                  </div>
              </div>
          </div>
      </div>
      @endif

      <div class="card">
          <div class="card-header"><h5 class="mb-0">Profit by day &mdash; {{ \Carbon\Carbon::parse($from)->format('d M Y') }} to {{ \Carbon\Carbon::parse($to)->format('d M Y') }}</h5></div>
          <div class="card-body pt-0">
              <div class="table-responsive">
                  <table class="table table-sm table-hover profit-table">
                      <thead>
                          <tr>
                              <th>Date</th>
                              <th class="text-end">Qty sold</th>
                              <th class="text-end">Sales value</th>
                              <th class="text-end">Cost of goods</th>
                              <th class="text-end">Gross profit</th>
                              <th class="text-end">Daily expenses</th>
                              <th class="text-end">Net profit</th>
                              <th class="text-end">Margin</th>
                          </tr>
                      </thead>
                      <tbody>
                      @foreach($days as $r)
                          @php $empty = $r['sales'] == 0 && $r['expenses'] == 0; @endphp
                          <tr class="{{ $empty ? 'empty' : '' }} {{ $day === $r['date'] ? 'active-day' : '' }}">
                              <td>
                                  @if($empty)
                                      {{ \Carbon\Carbon::parse($r['date'])->format('D d M Y') }}
                                  @else
                                      <a class="day-link" href="{{ route('profit-report-tuli', ['from' => $from, 'to' => $to, 'day' => $r['date']]) }}">{{ \Carbon\Carbon::parse($r['date'])->format('D d M Y') }}</a>
                                  @endif
                              </td>
                              <td class="text-end">{{ rtrim(rtrim(number_format($r['qty'], 2), '0'), '.') }}</td>
                              <td class="text-end">{{ $m($r['sales']) }}</td>
                              <td class="text-end">{{ $m($r['cost']) }}</td>
                              <td class="text-end {{ $cls($r['gross']) }}">{{ $m($r['gross']) }}</td>
                              <td class="text-end">{{ $m($r['expenses']) }}</td>
                              <td class="text-end fw-bold {{ $cls($r['net']) }}">{{ $m($r['net']) }}</td>
                              <td class="text-end">{{ $r['margin'] === null ? '—' : number_format($r['margin'], 1).'%' }}</td>
                          </tr>
                      @endforeach
                      </tbody>
                      <tfoot class="fw-bold">
                          <tr>
                              <td>Total</td>
                              <td class="text-end">{{ rtrim(rtrim(number_format($totals['qty'], 2), '0'), '.') }}</td>
                              <td class="text-end">{{ $m($totals['sales']) }}</td>
                              <td class="text-end">{{ $m($totals['cost']) }}</td>
                              <td class="text-end {{ $cls($totals['gross']) }}">{{ $m($totals['gross']) }}</td>
                              <td class="text-end">{{ $m($totals['expenses']) }}</td>
                              <td class="text-end {{ $cls($totals['net']) }}">{{ $m($totals['net']) }}</td>
                              <td class="text-end">{{ $totals['margin'] === null ? '—' : number_format($totals['margin'], 1).'%' }}</td>
                          </tr>
                      </tfoot>
                  </table>
              </div>
              <small class="text-muted">Sales value counts goods sold or invoiced on the day, paid or not (items still in a cart are not counted). Cost uses each product's current buying price. Daily expenses come from Hardware Daily Expenses.</small>
          </div>
      </div>
  </div>
@endsection
