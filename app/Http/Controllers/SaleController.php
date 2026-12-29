<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\RespondsWithList;
use App\Models\Bird;
use App\Models\Branch;
use App\Models\Member;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SalePayment;
use App\Services\ExportService;
use App\Services\LedgerService;
use App\Services\MailService;
use App\Services\StockService;
use App\Support\Format;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaleController extends Controller
{
    use RespondsWithList;

    public function __construct(
        protected LedgerService $ledger,
        protected MailService $mailer,
        protected ExportService $exporter,
        protected StockService $stock,
    ) {}

    public function index(Request $request)
    {
        $sales = $this->filtered($request)->paginate(15)->withQueryString();

        return $this->renderList($request, 'sales.index', 'sales._table', compact('sales'));
    }

    public function create(Request $request)
    {
        return view('sales.create', [
            'itemGroups' => $this->sellableItems(),
            'preselected' => $request->filled('product_id') ? 'product:'.$request->integer('product_id') : '',
            'members' => Member::where('status', 'active')->orderBy('name')->get(),
            'branches' => Branch::where('status', 'active')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'member_id' => ['nullable', 'exists:members,id'],
            'branch_id' => ['nullable', 'exists:branches,id'],
            'sale_date' => ['required', 'date'],
            'notes' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.item' => ['required', 'regex:/^(bird|product):\d+$/'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.01', 'max:99999999'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0', 'max:999999999'],
        ], [], [
            'items.*.item' => 'item',
            'items.*.quantity' => 'quantity',
            'items.*.unit_price' => 'unit price',
        ]);

        $sale = DB::transaction(function () use ($data, $request) {
            $lines = $this->resolveLines($data['items']);
            $totalAmount = array_sum(array_column($lines, 'line_total'));

            $sale = Sale::create([
                'invoice_number' => Sale::generateInvoiceNumber(),
                'bird_id' => collect($lines)->pluck('bird_id')->filter()->first(),
                'member_id' => $data['member_id'] ?? null,
                'branch_id' => $data['branch_id'] ?? null,
                'amount' => $totalAmount,
                'total_amount' => $totalAmount,
                'amount_paid' => 0,
                'balance' => $totalAmount,
                'payment_status' => 'unpaid',
                'sale_date' => $data['sale_date'],
                'approved_by' => $request->user()->id,
                'status' => 'approved',
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($lines as $line) {
                $sale->items()->create(collect($line)->except('income_account')->all());

                if ($line['bird_id']) {
                    Bird::where('id', $line['bird_id'])->update(['status' => 'sold']);
                } else {
                    $this->stock->move(
                        $line['product_id'], 'sale', -1 * $line['quantity'], $sale->sale_date->toDateString(),
                        'sale', $sale->id, 'Invoice '.$sale->invoice_number, $request->user()->id, 'items',
                    );
                }
            }

            // Accounts Receivable against the income account for each kind of item sold.
            foreach (collect($lines)->groupBy('income_account') as $account => $group) {
                $this->ledger->postByCode(
                    '1100', (string) $account, (float) $group->sum('line_total'), 'sale', $sale->id, $sale->invoice_number,
                    $sale->sale_date->toDateString(), 'Sale invoice '.$sale->invoice_number, $sale->branch_id, $request->user()->id,
                );
            }

            return $sale;
        });

        return redirect()->route('sales.show', $sale)->with('success', 'Sale invoice created.');
    }

    public function show(Sale $sale)
    {
        $sale->load(['items.bird', 'items.product', 'payments', 'member', 'branch', 'approvedBy']);

        return view('sales.show', compact('sale'));
    }

    public function destroy(Sale $sale)
    {
        DB::transaction(function () use ($sale) {
            $this->stock->reverse('sale', $sale->id);
            Bird::whereIn('id', $sale->items()->whereNotNull('bird_id')->pluck('bird_id'))
                ->where('status', 'sold')->update(['status' => 'active']);
            $this->ledger->reverse('sale', $sale->id);
            $this->ledger->reverse('sale_payment', $sale->id);
            $sale->delete();
        });

        return redirect()->route('sales.index')->with('success', 'Sale deleted. Its stock, birds and ledger entries were put back.');
    }

    /** Active products (grouped by category) and birds, for the item picker. */
    protected function sellableItems(): array
    {
        $groups = Product::with('category')->where('status', 'active')->orderBy('name')->get()
            ->groupBy(fn (Product $p) => $p->category->name ?? 'Products')->sortKeys()
            ->map(fn ($products) => $products->map(fn (Product $p) => [
                'value' => 'product:'.$p->id,
                'label' => $p->name.' ('.Format::quantity($p->stock_quantity).' '.$p->unit.' in stock)',
                'price' => (float) $p->unit_price,
                'unit' => $p->unit,
            ])->values()->all())->all();

        $birds = Bird::where('status', 'active')->orderBy('tag_number')->get()->map(fn (Bird $b) => [
            'value' => 'bird:'.$b->id,
            'label' => 'Bird '.$b->tag_number.' ('.ucfirst($b->type).')',
            'price' => null,
            'unit' => 'bird',
        ])->all();

        return $birds ? $groups + ['Tagged birds' => $birds] : $groups;
    }

    /** Turn "product:3" / "bird:7" form rows into sale lines, checking each one can be sold. */
    protected function resolveLines(array $items): array
    {
        $lines = [];
        $birdsUsed = [];

        foreach (array_values($items) as $i => $item) {
            [$kind, $id] = explode(':', $item['item']);
            $fail = fn (string $message) => throw ValidationException::withMessages(["items.{$i}.item" => 'Line '.($i + 1).': '.$message]);

            if ($kind === 'bird') {
                if (isset($birdsUsed[$id])) {
                    $fail('this bird is already on the invoice.');
                }
                if (!Bird::whereKey($id)->where('status', 'active')->lockForUpdate()->exists()) {
                    $fail('this bird is no longer available.');
                }
                $birdsUsed[$id] = true;
                $account = '4000';
            } else {
                $product = Product::with('category')->where('status', 'active')->find($id);
                if (!$product) {
                    $fail('this product is no longer available.');
                }
                $account = $product->category->income_account_code ?? '4020';
            }

            $lines[] = [
                'bird_id' => $kind === 'bird' ? (int) $id : null,
                'product_id' => $kind === 'product' ? (int) $id : null,
                'quantity' => (float) $item['quantity'],
                'unit_price' => (float) $item['unit_price'],
                'line_total' => round($item['quantity'] * $item['unit_price'], 2),
                'income_account' => $account,
            ];
        }

        return $lines;
    }
    public function addPayment(Request $request, Sale $sale)
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'payment_date' => ['required', 'date'],
            'payment_method' => ['required', 'string', 'max:50'],
            'reference' => ['nullable', 'string', 'max:100'],
        ]);

        DB::transaction(function () use ($data, $sale, $request) {
            SalePayment::create([
                'sale_id' => $sale->id,
                'receipt_number' => SalePayment::generateReceiptNumber(),
                'payment_date' => $data['payment_date'],
                'amount' => $data['amount'],
                'payment_method' => $data['payment_method'],
                'reference' => $data['reference'] ?? null,
            ]);

            $paidTotal = $sale->payments()->sum('amount');
            $balance = max(0, $sale->total_amount - $paidTotal);
            $status = $balance <= 0 ? 'paid' : ($paidTotal > 0 ? 'partial' : 'unpaid');

            $sale->update([
                'amount_paid' => $paidTotal,
                'balance' => $balance,
                'payment_status' => $status,
            ]);

            $cashAccount = $this->ledger->findAccountByCode('1000');
            $receivableAccount = $this->ledger->findAccountByCode('1100');

            if ($cashAccount && $receivableAccount) {
                $this->ledger->post(
                    sourceType: 'sale_payment',
                    sourceId: $sale->id,
                    referenceNo: $sale->invoice_number,
                    transactionDate: $data['payment_date'],
                    debitAccountId: $cashAccount->id,
                    creditAccountId: $receivableAccount->id,
                    amount: (float) $data['amount'],
                    description: 'Payment received for '.$sale->invoice_number,
                    branchId: $sale->branch_id,
                    createdBy: $request->user()->id,
                );
            }
        });

        return redirect()->route('sales.show', $sale)->with('success', 'Payment recorded.');
    }

    public function invoicePdf(Sale $sale)
    {
        $sale->load(['items.bird', 'items.product', 'member', 'branch', 'approvedBy']);

        $pdf = Pdf::loadView('sales.invoice_pdf', compact('sale'))->setPaper('A4', 'portrait');

        return $pdf->stream('invoice-'.($sale->invoice_number ?? $sale->id).'.pdf');
    }

    public function receiptsPdf(Sale $sale)
    {
        $sale->load(['payments', 'member']);

        $pdf = Pdf::loadView('sales.receipts_pdf', compact('sale'))->setPaper('A4', 'portrait');

        return $pdf->stream('receipts-'.($sale->invoice_number ?? $sale->id).'.pdf');
    }

    public function emailInvoice(Sale $sale)
    {
        $sale->load(['items.bird', 'items.product', 'member', 'branch', 'approvedBy']);

        if (!$sale->member || empty($sale->member->email)) {
            return back()->with('error', 'This sale has no member email on file to send the invoice to.');
        }

        $tempPath = storage_path('app/temp/invoice-'.$sale->id.'-'.uniqid().'.pdf');
        if (!is_dir(dirname($tempPath))) {
            mkdir(dirname($tempPath), 0755, true);
        }

        Pdf::loadView('sales.invoice_pdf', compact('sale'))->setPaper('A4', 'portrait')->save($tempPath);

        $sent = $this->mailer->sendInvoiceEmail($sale, $tempPath);

        if (file_exists($tempPath)) {
            unlink($tempPath);
        }

        return back()->with($sent ? 'success' : 'error', $sent
            ? 'Invoice emailed to '.$sale->member->email.'.'
            : 'Could not send the invoice email. Check the email settings and try again.');
    }

    public function emailReceipt(Sale $sale, SalePayment $payment)
    {
        abort_unless($payment->sale_id === $sale->id, 404);

        $payment->load('sale.member', 'sale.branch');

        if (!$sale->member || empty($sale->member->email)) {
            return back()->with('error', 'This sale has no member email on file to send the receipt to.');
        }

        $tempPath = storage_path('app/temp/receipt-'.$payment->id.'-'.uniqid().'.pdf');
        if (!is_dir(dirname($tempPath))) {
            mkdir(dirname($tempPath), 0755, true);
        }

        $sale->load(['payments', 'member']);
        Pdf::loadView('sales.receipts_pdf', compact('sale'))->setPaper('A4', 'portrait')->save($tempPath);

        $sent = $this->mailer->sendReceiptEmail($payment, $tempPath);

        if (file_exists($tempPath)) {
            unlink($tempPath);
        }

        return back()->with($sent ? 'success' : 'error', $sent
            ? 'Receipt emailed to '.$sale->member->email.'.'
            : 'Could not send the receipt email. Check the email settings and try again.');
    }

    public function exportPdf(Request $request)
    {
        $rows = $this->filtered($request)->get()->map(fn (Sale $s) => [
            $s->invoice_number, $s->sale_date->format('Y-m-d'), $s->member->name ?? 'Walk-in',
            $s->branch->name ?? '—', 'UGX '.number_format($s->total_amount), 'UGX '.number_format($s->amount_paid),
            'UGX '.number_format($s->balance), ucfirst($s->payment_status),
        ]);

        return $this->exporter->pdfList(
            'Sales',
            ['Invoice', 'Date', 'Member', 'Branch', 'Total', 'Paid', 'Balance', 'Status'],
            $rows,
            'sales.pdf',
            'landscape'
        );
    }

    public function exportCsv(Request $request)
    {
        $rows = $this->filtered($request)->get()->map(fn (Sale $s) => [
            $s->invoice_number, $s->sale_date->format('Y-m-d'), $s->member->name ?? 'Walk-in',
            $s->branch->name ?? '', (float) $s->total_amount, (float) $s->amount_paid,
            (float) $s->balance, ucfirst($s->payment_status),
        ]);

        return $this->exporter->csvList(
            'sales.csv',
            ['Invoice', 'Date', 'Member', 'Branch', 'Total', 'Paid', 'Balance', 'Status'],
            $rows
        );
    }

    protected function filtered(Request $request): Builder
    {
        $query = Sale::with(['member', 'branch', 'items']);

        if ($request->filled('status')) {
            $query->where('payment_status', $request->status);
        }

        if ($request->filled('q')) {
            $q = $request->q;
            $query->where(function ($w) use ($q) {
                $w->where('invoice_number', 'like', "%{$q}%")
                    ->orWhereHas('member', fn ($m) => $m->where('name', 'like', "%{$q}%"));
            });
        }

        return $query->latest('sale_date');
    }
}
