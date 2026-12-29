<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\RespondsWithList;
use App\Models\Branch;
use App\Models\CropHarvest;
use App\Models\CropPlanting;
use App\Models\Product;
use App\Services\ExportService;
use App\Services\StockService;
use App\Support\Format;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CropController extends Controller
{
    use RespondsWithList;

    public function __construct(protected ExportService $exporter, protected StockService $stock) {}

    public function index(Request $request)
    {
        $crops = $this->filtered($request)->paginate(15)->withQueryString();

        return $this->renderList($request, 'crops.index', 'crops._table', compact('crops'));
    }

    public function create()
    {
        return $this->form(new CropPlanting(['planted_date' => today(), 'planting_unit' => 'plants', 'status' => 'growing']));
    }

    public function store(Request $request)
    {
        $crop = CropPlanting::create($this->validated($request) + ['recorded_by' => $request->user()->id]);

        return redirect()->route('crops.show', $crop)->with('success', 'Planting recorded.');
    }

    public function show(CropPlanting $crop)
    {
        $crop->load(['product', 'branch', 'harvests' => fn ($query) => $query->latest('harvest_date')->latest('id')]);

        return view('crops.show', compact('crop'));
    }

    public function edit(CropPlanting $crop)
    {
        return $this->form($crop);
    }

    public function update(Request $request, CropPlanting $crop)
    {
        $crop->update($this->validated($request));

        return redirect()->route('crops.show', $crop)->with('success', 'Planting updated.');
    }

    public function destroy(CropPlanting $crop)
    {
        if ($crop->harvests()->exists()) {
            return back()->with('error', 'This planting has harvests recorded. Delete those first, or set its status to Completed or Failed.');
        }

        $crop->delete();

        return redirect()->route('crops.index')->with('success', 'Planting deleted.');
    }

    public function storeHarvest(Request $request, CropPlanting $crop)
    {
        $data = $request->validate([
            'harvest_date' => ['required', 'date', 'before_or_equal:today', 'after_or_equal:'.$crop->planted_date->toDateString()],
            'quantity' => ['required', 'numeric', 'min:0.01', 'max:99999999'],
            'unit' => [$crop->product_id ? 'nullable' : 'required', 'string', 'max:30'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($crop, $data, $request) {
            // A linked product is stocked in its own unit, so the harvest must use it too.
            $data['unit'] = $crop->product?->unit ?? $data['unit'];
            $harvest = $crop->harvests()->create($data + ['recorded_by' => $request->user()->id]);

            if ($crop->product_id) {
                $this->stock->move(
                    $crop->product_id, 'harvest', (float) $data['quantity'], $data['harvest_date'],
                    'crop_harvest', $harvest->id, 'Harvest: '.$crop->crop_name, $request->user()->id,
                );
            }
            if ($crop->status === 'growing') {
                $crop->update(['status' => 'harvesting']);
            }
        });

        return redirect()->route('crops.show', $crop)->with('success', $crop->product_id
            ? 'Harvest recorded and added to '.$crop->product->name.' stock.'
            : 'Harvest recorded.');
    }

    public function destroyHarvest(CropPlanting $crop, CropHarvest $harvest)
    {
        abort_unless($harvest->crop_planting_id === $crop->id, 404);

        DB::transaction(function () use ($harvest) {
            $this->stock->reverse('crop_harvest', $harvest->id);
            $harvest->delete();
        });

        return redirect()->route('crops.show', $crop)->with('success', 'Harvest deleted.');
    }

    public function export(Request $request, string $format)
    {
        $rows = $this->filtered($request)->get()->map(fn (CropPlanting $c) => [
            $c->crop_name, $c->variety ?? '', $c->field_location ?? '', Format::quantity($c->quantity_planted).' '.$c->planting_unit,
            $c->planted_date->format('Y-m-d'), $c->expected_harvest_date?->format('Y-m-d') ?? '',
            (float) $c->planting_cost, CropPlanting::STATUSES[$c->status] ?? $c->status,
        ]);

        return $this->exporter->list($format, 'Crops Planted',
            ['Crop', 'Variety', 'Field', 'Planted', 'Date', 'Expected harvest', 'Cost (UGX)', 'Status'], $rows, 'crops', 'landscape');
    }

    protected function filtered(Request $request): Builder
    {
        return CropPlanting::with(['product', 'branch', 'harvests'])
            ->when($request->filled('q'), fn ($query) => $query->where(fn ($w) => $w
                ->where('crop_name', 'like', '%'.$request->q.'%')
                ->orWhere('variety', 'like', '%'.$request->q.'%')
                ->orWhere('field_location', 'like', '%'.$request->q.'%')))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->status))
            ->latest('planted_date')->latest('id');
    }

    protected function form(CropPlanting $crop)
    {
        return view('crops.form', [
            'crop' => $crop,
            'products' => Product::where('status', 'active')
                ->when($crop->product_id, fn ($query) => $query->orWhere('id', $crop->product_id))
                ->orderBy('name')->get()->mapWithKeys(fn ($p) => [$p->id => "{$p->name} (per {$p->unit})"]),
            'branches' => Branch::where('status', 'active')->orderBy('name')->pluck('name', 'id'),
        ]);
    }

    protected function validated(Request $request): array
    {
        $data = $request->validate([
            'crop_name' => ['required', 'string', 'max:100'],
            'variety' => ['nullable', 'string', 'max:100'],
            'field_location' => ['nullable', 'string', 'max:150'],
            'quantity_planted' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'planting_unit' => ['required', 'string', 'max:30'],
            'area_acres' => ['nullable', 'numeric', 'min:0', 'max:99999'],
            'planted_date' => ['required', 'date'],
            'expected_harvest_date' => ['nullable', 'date', 'after_or_equal:planted_date'],
            'planting_cost' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'status' => ['required', Rule::in(array_keys(CropPlanting::STATUSES))],
            'product_id' => ['nullable', 'exists:products,id'],
            'branch_id' => ['nullable', 'exists:branches,id'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        $data['planting_cost'] ??= 0;

        return $data;
    }
}
