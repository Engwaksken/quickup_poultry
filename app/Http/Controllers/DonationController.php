<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\RespondsWithList;
use App\Models\Bird;
use App\Models\Branch;
use App\Models\Donation;
use App\Models\Member;
use App\Services\ExportService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class DonationController extends Controller
{
    use RespondsWithList;

    public function __construct(protected ExportService $exporter) {}

    public function index(Request $request)
    {
        $donations = $this->filtered($request)->paginate(15)->withQueryString();

        return $this->renderList($request, 'donations.index', 'donations._table', compact('donations'));
    }

    public function create()
    {
        return view('donations.form', [
            'donation' => new Donation(),
            'birds' => Bird::orderBy('tag_number')->get(),
            'members' => Member::where('status', 'active')->orderBy('name')->get(),
            'branches' => Branch::where('status', 'active')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        Donation::create($data);

        return redirect()->route('donations.index')->with('success', 'Donation recorded successfully.');
    }

    public function edit(Donation $donation)
    {
        return view('donations.form', [
            'donation' => $donation,
            'birds' => Bird::orderBy('tag_number')->get(),
            'members' => Member::where('status', 'active')->orderBy('name')->get(),
            'branches' => Branch::where('status', 'active')->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Donation $donation)
    {
        $donation->update($this->validated($request));

        return redirect()->route('donations.index')->with('success', 'Donation updated successfully.');
    }

    public function destroy(Donation $donation)
    {
        $donation->delete();

        return redirect()->route('donations.index')->with('success', 'Donation deleted.');
    }

    public function exportPdf(Request $request)
    {
        $rows = $this->filtered($request)->get()->map(fn (Donation $d) => [
            $d->donation_date->format('Y-m-d'), $d->donor_name, $d->donor_contact ?? '—',
            $d->bird->tag_number ?? '—', $d->member->name ?? '—', $d->branch->name ?? '—', 'UGX '.number_format($d->amount),
        ]);

        return $this->exporter->pdfList(
            'Donations',
            ['Date', 'Donor', 'Contact', 'Bird', 'Member', 'Branch', 'Amount'],
            $rows,
            'donations.pdf'
        );
    }

    public function exportCsv(Request $request)
    {
        $rows = $this->filtered($request)->get()->map(fn (Donation $d) => [
            $d->donation_date->format('Y-m-d'), $d->donor_name, $d->donor_contact ?? '',
            $d->bird->tag_number ?? '', $d->member->name ?? '', $d->branch->name ?? '', (float) $d->amount,
        ]);

        return $this->exporter->csvList(
            'donations.csv',
            ['Date', 'Donor', 'Contact', 'Bird', 'Member', 'Branch', 'Amount'],
            $rows
        );
    }

    protected function filtered(Request $request): Builder
    {
        $query = Donation::with(['bird', 'member', 'branch']);

        if ($request->filled('q')) {
            $q = $request->q;
            $query->where(fn ($w) => $w->where('donor_name', 'like', "%{$q}%")->orWhere('donor_contact', 'like', "%{$q}%"));
        }

        return $query->orderByDesc('donation_date');
    }

    protected function validated(Request $request): array
    {
        return $request->validate([
            'donor_name' => ['required', 'string', 'max:100'],
            'donor_contact' => ['nullable', 'string', 'max:100'],
            'bird_id' => ['nullable', 'exists:birds,id'],
            'member_id' => ['nullable', 'exists:members,id'],
            'branch_id' => ['nullable', 'exists:branches,id'],
            'amount' => ['nullable', 'numeric'],
            'donation_date' => ['required', 'date'],
            'notes' => ['nullable', 'string'],
        ]);
    }
}
