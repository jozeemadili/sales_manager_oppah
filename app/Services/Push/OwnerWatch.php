<?php

namespace App\Services\Push;

use App\Models\BankDeposist;
use App\Models\DailyExpense;
use App\Models\DailyExpenseTuli;
use App\Models\DayClosure;
use App\Models\EditedProduct;
use App\Models\Expense;
use App\Models\Product;
use App\Models\ProductTransferDetail;
use App\Models\Store;
use App\Models\StoresTuli;
use App\Models\User;
use App\Services\OwnerOverview;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;

/**
 * Looks at what happened in the last few minutes and tells the owners
 * (admins). Runs every minute from the scheduler (oppah:notify). It reads
 * the tables, so it catches entries from the portal and the app alike; the
 * dedupe key on each notification means looking twice never sends twice.
 *
 * Owner events: End Day done, a store not closed by the evening, a bank
 * deposit, a big expense, a product change waiting for approval, and the
 * daily summary.
 */
class OwnerWatch
{
    protected $notifier;
    protected $since;
    protected $now;
    protected $stores;
    protected $users;
    public $log = [];

    public function __construct(?Notifier $notifier = null, ?Carbon $now = null)
    {
        $this->notifier = $notifier ?? new Notifier();
        $this->now = $now ?? Carbon::now();
        $this->since = $this->now->copy()->subMinutes(config('push.lookback', 30));
        $this->stores = Store::get(['id', 'name', 'company_id'])->keyBy('id');
    }

    public function run()
    {
        foreach (['dayClosed', 'notClosed', 'deposits', 'bigExpenses', 'approvals', 'summary'] as $check) {
            try {
                $this->$check();
            } catch (\Throwable $e) {
                $this->log[] = "$check failed: ".$e->getMessage();
                report($e);
            }
        }

        return $this->log;
    }

    /* ------------------------------------------------------------- events */

    protected function dayClosed()
    {
        $rows = DayClosure::where('status', 'Closed')->where('closed_at', '>=', $this->since)->get();
        foreach ($rows as $c) {
            $store = $this->storeName($c->store_id);
            $s = $c->snapshot ?? [];
            $by = $this->userName($c->closed_by);
            $sales = Notifier::money($s['generated_today'] ?? 0);
            $left = Notifier::money($s['left_to_deposit'] ?? 0);
            $this->tell($this->companyOf($c->store_id), 'day_closed',
                "$store: day closed / $store: siku imefungwa",
                "By $by. Sales $sales, still to bank $left / Na $by. Mauzo $sales, bado kuweka benki $left",
                ['store_id' => $c->store_id], "day_closed:{$c->id}");
        }
    }

    // A store that sold today and has not done End Day by the evening.
    protected function notClosed()
    {
        if ($this->now->format('H:i') < config('push.not_closed_at', '20:00')) {
            return;
        }
        $today = $this->now->copy()->startOfDay();
        $sold = DB::table('sales as s')->join('products as p', 'p.id', '=', 's.product_id')
            ->whereBetween('s.date_sold', [$today, $today->copy()->endOfDay()])
            ->distinct()->pluck('p.store_id');
        $closed = DayClosure::where('status', 'Closed')->whereDate('business_date', $today)->pluck('store_id');

        foreach ($sold->diff($closed) as $storeId) {
            if (!$this->stores->has($storeId)) {
                continue;
            }
            $store = $this->storeName($storeId);
            $this->tell($this->companyOf($storeId), 'not_closed',
                "$store: day not closed yet / $store: siku bado haijafungwa",
                "It is past ".config('push.not_closed_at').". Remind the cashier to do End Day / Ni zaidi ya saa ".config('push.not_closed_at').". Mkumbushe karani afunge siku",
                ['store_id' => $storeId], "not_closed:$storeId:".$today->toDateString());
        }
    }

    protected function deposits()
    {
        $rows = BankDeposist::with('files')->where('created_at', '>=', $this->since)
            // Trucks (Magari) switched off: only Mbao deposits.
            ->when(!config('modules.trucks_app'), fn ($q) => $q->where('source', BankDeposist::SOURCE_MBAO))
            ->get();
        foreach ($rows as $d) {
            $amount = Notifier::money($d->deposited_amount);
            $by = $this->userName($d->deposited_by);
            $mbao = $d->source === BankDeposist::SOURCE_MBAO;
            $where = $mbao ? ($d->store_id ? [$this->storeName($d->store_id)] : ['Mbao']) : ['Trucks', 'Magari'];
            $bank = strtoupper((string) $d->bank_name);
            $n = $d->files->count();
            $slipsEn = $n ? "$n slip".($n > 1 ? 's' : '') : 'NO slip';
            $slipsSw = $n ? "risiti $n" : 'HAKUNA risiti';
            // The slip photo shows inside the push message (signed link; the
            // phone downloads it, possibly hours later if it was offline).
            $photo = $d->files->first(fn ($f) => $f->isImage());
            $image = $photo ? Notifier::publicUrl(URL::temporarySignedRoute('deposit-slip-push', now()->addDay(), ['id' => $photo->id], false)) : null;

            $this->tell($d->store_id ? $this->companyOf($d->store_id) : null, 'deposit',
                "Bank deposit $amount / Amana ya benki $amount",
                $this->both("{$where[0]}: $bank by $by, $slipsEn", ($where[1] ?? $where[0]).": $bank na $by, $slipsSw"),
                array_filter(['deposit_id' => $d->id, 'store_id' => $d->store_id, 'image' => $image]), "deposit:{$d->id}");
        }
    }

    protected function bigExpenses()
    {
        $min = (float) config('push.big_expense', 100000);
        if ($min <= 0) {
            return;
        }

        // Daily (running) expenses: Mbao and Hardware.
        foreach ([[DailyExpense::class, 'Mbao', 'mbao'], [DailyExpenseTuli::class, 'Hardware', 'hardware']] as [$model, $label, $key]) {
            $rows = $model::with('type')->where('status', 'Active')->where('amount', '>=', $min)->where('created_at', '>=', $this->since)->get();
            foreach ($rows as $e) {
                $store = $key === 'mbao' ? $this->storeName($e->store_id) : (StoresTuli::find($e->store_id)->name ?? $label);
                $this->bigExpense($key === 'mbao' ? $this->companyOf($e->store_id) : $e->company_id, $e->amount,
                    [$store, $store], optional($e->type)->name, $e->description, $this->userName($e->recorded_by), "exp_{$key}_daily:{$e->id}");
            }
        }

        // Inventory and truck expenses (the older expense records).
        $tables = [
            'expenses_records' => [['Mbao', 'Mbao'], 'expenses'],
            'expenses_records_tuli' => [['Hardware', 'Hardware'], 'expenses_tuli'],
            'expenses_records_trucks' => [['Trucks', 'Magari'], 'expenses'],
        ];
        if (!config('modules.trucks_app')) {
            unset($tables['expenses_records_trucks']);
        }
        foreach ($tables as $table => [$label, $typeTable]) {
            $rows = DB::table($table)->where('amount_used', '>=', $min)->where('reg_at', '>=', $this->since)->get();
            foreach ($rows as $e) {
                $type = DB::table($typeTable)->where('id', $e->expense_id)->value('e_name');
                $this->bigExpense($e->company_id ?? null, $e->amount_used, $label, $type, $e->desr ?? null, $this->userName($e->reg_by), "exp_$table:{$e->id}");
            }
        }
    }

    protected function bigExpense($companyId, $amount, array $where, $type, $note, $by, $key)
    {
        $money = Notifier::money($amount);
        $what = implode(' - ', array_filter([trim((string) $type), trim((string) $note)]));
        $this->tell($companyId, 'big_expense',
            "Big expense $money / Matumizi makubwa $money",
            $this->both("{$where[0]}: $what (by $by)", "{$where[1]}: $what (na $by)"),
            [], $key);
    }

    // Stock edit and transfer requests waiting for an admin (StockRequests).
    protected function approvals()
    {
        $edits = EditedProduct::pending()->where('date_edited', '>=', $this->since)->get();
        foreach ($edits as $e) {
            $store = $this->storeName($e->store_id);
            $by = $this->userName($e->edited_by);
            $this->tell($this->companyOf($e->store_id), 'approval',
                "Stock edit waiting: {$e->product_name} / Marekebisho yanasubiri: {$e->product_name}",
                $this->both("$store: asked by $by", "$store: ameomba $by"),
                ['kind' => 'edit', 'request_id' => $e->id], "approval_edit:{$e->id}");
        }

        $moves = ProductTransferDetail::pending()->where('date_transfared', '>=', $this->since)->get();
        foreach ($moves as $t) {
            $name = Product::whereKey($t->product_id)->value('product_name') ?? '-';
            $from = $this->storeName($t->from_store);
            $to = $this->storeName($t->to_store);
            $qty = rtrim(rtrim(number_format((float) $t->quantity_transfered, 2), '0'), '.');
            $this->tell($this->companyOf($t->from_store), 'approval',
                "Transfer waiting: $name / Uhamisho unasubiri: $name",
                $this->both("$qty from $from to $to", "$qty kutoka $from kwenda $to"),
                ['kind' => 'transfer', 'transfer_id' => $t->id], "approval_transfer:{$t->id}");
        }
    }

    // The day in one message, once a day after summary_at.
    protected function summary()
    {
        if ($this->now->format('H:i') < config('push.summary_at', '21:00')) {
            return;
        }
        $date = $this->now->toDateString();
        $day = $this->now->copy()->startOfDay();

        foreach (Notifier::owners()->groupBy('company_id') as $owners) {
            $key = "summary:$date";
            $fresh = $owners->filter(fn ($u) => !\App\Models\AppNotification::where('user_id', $u->id)->where('dedupe_key', $key)->exists());
            if ($fresh->isEmpty()) {
                continue;
            }

            Auth::setUser($owners->first());
            $o = (new OwnerOverview())->overview($day, $day->copy());
            $a = $o['all'];
            $alerts = count($o['alerts']);
            $en = 'Sales '.Notifier::money($a['sales']).', expenses '.Notifier::money($a['expenses']).', net '.Notifier::money($a['net']);
            $sw = 'Mauzo '.Notifier::money($a['sales']).', matumizi '.Notifier::money($a['expenses']).', faida '.Notifier::money($a['net']);
            if ($alerts) {
                $en .= ". $alerts thing(s) need you";
                $sw .= ". Mambo $alerts yanakuhitaji";
            }
            $this->notifier->send($fresh, 'summary', "Today at Oppah / Leo Oppah", "$en / $sw", ['date' => $date], $key);
            $this->log[] = "summary to ".$fresh->count();
        }
        Auth::logout();
    }

    /* ------------------------------------------------------------ helpers */

    protected function tell($companyId, $type, $title, $body, array $data, $key)
    {
        $n = $this->notifier->send(Notifier::owners($companyId), $type, $title, $body, $data, $key);
        if ($n) {
            $this->log[] = "$key → $n";
        }
    }

    // Body with one language part each, kept as "English / Kiswahili".
    protected function both($en, $sw)
    {
        return str_replace(' / ', ' - ', $en).' / '.str_replace(' / ', ' - ', $sw);
    }

    protected function storeName($id)
    {
        return optional($this->stores->get($id))->name ?? 'Store #'.$id;
    }

    protected function companyOf($storeId)
    {
        return optional($this->stores->get($storeId))->company_id;
    }

    protected function userName($id)
    {
        static $names = [];

        return $names[$id] ??= (User::find($id)->first_name ?? '-');
    }
}
