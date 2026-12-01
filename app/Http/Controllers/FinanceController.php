<?php

namespace App\Http\Controllers;

use App\Http\Requests\CashTransactionRequest;
use App\Models\BankAccount;
use App\Models\CashTransaction;
use App\Models\JournalEntry;
use App\Services\FinanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FinanceController extends Controller
{
    public function __construct(
        protected FinanceService $financeService
    ) {}

    public function cashBank(Request $request): View
    {
        $accounts = BankAccount::orderBy('type')->orderBy('name')->get();
        $txQuery = CashTransaction::with(['bankAccount', 'creator'])->latest('transaction_date')->latest('id');

        if ($type = $request->query('type')) {
            $txQuery->where('type', $type);
        }
        if ($accountId = $request->query('bank_account_id')) {
            $txQuery->where('bank_account_id', $accountId);
        }

        $transactions = $txQuery->paginate(15)->withQueryString();

        $summary = [
            'total_cash_bank' => (float) $accounts->sum('balance'),
            'inflow_month' => (float) CashTransaction::where('type', 'Penerimaan')->whereDate('transaction_date', '>=', now()->startOfMonth())->sum('amount'),
            'outflow_month' => (float) CashTransaction::where('type', 'Pembayaran')->whereDate('transaction_date', '>=', now()->startOfMonth())->sum('amount'),
        ];

        return view('finance.cash-bank', compact('accounts', 'transactions', 'summary'));
    }

    public function storeTransaction(CashTransactionRequest $request): RedirectResponse
    {
        $trx = $this->financeService->recordCashTransaction($request->validated());

        return back()->with('toast_success', "Transaksi {$trx->transaction_number} berhasil dicatat & saldo rekening diperbarui.");
    }

    public function ledger(Request $request): View
    {
        $startDate = $request->query('start_date', now()->subMonths(5)->startOfMonth()->toDateString());
        $endDate = $request->query('end_date', now()->toDateString());

        $journals = JournalEntry::with('lines')
            ->whereBetween('entry_date', [$startDate, $endDate])
            ->latest('entry_date')
            ->latest('id')
            ->paginate(12)
            ->withQueryString();

        $pnl = $this->financeService->getProfitAndLoss($startDate, $endDate);

        return view('finance.ledger', compact('journals', 'pnl', 'startDate', 'endDate'));
    }

    public function storeJournal(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'entry_date' => 'required|date',
            'description' => 'required|string|max:200',
            'reference_number' => 'nullable|string|max:60',
            'debit_account_code' => 'required|string|max:20',
            'debit_account_name' => 'required|string|max:120',
            'debit_account_type' => 'required|in:Aset,Kewajiban,Ekuitas,Pendapatan,HPP,Beban',
            'credit_account_code' => 'required|string|max:20',
            'credit_account_name' => 'required|string|max:120',
            'credit_account_type' => 'required|in:Aset,Kewajiban,Ekuitas,Pendapatan,HPP,Beban',
            'amount' => 'required|numeric|min:100',
        ]);

        $entry = $this->financeService->postJournal(
            $data['entry_date'],
            $data['description'],
            $data['reference_number'] ?? null,
            [
                ['account_code' => $data['debit_account_code'], 'account_name' => $data['debit_account_name'], 'account_type' => $data['debit_account_type'], 'debit' => $data['amount'], 'credit' => 0],
                ['account_code' => $data['credit_account_code'], 'account_name' => $data['credit_account_name'], 'account_type' => $data['credit_account_type'], 'debit' => 0, 'credit' => $data['amount']],
            ]
        );

        return back()->with('toast_success', "Jurnal {$entry->journal_number} berhasil diposting.");
    }
}
