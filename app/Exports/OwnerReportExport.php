<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithTitle;

/** An owner report (OwnerReports::tables) as one Excel sheet, table under table. */
class OwnerReportExport implements FromArray, ShouldAutoSize, WithTitle, WithStrictNullComparison
{
    public function __construct(private array $report, private array $tables)
    {
    }

    public function array(): array
    {
        $r = $this->report;
        $rows = [
            ['OPPAH - '.$r['title']],
            [$r['store_name']],
            $r['type'] === 'stock' ? ['As at / Hadi: '.$r['generated']] : ['Period / Kipindi: '.$r['from'].' to '.$r['to']],
            $r['type'] === 'stock' ? [] : ['Generated / Imetolewa: '.$r['generated']],
        ];
        foreach ($this->tables as $t) {
            $rows[] = [];
            $rows[] = [$t['title']];
            $rows[] = array_column($t['cols'], 0);
            foreach ($t['rows'] as $row) {
                $rows[] = $row;
            }
            if (!$t['rows']) {
                $rows[] = ['- none / hakuna -'];
            }
            if ($t['foot']) {
                $rows[] = $t['foot'];
            }
        }

        return $rows;
    }

    public function title(): string
    {
        return ucfirst($this->report['type']);
    }
}
