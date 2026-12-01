<?php

namespace App\Services;

use App\Models\BankAccount;
use App\Models\CashTransaction;
use App\Models\Invoice;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class FinanceService
{
    public function __construct(
        protected DocumentNumberService $docNumber
    ) {}

    public function recordCashTransaction(array $data): CashTransaction
    {
        return DB::transaction(function () use ($data) {
            $account = BankAccount::lockForUpdate()->findOrFail($data['bank_account_id']);
            $amount = (float) $data['amount'];
            $type = $data['type']; // Penerimaan, Pembayaran

            $trxNumber = $this->docNumber->next('TRX');
            $trx = CashTransaction::create([
                'transaction_number' => $trxNumber,
                'transaction_date' => $data['transaction_date'] ?? now()->toDateString(),
                'bank_account_id' => $account->id,
                'type' => $type,
                'category' => $data['category'] ?? 'Lainnya',
                'amount' => $amount,
                'reference_type' => $data['reference_type'] ?? null,
                'reference_id' => $data['reference_id'] ?? null,
                'reference_number' => $data['reference_number'] ?? null,
                'description' => $data['description'] ?? null,
                'created_by' => Auth::id(),
            ]);

            if ($type === 'Penerimaan') {
                $account->balance = (float) $account->balance + $amount;
            } else {
                $account->balance = (float) $account->balance - $amount;
            }
            $account->save();

            // Auto post simple journal if requested (default true)
            if (($data['auto_journal'] ?? true) === true) {
                $contraAccount = $this->resolveContraAccount($type, $trx->category);
                $lines = $type === 'Penerimaan'
                    ? [
                        ['account_code' => $account->code, 'account_name' => $account->name, 'account_type' => 'Aset', 'debit' => $amount, 'credit' => 0],
                        ['account_code' => $contraAccount['code'], 'account_name' => $contraAccount['name'], 'account_type' => $contraAccount['type'], 'debit' => 0, 'credit' => $amount],
                    ]
                    : [
                        ['account_code' => $contraAccount['code'], 'account_name' => $contraAccount['name'], 'account_type' => $contraAccount['type'], 'debit' => $amount, 'credit' => 0],
                        ['account_code' => $account->code, 'account_name' => $account->name, 'account_type' => 'Aset', 'debit' => 0, 'credit' => $amount],
                    ];

                $this->postJournal(
                    $trx->transaction_date->format('Y-m-d'),
                    $trx->description ?: "{$type} - {$trx->category}",
                    $trx->reference_number ?: $trxNumber,
                    $lines
                );
            }

            ActivityLogger::log('Keuangan', $type, "{$trxNumber}: {$trx->category} sebesar Rp " . number_format($amount, 0, ',', '.'), $trxNumber);

            return $trx;
        });
    }

    public function postJournal(string $date, string $description, ?string $reference, array $lines): JournalEntry
    {
        return DB::transaction(function () use ($date, $description, $reference, $lines) {
            $totalDebit = collect($lines)->sum(fn ($l) => (float) ($l['debit'] ?? 0));
            $totalCredit = collect($lines)->sum(fn ($l) => (float) ($l['credit'] ?? 0));

            $entry = JournalEntry::create([
                'journal_number' => $this->docNumber->next('JRN'),
                'entry_date' => $date,
                'description' => $description,
                'reference_number' => $reference,
                'total_debit' => $totalDebit,
                'total_credit' => $totalCredit,
                'created_by' => Auth::id(),
            ]);

            foreach ($lines as $line) {
                JournalLine::create([
                    'journal_entry_id' => $entry->id,
                    'account_code' => $line['account_code'],
                    'account_name' => $line['account_name'],
                    'account_type' => $line['account_type'],
                    'debit' => (float) ($line['debit'] ?? 0),
                    'credit' => (float) ($line['credit'] ?? 0),
                ]);
            }

            return $entry;
        });
    }

    public function getProfitAndLoss(string $startDate, string $endDate): array
    {
        $lines = JournalLine::whereHas('journalEntry', function ($q) use ($startDate, $endDate) {
            $q->whereBetween('entry_date', [$startDate, $endDate]);
        })->get();

        $revenue = $lines->where('account_type', 'Pendapatan')->sum(fn ($l) => (float) $l->credit - (float) $l->debit);
        $hpp = $lines->where('account_type', 'HPP')->sum(fn ($l) => (float) $l->debit - (float) $l->credit);
        $expensesByAccount = $lines->where('account_type', 'Beban')
            ->groupBy('account_name')
            ->map(fn ($group) => $group->sum(fn ($l) => (float) $l->debit - (float) $l->credit));

        // Fallback enrichment from invoices if journal lines are light in a custom range
        if ($revenue <= 0) {
            $revenue = (float) Invoice::whereBetween('invoice_date', [$startDate, $endDate])
                ->where('status', '!=', 'Draft')
                ->sum('subtotal');
        }

        $totalExpense = (float) $expensesByAccount->sum();
        $grossProfit = $revenue - $hpp;
        $netProfit = $grossProfit - $totalExpense;

        return [
            'start_date' => $startDate,
            'end_date' => $endDate,
            'revenue' => $revenue,
            'hpp' => $hpp,
            'gross_profit' => $grossProfit,
            'gross_margin' => $revenue > 0 ? round(($grossProfit / $revenue) * 100, 1) : 0,
            'expenses_breakdown' => $expensesByAccount,
            'total_expense' => $totalExpense,
            'net_profit' => $netProfit,
            'net_margin' => $revenue > 0 ? round(($netProfit / $revenue) * 100, 1) : 0,
        ];
    }

    protected function resolveContraAccount(string $type, string $category): array
    {
        return match ($category) {
            'Pelunasan Piutang' => ['code' => '1120', 'name' => 'Piutang Usaha', 'type' => 'Aset'],
            'Pembayaran Hutang' => ['code' => '2110', 'name' => 'Hutang Usaha Supplier', 'type' => 'Kewajiban'],
            'Gaji Karyawan' => ['code' => '5210', 'name' => 'Beban Gaji & Tunjangan', 'type' => 'Beban'],
            'Biaya Produksi' => ['code' => '5120', 'name' => 'Biaya Overhead Pabrik', 'type' => 'HPP'],
            'Biaya Operasional' => ['code' => '5220', 'name' => 'Beban Operasional & Utilitas', 'type' => 'Beban'],
            default => $type === 'Penerimaan'
                ? ['code' => '4190', 'name' => 'Pendapatan Lain-lain', 'type' => 'Pendapatan']
                : ['code' => '5290', 'name' => 'Beban Umum & Administrasi', 'type' => 'Beban'],
        };
    }
}
