@extends('layouts.admin.master')
@section('title')
Daily Profit ({{ $moduleLabel }})
@endsection

@push('css')
<style>
    .pf-hero { border-radius: 16px; padding: 20px 24px; color: #fff; background: linear-gradient(120deg, #1e7a4c, #2fae6e); }
    .pf-hero.loss { background: linear-gradient(120deg, #a93226, #d9534f); }
    .pf-hero.none { background: linear-gradient(120deg, #5d6d7e, #85929e); }
    .pf-hero h4, .pf-hero h2 { color: #fff; margin: 0; }
    .pf-hero .sw { color: rgba(255,255,255,.85); font-size: 13px; }
    .pf-hero .big { font-size: 34px; font-weight: 800; line-height: 1.1; }
    .pf-hero .chip { background: rgba(255,255,255,.2); border-radius: 30px; padding: 4px 12px; font-size: 13px; display: inline-block; }
    .formula { display: flex; flex-wrap: wrap; align-items: stretch; gap: 8px; }
    .formula .box { flex: 1 1 140px; background: #fff; border-radius: 14px; box-shadow: 0 3px 14px rgba(15,26,40,.07); padding: 14px 16px; }
    .formula .box .label { font-size: 12px; font-weight: 700; color: #495057; }
    .formula .box .sw { font-size: 11px; color: #8a94a0; }
    .formula .box .value { font-size: 21px; font-weight: 800; color: #1d2733; margin-top: 4px; }
    .formula .box.result { background: #eafaf1; }
    .formula .box.result.neg { background: #fdecea; }
    .formula .op { align-self: center; font-size: 26px; font-weight: 800; color: #adb5bd; }
    .hl { border: 0; border-radius: 14px; box-shadow: 0 3px 14px rgba(15,26,40,.07); height: 100%; margin: 0; }
    .hl .label { font-size: 12px; font-weight: 600; color: #495057; }
    .hl .sw { font-size: 11px; color: #8a94a0; }
    .hl .value { font-size: 18px; font-weight: 800; }
    .quick-chips .btn { border-radius: 30px; }
    .profit-table th { font-size: 12px; white-space: nowrap; vertical-align: bottom; }
    .profit-table th .sw { display: block; font-weight: 400; color: #8a94a0; font-size: 11px; }
    .profit-table td { white-space: nowrap; vertical-align: middle; }
    .profit-table tr.empty td { color: #b8c0c8; }
    .profit-table tr.active-day { background: #eef4ff; }
    .profit-table a.day-link { font-weight: 700; text-decoration: none; }
    .verdict { font-size: 11px; font-weight: 700; border-radius: 30px; padding: 2px 8px; }
    .verdict.pos { background: #e3f6ec; color: #1e7a4c; } .verdict.neg { background: #fdecea; color: #c0392b; }
    .pos { color: #1e7a4c; } .neg { color: #c0392b; }
    .net-bar { width: 70px; height: 6px; background: #eef1f5; border-radius: 4px; overflow: hidden; display: inline-block; vertical-align: middle; margin-left: 6px; }
    .net-bar span { display: block; height: 100%; }
    .net-bar span.pos { background: #2fae6e; } .net-bar span.neg { background: #d9534f; }
    .pf-section-title { font-weight: 700; margin-bottom: 2px; }
    .pf-section-sub { font-size: 12px; color: #8a94a0; }
</style>
@endpush

@section('content')
  @component('components.breadcrumb')
    @slot('breadcrumb_title')
      <h3>Daily Profit <small class="text-muted">— {{ $moduleLabel }}</small></h3>
    @endslot
    @slot('breadcrumb_action_buttons')
      <li><a class="btn btn-outline-success" href="{{ route($route, ['from' => $from, 'to' => $to, 'export' => 'csv']) }}"><i class="icofont icofont-download"></i> Download Excel (CSV)</a></li>
    @endslot
    <li class="breadcrumb-item">{{ $breadcrumb }}</li>
    <li class="breadcrumb-item active">Daily Profit</li>
  @endcomponent

  @php
    $m = fn ($v) => number_format($v, 0);
    $cls = fn ($v) => $v < 0 ? 'neg' : ($v > 0 ? 'pos' : '');
    $periodLabel = \Carbon\Carbon::parse($from)->format('d M Y').($from === $to ? '' : ' – '.\Carbon\Carbon::parse($to)->format('d M Y'));
    $active = $days->filter(fn ($r) => $r['sales'] != 0 || $r['expenses'] != 0);
    $best = $active->sortByDesc('net')->first();
    $worst = $active->sortBy('net')->first();
    $profitDays = $active->where('net', '>', 0)->count();
    $lossDays = $active->where('net', '<', 0)->count();
    $maxAbs = $active->map(fn ($r) => abs($r['net']))->max() ?: 1;
    $state = $active->isEmpty() ? 'none' : ($totals['net'] < 0 ? 'loss' : 'profit');
    $quick = [
        'Today · Leo' => [date('Y-m-d'), date('Y-m-d')],
        'Yesterday · Jana' => [now()->subDay()->toDateString(), now()->subDay()->toDateString()],
        'Last 7 days · Siku 7' => [now()->subDays(6)->toDateString(), date('Y-m-d')],
        'This month · Mwezi huu' => [now()->startOfMonth()->toDateString(), date('Y-m-d')],
        'Last month · Mwezi uliopita' => [now()->subMonthNoOverflow()->startOfMonth()->toDateString(), now()->subMonthNoOverflow()->endOfMonth()->toDateString()],
    ];
  @endphp

  <div class="container-fluid">
      <!-- The answer first: did we make money? -->
      <div class="pf-hero {{ $state === 'loss' ? 'loss' : ($state === 'none' ? 'none' : '') }} mb-3 d-flex flex-wrap justify-content-between align-items-center gap-3">
          <div>
              <h4>Did we make money? <span class="sw">· Tumepata faida?</span></h4>
              <div class="mt-1"><span class="chip"><i class="icofont icofont-calendar"></i> {{ $periodLabel }}</span>
                  @if($storeName)<span class="chip ms-1"><i class="icofont icofont-building-alt"></i> {{ $storeName }}</span>@endif</div>
          </div>
          <div class="text-end">
              @if($state === 'none')
                  <div class="big">No sales</div><div class="sw">Hakuna mauzo wala matumizi kwa kipindi hiki</div>
              @elseif($state === 'loss')
                  <div class="sw">LOSS · HASARA</div><div class="big">{{ $m(abs($totals['net'])) }} TZS</div>
              @else
                  <div class="sw">PROFIT · FAIDA</div><div class="big">{{ $m($totals['net']) }} TZS</div>
              @endif
          </div>
      </div>

      <!-- How it is worked out -->
      <div class="formula mb-2">
          <div class="box"><div class="label">Sales</div><div class="sw">Mauzo (cash + invoices)</div><div class="value">{{ $m($totals['sales']) }}</div></div>
          <div class="op">−</div>
          <div class="box"><div class="label">Cost of goods</div><div class="sw">Bei ya kununua bidhaa zilizouzwa</div><div class="value">{{ $m($totals['cost']) }}</div></div>
          <div class="op">−</div>
          <div class="box"><div class="label">Daily expenses</div><div class="sw">Matumizi ya kila siku</div><div class="value">{{ $m($totals['expenses']) }}</div></div>
          <div class="op">=</div>
          <div class="box result {{ $totals['net'] < 0 ? 'neg' : '' }}"><div class="label">Net profit</div><div class="sw">Faida halisi</div><div class="value {{ $cls($totals['net']) }}">{{ $m($totals['net']) }}</div></div>
      </div>
      <p class="text-muted small mb-3">
          Profit before expenses (faida kabla ya matumizi): <strong class="{{ $cls($totals['gross']) }}">{{ $m($totals['gross']) }}</strong>.
          @if($totals['margin'] !== null)
              Out of every <strong>100 TZS</strong> sold, you kept <strong class="{{ $cls($totals['net']) }}">{{ number_format($totals['margin'], 0) }} TZS</strong> as profit
              <span class="text-muted">(kati ya kila 100 TZS ya mauzo, faida ni {{ number_format($totals['margin'], 0) }} TZS)</span>.
          @endif
      </p>

      <!-- Highlights -->
      @if($active->isNotEmpty())
      <div class="row g-3 mb-3">
          <div class="col-xl-3 col-6"><div class="card hl"><div class="card-body p-3">
              <div class="label">Best day</div><div class="sw">Siku bora</div>
              <div class="value pos">{{ $m($best['net']) }}</div><small class="text-muted">{{ \Carbon\Carbon::parse($best['date'])->format('D d M') }}</small>
          </div></div></div>
          <div class="col-xl-3 col-6"><div class="card hl"><div class="card-body p-3">
              <div class="label">Weakest day</div><div class="sw">Siku dhaifu</div>
              <div class="value {{ $cls($worst['net']) }}">{{ $m($worst['net']) }}</div><small class="text-muted">{{ \Carbon\Carbon::parse($worst['date'])->format('D d M') }}</small>
          </div></div></div>
          <div class="col-xl-3 col-6"><div class="card hl"><div class="card-body p-3">
              <div class="label">Average profit per day</div><div class="sw">Wastani wa faida kwa siku ({{ $active->count() }} working days)</div>
              <div class="value {{ $cls($totals['net']) }}">{{ $m($totals['net'] / $active->count()) }}</div>
          </div></div></div>
          <div class="col-xl-3 col-6"><div class="card hl"><div class="card-body p-3">
              <div class="label">Profit days / Loss days</div><div class="sw">Siku za faida / siku za hasara</div>
              <div class="value"><span class="pos">{{ $profitDays }}</span> <span class="text-muted">/</span> <span class="neg">{{ $lossDays }}</span></div>
          </div></div></div>
      </div>
      @endif

      <!-- Period -->
      <div class="card">
          <div class="card-body">
              <div class="pf-section-title"><i class="icofont icofont-calendar"></i> Choose dates <small class="text-muted fw-normal">· Chagua tarehe</small></div>
              <div class="quick-chips d-flex flex-wrap gap-2 my-2">
                  @foreach($quick as $label => [$qf, $qt])
                      <a class="btn btn-sm {{ $from === $qf && $to === $qt ? 'btn-primary' : 'btn-outline-secondary' }}" href="{{ route($route, ['from' => $qf, 'to' => $qt] + ($qf === $qt ? ['day' => $qf] : [])) }}">{{ $label }}</a>
                  @endforeach
              </div>
              <form method="get" action="{{ route($route) }}" class="row g-2 align-items-end">
                  <div class="col-sm-4 col-6">
                      <label class="form-label mb-1">From <small class="text-muted">· Kuanzia</small></label>
                      <input type="date" name="from" value="{{ $from }}" class="form-control" max="{{ date('Y-m-d') }}">
                  </div>
                  <div class="col-sm-4 col-6">
                      <label class="form-label mb-1">To <small class="text-muted">· Hadi</small></label>
                      <input type="date" name="to" value="{{ $to }}" class="form-control" max="{{ date('Y-m-d') }}">
                  </div>
                  <div class="col-sm-4">
                      <button class="btn btn-primary w-100" type="submit"><i class="icofont icofont-search-1"></i> Show · Onyesha</button>
                  </div>
              </form>
              <small class="text-muted d-block mt-2">For one date, put the same day in From and To. · Kwa siku moja, weka tarehe ile ile kwenye Kuanzia na Hadi.</small>
          </div>
      </div>

      @if($day)
      <!-- One day opened -->
      <div class="card border-primary">
          <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
              <div>
                  <h5 class="mb-0">{{ \Carbon\Carbon::parse($day)->format('l, d M Y') }}</h5>
                  @if($dayRow)
                      <small class="text-muted">Sales {{ $m($dayRow['sales']) }} − Cost {{ $m($dayRow['cost']) }} − Expenses {{ $m($dayRow['expenses']) }} =
                          <strong class="{{ $cls($dayRow['net']) }}">{{ $m($dayRow['net']) }} {{ $dayRow['net'] < 0 ? '(Hasara)' : '(Faida)' }}</strong></small>
                  @endif
              </div>
              <a class="btn btn-light btn-sm" href="{{ route($route, ['from' => $from, 'to' => $to]) }}">✕ Close</a>
          </div>
          <div class="card-body">
              <div class="row g-4">
                  <div class="col-lg-8">
                      <h6>What was sold <small class="text-muted">· Bidhaa zilizouzwa</small></h6>
                      @if($dayProducts->isEmpty())
                          <p class="text-muted">No sales on this day. · Hakuna mauzo siku hii.</p>
                      @else
                      <div class="table-responsive">
                          <table class="table table-sm profit-table">
                              <thead><tr><th>Product <span class="sw">Bidhaa</span></th><th class="text-end">Qty <span class="sw">Idadi</span></th><th class="text-end">Sold for <span class="sw">Mauzo</span></th><th class="text-end">Bought for <span class="sw">Gharama</span></th><th class="text-end">Profit <span class="sw">Faida</span></th></tr></thead>
                              <tbody>
                              @foreach($dayProducts as $p)
                                  @php $pp = $p->sales - $p->cost; @endphp
                                  <tr>
                                      <td>{{ strtoupper($p->product_name) }}</td>
                                      <td class="text-end">{{ rtrim(rtrim(number_format($p->qty, 2), '0'), '.') }} {{ $p->unit_of_measuer }}</td>
                                      <td class="text-end">{{ $m($p->sales) }}</td>
                                      <td class="text-end">{{ $m($p->cost) }}</td>
                                      <td class="text-end fw-bold {{ $cls($pp) }}">{{ $m($pp) }}</td>
                                  </tr>
                              @endforeach
                              </tbody>
                              <tfoot class="fw-bold"><tr><td>Total</td><td></td><td class="text-end">{{ $m($dayProducts->sum('sales')) }}</td><td class="text-end">{{ $m($dayProducts->sum('cost')) }}</td><td class="text-end">{{ $m($dayProducts->sum('sales') - $dayProducts->sum('cost')) }}</td></tr></tfoot>
                          </table>
                      </div>
                      @endif
                  </div>
                  <div class="col-lg-4">
                      <h6>Money spent <small class="text-muted">· Matumizi</small></h6>
                      @if($dayExpenses->isEmpty())
                          <p class="text-muted">No expenses on this day. · Hakuna matumizi siku hii.</p>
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

      <!-- Day by day -->
      <div class="card">
          <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
              <div>
                  <div class="pf-section-title">Profit for each day <small class="text-muted fw-normal">· Faida ya kila siku</small></div>
                  <div class="pf-section-sub">Click a date to see what was sold and spent that day. · Bofya tarehe kuona ilichouza na matumizi.</div>
              </div>
              <div class="form-check form-switch mb-0">
                  <input class="form-check-input" type="checkbox" id="showEmpty">
                  <label class="form-check-label small" for="showEmpty">Show days with no sales</label>
              </div>
          </div>
          <div class="card-body pt-0">
              <div class="table-responsive">
                  <table class="table table-hover profit-table">
                      <thead>
                          <tr>
                              <th>Date <span class="sw">Tarehe</span></th>
                              <th class="text-end">Sales <span class="sw">Mauzo</span></th>
                              <th class="text-end">Cost of goods <span class="sw">Gharama ya bidhaa</span></th>
                              <th class="text-end">Expenses <span class="sw">Matumizi</span></th>
                              <th class="text-end">Net profit <span class="sw">Faida halisi</span></th>
                              <th></th>
                          </tr>
                      </thead>
                      <tbody>
                      @foreach($days as $r)
                          @php $empty = $r['sales'] == 0 && $r['expenses'] == 0; @endphp
                          <tr class="{{ $empty ? 'empty' : '' }} {{ $day === $r['date'] ? 'active-day' : '' }}" @if($empty) style="display:none" @endif>
                              <td>
                                  @if($empty)
                                      {{ \Carbon\Carbon::parse($r['date'])->format('D d M Y') }}
                                  @else
                                      <a class="day-link" href="{{ route($route, ['from' => $from, 'to' => $to, 'day' => $r['date']]) }}">{{ \Carbon\Carbon::parse($r['date'])->format('D d M Y') }}</a>
                                  @endif
                              </td>
                              <td class="text-end">{{ $m($r['sales']) }}</td>
                              <td class="text-end">{{ $m($r['cost']) }}</td>
                              <td class="text-end">{{ $m($r['expenses']) }}</td>
                              <td class="text-end fw-bold {{ $cls($r['net']) }}">
                                  {{ $m($r['net']) }}
                                  @unless($empty)<span class="net-bar"><span class="{{ $r['net'] < 0 ? 'neg' : 'pos' }}" style="width: {{ max(3, abs($r['net']) / $maxAbs * 100) }}%"></span></span>@endunless
                              </td>
                              <td>
                                  @unless($empty)
                                      @if($r['net'] < 0)<span class="verdict neg">Loss · Hasara</span>@else<span class="verdict pos">Profit · Faida</span>@endif
                                  @endunless
                              </td>
                          </tr>
                      @endforeach
                      @if($active->isEmpty())
                          <tr><td colspan="6" class="text-center text-muted py-4">No sales or expenses in this period. · Hakuna mauzo wala matumizi kwa kipindi hiki.</td></tr>
                      @endif
                      </tbody>
                      <tfoot class="fw-bold">
                          <tr>
                              <td>Total · Jumla</td>
                              <td class="text-end">{{ $m($totals['sales']) }}</td>
                              <td class="text-end">{{ $m($totals['cost']) }}</td>
                              <td class="text-end">{{ $m($totals['expenses']) }}</td>
                              <td class="text-end {{ $cls($totals['net']) }}">{{ $m($totals['net']) }}</td>
                              <td></td>
                          </tr>
                      </tfoot>
                  </table>
              </div>
              <small class="text-muted d-block">
                  <strong>How it is worked out · Jinsi inavyohesabiwa:</strong>
                  Sales = goods sold or invoiced that day, paid or not (items still in a cart are not counted).
                  Cost of goods = quantity sold × the product's current buying price.
                  Expenses = what was recorded in {{ $moduleLabel }} Daily Expenses.{{ $storeNote }}
              </small>
          </div>
      </div>
  </div>

  <script>
      document.getElementById('showEmpty').addEventListener('change', function () {
          var show = this.checked;
          document.querySelectorAll('.profit-table tr.empty').forEach(function (tr) { tr.style.display = show ? '' : 'none'; });
      });
  </script>
@endsection
