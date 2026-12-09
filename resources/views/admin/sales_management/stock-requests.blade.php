@extends('layouts.admin.master')
@section('title')
Stock Requests
@endsection
@push('css')
<style>
    .sr-tabs { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 14px; }
    .sr-tabs a { border: 1px solid #dfe6e2; border-radius: 999px; padding: 6px 14px; font-size: 13px; color: #444; background: #fff; }
    .sr-tabs a.on { background: #1e7a4c; border-color: #1e7a4c; color: #fff; }
    .sr-tabs .n { display: inline-block; min-width: 20px; padding: 0 6px; margin-left: 4px; border-radius: 10px; background: rgba(0,0,0,.08); font-size: 12px; text-align: center; }
    .sr-tabs a.on .n { background: rgba(255,255,255,.25); }
    .sr-card { border: 1px solid #e6ebe8; border-radius: 12px; padding: 14px 16px; margin-bottom: 12px; background: #fff; }
    .sr-head { display: flex; flex-wrap: wrap; align-items: baseline; gap: 6px 12px; }
    .sr-head h6 { margin: 0; font-weight: 700; font-size: 15px; }
    .sr-meta { color: #8a8a8a; font-size: 12.5px; }
    .sr-badge { font-size: 11.5px; padding: 3px 9px; border-radius: 999px; font-weight: 600; }
    .sr-badge.Pending { background: #fff4d6; color: #8a5a00; }
    .sr-badge.Approved { background: #e4f2ea; color: #1e7a4c; }
    .sr-badge.Rejected { background: #fdecea; color: #c8372d; }
    .sr-change { display: grid; grid-template-columns: 130px 1fr; gap: 2px 10px; font-size: 13.5px; margin-top: 8px; }
    .sr-change .f { color: #8a8a8a; }
    .sr-old { color: #c8372d; text-decoration: line-through; }
    .sr-new { color: #1e7a4c; font-weight: 700; }
    .sr-move { display: flex; align-items: center; gap: 10px; margin-top: 8px; flex-wrap: wrap; font-size: 13.5px; }
    .sr-store { background: #f3f6f4; border-radius: 8px; padding: 5px 10px; }
    .sr-reason { background: #fff8e1; color: #6b5200; border-radius: 8px; padding: 7px 10px; font-size: 13px; margin-top: 8px; }
    .sr-decision { font-size: 12.5px; color: #555; margin-top: 8px; }
    .sr-actions { display: flex; gap: 8px; margin-top: 10px; flex-wrap: wrap; }
    .sr-warn { color: #c8372d; font-size: 12.5px; }
</style>
@endpush

@section('content')
  @component('components.breadcrumb')
    @slot('breadcrumb_title')
      <h3>Stock Requests <small class="text-muted fs-6">Maombi ya stoo</small></h3>
    @endslot
  @endcomponent

  <div class="container-fluid">
    @foreach ($errors->all() as $error)
      <div class="alert alert-danger">{{ $error }}</div>
    @endforeach
    @if($message = Session::get('success'))
      <div class="alert alert-success">{!! $message !!}</div>
    @endif

    <div class="alert alert-light border">
      @if($isAdmin)
        Transfers and stock edits from the stores wait here. <b>Nothing changes until you approve.</b> The product stays on sale meanwhile.
        <br><small class="text-muted">Uhamisho na marekebisho ya stoo yanasubiri hapa. Hakuna kinachobadilika mpaka uidhinishe.</small>
      @else
        Your transfer and stock edit requests. An admin approves them; until then nothing changes.
        <br><small class="text-muted">Maombi yako ya uhamisho na marekebisho. Admin akiidhinisha ndipo yanabadilika.</small>
      @endif
    </div>

    @if($isAdmin && ($legacy->sum() ?? 0) > 0)
      <div class="alert alert-warning">
        Waiting from before this change (product hidden until approved):
        @if($legacy['edits']) <a href="{{ route('product-edited') }}">{{ $legacy['edits'] }} edited product(s)</a> @endif
        @if($legacy['edits'] && $legacy['transfers']) · @endif
        @if($legacy['transfers']) <a href="{{ route('product-transfered') }}">{{ $legacy['transfers'] }} transfer(s)</a> @endif
        — open each product to approve or reject. They also show in Idhinisha in the app.
      </div>
    @endif

    @php
      $tab = fn ($s, $label, $n) => '<a class="'.(($status === $s) ? 'on' : '').'" href="'.route('stock-requests', array_filter(['status' => $s ?? 'all', 'type' => $type])).'">'.$label.'<span class="n">'.$n.'</span></a>';
      $money = fn ($v) => number_format((float) $v, 0);
      $qty = fn ($v) => rtrim(rtrim(number_format((float) $v, 2), '0'), '.');
      $fieldNames = ['name' => 'Name / Jina', 'category' => 'Category', 'buy' => 'Buying price', 'sell' => 'Selling price', 'qty' => 'Stock / Stoo', 'unit' => 'Unit / Kipimo'];
    @endphp
    <div class="sr-tabs">
      {!! $tab('Pending', 'Waiting / Inasubiri', $counts['Pending']) !!}
      {!! $tab('Approved', 'Approved / Imeidhinishwa', $counts['Approved']) !!}
      {!! $tab('Rejected', 'Rejected / Imekataliwa', $counts['Rejected']) !!}
      {!! $tab(null, 'All / Yote', $counts['all']) !!}
    </div>

    <div class="row">
      {{-- ------------------------------------------------ transfers --}}
      <div class="col-xl-6">
        <h5 class="mb-3"><i class="icofont icofont-exchange"></i> Transfers <small class="text-muted">Uhamisho ({{ $transfers->count() }})</small></h5>
        @forelse($transfers as $t)
          @php $p = $t->product; @endphp
          <div class="sr-card">
            <div class="sr-head">
              <h6>{{ strtoupper(optional($p)->product_name ?? '-') }}</h6>
              <span class="sr-badge {{ $t->status }}">{{ $t->status }}</span>
              <span class="sr-meta">#{{ $t->id }} · {{ optional($t->user)->first_name }} · {{ \Carbon\Carbon::parse($t->date_transfared)->format('d M Y H:i') }}</span>
            </div>
            <div class="sr-move">
              <span class="sr-store">{{ $stores[$t->from_store] ?? '-' }}</span>
              <i class="icofont icofont-long-arrow-right"></i>
              <span class="sr-store">{{ $stores[$t->to_store] ?? '-' }}</span>
              <b>{{ $qty($t->quantity_transfered) }} {{ optional($p)->unit_of_measuer }}</b>
            </div>
            @if($t->status === 'Pending' && $p)
              <div class="sr-meta mt-1">In stock now at {{ $stores[$t->from_store] ?? '-' }}: <b>{{ $qty($p->qty_remained) }}</b>
                @if((float) $t->quantity_transfered > (float) $p->qty_remained)
                  <span class="sr-warn">— not enough left to send this / hazitoshi</span>
                @endif
              </div>
            @endif
            @if(trim((string) $t->transfer_details) !== '')<div class="sr-reason"><b>Reason / Sababu:</b> {{ $t->transfer_details }}</div>@endif
            @if($t->status !== 'Pending')
              <div class="sr-decision">{{ $t->status }} by {{ optional($t->decider)->first_name ?? '-' }} · {{ optional($t->decided_at)->format('d M Y H:i') }}@if($t->decision_note) · <i>{{ $t->decision_note }}</i>@endif</div>
            @elseif($isAdmin)
              <div class="sr-actions">
                <form method="post" action="{{ route('stock-requests-decide', ['transfer', $t->id, 'approve']) }}" onsubmit="return confirm('Approve: move {{ $qty($t->quantity_transfered) }} to {{ $stores[$t->to_store] ?? '' }}? / Idhinisha uhamisho?');">
                  @csrf <button class="btn btn-success btn-sm" type="submit"><i class="icofont icofont-check"></i> Approve</button>
                </form>
                <button class="btn btn-outline-danger btn-sm" type="button" data-bs-toggle="modal" data-bs-target="#rejectModal" data-action="{{ route('stock-requests-decide', ['transfer', $t->id, 'reject']) }}" data-name="{{ optional($p)->product_name }}"><i class="icofont icofont-close"></i> Reject</button>
              </div>
            @endif
          </div>
        @empty
          <div class="text-muted mb-4">No transfers here. / Hakuna uhamisho.</div>
        @endforelse
      </div>

      {{-- ------------------------------------------------ stock edits --}}
      <div class="col-xl-6">
        <h5 class="mb-3"><i class="icofont icofont-edit"></i> Stock edits <small class="text-muted">Marekebisho ({{ $edits->count() }})</small></h5>
        @forelse($edits as $r)
          @php $changes = $service->changes($r, $categories); @endphp
          <div class="sr-card">
            <div class="sr-head">
              <h6>{{ strtoupper($r->product_name) }}</h6>
              <span class="sr-badge {{ $r->request_status }}">{{ $r->request_status }}</span>
              <span class="sr-meta">#{{ $r->id }} · {{ $stores[$r->store_id] ?? '-' }} · {{ optional($r->user)->first_name }} · {{ \Carbon\Carbon::parse($r->date_edited)->format('d M Y H:i') }}</span>
            </div>
            <div class="sr-change">
              @forelse($changes as $c)
                <span class="f">{{ $fieldNames[$c['field']] ?? $c['field'] }}</span>
                <span>
                  @if(in_array($c['field'], ['buy', 'sell']))
                    <span class="sr-old">{{ $money($c['old']) }}</span> → <span class="sr-new">{{ $money($c['new']) }}</span>
                  @elseif($c['field'] === 'qty')
                    <span class="sr-old">{{ $qty($c['old']) }}</span> → <span class="sr-new">{{ $qty($c['new']) }}</span>
                    <small class="text-muted">({{ $c['new'] - $c['old'] >= 0 ? '+' : '' }}{{ $qty($c['new'] - $c['old']) }})</small>
                  @else
                    <span class="sr-old">{{ $c['old'] }}</span> → <span class="sr-new">{{ $c['new'] }}</span>
                  @endif
                </span>
              @empty
                <span class="text-muted" style="grid-column: 1 / -1">No change asked. / Hakuna mabadiliko.</span>
              @endforelse
            </div>
            @if(trim((string) $r->reason_for_editing) !== '')<div class="sr-reason"><b>Reason / Sababu:</b> {{ $r->reason_for_editing }}</div>@endif
            @if($r->request_status !== 'Pending')
              <div class="sr-decision">{{ $r->request_status }} by {{ optional($r->decider)->first_name ?? '-' }} · {{ optional($r->decided_at)->format('d M Y H:i') }}@if($r->decision_note) · <i>{{ $r->decision_note }}</i>@endif</div>
            @elseif($isAdmin)
              <div class="sr-actions">
                <form method="post" action="{{ route('stock-requests-decide', ['edit', $r->id, 'approve']) }}" onsubmit="return confirm('Approve this edit of {{ strtoupper($r->product_name) }}? / Idhinisha marekebisho?');">
                  @csrf <button class="btn btn-success btn-sm" type="submit"><i class="icofont icofont-check"></i> Approve</button>
                </form>
                <button class="btn btn-outline-danger btn-sm" type="button" data-bs-toggle="modal" data-bs-target="#rejectModal" data-action="{{ route('stock-requests-decide', ['edit', $r->id, 'reject']) }}" data-name="{{ $r->product_name }}"><i class="icofont icofont-close"></i> Reject</button>
              </div>
            @endif
          </div>
        @empty
          <div class="text-muted mb-4">No stock edits here. / Hakuna marekebisho.</div>
        @endforelse
      </div>
    </div>
  </div>

  @if($isAdmin)
  <div class="modal fade" id="rejectModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog" role="document">
      <div class="modal-content">
        <form method="post" id="rejectForm">
          @csrf
          <div class="modal-header">
            <h5 class="modal-title">Reject request / Kataa ombi</h5>
            <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body">
            <p class="mb-2"><b id="rejectName"></b></p>
            <label class="form-label">Why? (the cashier sees this) / Sababu</label>
            <textarea class="form-control" name="note" rows="3" maxlength="500" required placeholder="e.g. Count again / Hesabu tena"></textarea>
            <small class="text-muted">Nothing changes in stock. / Hakuna kinachobadilika stoo.</small>
          </div>
          <div class="modal-footer">
            <button class="btn btn-secondary" type="button" data-bs-dismiss="modal">Close</button>
            <button class="btn btn-danger" type="submit">Reject</button>
          </div>
        </form>
      </div>
    </div>
  </div>
  @endif
@endsection

@push('scripts')
<script>
  document.getElementById('rejectModal') && document.getElementById('rejectModal').addEventListener('show.bs.modal', function (e) {
    var b = e.relatedTarget;
    document.getElementById('rejectForm').action = b.getAttribute('data-action');
    document.getElementById('rejectName').textContent = (b.getAttribute('data-name') || '').toUpperCase();
  });
</script>
@endpush
