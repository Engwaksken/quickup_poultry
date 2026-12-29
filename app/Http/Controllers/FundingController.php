<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\RespondsWithList;
use App\Models\Branch;
use App\Models\FundingSource;
use App\Models\LoanRepayment;
use App\Services\ExportService;
use App\Services\LedgerService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Money coming in that is not a sale: loans, grants, owner capital and other farm income. */
class FundingController extends Controller
{
    use RespondsWithList;

    public function __construct(protected ExportService $exporter, protected LedgerService $ledger) {}

    public function index(Request $request)
    {
        return $this->renderList($request, 'funding.index', 'funding._table', [
            'sources' => $this->filtered($request)->paginate(15)->withQueryString(),
            'totals' => FundingSource::selectRaw('type, sum(amount) as total')->groupBy('type')->pluck('total', 'type'),
            'outstanding' => FundingSource::totalOutstanding(),
        ]);
    }

    public function create(Request $request)
    {
        $type = array_key_exists($request->input('type', ''), FundingSource::TYPES) ? $request->input('type') : 'loan';

        return $this->form(new FundingSource(['type' => $type, 'received_date' => today()]));
    }

    public function store(Request $request)
    {
        $funding = DB::transaction(function () use ($request) {
            $funding = FundingSource::create($this->validated($request) + ['recorded_by' => $request->user()->id]);
            $this->postToLedger($funding);

            return $funding;
        });

        return redirect()->route('funding.show', $funding)->with('success', FundingSource::TYPES[$funding->type].' recorded and posted to the ledger.');
    }

    public function show(FundingSource $funding)
    {
        $funding->load(['branch', 'assets', 'repayments' => fn ($query) => $query->latest('payment_date')->latest('id')]);

        return view('funding.show', compact('funding'));
    }

    public function edit(FundingSource $funding)
    {
        return $this->form($funding);
    }

    public function update(Request $request, FundingSource $funding)
    {
        $data = $this->validated($request);
        $repaid = $funding->principalRepaid();

        if ($funding->repayments()->exists() && $data['type'] !== 'loan') {
            throw ValidationException::withMessages(['type' => 'This loan has repayments, so its type cannot be changed.']);
        }
        if ($data['amount'] < $repaid) {
            throw ValidationException::withMessages(['amount' => 'The amount cannot be less than the UGX '.number_format($repaid).' already repaid.']);
        }

        DB::transaction(function () use ($funding, $data) {
            $funding->update($data);
            $this->ledger->reverse('funding', $funding->id);
            $this->postToLedger($funding);
        });

        return redirect()->route('funding.show', $funding)->with('success', 'Record updated.');
    }

    public function destroy(FundingSource $funding)
    {
        if ($funding->repayments()->exists()) {
            return back()->with('error', 'This loan has repayments. Delete the repayments first.');
        }

        DB::transaction(function () use ($funding) {
            $this->ledger->reverse('funding', $funding->id);
            $funding->delete();
        });

        return redirect()->route('funding.index')->with('success', 'Record deleted.');
    }

    public function storeRepayment(Request $request, FundingSource $funding)
    {
        abort_unless($funding->isLoan(), 404);

        $data = $request->validate([
            'principal' => ['nullable', 'numeric', 'min:0'],
            'interest' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'payment_date' => ['required', 'date', 'before_or_equal:today', 'after_or_equal:'.$funding->received_date->toDateString()],
            'payment_method' => ['required', 'in:cash,mobile_money,bank'],
            'reference' => ['nullable', 'string', 'max:100'],
        ]);
        $data['principal'] ??= 0;
        $data['interest'] ??= 0;

        if ($data['principal'] + $data['interest'] <= 0) {
            throw ValidationException::withMessages(['principal' => 'Enter the loan amount repaid, the interest paid, or both.']);
        }

        DB::transaction(function () use ($funding, $data, $request) {
            // Lock the loan so two people recording at once cannot repay more than is owed.
            $loan = FundingSource::lockForUpdate()->findOrFail($funding->id);
            if ($data['principal'] > $loan->outstanding()) {
                throw ValidationException::withMessages(['principal' => 'Only UGX '.number_format($loan->outstanding()).' is still owed on this loan.']);
            }

            $repayment = $loan->repayments()->create($data + ['recorded_by' => $request->user()->id]);
            $post = fn (string $account, $amount, string $label) => $this->ledger->postByCode(
                $account, '1000', (float) $amount, 'loan_repayment', $repayment->id, $this->reference($loan),
                $data['payment_date'], $label.': '.$loan->source_name, $loan->branch_id, $request->user()->id,
            );

            $post('2100', $data['principal'], 'Loan repayment');
            if ($data['interest'] > 0) {
                $post($this->ledger->loanInterestAccountCode(), $data['interest'], 'Loan interest');
            }
        });

        return redirect()->route('funding.show', $funding)->with('success', 'Repayment recorded.');
    }

    public function destroyRepayment(FundingSource $funding, LoanRepayment $repayment)
    {
        abort_unless($repayment->funding_source_id === $funding->id, 404);

        DB::transaction(function () use ($repayment) {
            $this->ledger->reverse('loan_repayment', $repayment->id);
            $repayment->delete();
        });

        return redirect()->route('funding.show', $funding)->with('success', 'Repayment deleted.');
    }

    public function export(Request $request, string $format)
    {
        $rows = $this->filtered($request)->get()->map(fn (FundingSource $f) => [
            $f->received_date->format('Y-m-d'), FundingSource::TYPES[$f->type] ?? $f->type, $f->source_name, $f->purpose ?? '',
            (float) $f->amount, $f->isLoan() ? $f->principalRepaid() : '', $f->isLoan() ? $f->outstanding() : '',
            $f->due_date?->format('Y-m-d') ?? '',
        ]);

        return $this->exporter->list($format, 'Income Sources and Loans',
            ['Received', 'Type', 'From', 'Purpose', 'Amount (UGX)', 'Repaid (UGX)', 'Still owed (UGX)', 'Due'], $rows, 'income-sources', 'landscape');
    }

    protected function reference(FundingSource $funding): string
    {
        return 'FND-'.str_pad((string) $funding->id, 5, '0', STR_PAD_LEFT);
    }

    protected function postToLedger(FundingSource $funding): void
    {
        $this->ledger->postByCode(
            '1000', FundingSource::LEDGER_ACCOUNTS[$funding->type], (float) $funding->amount, 'funding', $funding->id,
            $this->reference($funding), $funding->received_date->toDateString(),
            FundingSource::TYPES[$funding->type].': '.$funding->source_name, $funding->branch_id, $funding->recorded_by,
        );
    }

    protected function filtered(Request $request): Builder
    {
        return FundingSource::with('branch')->withSum('repayments', 'principal')
            ->when($request->filled('q'), fn ($query) => $query->where(fn ($w) => $w
                ->where('source_name', 'like', '%'.$request->q.'%')
                ->orWhere('purpose', 'like', '%'.$request->q.'%')
                ->orWhere('reference', 'like', '%'.$request->q.'%')))
            ->when($request->filled('type'), fn ($query) => $query->where('type', $request->type))
            ->latest('received_date')->latest('id');
    }

    protected function form(FundingSource $funding)
    {
        return view('funding.form', [
            'funding' => $funding,
            'branches' => Branch::where('status', 'active')->orderBy('name')->pluck('name', 'id'),
        ]);
    }

    protected function validated(Request $request): array
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(FundingSource::TYPES))],
            'source_name' => ['required', 'string', 'max:150'],
            'purpose' => ['nullable', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:1', 'max:999999999999'],
            'received_date' => ['required', 'date'],
            'interest_rate' => ['nullable', 'numeric', 'min:0', 'max:1000'],
            'due_date' => ['nullable', 'date', 'after_or_equal:received_date'],
            'reference' => ['nullable', 'string', 'max:100'],
            'branch_id' => ['nullable', 'exists:branches,id'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        if ($data['type'] !== 'loan') {
            $data['interest_rate'] = $data['due_date'] = null;
        }

        return $data;
    }
}
