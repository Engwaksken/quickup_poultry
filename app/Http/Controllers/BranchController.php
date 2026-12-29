<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\RespondsWithList;
use App\Models\Branch;
use App\Services\ExportService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class BranchController extends Controller
{
    use RespondsWithList;

    public function __construct(protected ExportService $exporter) {}

    public function index(Request $request)
    {
        $branches = $this->filtered($request)->paginate(15)->withQueryString();

        return $this->renderList($request, 'branches.index', 'branches._table', compact('branches'));
    }

    public function create()
    {
        return view('branches.form', ['branch' => new Branch()]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        Branch::create($data);

        return redirect()->route('branches.index')->with('success', 'Branch created successfully.');
    }

    public function edit(Branch $branch)
    {
        return view('branches.form', compact('branch'));
    }

    public function update(Request $request, Branch $branch)
    {
        $data = $this->validated($request);
        $branch->update($data);

        return redirect()->route('branches.index')->with('success', 'Branch updated successfully.');
    }

    public function destroy(Branch $branch)
    {
        $branch->delete();

        return redirect()->route('branches.index')->with('success', 'Branch deleted.');
    }

    public function exportPdf(Request $request)
    {
        $rows = $this->filtered($request)->get()->map(fn (Branch $b) => [
            $b->name, $b->location ?? '—', $b->manager_name ?? '—', $b->phone ?? '—',
            $b->members_count, $b->birds_count, ucfirst($b->status),
        ]);

        return $this->exporter->pdfList(
            'Branches',
            ['Name', 'Location', 'Manager', 'Phone', 'Members', 'Birds', 'Status'],
            $rows,
            'branches.pdf'
        );
    }

    public function exportCsv(Request $request)
    {
        $rows = $this->filtered($request)->get()->map(fn (Branch $b) => [
            $b->name, $b->location ?? '', $b->manager_name ?? '', $b->phone ?? '',
            $b->members_count, $b->birds_count, ucfirst($b->status),
        ]);

        return $this->exporter->csvList(
            'branches.csv',
            ['Name', 'Location', 'Manager', 'Phone', 'Members', 'Birds', 'Status'],
            $rows
        );
    }

    protected function filtered(Request $request): Builder
    {
        $query = Branch::withCount(['members', 'birds'])->orderBy('name');

        if ($request->filled('q')) {
            $q = $request->q;
            $query->where(function ($w) use ($q) {
                $w->where('name', 'like', "%{$q}%")
                    ->orWhere('location', 'like', "%{$q}%")
                    ->orWhere('manager_name', 'like', "%{$q}%");
            });
        }

        return $query;
    }

    protected function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'location' => ['nullable', 'string', 'max:200'],
            'manager_name' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:20'],
            'status' => ['required', 'in:active,inactive'],
        ]);
    }
}
