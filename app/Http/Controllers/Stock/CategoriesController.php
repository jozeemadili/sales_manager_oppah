<?php

namespace App\Http\Controllers\Stock;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Expense;
use App\Models\Inventory;
use App\Models\Store;
use Illuminate\Http\Request;
use App\Models\Branch;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CategoriesController extends Controller
{
    // Active categories; ?archived=1 shows the deactivated ones (the archive).
    public function get(Request $request)
    {
        $archived = $request->boolean('archived');
        $company = Category::where('company_id', Auth::user()->company_id);

        $Branch = (clone $company)
            ->where('status', $archived ? '!=' : '=', 'Active')
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('admin.sales_management.categories-registration', [
            'Branch' => $Branch,
            'archived' => $archived,
            'activeCount' => (clone $company)->where('status', 'Active')->count(),
            'archivedCount' => (clone $company)->where('status', '!=', 'Active')->count(),
        ]);
    }

    // Deactivate (move to the archive) or restore a Mbao category. Admins only:
    // categories are shared by every store. An archived category is hidden
    // from the product forms; products already in it keep it.
    public function updateStatus(Request $request, $id)
    {
        abort_unless(Auth::user()->hasFullAccess(), 403, 'Only admins can archive or restore a category.');
        $data = $request->validate(['status' => ['required', 'in:Active,Inactive']]);

        $category = Category::where('company_id', Auth::user()->company_id)->findOrFail($id);
        $category->update(['status' => $data['status']]);

        $name = '<b>'.e(strtoupper($category->name)).'</b>';
        if ($data['status'] === 'Inactive') {
            return redirect()->route('categories-management')
                ->with('success', "Category $name moved to the archive. / Imehamishiwa kwenye kumbukumbu (archive).");
        }

        return redirect()->route('categories-management', ['archived' => 1])
            ->with('success', "Category $name restored. / Imerudishwa kwenye orodha.");
    }
    public function getInventories(Request $request)
    {
        $isAdmin = Auth::user()->hasFullAccess();

        // Cashiers: own store only. Admins: all stores, or one store from the filter.
        $Branch = Inventory::visibleToUser()
            ->with(['store', 'user'])
            ->when($isAdmin && $request->filled('store_id'), fn ($q) => $q->where('store_id', $request->store_id))
            ->orderBy('id', 'desc')
            ->paginate(10)
            ->withQueryString();

        $companyNames = Inventory::visibleToUser()->distinct()->orderBy('company_name')->pluck('company_name');
        $companystore = Store::where('company_id', Auth::user()->company_id)->where('status', 'Active')->orderBy('name')->get();

        return view('admin.sales_management.inventory-registration', [
            'Branch'       => $Branch,
            'companyNames' => $companyNames,
            'companystore' => $companystore,
            'currentStore' => Store::current(),
            'isAdmin'      => $isAdmin,
        ]);
    }

    public function getmySuppliers(Request $request)
    {
        $query = Inventory::visibleToUser();

        if ($request->filled('company_name')) {
            $query->where('company_name', 'LIKE', '%' . $request->company_name . '%');
        }

        // One row per supplier, with how many deliveries and when the last one came.
        $branches = $query->select('company_name')
                          ->selectRaw('COUNT(*) as deliveries, MAX(inventory_date) as last_delivery')
                          ->groupBy('company_name')
                          ->orderBy('company_name', 'asc')
                          ->paginate(10);

        $branches->appends($request->all());

        return view('admin.sales_management.my-suppliers', ['Branch' => $branches, 'currentStore' => Store::current(), 'isAdmin' => Auth::user()->hasFullAccess()]);
    }

    public function getExpensies()
    {
        $isAdmin = Auth::user()->hasFullAccess();

        // Expense types are shared by all stores; the amounts are per store
        // (expenses recorded on deliveries received by that store).
        $stores = Store::where('company_id', Auth::user()->company_id)
            ->when(!$isAdmin, fn ($q) => $q->whereKey(Store::currentId() ?? -1))
            ->orderBy('name')->get(['id', 'name']);

        $Branch = Expense::where('company_id', Auth::user()->company_id)->with('user')->orderBy('id', 'desc')->paginate(10);

        $used = DB::table('expenses_records as er')
            ->join('inventories as i', 'i.id', '=', 'er.inventory_id')
            ->whereIn('er.expense_id', $Branch->pluck('id'))
            ->whereIn('i.store_id', $stores->pluck('id'))
            ->groupBy('er.expense_id', 'i.store_id')
            ->get(['er.expense_id', 'i.store_id', DB::raw('SUM(er.amount_used) as total')])
            ->groupBy('expense_id')
            ->map(fn ($rows) => $rows->pluck('total', 'store_id'));

        return view('admin.sales_management.expensies-registration', ['Branch' => $Branch, 'stores' => $stores, 'used' => $used, 'isAdmin' => $isAdmin]);
    }

    public function updateExpenseStatus($id, $status)
    {
        abort_unless(Auth::user()->hasFullAccess(), 403);
        abort_unless(in_array($status, ['Active', 'Inactive'], true), 404);

        $expense = Expense::where('company_id', Auth::user()->company_id)->findOrFail($id);
        $expense->status = $status;
        $expense->save();

        return redirect()->back()->with('success', 'Expense <b>' . e(strtoupper($expense->e_name)) . '</b> is now ' . $status . '.');
    }

    public function register(Request $request)
    {   
        $user = Category::create(  
            [
                'name'                      => $request->name,
                'descr'                      => $request->descr,
                'company_id'                => intval(Auth::user()->company_id),
                'status'                    => 'Active',
                'reg_at'                    => date('Y-m-d H:i:s'),
                'reg_by'                    => intval(Auth::user()->id),
                
            ]);
            return redirect()->route('categories-management')->with('success', 'Category With name <b>'.strtoupper($request->name).' </b> Successfully Registered  : ');
    }
    public function registerInvetories(Request $request)
{
    // Cashiers can only receive stock into their own store.
    if (!Auth::user()->hasFullAccess()) {
        abort_unless(Store::currentId(), 403, 'Your account has no store. Ask an admin to assign one.');
        $request->merge(['store_id' => Store::currentId()]);
    }

    $request->validate([
        'company_name'   => 'required|string|max:255',
        'vihecle_no'     => ['required', 'string', 'max:50', 'regex:/^[A-Z0-9]+$/i'],
        'description'    => 'required|string',
        'inventory_date' => 'required|date',
        'store_id'       => 'required|integer',
    ], ['store_id.required' => 'Choose the store that is receiving this stock.']);

    $store = Store::where('company_id', Auth::user()->company_id)->findOrFail($request->store_id);

    // Avoid duplicates: check if this exact entry already exists
    $exists = Inventory::where('company_id', Auth::user()->company_id)
        ->where('company_name', $request->company_name)
        ->where('vihecle_no', $request->vihecle_no)
        ->where('inventory_date', $request->inventory_date)
        ->where('store_id', $store->id)
        ->exists();

    if ($exists) {
        return redirect()
            ->route('invetories-management')
            ->with('warning', 'This inventory entry already exists and was not added again.');
    }

    $inventory = Inventory::create([
        'company_name'    => $request->company_name,
        'vihecle_no'      => $request->vihecle_no,
        'description'     => $request->description,
        'inventory_date'  => $request->inventory_date,
        'company_id'      => intval(Auth::user()->company_id),
        'status'          => 'Active',
        'reg_at'          => now(),
        'reg_by'          => Auth::id(),
        'store_id'        => $store->id,
    ]);

    return redirect()
        ->route('inventory-preview', $inventory->id)
        ->with('success', 'Inventory from <b>' . e(strtoupper($request->company_name)) . '</b> registered for store <b>' . e(strtoupper($store->name)) . '</b>. Now add the products received.');
}

    public function registerExpenses(Request $request)
    {   
        abort_unless(Auth::user()->hasFullAccess(), 403);
        $request->validate(['e_name' => 'required|string|max:200']);

        $user = Expense::create(
            [
                'e_name'                      => $request->e_name,
                'to_be_used'                  => 'MBAO',
                'company_id'                => intval(Auth::user()->company_id),
                'status'                    => 'Active',
                'reg_date'                    => date('Y-m-d H:i:s'),
                'reg_by'                    => intval(Auth::user()->id),
                
            ]);
            return redirect()->route('expenses-management')->with('success', 'expenses  <b>'.strtoupper($request->e_name).' </b> Successfully Registered  : ');
    }
    public function updateUserStatus(Request $request)
    {
        $User = Branch::find($request->id);
        $User->status    = $request->status;
        $User->save();
        return to_route('branches-management');
    }
}
