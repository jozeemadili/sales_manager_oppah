<?php

namespace App\Http\Controllers\Stock;

use App\Http\Controllers\Controller;
use App\Models\DailyExpense;
use App\Models\DailyExpenseType;
use App\Models\Store;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Mbao daily (running) expenses — separate from inventory expenses.
 */
class DailyExpensesController extends Controller
{
    // Overridden by the Hardware version (Tuli\TuliDailyExpensesController).
    protected $expenseModel = DailyExpense::class;
    protected $typeModel = DailyExpenseType::class;
    protected $role = 'Mbao';
    protected $routes = [
        'index' => 'daily-expenses',
        'store' => 'daily-expenses-store',
        'update' => 'daily-expenses-update',
        'delete' => 'daily-expenses-delete',
        'types' => 'daily-expense-types-store',
    ];
    protected $moduleLabel = 'Mbao';

    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            $user = Auth::user();
            abort_unless($user->role === $this->role || $user->hasFullAccess(), 403);

            return $next($request);
        });
    }

    public function index(Request $request)
    {
        $user = Auth::user();

        $from = $request->filled('from') ? Carbon::parse($request->from)->startOfDay() : Carbon::now()->startOfMonth();
        $to = $request->filled('to') ? Carbon::parse($request->to)->endOfDay() : Carbon::now()->endOfDay();
        $store = $this->mainStore();
        $storeId = $store->id;
        // One or several expense types (type_id[]); an old single type_id link still works.
        $typeIds = array_values(array_filter(array_map('strval', (array) $request->input('type_id', [])), 'ctype_digit'));

        $query = $this->expenseModel::active()
            ->with(['type', 'store', 'user'])
            ->where('company_id', $user->company_id)
            ->whereBetween('expense_date', [$from->toDateString(), $to->toDateString()])
            ->when($storeId !== 'all', fn ($q) => $q->where('store_id', $storeId))
            ->when(count($typeIds), fn ($q) => $q->whereIn('expense_type_id', $typeIds));

        $total = (clone $query)->sum('amount');

        // One card per day in the period; clicking a card lists that day's entries.
        $days = (clone $query)
            ->orderByDesc('expense_date')
            ->orderBy('created_at')
            ->get()
            ->groupBy(fn ($expense) => $expense->expense_date->toDateString());

        $expenses = $query->orderByDesc('expense_date')->orderByDesc('id')->paginate(20)->withQueryString();

        return view('admin.sales_management.daily-expenses', [
            'expenses' => $expenses,
            'days' => $days,
            'total' => $total,
            'types' => $this->typeModel::where('company_id', $user->company_id)->where('status', 'Active')->orderBy('name')->get(),
            'store' => $store,
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'storeId' => $storeId,
            'typeIds' => $typeIds,
            // Where the money went: total per expense type for the period.
            'byType' => (clone $query)->reorder()->setEagerLoads([])->groupBy('expense_type_id')
                ->get(['expense_type_id', \DB::raw('SUM(amount) as total'), \DB::raw('COUNT(*) as entries')])
                ->map(fn ($r) => (object) ['id' => $r->expense_type_id, 'name' => optional($this->typeModel::find($r->expense_type_id))->name, 'total' => (float) $r->total, 'entries' => $r->entries])
                ->sortByDesc('total')->values(),
            'todayTotal' => (float) $this->expenseModel::active()
                ->where('company_id', $user->company_id)
                ->where('store_id', $storeId)
                ->where('expense_date', Carbon::today()->toDateString())
                ->when(count($typeIds), fn ($q) => $q->whereIn('expense_type_id', $typeIds))
                ->sum('amount'),
            'periodDays' => $from->copy()->startOfDay()->diffInDays($to->copy()->startOfDay()) + 1,
            // Every type ever used (incl. inactive ones) so old entries can still be filtered.
            'filterTypes' => $this->typeModel::where('company_id', $user->company_id)->orderBy('name')->get(),
            'minDate' => $this->minDate()->toDateString(),
            'r' => $this->routes,
            'moduleLabel' => $this->moduleLabel,
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        $this->expenseModel::create($data + [
            'company_id' => Auth::user()->company_id,
            'recorded_by' => Auth::user()->id,
            'status' => 'Active',
        ]);

        return back()->with('success', 'Daily expense recorded successfully.');
    }

    public function update(Request $request, $id)
    {
        $expense = $this->findChangeable($id);

        $expense->update($this->validated($request));

        return back()->with('success', 'Daily expense updated successfully.');
    }

    public function destroy($id)
    {
        $expense = $this->findChangeable($id);

        // Soft delete: keep the row for the audit trail.
        $expense->update(['status' => 'Deleted']);

        return back()->with('success', 'Daily expense deleted.');
    }

    public function storeType(Request $request)
    {
        $request->validate(['name' => ['required', 'string', 'max:200']]);

        $this->typeModel::firstOrCreate(
            ['name' => trim($request->name), 'company_id' => Auth::user()->company_id],
            ['status' => 'Active', 'created_by' => Auth::user()->id]
        );

        return back()->with('success', 'Expense type <b>'.e(strtoupper($request->name)).'</b> added.');
    }

    private function validated(Request $request)
    {
        $user = Auth::user();

        $data = $request->validate([
            'expense_type_id' => ['required', 'integer', 'exists:'.(new $this->typeModel)->getTable().',id'],
            'amount' => ['required', 'numeric', 'min:1'],
            'expense_date' => ['required', 'date', 'before_or_equal:today', 'after_or_equal:'.$this->minDate()->toDateString()],
            'description' => ['nullable', 'string', 'max:500'],
        ], [
            'expense_date.after_or_equal' => 'You can only record expenses for the last '.DailyExpense::BACKDATE_DAYS.' days.',
            'expense_date.before_or_equal' => 'The expense date cannot be in the future.',
        ]);

        // Recorded against the user's current store.
        $data['store_id'] = $this->mainStore()->id;

        return $data;
    }

    // Expenses belong to the user's current store (own store for cashiers,
    // the switcher's store for admins).
    protected function mainStore()
    {
        $store = Store::current();
        abort_unless($store, 403, 'You have no store assigned. Ask an admin to assign your store.');

        return $store;
    }

    private function minDate()
    {
        return Auth::user()->hasFullAccess()
            ? Carbon::create(2000, 1, 1)
            : Carbon::today()->subDays(DailyExpense::BACKDATE_DAYS);
    }

    private function findChangeable($id)
    {
        $expense = $this->expenseModel::active()
            ->where('company_id', Auth::user()->company_id)
            ->where('store_id', $this->mainStore()->id)
            ->findOrFail($id);

        abort_unless($expense->canBeChangedBy(Auth::user()), 403, 'You can only change your own entries, and only before End Day closes that day. / Unaweza kubadilisha zako tu, kabla siku haijafungwa.');

        return $expense;
    }
}
