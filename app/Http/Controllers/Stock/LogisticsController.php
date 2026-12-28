<?php

namespace App\Http\Controllers\Stock;


use App\Models\User;
use App\Models\OurTruck;
use App\Models\TrucksDriver;
use App\Models\TrucksRoute;
use App\Models\Expense;
use App\Models\ExpensesRecordsTruck;
use App\Models\RoutePlan;
use App\Models\BankDeposist;
use App\Models\Company;
use App\Models\BankDepositFile;
use App\Models\TripLocation;



use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade\Pdf;
use App\TIRAClient\Scripts\Classes\Utils;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class LogisticsController extends Controller
{
    //
    public function get()
    {
            $User = User::where('status','Active')->where('role','Driver')->orderBy('id','desc')->get();
            $OurTruck = OurTruck::orderBy('id','desc')->paginate(10);
        
           return view('admin.sales_management.car-driver',['OurTruck' => $OurTruck,'User'=>$User]);
    }

    public function download($id) 
    {
        $TrucksRoute = TrucksRoute::find($id);
        if (!$TrucksRoute) {
            return response()->json(['responseCode' => '404', 'message' => 'Truck Route not found.']);
        }
    
        $ExpensesRecord = ExpensesRecordsTruck::where('route_id', $id)->orderBy('id', 'desc')->get();
        $RoutePlan = RoutePlan::where('route_id', $id)->orderBy('id', 'desc')->get();
    
        // Optional QR code generation
        $Utils = new Utils();  
        $qrcode = $Utils->getQrcode("https://oppah01.co.tz/l/{$id}", 50, 'svg');
        $svgContent = $Utils->svgToBase64($qrcode);

        $currentYear = Carbon::now()->year;
        $currentMonth = Carbon::now()->month;

       
        $trucksRoutes = TrucksRoute::with(['routePlans', 'expensesRecords'])
        ->where('truck_id', $TrucksRoute->truck_id)
       ->whereYear('route_date', $currentYear)
        ->whereMonth('route_date', $currentMonth)
        ->get();

            // Calculate totals
            $totalTransportFee = $trucksRoutes->sum('total_fee');
            $totalRouteFuel = $trucksRoutes->flatMap(fn($route) => $route->routePlans)->sum('amount_tsh');
            $totalExpenses = $trucksRoutes->flatMap(fn($route) => $route->expensesRecords)->sum('amount_used');

            $balanceRemainingMonth = $totalTransportFee - $totalRouteFuel - $totalExpenses;
    
        // Load PDF view with truck route data
        $pdf = Pdf::loadView('admin.sales_management.invoice-download-ledger', [
            'TrucksRoute' => $TrucksRoute,
            'ExpensesRecord' => $ExpensesRecord,
            'RoutePlan' => $RoutePlan,
            'qrcode' => $svgContent,
            'balanceRemainingMonth' => $balanceRemainingMonth
        ]);
        // Load PDF view with truck route data
        // $pdf = View('admin.sales_management.invoice-download-ledger', [
        //     'TrucksRoute' => $TrucksRoute,
        //     'ExpensesRecord' => $ExpensesRecord,
        //     'RoutePlan' => $RoutePlan,
        //     'qrcode' => $svgContent
        // ]);

        // return $pdf;

    
        return $pdf->download('truck-route-' . $TrucksRoute->id . '.pdf');
        // return View('truck-route-' . $TrucksRoute->id . '.pdf');

    }
    
     // return View('admin.sales_management.invoice-download', ['quotation' => $Invoice]);
            // return $pdf;
    public function getTriproutes()
    {
        if (Auth::user()->hasFullAccess()) {
            // Admin sees all trucks
            $OurTruck = OurTruck::orderBy('id', 'desc')->get();
        } 
        elseif (Auth::user()->role == 'Driver') {
            // Driver sees only their assigned truck(s)
            $OurTruck = OurTruck::where('driver_id', Auth::user()->id)
                                ->orderBy('id', 'desc')
                                ->get();
        } 
        else {
            // Optional: handle other roles (e.g., Manager, Mechanic)
            $OurTruck = collect(); // empty collection to avoid errors
        }
    
        $TrucksRoute = TrucksRoute::orderBy('id', 'desc')->paginate(10);
        $trip_no = self::generateTripNoAjax();
    
        return view('admin.sales_management.trip-routes', [
            'TrucksRoute' => $TrucksRoute,
            'OurTruck'    => $OurTruck,
            'trip_no'     => $trip_no
        ]);
    }

    /** Tab and filters of the Bank Deposits page: [query, type, picked names, month]. */
    private function depositFilters(Request $request)
    {
        // Type tab: Logistics (default, this page lives under Logistics), Mbao
        // (deposits made from the Mbao dashboard) or All.
        $type = in_array($request->input('type'), ['logistics', 'mbao', 'all'], true) ? $request->input('type') : 'logistics';

        // Filters: driver, month, deposit date range, bank and account (lists from
        // the distinct values in the table; bank names compared case-insensitively).
        // The driver's name is typed by hand in deposit_origin, so one driver has
        // several spellings: any number of names can be picked together.
        $picked = collect((array) $request->input('drivers'))
            ->filter(fn ($name) => is_string($name))
            ->map(fn ($name) => mb_strtolower(trim($name)))->filter()->unique()->values();
        $month = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $request->input('month')) ? $request->input('month') : null;
        $monthStart = $month ? Carbon::createFromFormat('Y-m-d', $month.'-01')->startOfDay() : null;

        $filtered = BankDeposist::query()
            ->when($picked->isNotEmpty(), fn ($q) => $q->whereIn(DB::raw('LOWER(TRIM(deposit_origin))'), $picked->all()))
            ->when($monthStart, fn ($q) => $q->whereBetween('deposited_date', [$monthStart, $monthStart->copy()->endOfMonth()]))
            ->when($request->filled('from'), fn ($q) => $q->where('deposited_date', '>=', Carbon::parse($request->from)->startOfDay()))
            ->when($request->filled('to'), fn ($q) => $q->where('deposited_date', '<=', Carbon::parse($request->to)->endOfDay()))
            ->when($request->filled('bank'), fn ($q) => $q->whereRaw('UPPER(TRIM(bank_name)) = ?', [strtoupper(trim($request->bank))]))
            ->when($request->filled('account'), fn ($q) => $q->where('account_number', $request->account));

        return [$filtered, $type, $picked, $month];
    }

    private function depositsOfType($query, $type)
    {
        return $query->when($type === 'logistics', fn ($q) => $q->logistics())
            ->when($type === 'mbao', fn ($q) => $q->mbao());
    }

    /** Long PDF lists need more than the usual 128M (about 0.4 MB a row). */
    private function allowLargePdf()
    {
        $limit = trim(ini_get('memory_limit'));
        if (preg_match('/^\d+M$/i', $limit) && (int) $limit < 512) {
            ini_set('memory_limit', '512M');
        }
        set_time_limit(120);
    }

    /** Printable report (PDF) of every deposit matching the page's filters. */
    public function printBankDeposits(Request $request)
    {
        $this->allowLargePdf();
        [$filtered, $type, $picked, $month] = $this->depositFilters($request);

        $deposits = $this->depositsOfType($filtered, $type)->withCount('files')
            ->orderBy('deposited_date')->orderBy('id')->get();

        // Total per name; Mbao deposits have a new "origin" every day, so not for them.
        $byName = $type !== 'logistics' ? collect() : $deposits
            ->groupBy(fn ($d) => mb_strtolower(trim($d->deposit_origin)))
            ->map(fn ($rows) => [
                'name' => trim($rows->first()->deposit_origin) ?: '(no name)',
                'count' => $rows->count(),
                'total' => $rows->sum('deposited_amount'),
            ])->sortByDesc('total')->values();

        $date = fn ($v) => Carbon::parse($v)->format('d M Y');
        $period = match (true) {
            (bool) $month => Carbon::createFromFormat('Y-m-d', $month.'-01')->format('F Y'),
            $request->filled('from') && $request->filled('to') => $date($request->from).' - '.$date($request->to),
            $request->filled('from') => 'From '.$date($request->from),
            $request->filled('to') => 'Up to '.$date($request->to),
            default => 'All dates',
        };

        return Pdf::setOption(['isFontSubsettingEnabled' => true])
            ->loadView('admin.sales_management.bank-deposits-pdf', [
                'deposits' => $deposits,
                'byName' => $byName,
                'type' => $type,
                'names' => $picked->isEmpty() ? null : ($byName->isNotEmpty() ? $byName->pluck('name') : $picked)->implode(', '),
                'period' => $period,
                'bank' => $request->input('bank'),
                'account' => $request->input('account'),
                'company' => Company::find(Auth::user()->company_id),
            ])
            ->stream('bank_deposits_'.now()->format('Ymd_Hi').'.pdf');
    }

    public function getBankDeposit(Request $request)
    {
        [$filtered, $type, $picked, $month] = $this->depositFilters($request);

        $typeTotals = [
            'logistics' => (clone $filtered)->logistics()->sum('deposited_amount'),
            'mbao' => (clone $filtered)->mbao()->sum('deposited_amount'),
        ];
        $typeTotals['all'] = (clone $filtered)->sum('deposited_amount');

        $query = $this->depositsOfType((clone $filtered)->with('files'), $type);

        $totalDeposits = $typeTotals[$type];
        $deposits = $query->orderBy('id', 'desc')->paginate(10)->withQueryString();

        $banks = BankDeposist::whereNotNull('bank_name')->where('bank_name', '!=', '')
            ->selectRaw('DISTINCT UPPER(TRIM(bank_name)) as bank')->orderBy('bank')->pluck('bank');
        $accounts = BankDeposist::whereNotNull('account_number')->where('account_number', '!=', '')
            ->when($request->filled('bank'), fn ($q) => $q->whereRaw('UPPER(TRIM(bank_name)) = ?', [strtoupper(trim($request->bank))]))
            ->distinct()->orderBy('account_number')->pluck('account_number');
        // Names already used on logistics deposits, once each whatever the case.
        $drivers = BankDeposist::logistics()->where('deposit_origin', '!=', '')
            ->distinct()->pluck('deposit_origin')
            ->map(fn ($name) => trim($name))->filter()
            ->unique(fn ($name) => mb_strtolower($name))
            ->sortBy(fn ($name) => mb_strtolower($name))->values();
        $months = BankDeposist::whereNotNull('deposited_date')
            ->selectRaw("DISTINCT DATE_FORMAT(deposited_date, '%Y-%m') as month")->orderByDesc('month')->pluck('month');

        return view('admin.sales_management.bank-deposot-preview', [
            'deposits' => $deposits,
            'totalDeposits' => $totalDeposits,
            'banks' => $banks,
            'accounts' => $accounts,
            'drivers' => $drivers,
            'picked' => $picked->all(),
            'months' => $months,
            'month' => $month,
            'type' => $type,
            'typeTotals' => $typeTotals,
        ]);
    }

    
    // public function storeBankDeposit()
    // {
    // }

    public function storeBankDeposit(Request $request)
    {
        $request->validate([
            'bank_name'        => 'required|string|max:255',
            'deposited_amount' => 'required|numeric|min:1',
            'deposit_origin'   => 'nullable|string|max:255',
            'file_path.*'      => 'nullable|file|mimes:jpg,jpeg,png,pdf',
        ]);
    
        // create deposit
        $deposit = BankDeposist::create([
            'bank_name'        => $request->bank_name,
            'deposited_amount' => $request->deposited_amount,
            'deposited_by'     => auth()->id(),
            'status'           => 'Pending',
            'deposited_date'   => $request->deposited_date,
            'deposit_origin'   => $request->deposit_origin,
            'source'           => BankDeposist::SOURCE_LOGISTICS,
            'created_at'       => now(),
        ]);
    
        // ✔ save multiple files
        if ($request->hasFile('file_path')) {
            foreach ($request->file('file_path') as $file) {
                // $path = $file->store('bank_deposits');
                $path = $file->store('bank_deposits', 'public');
    
                $deposit->files()->create([
                    'file_path' => $path,
                ]);
            }
        }
    
        return back()->with('success', 'Bank deposit added successfully!');
    }
    

    
    
    private function generateTripNo()
        {
            $currentMonth = strtoupper(Carbon::now()->format('M')); // e.g. NOV
            $prefix = 'OPPA';

            // Get the last trip this month
            $lastTrip = TrucksRoute::whereMonth('created_date', Carbon::now()->month)
                        ->whereYear('created_date', Carbon::now()->year)
                        ->orderBy('id', 'desc')
                        ->first();

            // Determine next sequence number
            if ($lastTrip && preg_match('/OPPA(\d{3})' . $currentMonth . '/', $lastTrip->trip_no, $matches)) {
                $lastNumber = (int)$matches[1];
                $nextNumber = str_pad($lastNumber + 1, 3, '0', STR_PAD_LEFT);
            } else {
                $nextNumber = '001';
            }

            return $prefix . $nextNumber . $currentMonth; // e.g. OPPA001NOV
        }
    public function generateTripNoAjax()
    {
        $currentMonth = strtoupper(Carbon::now()->format('M')); // e.g. NOV
        $prefix = 'OPPA';

        // Find last trip for this month
        $lastTrip = TrucksRoute::whereMonth('created_date', Carbon::now()->month)
                    ->whereYear('created_date', Carbon::now()->year)
                    ->orderBy('id', 'desc')
                    ->first();

        if ($lastTrip && preg_match('/OPPA(\d{3})' . $currentMonth . '/', $lastTrip->trip_no, $matches)) {
            $lastNumber = (int)$matches[1];
            $nextNumber = str_pad($lastNumber + 1, 3, '0', STR_PAD_LEFT);
        } else {
            $nextNumber = '001';
        }

        $trip_no = $prefix . $nextNumber . $currentMonth;

        return response()->json(['trip_no' => $trip_no]);
    }

    public function saveTriproutes(Request $request)
    {
        // Validate input
        $request->validate([
            'route_date' => 'required|date',
            'going_customer' => 'required|string',
            'return_customer' => 'nullable|string',
            'going_transport_fee' => 'nullable|numeric',
            'return_transport_fee' => 'nullable|numeric',
            'total_fee' => 'nullable|numeric',
            'truck_id' => 'required|integer|exists:our_trucks,id',
        ]);
    
        // Auto-generate Trip No
        $trip_no = $this->generateTripNo();
        // Check for duplicates
            $duplicate = TrucksRoute::where('route_date', $request->route_date)
            ->where('going_customer', $request->going_customer)
            ->where('return_customer', $request->return_customer)
            ->where('going_transport_fee', $request->going_transport_fee)
            ->where('return_transport_fee', $request->return_transport_fee)
            ->where('truck_id', $request->truck_id)
            ->first();

        if ($duplicate) {
            return redirect()->back()->with('error', 'Duplicate entry detected. This truck route already exists!');
        }

    
        // Save new Truck Route (explicit style)
        $route = TrucksRoute::create([
            'route_date'             => $request->route_date,
            'trip_no'                => $trip_no,
            'going_customer'         => $request->going_customer,
            'return_customer'        => $request->return_customer,
            'going_transport_fee'    => $request->going_transport_fee,
            'return_transport_fee'   => $request->return_transport_fee,
            // 'total_fee'              => $request->total_fee,
            'created_by'             => Auth::user()->id,
            'created_date'           => Carbon::now(),
            'truck_id'               => $request->truck_id,
            'status'                 => 'Pending',
        ]);
    
        // return redirect()->back()->with('success', 'Truck route added successfully! Trip No: ' . $trip_no);
        TripLocation::fromRequest($request, $route->id, 'trip_created', $route->id);
        return redirect()->route('route-preview', ['id' => $route->id])->with('success', 'Truck route saved successfully!');
    }
    public function saveTruck(Request $request)
    {
        $request->validate([
            'plate_no' => 'required|string|max:255|unique:our_trucks,plate_no',
            'driver_id' => 'required|exists:users,id',
        ]);

        // 1. Save the truck
        $truck = OurTruck::create([
            'plate_no' => $request->plate_no,
            'driver_id' => $request->driver_id, // main driver
            'created_by' => Auth::id(),         // who created the truck
        ]);

        // 2. Save truck-driver assignment in TrucksDriver
        TrucksDriver::create([
            'driver_id' => $request->driver_id,
            'car_id' => $truck->id,
            'status' => 'active',
            'created_by' => Auth::id(),
        ]);

        return redirect()->back()->with('success', 'Truck registered successfully!');
    }
    
   
    public function getTriproutesReports(Request $request)
    {
        $truckId = $request->input('truck_id');
        $month = $request->input('month');

        // Determine trucks based on route
        if ($request->route()->getName() == 'truck-ejy') {
            $truckId = 3;
            $trucks = OurTruck::where('id', 3)->get();
        } elseif ($request->route()->getName() == 'truck-erw') {
            $truckId = 5;
            $trucks = OurTruck::where('id', 5)->get();
        } else {
            // Exclude trucks 3 and 5
            $trucks = OurTruck::whereNotIn('id', [3, 5])->get();
        }

        $query = TrucksRoute::with(['routePlans', 'expensesRecords', 'our_truck.driver']);

        if ($truckId) {
            // Filter by selected truck
            $query->where('truck_id', $truckId);
        } else {
            // On the general report, exclude routes for trucks 3 and 5
            $query->whereNotIn('truck_id', [3, 5]);
        }

        if ($month) {
            $query->whereYear('route_date', substr($month, 0, 4))
                  ->whereMonth('route_date', substr($month, 5, 2));
        }

        $TrucksRoutes = $query->get();

        $totalTransportFee = $TrucksRoutes->sum('total_fee');
        $totalRouteFuel = $TrucksRoutes->flatMap(function ($route) {
            return $route->routePlans;
        })->sum('amount_tsh');

        $totalExpenses = $TrucksRoutes->flatMap(function ($route) {
            return $route->expensesRecords;
        })->sum('amount_used');

        $balanceRemaining = $totalTransportFee - $totalRouteFuel - $totalExpenses;

        // ?print=1: the same results as a PDF.
        if ($request->boolean('print')) {
            $this->allowLargePdf();
            $trips = $TrucksRoutes->sortBy([['route_date', 'asc'], ['id', 'asc']])->values()->map(function ($route) {
                $fuel = $route->routePlans->sum('amount_tsh');
                $expenses = $route->expensesRecords->sum('amount_used');

                return [
                    'trip_no' => $route->trip_no,
                    'date' => Carbon::parse($route->route_date)->format('d M Y'),
                    'truck_id' => $route->truck_id,
                    'plate' => $route->our_truck->plate_no ?? 'N/A',
                    'driver' => $route->our_truck->driver->first_name ?? 'N/A',
                    'going' => $route->going_customer,
                    'return' => $route->return_customer,
                    'fee' => (float) $route->total_fee,
                    'fuel' => $fuel,
                    'expenses' => $expenses,
                    'balance' => $route->total_fee - $fuel - $expenses,
                ];
            });
            $truck = $truckId ? OurTruck::with('driver')->find($truckId) : null;

            return Pdf::setOption(['isFontSubsettingEnabled' => true])
                ->loadView('admin.sales_management.truck-reports-pdf', [
                    'trips' => $trips,
                    'byTruck' => $trips->groupBy('truck_id')->sortBy(fn ($rows) => $rows->first()['plate']),
                    'totals' => ['fee' => $totalTransportFee, 'fuel' => $totalRouteFuel, 'expenses' => $totalExpenses, 'balance' => $balanceRemaining],
                    'truckName' => $truck ? $truck->plate_no.' - '.($truck->driver->first_name ?? 'N/A') : 'All Trucks',
                    'monthName' => $month ? Carbon::parse(substr($month, 0, 7).'-01')->format('F Y') : 'Any Month',
                    'company' => Company::find(Auth::user()->company_id),
                ])
                ->setPaper('a4', 'landscape')
                ->stream('truck_routes_'.now()->format('Ymd_Hi').'.pdf');
        }

        return view('admin.sales_management.truck-reports', [
            'TrucksRoutes' => $TrucksRoutes,
            'totalTransportFee' => $totalTransportFee,
            'totalRouteFuel' => $totalRouteFuel,
            'totalExpenses' => $totalExpenses,
            'balanceRemaining' => $balanceRemaining,
            'trucks' => $trucks,
            'selectedTruck' => $truckId,
            'selectedMonth' => $month,
        ]);
    }

    

    public function RoutePreview($id) 
    {
        $TrucksRoute = TrucksRoute::find($id);
        $ExpensesRecord = ExpensesRecordsTruck::where('route_id',$id)->orderBy('id','desc')->get();
        $Expense = Expense::where('company_id',Auth::user()->company_id)->where('status','Active')->where('to_be_used','GARI')->orderBy('id','desc')->get();
        $RoutePlan = RoutePlan::where('route_id',$id)->orderBy('id','desc')->get();

        $currentYear = Carbon::now()->year;
        $currentMonth = Carbon::now()->month;

       
        $trucksRoutes = TrucksRoute::with(['routePlans', 'expensesRecords'])
        ->where('truck_id', $TrucksRoute->truck_id)
       ->whereYear('route_date', $currentYear)
        ->whereMonth('route_date', $currentMonth)
        ->get();

            // Calculate totals
            $totalTransportFee = $trucksRoutes->sum('total_fee');
            $totalRouteFuel = $trucksRoutes->flatMap(fn($route) => $route->routePlans)->sum('amount_tsh');
            $totalExpenses = $trucksRoutes->flatMap(fn($route) => $route->expensesRecords)->sum('amount_used');

            $balanceRemainingMonth = $totalTransportFee - $totalRouteFuel - $totalExpenses;
           
            
        return view('admin.sales_management.routes-preview',['TrucksRoute' => $TrucksRoute,'Expense'=>$Expense, 'ExpensesRecord'=>$ExpensesRecord,'RoutePlan'=>$RoutePlan,'balanceRemainingMonth'=>$balanceRemainingMonth]);
    }
    public static function getUserNameById($userId)
    {
        $user = User::find($userId);
        return $user ? $user->first_name : 'Unassigned';
    }
    public function registerNewExpensesTruck(Request $request)
    {   
		 // Check for duplicates based on expense_id and inventory_id
    $existingRecord = ExpensesRecordsTruck::where('expense_id', $request->expense_id)
        ->where('route_id', $request->inventory_id)
        ->first();

    if ($existingRecord) {
        return redirect()->back()->with('error', 'Duplicate expense record already exists for this inventory and expense type.');
    }
        $user = ExpensesRecordsTruck::create(   
            [
                'expense_id'          => $request->expense_id,
                'amount_used'          => $request->amount_used,
                'desr'                 => $request->desr,
                'company_id'            => intval(Auth::user()->company_id),
                'reg_by'            => intval(Auth::user()->id),
                'status'                => 'Active',
                'reg_at'                => date('Y-m-d H:i:s'),
                'route_id'          => $request->inventory_id,
                
            ]);
            TripLocation::fromRequest($request, $request->inventory_id, 'expense', $user->id);
            return redirect()->back()->with('success', 'Expenses Recorded  successful.');    

        }

        public function saveReoutePlan(Request $request)
        {  

            $request->validate([
                'inventory_id'   => 'required|exists:trucks_routes,id',
                'from_location'  => 'required|string|max:255',
                'to_location'    => 'required|string|max:255',
                'distance_km'    => 'required|numeric|min:0',
                'fuel_litres'    => 'required|numeric|min:0',
                'amount_tsh'     => 'required|numeric|min:0',
                'description'    => 'nullable|string',
            ]);
         // Check for duplicates
                $duplicate = RoutePlan::where('route_id', $request->inventory_id)
                ->where('from_location', $request->from_location)
                ->where('to_location', $request->to_location)
                ->where('distance_km', $request->distance_km)
                ->where('fuel_litres', $request->fuel_litres)
                ->where('amount_tsh', $request->amount_tsh)
                ->first();

            if ($duplicate) {
                return redirect()->back()->with('error', 'Duplicate entry detected. This route plan already exists!');
            }

            // Save new route plan
            $routePlan = RoutePlan::create([
                'route_id'       => $request->inventory_id,
                'from_location'  => $request->from_location,
                'to_location'    => $request->to_location,
                'distance_km'    => $request->distance_km,
                'fuel_litres'    => $request->fuel_litres,
                'amount_tsh'     => $request->amount_tsh,
                'description'    => $request->description,
                'created_by'     => intval(Auth::user()->id),
            ]);
        
            TripLocation::fromRequest($request, $request->inventory_id, 'route_plan', $routePlan->id);
            return redirect()->back()->with('success', 'Route Plan recorded successfully!');
        }

        public function deleteUnsubmittedRoute($id, $status)
        {
            // Delete related child records first
            RoutePlan::where('route_id', $id)->delete();
            ExpensesRecordsTruck::where('route_id', $id)->delete();

            // Now delete the parent
            TrucksRoute::find($id)?->delete();

            return redirect()->back()->with('success', 'All related Route data deleted successfully!');
        }
        public function deleteUnsubmittedDeposit($id, $status)
        {
            // Delete related child records first
            BankDepositFile::where('deposit_id', $id)->delete();
            // Now delete the parent
            BankDeposist::find($id)?->delete();

            return redirect()->back()->with('success', 'All related Route data deleted successfully!');
        }
        public function deleteUnsubmittedRoutePlan($id, $status)
        {
            
            RoutePlan::find($id)?->delete();
           
            return redirect()->back()->with('success', 'All related Route data deleted successfully!');
        }
        public function deleteUnsubmittedExpenseTrip($id, $status)
        {
            
            ExpensesRecordsTruck::find($id)?->delete();
           
            return redirect()->back()->with('success', 'All related Route data deleted successfully!');
        }

        public function sendProductsToApprove(Request $request)
        {
            DB::table('trucks_routes')
            ->where('id', $request->id)
            ->update(['status' => 'submitted']);
        return redirect()->back()->with('success', ' Submited  successful.');
        }

        public function sendProductsToApproveDeposit(Request $request)
        {
            DB::table('bank_deposists')
            ->where('id', $request->id)
            ->update(['status' => 'submitted']);
        return redirect()->back()->with('success', ' Submited  successful.');
        }



    // Route::post('/record-route-plan', [LogisticsController::class, 'saveReoutePlan'])->name('record-route-plan');

}
