<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\RespondsWithList;
use App\Models\Bird;
use App\Models\Branch;
use App\Models\Member;
use App\Services\ExportService;
use App\Services\MailService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class BirdController extends Controller
{
    use RespondsWithList;

    public function __construct(protected MailService $mailer, protected ExportService $exporter) {}

    public function index(Request $request)
    {
        $birds = $this->filtered($request)->paginate(20)->withQueryString();
        $branches = Branch::where('status', 'active')->orderBy('name')->get();
        $members = Member::where('status', 'active')->orderBy('name')->get();
        $statusCounts = Bird::selectRaw('status, count(*) as cnt')->groupBy('status')->pluck('cnt', 'status');

        return $this->renderList($request, 'birds.index', 'birds._table', compact('birds', 'branches', 'members', 'statusCounts'));
    }

    public function create()
    {
        $branches = Branch::where('status', 'active')->orderBy('name')->get();
        $members = Member::where('status', 'active')->orderBy('name')->get();

        return view('birds.form', ['bird' => new Bird(), 'branches' => $branches, 'members' => $members]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        if ($request->hasFile('photo')) {
            $data['photo'] = $this->storePhoto($request);
        }

        if (empty($data['tag_number'])) {
            $data['tag_number'] = Bird::generateTagNumber();
        }

        Bird::create($data);

        return redirect()->route('birds.index')->with('success', 'Bird recorded successfully.');
    }

    public function edit(Bird $bird)
    {
        $branches = Branch::where('status', 'active')->orderBy('name')->get();
        $members = Member::where('status', 'active')->orderBy('name')->get();

        return view('birds.form', compact('bird', 'branches', 'members'));
    }

    public function update(Request $request, Bird $bird)
    {
        $data = $this->validated($request, $bird->id);

        if ($request->hasFile('photo')) {
            $data['photo'] = $this->storePhoto($request);
        }

        $bird->update($data);

        return redirect()->route('birds.index')->with('success', 'Bird updated successfully.');
    }

    public function destroy(Bird $bird)
    {
        $bird->delete();

        return redirect()->route('birds.index')->with('success', 'Bird deleted.');
    }

    /** Monthly growth images for a bird */
    public function images(Bird $bird)
    {
        $images = $bird->monthlyImages()->latest('image_month')->get();

        return view('birds.images', compact('bird', 'images'));
    }

    public function storeImage(Request $request, Bird $bird)
    {
        $data = $request->validate([
            'image_month' => ['required', 'date'],
            'weight' => ['required', 'numeric'],
            'notes' => ['nullable', 'string'],
            'photo' => ['required', 'image', 'max:8192'],
        ]);

        $path = $request->file('photo')->store('uploads/bird_monthly', 'public');

        $image = $bird->monthlyImages()->create([
            'member_id' => $bird->member_id,
            'image_month' => $data['image_month'],
            'weight' => $data['weight'],
            'image_path' => $path,
            'notes' => $data['notes'] ?? null,
            'uploaded_by' => $request->user()->id,
        ]);

        $bird->update(['weight' => $data['weight']]);

        if ($bird->member_id) {
            try {
                $this->mailer->sendMonthlyBirdImageNotification($image);
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return back()->with('success', 'Monthly growth photo uploaded.');
    }

    public function exportPdf(Request $request)
    {
        $rows = $this->filtered($request)->get()->map(fn (Bird $b) => [
            $b->tag_number, ucfirst($b->type), $b->weight.' kg', $b->member->name ?? '—',
            $b->branch->name ?? '—', ucfirst($b->status), ucfirst($b->source),
        ]);

        return $this->exporter->pdfList(
            'Birds',
            ['Tag', 'Type', 'Weight', 'Member', 'Branch', 'Status', 'Source'],
            $rows,
            'birds.pdf'
        );
    }

    public function exportCsv(Request $request)
    {
        $rows = $this->filtered($request)->get()->map(fn (Bird $b) => [
            $b->tag_number, ucfirst($b->type), $b->weight, $b->member->name ?? '',
            $b->branch->name ?? '', ucfirst($b->status), ucfirst($b->source),
        ]);

        return $this->exporter->csvList(
            'birds.csv',
            ['Tag', 'Type', 'Weight (kg)', 'Member', 'Branch', 'Status', 'Source'],
            $rows
        );
    }

    protected function filtered(Request $request): Builder
    {
        $query = Bird::with(['member', 'branch']);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('branch_id')) {
            $query->where('branch_id', $request->branch_id);
        }
        if ($request->filled('q')) {
            $query->where('tag_number', 'like', '%'.$request->q.'%');
        }

        return $query->orderByDesc('id');
    }

    protected function storePhoto(Request $request): string
    {
        return $request->file('photo')->store('uploads/birds', 'public');
    }

    protected function validated(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'tag_number' => ['nullable', 'string', 'max:30', 'unique:birds,tag_number'.($ignoreId ? ",$ignoreId" : '')],
            'weight' => ['nullable', 'numeric'],
            'description' => ['nullable', 'string'],
            'member_id' => ['nullable', 'exists:members,id'],
            'branch_id' => ['nullable', 'exists:branches,id'],
            'parent_id' => ['nullable', 'exists:birds,id'],
            'type' => ['required', 'in:hen,rooster,chick,broiler'],
            'status' => ['required', 'in:active,sold,donated,dead,returned,reassigned'],
            'source' => ['required', 'in:purchased,donated,invested,hatched'],
            'acquisition_date' => ['nullable', 'date'],
            'acquisition_cost' => ['nullable', 'numeric'],
            'notes' => ['nullable', 'string'],
        ]);
    }
}
