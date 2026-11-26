<?php

namespace App\Services\Finance;

use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FinancialExportService
{
    public function journalCsv(?string $from = null, ?string $to = null): StreamedResponse
    {
        return response()->streamDownload(function () use ($from, $to) {
            $out = fopen('php://output', 'w');

            fputcsv($out, [
                'entry_number',
                'posted_at',
                'description',
                'currency',
                'account_code',
                'account_name',
                'debit',
                'credit',
                'status',
            ]);

            $query = DB::table('journal_entries as e')
                ->join('journal_entry_lines as l', 'l.journal_entry_id', '=', 'e.id')
                ->join('ledger_accounts as a', 'a.id', '=', 'l.ledger_account_id')
                ->select([
                    'e.entry_number',
                    'e.posted_at',
                    'e.description',
                    'e.currency',
                    'a.account_code',
                    'a.name',
                    'l.debit',
                    'l.credit',
                    'e.status',
                ])
                ->orderBy('e.posted_at')
                ->orderBy('e.id');

            if ($from) $query->whereDate('e.posted_at', '>=', $from);
            if ($to) $query->whereDate('e.posted_at', '<=', $to);

            foreach ($query->cursor() as $row) {
                fputcsv($out, (array) $row);
            }

            fclose($out);
        }, 'financial-journal.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
