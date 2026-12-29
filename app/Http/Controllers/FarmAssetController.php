<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\RespondsWithList;
use App\Models\Branch;
use App\Models\FarmAsset;
use App\Models\FundingSource;
use App\Services\ExportService;
use App\Services\LedgerService;
use App\Support\Format;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class FarmAssetController extends Controller
{
    use RespondsWithList;

    public function __construct(protected ExportService $exporter, protected LedgerService $ledger) {}

    public function index(Request $request)
    {
        return $this->renderList($request, 'assets.index', 'assets._table', [
            'assets' => $this->filtered($request)->paginate(15)->withQueryString(),
            'totals' => [
                'count' => FarmAsset::owned()->count(),
                'cost' => FarmAsset::owned()->sum('acquisition_cost'),
                'value' => FarmAsset::owned()->sum(DB::raw('COALESCE(current_value, acquisition_cost)')),
            ],
        ]);
    }

    public function create(Request $request)
    {
        return $this->form(new FarmAsset([
            'quantity' => 1, 'acquisition_date' => today(), 'status' => 'in_use', 'post_to_ledger' => true,
            'funding_source_id' => $request->integer('funding') ?: null,
        ]));
    }

    public function store(Request $request)
    {
        DB::transaction(function () use ($request) {
            $asset = FarmAsset::create($this->validated($request) + ['recorded_by' => $request->user()->id]);
            $this->postToLedger($asset);
        });

        return redirect()->route('assets.index')->with('success', 'Asset recorded.');
    }

    public function edit(FarmAsset $asset)
    {
        return $this->form($asset);
    }

    public function update(Request $request, FarmAsset $asset)
    {
        DB::transaction(function () use ($request, $asset) {
            $asset->update($this->validated($request));
            $this->ledger->reverse('farm_asset', $asset->id);
            $this->postToLedger($asset);
        });

        return redirect()->route('assets.index')->with('success', 'Asset updated.');
    }

    public function destroy(FarmAsset $asset)
    {
        DB::transaction(function () use ($asset) {
            $this->ledger->reverse('farm_asset', $asset->id);
            $asset->delete();
        });

        return redirect()->route('assets.index')->with('success', 'Asset deleted.');
    }

    public function export(Request $request, string $format)
    {
        $rows = $this->filtered($request)->get()->map(fn (FarmAsset $a) => [
            $a->name, FarmAsset::CATEGORIES[$a->category] ?? $a->category, Format::quantity($a->quantity),
            $a->acquisition_date->format('Y-m-d'), (float) $a->acquisition_cost, (float) ($a->current_value ?? $a->acquisition_cost),
            $a->fundingSource->source_name ?? '', FarmAsset::STATUSES[$a->status] ?? $a->status,
        ]);

        return $this->exporter->list($format, 'Farm Assets',
            ['Asset', 'Category', 'Qty', 'Acquired', 'Cost (UGX)', 'Value now (UGX)', 'Paid from', 'Status'], $rows, 'farm-assets', 'landscape');
    }

    protected function postToLedger(FarmAsset $asset): void
    {
        if (!$asset->post_to_ledger) {
            return;
        }

        $this->ledger->postByCode(
            '1300', '1000', (float) $asset->acquisition_cost, 'farm_asset', $asset->id, 'AST-'.str_pad((string) $asset->id, 5, '0', STR_PAD_LEFT),
            $asset->acquisition_date->toDateString(), 'Asset acquired: '.$asset->name, $asset->branch_id, $asset->recorded_by,
        );
    }

    protected function filtered(Request $request): Builder
    {
        return FarmAsset::with(['branch', 'fundingSource'])
            ->when($request->filled('q'), fn ($query) => $query->where(fn ($w) => $w
                ->where('name', 'like', '%'.$request->q.'%')
                ->orWhere('location', 'like', '%'.$request->q.'%')
                ->orWhere('supplier', 'like', '%'.$request->q.'%')))
            ->when($request->filled('category'), fn ($query) => $query->where('category', $request->category))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->status))
            ->latest('acquisition_date')->latest('id');
    }

    protected function form(FarmAsset $asset)
    {
        return view('assets.form', [
            'asset' => $asset,
            'fundingSources' => FundingSource::latest('received_date')->get()->mapWithKeys(fn ($f) => [
                $f->id => FundingSource::TYPES[$f->type].': '.$f->source_name.' ('.$f->received_date->format('M Y').')',
            ]),
            'branches' => Branch::where('status', 'active')->orderBy('name')->pluck('name', 'id'),
        ]);
    }

    protected function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'category' => ['required', Rule::in(array_keys(FarmAsset::CATEGORIES))],
            'quantity' => ['required', 'numeric', 'min:0.01', 'max:99999999'],
            'acquisition_date' => ['required', 'date'],
            'acquisition_cost' => ['required', 'numeric', 'min:0', 'max:999999999999'],
            'current_value' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'status' => ['required', Rule::in(array_keys(FarmAsset::STATUSES))],
            'location' => ['nullable', 'string', 'max:150'],
            'supplier' => ['nullable', 'string', 'max:150'],
            'funding_source_id' => ['nullable', 'exists:funding_sources,id'],
            'branch_id' => ['nullable', 'exists:branches,id'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        $data['post_to_ledger'] = $request->boolean('post_to_ledger');

        return $data;
    }
}
