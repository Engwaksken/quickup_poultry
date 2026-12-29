<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\RespondsWithList;
use App\Models\Branch;
use App\Models\Expense;
use App\Services\ExportService;
use App\Services\LedgerService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ExpenseController extends Controller
{
    use RespondsWithList;

    public function __construct(protected LedgerService $ledger, protected ExportService $exporter) {}

    public function index(Request $request)
    {
        $expenses = $this->filtered($request)->paginate(15)->withQueryString();

        return $this->renderList($request, 'expenses.index', 'expenses._table', compact('expenses'));
    }

    public function create()
    {
        return view('expenses.form', [
            'expense' => new Expense(),
            'branches' => Branch::where('status', 'active')->orderBy('name')->get(),
            'categories' => Expense::CATEGORIES,
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        DB::transaction(function () use ($data, $request) {
            $data['recorded_by'] = $request->user()->id;
            $expense = Expense::create($data);

            $reference = 'EXP-'.now()->format('YmdHis').'-'.random_int(1000, 9999);

            $expenseAccount = $this->ledger->findAccountByCode($this->categoryAccountCode($expense->category));
            $cashAccount = $this->ledger->findAccountByCode('1000'); // Cash at Hand

            if ($expenseAccount && $cashAccount) {
                $this->ledger->post(
                    sourceType: 'expense',
                    sourceId: $expense->id,
                    referenceNo: $reference,
                    transactionDate: $expense->expense_date->toDateString(),
                    debitAccountId: $expenseAccount->id,
                    creditAccountId: $cashAccount->id,
                    amount: (float) $expense->amount,
                    description: $expense->description,
                    branchId: $expense->branch_id,
                    createdBy: $request->user()->id,
                );
            }
        });

        return redirect()->route('expenses.index')->with('success', 'Expense recorded and posted to ledger.');
    }

    public function edit(Expense $expense)
    {
        return view('expenses.form', [
            'expense' => $expense,
            'branches' => Branch::where('status', 'active')->orderBy('name')->get(),
            'categories' => Expense::CATEGORIES,
        ]);
    }

    public function update(Request $request, Expense $expense)
    {
        $expense->update($this->validated($request));

        return redirect()->route('expenses.index')->with('success', 'Expense updated successfully.');
    }

    public function destroy(Expense $expense)
    {
        $expense->delete();

        return redirect()->route('expenses.index')->with('success', 'Expense deleted.');
    }

    public function exportPdf(Request $request)
    {
        $rows = $this->filtered($request)->get()->map(fn (Expense $e) => [
            $e->expense_date->format('Y-m-d'), ucfirst(str_replace('_', ' ', $e->category)),
            $e->branch->name ?? '—', $e->description ?? '—', $e->recordedBy->name ?? '—', 'UGX '.number_format($e->amount),
        ]);

        return $this->exporter->pdfList(
            'Expenses',
            ['Date', 'Category', 'Branch', 'Description', 'Recorded By', 'Amount'],
            $rows,
            'expenses.pdf'
        );
    }

    public function exportCsv(Request $request)
    {
        $rows = $this->filtered($request)->get()->map(fn (Expense $e) => [
            $e->expense_date->format('Y-m-d'), ucfirst(str_replace('_', ' ', $e->category)),
            $e->branch->name ?? '', $e->description ?? '', $e->recordedBy->name ?? '', (float) $e->amount,
        ]);

        return $this->exporter->csvList(
            'expenses.csv',
            ['Date', 'Category', 'Branch', 'Description', 'Recorded By', 'Amount'],
            $rows
        );
    }

    protected function filtered(Request $request): Builder
    {
        $query = Expense::with(['branch', 'recordedBy']);

        if ($request->filled('q')) {
            $q = $request->q;
            $query->where(fn ($w) => $w->where('description', 'like', "%{$q}%")->orWhere('category', 'like', "%{$q}%"));
        }

        return $query->orderByDesc('expense_date');
    }

    protected function categoryAccountCode(string $category): string
    {
        return match ($category) {
            'feed' => '5000',
            'transport' => '5010',
            'veterinary' => '5020',
            'labor' => '5030',
            'system' => '5040',
            'training', 'monitoring' => '5040',
            default => '5050',
        };
    }

    protected function validated(Request $request): array
    {
        return $request->validate([
            'branch_id' => ['nullable', 'exists:branches,id'],
            'category' => ['required', 'in:'.implode(',', Expense::CATEGORIES)],
            'amount' => ['required', 'numeric', 'min:0'],
            'description' => ['nullable', 'string'],
            'expense_date' => ['required', 'date'],
        ]);
    }
}
