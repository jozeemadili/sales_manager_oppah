@extends('layouts.admin.master')
@section('title')
{{ $archived ? 'Archived Stores' : 'Stores' }}
@endsection

@push('css')
<style>
    .store-card { border: 0; border-radius: 16px; overflow: hidden; box-shadow: 0 4px 18px rgba(15, 26, 40, .07); transition: transform .2s, box-shadow .2s; height: 100%; }
    .store-card:hover { transform: translateY(-3px); box-shadow: 0 12px 30px rgba(15, 26, 40, .13); }
    .store-card .store-head { background: linear-gradient(120deg, #2f4f7f, #4c73aa); color: #fff; padding: 20px 22px; position: relative; }
    .store-card.inactive .store-head { background: linear-gradient(120deg, #6c757d, #9aa3ab); }
    .store-card .store-head h5 { color: #fff; margin: 0 0 4px; font-weight: 700; letter-spacing: .02em; }
    .store-card .store-head small { color: rgba(255,255,255,.85); }
    .store-card .store-head .badges { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 10px; }
    .store-card .stat { padding: 12px 0; }
    .store-card .stat .label { font-size: 11px; color: #6c757d; text-transform: uppercase; letter-spacing: .03em; white-space: nowrap; }
    .store-card .stat .value { font-size: 19px; font-weight: 700; color: #1d2733; }
    .store-card .stat .value.small-v { font-size: 16px; }
    .store-card .alerts span { font-size: 12px; }
    .store-card a.stretched { color: inherit; text-decoration: none; }
    .store-card .card-footer { background: #f8fafc; border-top: 1px solid #eef1f5; }
</style>
@endpush

@section('content')
  @component('components.breadcrumb')
    @slot('breadcrumb_title')
      <h3>{{ $archived ? 'Archived Stores' : 'Stores' }}</h3>
    @endslot
    @slot('breadcrumb_action_buttons')
      @if(Auth::user()->hasFullAccess())
        @if($archived)
          <li><a class="btn btn-outline-primary" href="{{ route('stores-management') }}"><i class="icofont icofont-arrow-left"></i> Active stores</a></li>
        @else
          <li><a class="btn btn-outline-secondary me-2" href="{{ route('stores-archived') }}"><i class="icofont icofont-archive"></i> Archived stores ({{ $archivedCount }})</a></li>
          <li><button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newModal"><i class="icofont icofont-plus-circle"></i> New Store</button></li>
        @endif
      @endif
    @endslot
    <li class="breadcrumb-item">Inventory (mbao)</li>
    @if($archived)
      <li class="breadcrumb-item"><a href="{{ route('stores-management') }}">Stores</a></li>
      <li class="breadcrumb-item active">Archived</li>
    @else
      <li class="breadcrumb-item active">Stores</li>
    @endif
  @endcomponent

  <div class="container-fluid">
      @foreach ($errors->all() as $error)
          <div class="alert alert-danger alert-dismissible fade show" role="alert">
              <i class="icon-info-alt"></i> {{ $error }}
              <button class="btn-close" type="button" data-bs-dismiss="alert" aria-label="Close"></button>
          </div>
      @endforeach
      @if($message = Session::get('success'))
          <div class="alert alert-success alert-dismissible fade show" role="alert">
              <i class="icofont icofont-check-circled"></i> {!! $message !!}
              <button class="btn-close" type="button" data-bs-dismiss="alert" aria-label="Close"></button>
          </div>
      @endif

      @if($Branch->isEmpty())
          <div class="alert alert-light border">{{ $archived ? 'No archived stores. Deactivated stores will appear here.' : 'No stores found.' }}</div>
      @else
      <div class="row g-4">
          @foreach($Branch as $store)
              @php($s = $stats[$store->id])
              @php($money = fn ($v) => $v >= 1000000 ? number_format($v / 1000000, 1).'M' : number_format($v, 0))
              <div class="col-lg-6">
                  <div class="card store-card {{ $store->status === 'Active' ? '' : 'inactive' }}">
                      <a class="stretched" href="{{ route('store-details', $store->id) }}">
                          <div class="store-head">
                              <h5><i class="icofont icofont-building-alt"></i> {{ strtoupper($store->name) }}</h5>
                              <small><i class="icofont icofont-location-pin"></i> {{ $store->physica_addres ?: 'No address' }}</small>
                              <div class="badges">
                                  @if($store->status === 'Active')
                                      <span class="badge bg-success">Active</span>
                                  @else
                                      <span class="badge bg-dark">Archived</span>
                                  @endif
                                  @if($s['day_closed'])
                                      <span class="badge bg-warning text-dark" title="Unlocks {{ $s['day_closed']['until'] }}">Day closed {{ $s['day_closed']['at'] }}</span>
                                  @else
                                      <span class="badge bg-light text-dark">Day open</span>
                                  @endif
                              </div>
                          </div>
                          <div class="card-body pb-2">
                              <div class="row text-center">
                                  <div class="col-4 stat border-end">
                                      <div class="label">Stock value</div>
                                      <div class="value">{{ $money($s['stock_value']) }}</div>
                                  </div>
                                  <div class="col-4 stat border-end">
                                      <div class="label">Sales today</div>
                                      <div class="value">{{ $money($s['sales_today']) }}</div>
                                  </div>
                                  <div class="col-4 stat">
                                      <div class="label">Sales this month</div>
                                      <div class="value">{{ $money($s['sales_month']) }}</div>
                                  </div>
                              </div>
                              <div class="row text-center border-top">
                                  <div class="col-3 stat">
                                      <div class="label">Products</div>
                                      <div class="value small-v">{{ number_format($s['products']) }}</div>
                                  </div>
                                  <div class="col-3 stat">
                                      <div class="label">Pieces</div>
                                      <div class="value small-v">{{ number_format($s['stock_qty']) }}</div>
                                  </div>
                                  <div class="col-3 stat">
                                      <div class="label">Customers</div>
                                      <div class="value small-v">{{ number_format($s['customers']) }}</div>
                                  </div>
                                  <div class="col-3 stat">
                                      <div class="label">Staff</div>
                                      <div class="value small-v">{{ number_format($s['staff']) }}</div>
                                  </div>
                              </div>
                              <div class="alerts d-flex flex-wrap gap-2 pt-1 pb-2">
                                  @if($s['unpaid'] > 0)
                                      <span class="badge bg-light-danger text-danger border border-danger"><i class="icofont icofont-warning-alt"></i> Unpaid {{ number_format($s['unpaid'], 0) }} ({{ $s['unpaid_count'] }})</span>
                                  @endif
                                  @if($s['low_stock'] > 0)
                                      <span class="badge bg-light-warning text-warning border border-warning">{{ $s['low_stock'] }} low stock</span>
                                  @endif
                                  @if($s['out_of_stock'] > 0)
                                      <span class="badge bg-light text-secondary border">{{ $s['out_of_stock'] }} out of stock</span>
                                  @endif
                              </div>
                          </div>
                      </a>
                      <div class="card-footer d-flex justify-content-between align-items-center py-2">
                          <small class="text-muted">Added by {{ optional($store->user)->first_name ?? '—' }}{{ $store->reg_at ? ' on '.$store->reg_at->format('d M Y') : '' }}</small>
                          <div class="d-flex gap-2 text-nowrap">
                              <a href="{{ route('store-details', $store->id) }}" class="btn btn-primary btn-xs">Open store <i class="icofont icofont-arrow-right"></i></a>
                              @if(Auth::user()->hasFullAccess())
                                  @if($store->status === 'Active')
                                      <a href="{{ route('store-status-update', ['id' => $store->id, 'status' => 'Inactive']) }}" class="btn btn-outline-danger btn-xs" onclick="return confirm('Deactivate {{ strtoupper($store->name) }}? It will be moved to Archived stores.')">Deactivate</a>
                                  @else
                                      <a href="{{ route('store-status-update', ['id' => $store->id, 'status' => 'Active']) }}" class="btn btn-outline-success btn-xs" onclick="return confirm('Restore {{ strtoupper($store->name) }} to the active stores list?')">Restore</a>
                                  @endif
                              @endif
                          </div>
                      </div>
                  </div>
              </div>
          @endforeach
      </div>
      @endif
  </div>

  @if(Auth::user()->hasFullAccess())
  <div class="modal fade" id="newModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog" role="document">
          <div class="modal-content">
              <form method="post" action="{{ route('add-stores') }}">
                  @csrf
                  <div class="modal-header bg-primary text-white">
                      <h5 class="modal-title">New Store</h5>
                      <button class="btn-close btn-close-white" type="button" data-bs-dismiss="modal" aria-label="Close"></button>
                  </div>
                  <div class="modal-body">
                      <div class="form-group mb-3">
                          <label class="col-form-label">Store name</label>
                          <input class="form-control" type="text" value="{{ old('name') }}" required name="name" placeholder="e.g. OPPAH - MZINGA">
                      </div>
                      <div class="form-group">
                          <label class="col-form-label">Physical address</label>
                          <input class="form-control" type="text" value="{{ old('physica_addres') }}" required name="physica_addres" placeholder="e.g. Kongowe Mzinga, Dar es Salaam">
                      </div>
                  </div>
                  <div class="modal-footer">
                      <button class="btn btn-secondary" type="button" data-bs-dismiss="modal">Close</button>
                      <button class="btn btn-primary" type="submit">Register Store</button>
                  </div>
              </form>
          </div>
      </div>
  </div>
  @endif
@endsection
