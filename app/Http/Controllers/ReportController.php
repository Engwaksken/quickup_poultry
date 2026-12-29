<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\RespondsWithList;
use App\Models\ChartOfAccount;
use App\Models\Donation;
use App\Models\Expense;
use App\Models\FarmAsset;
use App\Models\FundingSource;
use App\Models\GrazingFee;
use App\Models\Investment;
use App\Models\Ledger;
use App\Models\LoanRepayment;
use App\Models\MembershipFee;
use App\Models\ProductCategory;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Services\ExportService;
use App\Support\Format;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    use RespondsWithList;

    public function __construct(protected ExportService $exporter) {}

    public function index(Request $request)
    {
        [$from, $to] = $this->range($request);

        $data = $this->buildFinancialReport($from, $to);

        return view('reports.index', $data + ['from' => $from, 'to' => $to]);
    }

    /** How much of each product was sold in the period, best sellers first. */
    public function products(Request $request)
    {
        [$from, $to] = $this->range($request);
        $rows = $this->productSales($from, $to, $request->input('category_id'));

        return view('reports.products', [
            'rows' => $rows,
            'total' => $rows->sum('revenue'),
            'from' => $from,
            'to' => $to,
            'categories' => ProductCategory::orderBy('name')->pluck('name', 'id'),
        ]);
    }

    public function productsExport(Request $request, string $format)
    {
        [$from, $to] = $this->range($request);
        $rows = $this->productSales($from, $to, $request->input('category_id'))->map(fn ($row) => [
            $row->name, $row->category, Format::quantity($row->quantity).' '.$row->unit, (int) $row->invoices, (float) $row->revenue,
        ]);

        return $this->exporter->list($format, "Sales by Product: {$from} to {$to}",
            ['Product', 'Category', 'Quantity sold', 'Invoices', 'Sales (UGX)'], $rows, "product-sales-{$from}-to-{$to}");
    }

    protected function productSales(string $from, string $to, $categoryId = null)
    {
        $sold = fn () => SaleItem::join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->where('sales.status', 'approved')->whereBetween('sales.sale_date', [$from, $to]);
        $sums = 'SUM(sale_items.quantity) as quantity, SUM(sale_items.line_total) as revenue, COUNT(DISTINCT sales.id) as invoices';

        $rows = $sold()->join('products', 'products.id', '=', 'sale_items.product_id')
            ->join('product_categories', 'product_categories.id', '=', 'products.category_id')
            ->when($categoryId, fn ($query) => $query->where('products.category_id', $categoryId))
            ->groupBy('products.id', 'products.name', 'products.unit', 'product_categories.name')
            ->selectRaw("products.id as product_id, products.name as name, products.unit as unit, product_categories.name as category, {$sums}")
            ->toBase()->get();

        if (!$categoryId) {
            $birds = $sold()->whereNotNull('sale_items.bird_id')->selectRaw($sums)->toBase()->first();
            if ($birds->invoices > 0) {
                $birds->product_id = null;
                $birds->name = 'Tagged birds';
                $birds->unit = 'birds';
                $birds->category = 'Birds';
                $rows->push($birds);
            }
        }

        return $rows->sortByDesc(fn ($row) => (float) $row->revenue)->values();
    }

    public function ledger(Request $request)
    {
        [$from, $to] = $this->range($request);

        $entries = $this->ledgerQuery($from, $to, $request->input('q'))
            ->paginate(30)
            ->withQueryString();

        return $this->renderList($request, 'reports.ledger', 'reports._ledger_table', compact('entries', 'from', 'to'));
    }

    /* ---------------------------------------------------------------
     | Financial report exports (PDF via Dompdf, CSV via ExportService)
     |----------------------------------------------------------------*/

    public function exportPdf(Request $request)
    {
        [$from, $to] = $this->range($request);

        $data = $this->buildFinancialReport($from, $to);

        $pdf = Pdf::loadView('reports.pdf', $data + ['from' => $from, 'to' => $to])
            ->setPaper('A4', 'portrait');

        return $pdf->download("financial-report-{$from}-to-{$to}.pdf");
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        [$from, $to] = $this->range($request);

        $data = $this->buildFinancialReport($from, $to);

        $lines = [
            ['Quickup Financial Report'],
            ["Period: {$from} to {$to}"],
            [],
            ['Income Breakdown'],
            ['Source', 'Amount'],
        ];
        foreach ($data['income'] as $label => $amount) {
            $lines[] = [$label, (float) $amount];
        }
        array_push($lines, ['Total Income', (float) $data['totalIncome']], [], ['Expenses by Category'], ['Category', 'Amount']);
        foreach ($data['expensesByCategory'] as $category => $amount) {
            $lines[] = [ucfirst(str_replace('_', ' ', $category)), (float) $amount];
        }
        array_push($lines, ['Total Expense', (float) $data['totalExpense']], [], ['Net Income', (float) $data['netIncome']], [],
            ['Loans, Capital and Assets (not counted in net income)'], ['Item', 'Amount']);
        foreach ($data['financing'] as $label => $amount) {
            $lines[] = [$label, (float) $amount];
        }
        array_push($lines, [], ['Trial Balance (Chart of Accounts)'], ['Code', 'Account', 'Class', 'Normal Balance', 'Current Balance']);
        foreach ($data['trialBalance'] as $account) {
            $lines[] = [
                $account->account_code, $account->account_name, $account->account_class,
                $account->normal_balance, (float) $account->current_balance,
            ];
        }

        return $this->exporter->csv("financial-report-{$from}-to-{$to}.csv", $lines);
    }

    /* ---------------------------------------------------------------
     | General ledger exports
     |----------------------------------------------------------------*/

    public function ledgerExportPdf(Request $request)
    {
        [$from, $to] = $this->range($request);

        $entries = $this->ledgerQuery($from, $to, $request->input('q'))->get();

        $pdf = Pdf::loadView('reports.ledger_pdf', compact('entries', 'from', 'to'))
            ->setPaper('A4', 'landscape');

        return $pdf->download("general-ledger-{$from}-to-{$to}.pdf");
    }

    public function ledgerExportCsv(Request $request): StreamedResponse
    {
        [$from, $to] = $this->range($request);

        $entries = $this->ledgerQuery($from, $to, $request->input('q'))->get();

        $lines = [
            ['Quickup General Ledger'],
            ["Period: {$from} to {$to}"],
            [],
            ['Date', 'Reference', 'Source', 'Account', 'Debit', 'Credit', 'Description'],
        ];
        foreach ($entries as $entry) {
            $lines[] = [
                $entry->transaction_date->format('Y-m-d'), $entry->reference_no, ucfirst($entry->source_type),
                $entry->account->account_name ?? '', (float) $entry->debit, (float) $entry->credit, $entry->description,
            ];
        }

        return $this->exporter->csv("general-ledger-{$from}-to-{$to}.csv", $lines);
    }

    /* ---------------------------------------------------------------
     | Shared helpers
     |----------------------------------------------------------------*/

    protected function range(Request $request): array
    {
        return [
            $request->input('from', now()->startOfMonth()->toDateString()),
            $request->input('to', now()->toDateString()),
        ];
    }

    protected function buildFinancialReport(string $from, string $to): array
    {
        $allSales = (float) Sale::where('status', 'approved')->whereBetween('sale_date', [$from, $to])->sum('total_amount');
        $productSales = (float) $this->productSales($from, $to)->whereNotNull('product_id')->sum('revenue');
        $funding = FundingSource::whereBetween('received_date', [$from, $to])
            ->selectRaw('type, sum(amount) as total')->groupBy('type')->pluck('total', 'type');

        $income = [
            'Bird Sales' => $allSales - $productSales,
            'Product Sales (eggs, bananas, greens...)' => $productSales,
            'Grants' => (float) ($funding['grant'] ?? 0),
            'Other Farm Income' => (float) ($funding['other_income'] ?? 0),
            'Membership Fees' => MembershipFee::whereBetween('payment_date', [$from, $to])->sum('amount'),
            'Grazing Fees' => GrazingFee::whereBetween('payment_date', [$from, $to])->sum('amount'),
            'Investments' => Investment::whereBetween('investment_date', [$from, $to])->sum('amount'),
            'Donations' => Donation::whereBetween('donation_date', [$from, $to])->sum('amount'),
        ];

        $expensesByCategory = Expense::whereBetween('expense_date', [$from, $to])
            ->selectRaw('category, sum(amount) as total')
            ->groupBy('category')
            ->pluck('total', 'category');

        $interest = (float) LoanRepayment::whereBetween('payment_date', [$from, $to])->sum('interest');
        if ($interest > 0) {
            $expensesByCategory['loan_interest'] = $interest;
        }

        // Borrowed or invested by the owner, and money tied up in assets: real cash, but not profit or loss.
        $financing = [
            'Loans received' => (float) ($funding['loan'] ?? 0),
            'Owner capital / savings put in' => (float) ($funding['owner_capital'] ?? 0),
            'Loan repayments (excluding interest)' => (float) LoanRepayment::whereBetween('payment_date', [$from, $to])->sum('principal'),
            'Assets acquired' => (float) FarmAsset::whereBetween('acquisition_date', [$from, $to])->sum('acquisition_cost'),
            'Loans still owed today' => FundingSource::totalOutstanding(),
        ];

        $totalIncome = array_sum($income);
        $totalExpense = (float) $expensesByCategory->sum();
        $netIncome = $totalIncome - $totalExpense;

        $trialBalance = ChartOfAccount::where('is_active', true)
            ->orderBy('account_code')
            ->get(['account_code', 'account_name', 'account_class', 'normal_balance', 'current_balance']);

        return compact('income', 'financing', 'expensesByCategory', 'totalIncome', 'totalExpense', 'netIncome', 'trialBalance');
    }

    protected function ledgerQuery(string $from, string $to, ?string $q = null)
    {
        $query = Ledger::with('account')
            ->whereBetween('transaction_date', [$from, $to])
            ->orderBy('transaction_date');

        if ($q) {
            $query->where(function ($w) use ($q) {
                $w->where('reference_no', 'like', "%{$q}%")
                    ->orWhere('description', 'like', "%{$q}%")
                    ->orWhere('source_type', 'like', "%{$q}%");
            });
        }

        return $query;
    }
}
