<?php

namespace App\Http\Controllers\Stock;

use App\Http\Controllers\Controller;
use App\Http\Livewire\SalesManagement\QuickSale;
use App\Models\Branch;
use App\Models\Category;
use App\Models\DayClosure;
use App\Models\Inventory;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\ProductTransferDetail;
use App\Models\Store;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class StoresController extends Controller
{
    // Products at or below this quantity are flagged as low stock.
    const LOW_STOCK = 10;

    public function get()
    {
        // Deactivated stores leave this list and appear under Archived stores.
        $query = Store::where('company_id', Auth::user()->company_id)->where('status', 'Active')->with('user')->orderBy('name');

        // Cashiers only see their own store.
        if (!Auth::user()->hasFullAccess()) {
            $query->whereKey(Store::currentId() ?? -1);
        }

        return $this->storesPage($query->get(), false);
    }

    // Archived (deactivated) stores - admins only; they can restore them here.
    public function archived()
    {
        abort_unless(Auth::user()->hasFullAccess(), 403);

        $stores = Store::where('company_id', Auth::user()->company_id)->where('status', '!=', 'Active')->with('user')->orderBy('name')->get();

        return $this->storesPage($stores, true);
    }

    private function storesPage($Branch, $archived)
    {
        $stats = $Branch->mapWithKeys(fn ($store) => [$store->id => $this->headlineStats($store)]);
        $archivedCount = Store::where('company_id', Auth::user()->company_id)->where('status', '!=', 'Active')->count();

        return view('admin.sales_management.stores-registration', compact('Branch', 'stats', 'archived', 'archivedCount'));
    }

    /**
     * Store details: stock position, products, stock received, transfers,
     * sales, unpaid balance, expenses, staff and End Day state.
     */
    public function show(Request $request, $id)
    {
        $store = Store::where('company_id', Auth::user()->company_id)->with('user')->findOrFail($id);

        // Cashiers can only open their own store.
        abort_unless(Auth::user()->hasFullAccess() || (int) Store::currentId() === (int) $store->id, 403);

        $stats = $this->headlineStats($store);

        // Products tab: search, category and stock-state filters.
        $products = Product::query()
            ->leftJoin('categories as c', 'c.id', '=', 'products.category')
            ->where('products.store_id', $store->id)
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where('products.product_name', 'like', '%'.$request->q.'%')->orWhere('products.barcode', 'like', '%'.$request->q.'%')))
            ->when($request->filled('category'), fn ($q) => $q->where('products.category', $request->category))
            ->when($request->input('stock') === 'low', fn ($q) => $q->where('products.qty_remained', '>', 0)->where('products.qty_remained', '<=', self::LOW_STOCK))
            ->when($request->input('stock') === 'out', fn ($q) => $q->where('products.qty_remained', '<=', 0))
            ->when($request->input('stock') === 'in', fn ($q) => $q->where('products.qty_remained', '>', 0))
            ->when($request->filled('status'), fn ($q) => $q->where('products.status', $request->status))
            ->select('products.*', 'c.name as category_name')
            ->orderBy('products.product_name')
            ->paginate(25)
            ->withQueryString();

        $categories = Category::whereIn('id', Product::where('store_id', $store->id)->distinct()->pluck('category'))->orderBy('name')->get(['id', 'name']);

        // Stock by category (value at selling price).
        $byCategory = DB::table('products as p')
            ->leftJoin('categories as c', 'c.id', '=', 'p.category')
            ->where('p.store_id', $store->id)
            ->where('p.status', 'Active')
            ->groupBy('c.name')
            ->orderByDesc('value')
            ->get([DB::raw("COALESCE(c.name, 'No category') as name"), DB::raw('COUNT(*) as products'), DB::raw('SUM(p.qty_remained) as qty'), DB::raw('SUM(p.qty_remained * p.selling_price) as value')]);

        $inventories = Inventory::where('store_id', $store->id)
            ->with('user')
            ->withCount('items')
            ->withSum('items', 'qty')
            ->addSelect(['items_cost' => DB::table('products_inventories as pi')
                ->whereColumn('pi.inventory_id', 'inventories.id')
                ->selectRaw('COALESCE(SUM(pi.qty * pi.purchasing_price), 0)')])
            ->orderByDesc('inventory_date')->orderByDesc('id')
            ->take(15)->get();

        $transfers = ProductTransferDetail::with(['product', 'store', 'store_from', 'user'])
            ->where(fn ($q) => $q->where('from_store', $store->id)->orWhere('to_store', $store->id))
            ->orderByDesc('date_transfared')
            ->take(20)->get();

        $recentInvoices = Invoice::with('customer')
            ->where('store_id', $store->id)
            ->orderByDesc('invoice_date')
            ->take(10)->get();

        $staff = User::where('office_location', $store->id)->orderBy('role')->orderBy('first_name')->get(['id', 'first_name', 'last_name', 'role', 'status', 'mobile']);

        return view('admin.sales_management.store-details', compact(
            'store', 'stats', 'products', 'categories', 'byCategory', 'inventories', 'transfers', 'recentInvoices', 'staff'
        ) + ['lowStock' => self::LOW_STOCK]);
    }

    public function register(Request $request)
    {
        abort_unless(Auth::user()->hasFullAccess(), 403);
        $request->validate(['name' => ['required', 'max:200'], 'physica_addres' => ['required', 'max:200']]);

        Store::create([
            'name'           => $request->name,
            'physica_addres' => $request->physica_addres,
            'company_id'     => intval(Auth::user()->company_id),
            'status'         => 'Active',
            'reg_at'         => date('Y-m-d H:i:s'),
            'reg_by'         => intval(Auth::user()->id),
        ]);

        return redirect()->route('stores-management')->with('success', 'Store <b>'.e(strtoupper($request->name)).'</b> registered successfully.');
    }

    public function updateStatus($id, $status)
    {
        abort_unless(Auth::user()->hasFullAccess(), 403);
        abort_unless(in_array($status, ['Active', 'Inactive'], true), 404);

        $store = Store::where('company_id', Auth::user()->company_id)->findOrFail($id);
        $store->status = $status;
        $store->save();

        $name = '<b>'.e(strtoupper($store->name)).'</b>';

        return $status === 'Active'
            ? redirect()->route('stores-management')->with('success', 'Store '.$name.' restored. It is back on the stores list.')
            : redirect()->route('stores-management')->with('success', 'Store '.$name.' deactivated and moved to <a href="'.route('stores-archived').'">Archived stores</a>.');
    }

    public function updateUserStatus(Request $request)
    {
        $User = Branch::find($request->id);
        $User->status    = $request->status;
        $User->save();
        return to_route('branches-management');
    }

    /**
     * Headline figures for one store, as used on the dashboard:
     * stock = qty_remained of Active products; sales = invoices dated in the
     * period + quick (walk-in) sales; unpaid = amount_remained on invoices.
     */
    private function headlineStats(Store $store)
    {
        $today = [Carbon::today()->startOfDay(), Carbon::today()->endOfDay()];
        $month = [Carbon::now()->startOfMonth(), Carbon::now()->endOfDay()];

        $products = Product::where('store_id', $store->id)->where('status', 'Active');

        $quick = fn ($range) => (float) DB::table('sales as s')
            ->join('products as p', 'p.id', '=', 's.product_id')
            ->where('p.store_id', $store->id)
            ->where('s.customer_id', QuickSale::WALK_IN_CUSTOMER)
            ->whereIn('s.status', QuickSale::SOLD_STATUSES)
            ->whereBetween('s.date_sold', $range)
            ->sum(DB::raw('s.selling_price * s.quantity'));

        $invoices = Invoice::where('store_id', $store->id);
        $invoiced = fn ($range) => (float) (clone $invoices)->whereBetween('invoice_date', $range)->sum('total_invoice_amount');

        $lock = DayClosure::activeLock($store->id);

        return [
            'products'      => (clone $products)->count(),
            'stock_qty'     => (float) (clone $products)->sum('qty_remained'),
            'stock_value'   => (float) (clone $products)->sum(DB::raw('selling_price * qty_remained')),
            'stock_cost'    => (float) (clone $products)->sum(DB::raw('purchasing_price * qty_remained')),
            'low_stock'     => (clone $products)->where('qty_remained', '>', 0)->where('qty_remained', '<=', self::LOW_STOCK)->count(),
            'out_of_stock'  => (clone $products)->where('qty_remained', '<=', 0)->count(),
            'sales_today'   => $invoiced($today) + $quick($today),
            'sales_month'   => $invoiced($month) + $quick($month),
            'quick_month'   => $quick($month),
            'unpaid'        => (float) (clone $invoices)->where('amount_remained', '>', 0)->sum('amount_remained'),
            'unpaid_count'  => (clone $invoices)->where('amount_remained', '>', 0)->count(),
            'customers'     => DB::table('customers')->where('store_id', $store->id)->count(),
            'staff'         => User::where('office_location', $store->id)->where('status', 'Active')->count(),
            'expenses_month'=> (float) DB::table('daily_expenses')->where('store_id', $store->id)->where('status', 'Active')->where('expense_date', '>=', Carbon::now()->startOfMonth()->toDateString())->sum('amount'),
            'deposits_month'=> (float) DB::table('bank_deposists')->where('store_id', $store->id)->where('deposited_date', '>=', Carbon::now()->startOfMonth())->sum('deposited_amount'),
            'day_closed'    => $lock ? ['at' => $lock->closed_at->format('H:i'), 'until' => $lock->locked_until->format('d M H:i')] : null,
        ];
    }
}
