<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\RespondsWithList;
use App\Models\Bird;
use App\Models\GrazingFee;
use App\Models\Member;
use App\Models\MembershipFee;
use App\Services\ExportService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class FeeController extends Controller
{
    use RespondsWithList;

    public function __construct(protected ExportService $exporter) {}

    public function index(Request $request)
    {
        $membershipFees = $this->filteredMembership($request)->paginate(10, ['*'], 'mf_page')->withQueryString();
        $grazingFees = $this->filteredGrazing($request)->paginate(10, ['*'], 'gf_page')->withQueryString();

        return view('fees.index', compact('membershipFees', 'grazingFees'));
    }

    /** Ajax-only: search/pagination target for the membership fees table. */
    public function membershipList(Request $request)
    {
        $membershipFees = $this->filteredMembership($request)->paginate(10, ['*'], 'mf_page')->withQueryString();

        if ($request->ajax()) {
            return view('fees._membership_table', compact('membershipFees'));
        }

        return redirect()->route('fees.index', $request->query());
    }

    /** Ajax-only: search/pagination target for the grazing fees table. */
    public function grazingList(Request $request)
    {
        $grazingFees = $this->filteredGrazing($request)->paginate(10, ['*'], 'gf_page')->withQueryString();

        if ($request->ajax()) {
            return view('fees._grazing_table', compact('grazingFees'));
        }

        return redirect()->route('fees.index', $request->query());
    }

    public function createMembership()
    {
        return view('fees.membership_form', [
            'fee' => new MembershipFee(),
            'members' => Member::where('status', 'active')->orderBy('name')->get(),
        ]);
    }

    public function storeMembership(Request $request)
    {
        $data = $request->validate([
            'member_id' => ['required', 'exists:members,id'],
            'amount' => ['required', 'numeric', 'min:0'],
            'payment_date' => ['required', 'date'],
            'year' => ['nullable', 'integer'],
            'notes' => ['nullable', 'string'],
        ]);

        MembershipFee::create($data);

        Member::where('id', $data['member_id'])->update(['membership_fee_paid' => true]);

        return redirect()->route('fees.index')->with('success', 'Membership fee recorded.');
    }

    public function destroyMembership(MembershipFee $membershipFee)
    {
        $membershipFee->delete();

        return redirect()->route('fees.index')->with('success', 'Membership fee record deleted.');
    }

    public function createGrazing()
    {
        return view('fees.grazing_form', [
            'fee' => new GrazingFee(),
            'members' => Member::where('status', 'active')->orderBy('name')->get(),
            'birds' => Bird::where('status', 'active')->orderBy('tag_number')->get(),
        ]);
    }

    public function storeGrazing(Request $request)
    {
        $data = $request->validate([
            'member_id' => ['nullable', 'exists:members,id'],
            'bird_id' => ['nullable', 'exists:birds,id'],
            'amount' => ['required', 'numeric', 'min:0'],
            'payment_date' => ['required', 'date'],
            'year' => ['nullable', 'integer'],
            'notes' => ['nullable', 'string'],
        ]);

        GrazingFee::create($data);

        return redirect()->route('fees.index')->with('success', 'Grazing fee recorded.');
    }

    public function destroyGrazing(GrazingFee $grazingFee)
    {
        $grazingFee->delete();

        return redirect()->route('fees.index')->with('success', 'Grazing fee record deleted.');
    }

    public function exportMembershipPdf(Request $request)
    {
        $rows = $this->filteredMembership($request)->get()->map(fn (MembershipFee $f) => [
            $f->payment_date->format('Y-m-d'), $f->member->name ?? '—', 'UGX '.number_format($f->amount), $f->year ?? '—',
        ]);

        return $this->exporter->pdfList('Membership Fees', ['Date', 'Member', 'Amount', 'Year'], $rows, 'membership-fees.pdf');
    }

    public function exportMembershipCsv(Request $request)
    {
        $rows = $this->filteredMembership($request)->get()->map(fn (MembershipFee $f) => [
            $f->payment_date->format('Y-m-d'), $f->member->name ?? '', (float) $f->amount, $f->year ?? '',
        ]);

        return $this->exporter->csvList('membership-fees.csv', ['Date', 'Member', 'Amount', 'Year'], $rows);
    }

    public function exportGrazingPdf(Request $request)
    {
        $rows = $this->filteredGrazing($request)->get()->map(fn (GrazingFee $f) => [
            $f->payment_date->format('Y-m-d'), $f->member->name ?? '—', $f->bird->tag_number ?? '—', 'UGX '.number_format($f->amount), $f->year ?? '—',
        ]);

        return $this->exporter->pdfList('Grazing Fees', ['Date', 'Member', 'Bird', 'Amount', 'Year'], $rows, 'grazing-fees.pdf');
    }

    public function exportGrazingCsv(Request $request)
    {
        $rows = $this->filteredGrazing($request)->get()->map(fn (GrazingFee $f) => [
            $f->payment_date->format('Y-m-d'), $f->member->name ?? '', $f->bird->tag_number ?? '', (float) $f->amount, $f->year ?? '',
        ]);

        return $this->exporter->csvList('grazing-fees.csv', ['Date', 'Member', 'Bird', 'Amount', 'Year'], $rows);
    }

    protected function filteredMembership(Request $request): Builder
    {
        $query = MembershipFee::with('member');

        if ($request->filled('mf_q')) {
            $q = $request->input('mf_q');
            $query->whereHas('member', fn ($w) => $w->where('name', 'like', "%{$q}%"));
        }

        return $query->orderByDesc('payment_date');
    }

    protected function filteredGrazing(Request $request): Builder
    {
        $query = GrazingFee::with(['member', 'bird']);

        if ($request->filled('gf_q')) {
            $q = $request->input('gf_q');
            $query->where(function ($w) use ($q) {
                $w->whereHas('member', fn ($m) => $m->where('name', 'like', "%{$q}%"))
                    ->orWhereHas('bird', fn ($b) => $b->where('tag_number', 'like', "%{$q}%"));
            });
        }

        return $query->orderByDesc('payment_date');
    }
}
