@extends('layouts.admin.master')

@section('title')
{{ ucfirst(str_replace('-',' ',Route::currentRouteName())) }}
@endsection

@push('css')
<link rel="stylesheet" type="text/css" href="{{ asset('assets/css/date-picker.css') }}">
<style>
    .preview-box {
        border: 1px solid #ddd;
        padding: 10px;
        margin-top: 10px;
        display: inline-block;
        position: relative;
        margin-right: 10px;
    }
    .preview-box img {
        max-width: 120px;
        max-height: 120px;
    }
    .remove-btn {
        position: absolute;
        top: -8px;
        right: -8px;
        background: red;
        color: #fff;
        border-radius: 50%;
        width: 20px;
        height: 20px;
        font-size: 10px;
        border: none;
    }
    /* The theme clips cards on small screens; the names list must hang out. */
    .page-wrapper .page-body-wrapper .card.deposits-card { overflow: visible; }
    .driver-pick { position: relative; }
    .driver-pick-menu {
        position: absolute; top: 100%; left: 0; z-index: 1050;
        width: 100%; min-width: 260px; margin-top: 4px; padding: 10px;
        background: #fff; border: 1px solid #ddd; border-radius: 6px;
        box-shadow: 0 8px 24px rgba(0, 0, 0, .15);
    }
    .driver-pick-list { max-height: 260px; overflow-y: auto; }
    .driver-pick-list label { display: flex; gap: 8px; align-items: center; margin: 0; padding: 6px 4px; cursor: pointer; }
    .driver-pick-list label:hover { background: #f3f6f9; }
    .driver-pick [hidden] { display: none !important; }
</style>
@endpush

@section('content')

@component('components.breadcrumb')
    @slot('breadcrumb_title')
        <h3>{{ ucfirst(str_replace('-',' ',Route::currentRouteName())) }}</h3>
    @endslot

    @slot('breadcrumb_action_buttons')
        <li>
            <button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#newModal">
                New Logistics Deposit <i class="icofont icofont-plus-circle"></i>
            </button>
        </li>
    @endslot

    <li class="breadcrumb-item">{{ ucfirst(explode('-', Route::currentRouteName())[0]) }}</li>
    <li class="breadcrumb-item active">{{ ucfirst(explode('-', Route::currentRouteName())[1]) }}</li>
@endcomponent


<div class="container-fluid">
<div class="row">
<div class="col-sm-12">

@if(session('success'))
<div class="alert alert-success">{{ session('success') }}</div>
@endif

@if ($errors->any())
<div class="alert alert-danger">
    <ul>
        @foreach ($errors->all() as $error)
        <li>{{ $error }}</li>
        @endforeach
    </ul>
</div>
@endif

<div class="card deposits-card">
    <div class="card-header">
        <h5>Bank Deposits</h5>

        {{-- Logistics deposits are added on this page; Mbao deposits come from the Mbao dashboard. --}}
        <ul class="nav nav-pills mt-2">
            @foreach(['logistics' => 'Logistics', 'mbao' => 'Mbao', 'all' => 'All'] as $key => $label)
                <li class="nav-item me-2">
                    <a class="nav-link {{ $type === $key ? 'active' : 'border' }}" href="{{ request()->fullUrlWithQuery(['type' => $key, 'page' => null]) }}">
                        {{ $label }} <span class="badge {{ $type === $key ? 'bg-light text-dark' : 'bg-secondary' }} ms-1">{{ number_format($typeTotals[$key], 0) }}</span>
                    </a>
                </li>
            @endforeach
        </ul>

        <h6 class="text-success mt-3">
            <strong>Total {{ ['logistics' => 'Logistics', 'mbao' => 'Mbao', 'all' => 'All'][$type] }} Deposits{{ request()->anyFilled(['drivers', 'month', 'from', 'to', 'bank', 'account']) ? ' (filtered)' : '' }}:</strong>
            {{ number_format($totalDeposits, 2) }}
            <small class="text-muted">({{ $deposits->total() }} deposits)</small>
        </h6>
        @if($type === 'mbao')
            <small class="text-muted d-block">Mbao deposits are recorded from the Mbao dashboard (Balance card &rarr; Bank deposit).</small>
        @endif

        <form method="GET" action="{{ route('bank-deposit') }}" class="row g-2 align-items-end mt-2">
            <input type="hidden" name="type" value="{{ $type }}">
            <div class="col-md-3">
                <label class="small mb-0">Driver / Source</label>
                <div class="driver-pick" id="driverPick">
                    <button type="button" class="form-control text-start text-truncate" id="driverPickBtn" aria-expanded="false">All drivers</button>
                    <div class="driver-pick-menu" hidden>
                        <input type="search" class="form-control form-control-sm" id="driverPickSearch" placeholder="Search name / Tafuta jina" autocomplete="off">
                        <div class="d-flex justify-content-between my-2">
                            <a href="#" class="small" id="driverPickAll">Select all shown</a>
                            <a href="#" class="small text-danger" id="driverPickNone">Clear</a>
                        </div>
                        <div class="driver-pick-list">
                            @foreach($drivers as $name)
                                <label>
                                    <input type="checkbox" name="drivers[]" value="{{ $name }}" @checked(in_array(mb_strtolower($name), $picked, true))>
                                    <span>{{ $name }}</span>
                                </label>
                            @endforeach
                            <div class="small text-muted p-2" id="driverPickEmpty" hidden>No name found.</div>
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm w-100 mt-2">Filter</button>
                    </div>
                </div>
                {{-- Name suggestions for the New Logistics Deposit form. --}}
                <datalist id="depositDrivers">
                    @foreach($drivers as $name)
                        <option value="{{ $name }}"></option>
                    @endforeach
                </datalist>
            </div>
            <div class="col-md-3">
                <label class="small mb-0">Month</label>
                {{-- A list, not type="month": Safari has no month picker. A month replaces From/To and the other way round. --}}
                <select name="month" class="form-control" onchange="if (this.value) { this.form.from.value = ''; this.form.to.value = ''; }">
                    <option value="">All months</option>
                    @foreach($months as $m)
                        <option value="{{ $m }}" @selected($month === $m)>{{ \Carbon\Carbon::createFromFormat('Y-m-d', $m.'-01')->format('F Y') }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="small mb-0">From</label>
                <input type="date" name="from" class="form-control" onchange="if (this.value) this.form.month.value = ''" value="{{ request('from') }}">
            </div>
            <div class="col-md-3">
                <label class="small mb-0">To</label>
                <input type="date" name="to" class="form-control" onchange="if (this.value) this.form.month.value = ''" value="{{ request('to') }}">
            </div>
            <div class="col-md-3">
                <label class="small mb-0">Bank</label>
                <select name="bank" class="form-control" onchange="this.form.account && (this.form.account.value = '')">
                    <option value="">All banks</option>
                    @foreach($banks as $bank)
                        <option value="{{ $bank }}" @selected(strtoupper(trim(request('bank', ''))) === $bank)>{{ $bank }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="small mb-0">Account</label>
                <select name="account" class="form-control">
                    <option value="">All accounts</option>
                    @foreach($accounts as $account)
                        <option value="{{ $account }}" @selected(request('account') === $account)>{{ $account }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6 d-flex gap-1">
                <button type="submit" class="btn btn-primary">Filter</button>
                {{-- Sends the same filters to the PDF report, in a new tab. --}}
                <button type="submit" class="btn btn-success" formaction="{{ route('bank-deposit-print') }}" formtarget="_blank"><i class="icofont icofont-printer"></i> Print Report</button>
                <a href="{{ route('bank-deposit', ['type' => $type]) }}" class="btn btn-outline-secondary">Clear</a>
            </div>
        </form>
    </div>
    

<div class="card-body table-responsive">

    <table class="table table-bordered table-striped">
        <thead>
            <tr>
                <th>#</th>
                <th>Type</th>
                <th>Source / Origin </th>
                <th>Bank Deposited</th>
                <th>Account</th>
                <th>Amount Deposited</th>
                <th>Date Deposited</th>
                <th>status</th>
                <th>Slip</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
        @foreach ($deposits as $deposit)
            <tr>
                <td>{{ $deposit->id }}</td>
                <td>
                    @if($deposit->isMbao())
                        <span class="badge bg-success">Mbao</span>
                    @else
                        <span class="badge bg-primary">Logistics</span>
                    @endif
                </td>
                <td>{{ $deposit->deposit_origin }}</td>
                <td>{{ strtoupper(trim($deposit->bank_name)) }}</td>
                <td>{{ $deposit->account_number ?: '—' }}</td>
                <td>{{ number_format($deposit->deposited_amount, 2) }}</td>
                <td>{{ $deposit->deposited_date->format('Y-m-d') }}</td>
                <td>{{ $deposit->status }}</td>
                
                <td>
                    @forelse ($deposit->files as $file)
                        @if(Str::endsWith($file->file_path, ['jpg','jpeg','png']))
                            <a href="{{ $file->file_url }}" target="_blank">
                                <img src="{{ $file->file_url }}" width="70" class="img-thumbnail mb-1">
                            </a>
                        @else
                            <a href="{{ $file->file_url }}" target="_blank" class="d-block">
                                📄 PDF File
                            </a>
                        @endif
                    @empty
                        <span class="text-muted">No files</span>
                    @endforelse
                </td>
                <td>
                    {{-- Mbao deposits are managed from the Mbao dashboard. --}}
                    @if($deposit->status == 'Pending' && !$deposit->isMbao())
                    <div class="pull-right">
                        <a href="{!! Route('delete-unsubmited-deposit', ['id' => $deposit->id, 'status' => 'Inactive']) !!}" 
                           class="btn btn-outline-danger btn-xs"
                           onclick="return confirm('Are you sure you want to delete all inventory data?')">
                           Delete <i class="icofont icofont-ui-delete"></i>
                        </a>
                      </div>
                      <a href='{!! Route('send-approve-deposit', ['id' => $deposit->id]) !!}' class='btn btn-outline-primary btn-xs'>Send To Stock</a>
                    @endif
                </td>

            </tr>
        @endforeach
        @if($deposits->isEmpty())
            <tr><td colspan="10" class="text-center text-muted py-4">No deposits found.</td></tr>
        @endif
        </tbody>
    </table>

    {{ $deposits->links() }}

</div>
</div>


{{-- ========================= NEW DEPOSIT MODAL ========================= --}}
<div class="modal fade" id="newModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">

            <form action="{{ route('bank-deposits.store') }}" method="POST" enctype="multipart/form-data">
                @csrf

                <div class="modal-header">
                    <h5 class="modal-title">Add Logistics Bank Deposit</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">

                    <div class="row">

                        <div class="col-md-6 mb-3">
                            <label>Bank Name</label>
                            <input type="text" name="bank_name" value="CRDB" readonly class="form-control">
                        </div>

                        <div class="col-md-6 mb-3">
                            <label>Deposit Amount</label>
                            <input type="number" step="0.01" name="deposited_amount" class="form-control" required>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label>Deposit Origin</label>
                            <input type="text" name="deposit_origin" class="form-control" list="depositDrivers" autocomplete="off" placeholder="Driver's name">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label>Deposited Date</label>
                            <input type="date" name="deposited_date" class="form-control">
                        </div>
                        
                        <div class="col-md-12 mb-3">
                            <label>Upload Slip(s)</label>
                            <input type="file" name="file_path[]" class="form-control" multiple accept="image/*,application/pdf" onchange="handleFiles(this.files)">
                        </div>

                        <div id="previewArea"></div>

                    </div>

                </div>

                <div class="modal-footer">
                    <button class="btn btn-success">Save Deposit</button>
                </div>

            </form>

        </div>
    </div>
</div>


</div>
</div>
</div>

@endsection


@push('scripts')
<script>
// Driver filter: search the names and tick one or more spellings.
(function () {
    const box = document.getElementById('driverPick');
    const btn = document.getElementById('driverPickBtn');
    const menu = box.querySelector('.driver-pick-menu');
    const search = document.getElementById('driverPickSearch');
    const empty = document.getElementById('driverPickEmpty');
    const rows = Array.from(box.querySelectorAll('.driver-pick-list label'));
    const tick = row => row.querySelector('input');

    function label() {
        const names = rows.filter(r => tick(r).checked).map(r => tick(r).value);
        btn.textContent = !names.length ? 'All drivers' : (names.length > 2 ? names.length + ' names selected' : names.join(', '));
        btn.title = names.join(', ');
    }
    function find() {
        const words = search.value.toLowerCase().split(/\s+/).filter(Boolean);
        rows.forEach(r => { r.hidden = !words.every(w => tick(r).value.toLowerCase().includes(w)); });
        empty.hidden = rows.some(r => !r.hidden);
    }
    function open(show) {
        menu.hidden = !show;
        btn.setAttribute('aria-expanded', show);
        if (show) { search.value = ''; find(); search.focus(); }
    }

    btn.addEventListener('click', () => open(menu.hidden));
    document.addEventListener('click', e => { if (!box.contains(e.target)) open(false); });
    box.addEventListener('keydown', e => {
        if (e.key === 'Escape') { open(false); btn.focus(); }
        // Enter in the search box must not send the form with nothing ticked.
        if (e.key === 'Enter' && e.target === search) {
            e.preventDefault();
            const shown = rows.filter(r => !r.hidden);
            if (shown.length === 1) { tick(shown[0]).checked = true; label(); }
        }
    });
    search.addEventListener('input', find);
    box.addEventListener('change', label);
    document.getElementById('driverPickAll').addEventListener('click', e => { e.preventDefault(); rows.forEach(r => { if (!r.hidden) tick(r).checked = true; }); label(); });
    document.getElementById('driverPickNone').addEventListener('click', e => { e.preventDefault(); rows.forEach(r => { tick(r).checked = false; }); label(); });
    label();
})();

let selectedFiles = [];

function handleFiles(files) {
    let previewArea = document.getElementById('previewArea');
    previewArea.innerHTML = "";

    selectedFiles = Array.from(files);

    selectedFiles.forEach((file, index) => {
        let box = document.createElement('div');
        box.classList.add('preview-box');

        let removeBtn = document.createElement('button');
        removeBtn.innerHTML = "x";
        removeBtn.classList.add('remove-btn');
        removeBtn.onclick = () => removeFile(index);
        box.appendChild(removeBtn);

        if (file.type.includes("image")) {
            let img = document.createElement('img');
            img.src = URL.createObjectURL(file);
            box.appendChild(img);
        } else {
            let p = document.createElement('p');
            p.innerHTML = "📄 " + file.name;
            p.style.fontWeight = "bold";
            box.appendChild(p);
        }

        previewArea.appendChild(box);
    });
}

function removeFile(index) {
    selectedFiles.splice(index, 1);

    let input = document.querySelector('input[name="file_path[]"]');
    let dt = new DataTransfer();

    selectedFiles.forEach(f => dt.items.add(f));
    input.files = dt.files;

    handleFiles(selectedFiles);
}
</script>
@endpush
