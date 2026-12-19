@extends('layouts.admin.master')
@section('title')
{{ucfirst(str_replace('-',' ',Route::currentRouteName()))}}
@endsection
@push('css')
<link rel="stylesheet" type="text/css" href="{{ asset('assets/css/date-picker.css') }}">
@endpush

@section('content')
  @php $stockPending = \App\Services\StockRequests::pendingFor($Branch->pluck('id')); @endphp
  @component('components.breadcrumb')
    @slot('breadcrumb_title')
      <h3>{{ucfirst(str_replace('-',' ',Route::currentRouteName()))}}</h3>
    @endslot

    @slot('breadcrumb_action_buttons')
    <li><button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#searchModal">Search <i class="icofont icofont-search-alt-1"></i></button></li>
      
        <!--<li><button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#newModal">New <i class="icofont icofont-plus-circle"></i></button></li>-->
  

    @endslot
    
    <li class="breadcrumb-item">{{ucfirst(explode('-', Route::currentRouteName())[0])}}</li>
    <li class="breadcrumb-item active">{{ucfirst(explode('-', Route::currentRouteName())[1])}}</li>
  @endcomponent
  
  <div class="container-fluid">
      <div class="row">
          <div class="col-sm-12">
          @if ($errors->any())
    <div class="alert alert-danger">
        <ul>
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

              <div class="card">

                  <div class="card-body">
                  @foreach ($errors->all() as $error)
                  <div class="alert alert-danger outline alert-dismissible fade show" role="alert">
                    <i class="icon-info-alt txt-danger"></i>
                        {{ $error }}
                    <button class="btn-close" type="button" data-bs-dismiss="alert" aria-label="Close" data-bs-original-title="" title=""></button>
                    </div>
                  @endforeach
                  
                  @if($message = Session::get('success'))
                    <div class="alert alert-success outline alert-dismissible fade show" role="alert">
                    <i class="icofont icofont-check-circled"></i>
                        {!! $message !!}
                    <button class="btn-close" type="button" data-bs-dismiss="alert" aria-label="Close" data-bs-original-title="" title=""></button>
                    </div>
                    <br />
					@endif

                    <p>
                      <div class="table-responsive">
                        @if(count($Branch)>0)
						<table class="table table-xs">
							<thead>
								<tr>
									<th scope="col">#</th>
									<th scope="col">product Name</th>
                                    <th scope="col">category</th>
                                    <th scope="col">store</th>
                                    <th scope="col">barcode</th>
                                    <th scope="col">quantity Recorded</th>
                                    <th scope="col">quantity Remained</th>
                                    @if(Auth::user()->hasFullAccess())
                                    <th scope="col">purchasing price</th>
                                    @endif
                                    <th scope="col">selling price</th>
                                    @if(Auth::user()->hasFullAccess())
                                    <th scope="col"> Expected profit/loss</th>
                                    @endif
                                    
                                    <th scope="col">Status</th>
                                    <th scope="col">Created By</th>
                                    <th scope="col">Action</th>
								</tr>
							</thead>
							<tbody>
                                @php $yardQty = $yardQty ?? \App\Services\ExcessGoods::yardQty(collect($Branch->items())->pluck('id')); @endphp
                                @foreach($Branch as $user)
			<tr>
									<th scope="row">{{$loop->index + 1}}.</th>
									<td><a href=""><small>{{strtoupper($user->product_name)}}</small></a></td>
                                    <td><a href=""><small>{{strtoupper($user->Category->name)}}</small></a></td>
                                    <td><a href=""><small>{{strtoupper($user->Store->name)}}</small></a></td>
                                    <td>{{$user->barcode}}</td>
                                    <td>{{number_format($user->qty, 2)}}</td>
                                    <td>{{number_format($user->qty_remained, 2)}}@if(($yardQty[$user->id] ?? 0) > 0)<br><span class="badge bg-warning text-dark" title="Imeuzwa na kulipiwa, mteja hajachukua (Excess)">+{{ (float) $yardQty[$user->id] }} iko yadi</span>@endif</td>
                                    @if(Auth::user()->hasFullAccess())
                                    <td>{{number_format($user->purchasing_price, 2)}}</td>
                                    @endif
                                    <td>{{number_format($user->selling_price, 2)}}</td>
                                    @if(Auth::user()->hasFullAccess())
                                    <td style="color: {{ ($user->qty * $user->selling_price) - ($user->qty * $user->purchasing_price)   < 0 ? 'red' : 'green' }};">
                                        {{ number_format(($user->qty * $user->selling_price) - ($user->qty * $user->purchasing_price), 2) }}
                                    </td>
                                    @endif

                                    <td>{{$user->status}}</td>
                                    
                                    <td>{{$user->user->first_name}}</td>
                                    <td>
                                    @if($user->status == 'Active')
                                    <!-- <div class="pull-left"> <a href='{!! Route('branch-status-update', ['id' => $user->id, 'status' => 'Inactive']) !!}' class='btn btn-outline-danger btn-xs'>Deactivate <i class="icofont icofont-ui-delete"></i></a> -->
                                    @if(isset($stockPending['edits'][$user->id]))
                                        <span class="badge bg-warning text-dark" title="Waiting for an admin / Inasubiri idhini">Edit waiting</span>
                                    @else
                                        <a class='btn btn-outline-info btn-xs'  data-bs-toggle="modal"  data-bs-target="#editqtyModal{{$user->id}}">Edit Product</a>
                                    @endif
                                    <a class='btn btn-outline-primary btn-xs'  data-bs-toggle="modal"  data-bs-target="#transferStore{{$user->id}}">Transfer</a>
                                    @if(isset($stockPending['transfers'][$user->id]))
                                        <br><span class="badge bg-warning text-dark mt-1" title="Waiting for an admin / Inasubiri idhini">Transfer waiting: {{ rtrim(rtrim(number_format($stockPending['transfers'][$user->id], 2), '0'), '.') }}</span>
                                    @endif
                                </div> 

                                    @else
                                    <div class="pull-left"> <a href='{!! Route('branch-status-update', ['id' => $user->id, 'status' => 'Active']) !!}' class='btn btn-outline-info btn-xs'>Activate <i class="icofont icofont-ui-delete"></i></a></div>  
                                    @endif
                                    
							</td>
                                   	</tr>
                                @endforeach
							</tbody>
						</table>
                        <br />
                        {{ $Branch->links() }}

                        @else 
                        <div class="alert alert-danger outline alert-dismissible fade show" role="alert">
                            <i class="icon-info-alt txt-danger"></i>
								No Records Found yet
                            <button class="btn-close" type="button" data-bs-dismiss="alert" aria-label="Close" ></button>
                       	</div>
                        @endif
					</div>
                      </p>
                  </div>
              </div>
          </div>
      </div>
  </div>

 <!-- NEW MODAL START -->
 <div class="modal fade" id="newModal" tabindex="-1" aria-hidden="true" style="display: none;">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">Produc Registration</h5>
                <button class="btn-close btn-close-white" type="button" data-bs-dismiss="modal" aria-label="Close" ></button>
            </div>
            <div class="modal-body">
                <form method="post" action="{{ Route('add-product') }}">
                    @csrf
                    <div class="row">
                    <div class="col-lg-4">
                        <div class="form-group">
                            <label class="col-form-label">Stock/Product</label>
                            <input class="form-control" type="text" required name="product_name" placeholder="Commodity Name...">
                        </div>
                    </div>

                    <div class="col-lg-4">
                        <div class="form-group">
                            <label class="col-form-label">Qnty</label>
                            <input class="form-control" type="number" required name="qty" value="1">
                        </div>
                    </div>
                    <div class="col-lg-4">
                        <div class="form-group">
                            <label class="col-form-label">Unit Of Measure</label>
                            <input class="form-control" type="text" required name="unit_of_measuer" value="">
                        </div>
                    </div>
                   
                    
                </div>

                <div class="row">
                    

                    <div class="col-lg-4">
                        <div class="form-group">
                            <label class="col-form-label">Purchasing Price</label>
                            <input class="form-control" type="text" required name="purchasing_price" placeholder="Purchasing Price...">
                        </div>
                    </div>

                    <div class="col-lg-4">
                        <div class="form-group">
                            <label class="col-form-label">Selling Price</label>
                            <input class="form-control" type="text" required name="selling_price" placeholder="Selling Price...">
                        </div>
                    </div>
                    <div class="col-lg-4">
                        <div class="form-group">
                            <label class="col-form-label">Store</label>
                            <select class="form-control" required name="store_id">
                            <option value="">--- Choose Store ---</option>  
                                        @foreach ($stores as $st)
                                    <option value='{{$st->id}}'>{{strtoupper($st->name)}} - {{strtoupper($st->physica_addres)}}</option>
                                    @endforeach
                            </select>
                        </div>
                    </div>
                    
                </div>

                <div class="row">
                    <div class="col-lg-4">
                        <div class="form-group">
                            <label class="col-form-label">Details</label>
                            <textarea class="form-control" name="description" rows="3" placeholder="Briefly describe the product..."></textarea>
                        </div>
                        
                    </div>
                    <div class="col-lg-4">
                        <div class="form-group">
                            <label class="col-form-label">Barcode</label>
                            <input class="form-control" type="text" required name="barcode" value="{{ $barcodeValue }}">
                        </div>
                    </div>
                    <div class="col-lg-4">
                        <div class="form-group">
                            <label class="col-form-label">Category</label>
                            <select class="form-control" required name="category">
                            <option value="">--- Choose Category ---</option>  
                                        @foreach ($Categories as $cat)
                                    <option value='{{$cat->id}}'>{{strtoupper($cat->name)}} </option>
                                    @endforeach
                            </select>
                        </div>
                    </div>
                   
                </div>

            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" type="button" data-bs-dismiss="modal" >Close</button>
                <button class="btn btn-primary" type="submit" >Confirm & Register</button>
                </form>
            </div>
        </div>
    </div>
    </div>

   <!-- SEARCH MODAL START -->
   <div class="modal fade" id="searchModal" tabindex="-1" aria-hidden="true" style="display: none;">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header  bg-primary text-white">
                <h5 class="modal-title">User Search</h5>
                <button class="btn-close btn-close-white" type="button" data-bs-dismiss="modal" aria-label="Close" ></button>
            </div>
            <div class="modal-body">
                <form method="post" action="{{ url()->current() }}">
                    @csrf

                    <div class="row">

                        <div class="col-lg-12">
                            <div class="form-group">
                            <label class="col-form-label">Search By Product Name</label><br>
                                <input class="form-control" type="text" value="{{ old('cname') }}" name ="cname" required >
                            </div>
                        </div>
                    </div>
                
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" type="button" data-bs-dismiss="modal" >Close</button>
                <button class="btn btn-primary" type="submit" >Search</button>
                </form>
            </div>
        </div>
    </div>
    </div>
 <!-- SEARCH MODAL END -->

  @push('scripts')
  <script src="{{ asset('assets/js/datepicker/date-picker/datepicker.js') }}"></script>
  <script src="{{ asset('assets/js/datepicker/date-picker/datepicker.en.js') }}"></script>
  <script src="{{ asset('assets/js/datepicker/date-picker/datepicker.custom.js') }}"></script>
  <script>
   
   
 </script>
  @endpush
@endsection

@foreach($Branch as $user)
<div class="modal fade" id="editqtyModal{{$user->id}}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title">Edit Details For Item : {{ strtoupper($user->product_name) }}</h5>
                <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="table-responsive">
                <form method="post" action="{{ Route('edit-item-product-details') }}">
                    @csrf
                    <input type="hidden" name="product_id" value="{{$user->id}}">
                    <input type="hidden" name="module" value="mbao">
                    @unless(Auth::user()->hasFullAccess())
                    <div class="alert alert-warning py-2">This is a request: an admin must approve it. Until then the product stays as it is and on sale. <br><small>Hili ni ombi: admin ataidhinisha. Mpaka hapo bidhaa inabaki ilivyo.</small></div>
                    @endunless
                    <div class="row">
                        <div class="col-lg-4">
                            <div class="form-group">
                                <label class="col-form-label">Stock/Product</label>
                                <input class="form-control" type="text" required name="product_name" value="{{ $user->product_name }}">
                            </div>
                        </div>
                        <div class="col-lg-4">
                            <div class="form-group">
                                <label class="col-form-label">Category</label>
                                <select class="form-control" required name="category">
                                    @foreach ($Categories as $cat)
                                        <option value="{{$cat->id}}" @selected($cat->id == $user->category)>{{strtoupper($cat->name)}}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-lg-4">
                            <div class="form-group">
                                <label class="col-form-label">Unit Of Measure</label>
                                <input class="form-control" type="text" required name="unit_of_measuer" value="{{ $user->unit_of_measuer }}">
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-lg-4">
                            <div class="form-group">
                                <label class="col-form-label">Purchasing Price</label>
                                <input class="form-control" type="number" step="any" min="0" required name="purchasing_price" value="{{ $user->purchasing_price }}">
                            </div>
                        </div>
                        <div class="col-lg-4">
                            <div class="form-group">
                                <label class="col-form-label">Selling Price</label>
                                <input class="form-control" type="number" step="any" min="0" required name="selling_price" value="{{ $user->selling_price }}">
                            </div>
                        </div>
                        <div class="col-lg-4">
                            <div class="form-group">
                                <label class="col-form-label">Stock in store now (count) <small class="text-muted">Idadi iliyopo stoo</small></label>
                                <input class="form-control" type="number" step="any" min="0" required name="stock" value="{{ (float) $user->qty_remained }}">
                                <i>System has: <b>{{ (float) $user->qty_remained }} {{ $user->unit_of_measuer }}</b>. Change it only if your count is different.</i>
                                @if(($yardQty[$user->id] ?? 0) > 0)
                                <br><i class="text-warning">Usihesabu <b>{{ (float) $yardQty[$user->id] }}</b> zilizouzwa ambazo mteja hajachukua (Excess). / Do not count {{ (float) $yardQty[$user->id] }} sold pieces still in the yard.</i>
                                @endif
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-lg-8">
                            <div class="form-group">
                                <label class="col-form-label">Reason For Edit <small class="text-muted">Sababu</small></label>
                                <textarea class="form-control" name="reason_for_editing" rows="2" required placeholder="Why the change? / Kwa nini?"></textarea>
                            </div>
                        </div>
                        <div class="col-lg-4">
                            <div class="form-group">
                                <label class="col-form-label">Barcode</label>
                                <input class="form-control" type="text" readonly value="{{ $user->barcode }}">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button class="btn btn-secondary" type="button" data-bs-dismiss="modal">Close</button>
                        <button class="btn btn-primary" type="submit">{{ Auth::user()->hasFullAccess() ? 'Save changes' : 'Send request / Tuma ombi' }}</button>
                    </div>
                </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endforeach

@foreach($Branch as $user)
<div class="modal fade" id="transferStore{{$user->id}}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title"> Transfer Item : {{ strtoupper($user->product_name) }} To new Store</h5>
                <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="table-responsive">
                <form method="post" action="{{ Route('transfer-item-product-details') }}">
                    @csrf
                    <input type="hidden" name="product_id" value="{{$user->id}}">
                    @unless(Auth::user()->hasFullAccess())
                    <div class="alert alert-warning py-2">This is a request: an admin must approve it. Nothing moves until then. <br><small>Hili ni ombi: mzigo hautahama mpaka admin aidhinishe.</small></div>
                    @endunless
                    <div class="row">
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label class="col-form-label">Send to store <small class="text-muted">Peleka stoo</small></label>
                                <select class="form-control" required name="new_store_id">
                                    <option value="">--- Choose Store ---</option>
                                    @foreach ($stores as $st)
                                        @if($st->id != $user->store_id)
                                        <option value="{{$st->id}}">{{strtoupper($st->name)}} - {{strtoupper($st->physica_addres)}}</option>
                                        @endif
                                    @endforeach
                                </select>
                                <i>From: <b>{{ optional($user->Store)->name }}</b></i>
                            </div>
                            <div class="form-group">
                                <label class="col-form-label">Quantity To Transfer <small class="text-muted">Idadi</small></label>
                                <input class="form-control" type="number" step="any" required name="qty" min="0.01" max="{{ (float) $user->qty_remained }}">
                                <i>In stock: <b>{{ (float) $user->qty_remained }} {{ $user->unit_of_measuer }}</b></i>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label class="col-form-label">Reason For Transfer <small class="text-muted">Sababu</small></label>
                                <textarea class="form-control" name="reason_for_transfer" rows="4" required placeholder="Why? / Kwa nini?"></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button class="btn btn-secondary" type="button" data-bs-dismiss="modal">Close</button>
                        <button class="btn btn-primary" type="submit">{{ Auth::user()->hasFullAccess() ? 'Transfer now' : 'Send request / Tuma ombi' }}</button>
                    </div>
                </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endforeach
