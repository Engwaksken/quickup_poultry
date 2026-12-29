<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\RespondsWithList;
use App\Models\Bird;
use App\Models\Branch;
use App\Models\Investment;
use App\Services\ExportService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class InvestmentController extends Controller
{
    use RespondsWithList;

    public function __construct(protected ExportService $exporter) {}

    public function index(Request $request)
    {
        $investments = $this->filtered($request)->paginate(15)->withQueryString();

        return $this->renderList($request, 'investments.index', 'investments._table', compact('investments'));
    }

    public function create()
    {
        return view('investments.form', [
            'investment' => new Investment(),
            'birds' => Bird::orderBy('tag_number')->get(),
            'branches' => Branch::where('status', 'active')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        Investment::create($this->validated($request));

        return redirect()->route('investments.index')->with('success', 'Investment recorded successfully.');
    }

    public function edit(Investment $investment)
    {
        return view('investments.form', [
            'investment' => $investment,
            'birds' => Bird::orderBy('tag_number')->get(),
            'branches' => Branch::where('status', 'active')->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Investment $investment)
    {
        $investment->update($this->validated($request));

        return redirect()->route('investments.index')->with('success', 'Investment updated successfully.');
    }

    public function destroy(Investment $investment)
    {
        $investment->delete();

        return redirect()->route('investments.index')->with('success', 'Investment deleted.');
    }

    public function exportPdf(Request $request)
    {
        $rows = $this->filtered($request)->get()->map(fn (Investment $i) => [
            $i->investment_date->format('Y-m-d'), $i->investor_name, $i->investor_contact ?? '—',
            $i->bird->tag_number ?? '—', $i->branch->name ?? '—', 'UGX '.number_format($i->amount), ucfirst($i->status),
        ]);

        return $this->exporter->pdfList(
            'Investments',
            ['Date', 'Investor', 'Contact', 'Bird', 'Branch', 'Amount', 'Status'],
            $rows,
            'investments.pdf'
        );
    }

    public function exportCsv(Request $request)
    {
        $rows = $this->filtered($request)->get()->map(fn (Investment $i) => [
            $i->investment_date->format('Y-m-d'), $i->investor_name, $i->investor_contact ?? '',
            $i->bird->tag_number ?? '', $i->branch->name ?? '', (float) $i->amount, ucfirst($i->status),
        ]);

        return $this->exporter->csvList(
            'investments.csv',
            ['Date', 'Investor', 'Contact', 'Bird', 'Branch', 'Amount', 'Status'],
            $rows
        );
    }

    protected function filtered(Request $request): Builder
    {
        $query = Investment::with(['bird', 'branch']);

        if ($request->filled('q')) {
            $q = $request->q;
            $query->where(fn ($w) => $w->where('investor_name', 'like', "%{$q}%")->orWhere('investor_contact', 'like', "%{$q}%"));
        }

        return $query->orderByDesc('investment_date');
    }

    protected function validated(Request $request): array
    {
        return $request->validate([
            'investor_name' => ['required', 'string', 'max:100'],
            'investor_contact' => ['nullable', 'string', 'max:100'],
            'bird_id' => ['nullable', 'exists:birds,id'],
            'branch_id' => ['nullable', 'exists:branches,id'],
            'amount' => ['required', 'numeric', 'min:0'],
            'investment_date' => ['required', 'date'],
            'return_date' => ['nullable', 'date'],
            'status' => ['required', 'in:active,returned,withdrawn'],
            'notes' => ['nullable', 'string'],
        ]);
    }
}
