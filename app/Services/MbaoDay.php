<?php

namespace App\Services;

use App\Http\Livewire\Components\Reports\Summary;
use App\Models\BankDeposist;
use App\Models\DayClosure;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

/**
 * The Mbao dashboard's day figures, End Day and bank deposits for the staff
 * app. Extends the dashboard component and calls its own calculations, so
 * the app always shows the same numbers as the portal and the End Day PDF.
 */
class MbaoDay extends Summary
{
    public function figures()
    {
        $this->loadData();

        return [
            'store_id' => $this->storeId,
            'store' => $this->chartStoreName,
            'date' => Carbon::today()->toDateString(),
            'summary' => $this->summary,
            'daily_by_type' => $this->dailyBreakdown,
            'lock' => $this->dayLock,
        ];
    }

    public function snapshot()
    {
        return $this->endDaySnapshot();
    }

    public function storeIdNow()
    {
        $this->useMainStore();

        return $this->storeId;
    }

    public function closeDay()
    {
        $snapshot = $this->endDaySnapshot();
        $snapshot['closed_by'] = Auth::user()->first_name;

        return DayClosure::create([
            'store_id' => $this->storeId,
            'business_date' => $snapshot['business_date'],
            'closed_by' => Auth::id(),
            'closed_at' => Carbon::now(),
            'locked_until' => DayClosure::lockUntil(Carbon::now()),
            'status' => 'Closed',
            'snapshot' => $snapshot,
        ]);
    }

    public function leftToDeposit()
    {
        $this->loadData();

        return (float) $this->summary['to_deposit_raw'];
    }

    public function bankSuggestions()
    {
        $this->useMainStore();

        return $this->mbaoDeposits()
            ->whereNotNull('account_number')
            ->orderByDesc('id')
            ->get(['bank_name', 'account_number'])
            ->unique(fn ($d) => $d->bank_name.'|'.$d->account_number)
            ->take(10)
            ->map(fn ($d) => ['bank' => $d->bank_name, 'account' => $d->account_number])
            ->values()->all();
    }

    public function deposits($limit = 30)
    {
        $this->useMainStore();

        return $this->mbaoDeposits()
            ->with(['files', 'user'])
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->map(fn (BankDeposist $d) => [
                'id' => $d->id,
                'date' => optional($d->deposited_date)->format('d/m/Y H:i'),
                'balance_date' => optional($d->balance_date)->format('d/m/Y'),
                'amount' => (float) $d->deposited_amount,
                'bank' => $d->bank_name,
                'account' => $d->account_number,
                'by' => optional($d->user)->first_name,
                'status' => $d->status,
                'slips' => $d->files->count(),
                // Photos for admins: api/app/v1/admin/slips/{id}
                'slip_ids' => $d->files->pluck('id')->all(),
                'slip_images' => $d->files->map(fn ($f) => $f->isImage())->all(),
            ])->all();
    }
}
