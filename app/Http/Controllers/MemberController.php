<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\RespondsWithList;
use App\Models\Branch;
use App\Models\Member;
use App\Models\User;
use App\Services\ExportService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class MemberController extends Controller
{
    use RespondsWithList;

    public function __construct(protected ExportService $exporter) {}

    public function index(Request $request)
    {
        $members = $this->filtered($request)->paginate(15)->withQueryString();
        $branches = Branch::where('status', 'active')->orderBy('name')->get();

        return $this->renderList($request, 'members.index', 'members._table', compact('members', 'branches'));
    }

    public function create()
    {
        $branches = Branch::where('status', 'active')->orderBy('name')->get();

        return view('members.form', ['member' => new Member(), 'branches' => $branches]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:100'],
            'address' => ['nullable', 'string'],
            'branch_id' => ['nullable', 'exists:branches,id'],
            'joined_date' => ['nullable', 'date'],
            'status' => ['required', 'in:active,inactive'],
            'notes' => ['nullable', 'string'],
            'create_login' => ['nullable', 'boolean'],
            'password' => ['nullable', 'string', 'min:6'],
        ]);

        DB::transaction(function () use ($data) {
            $userId = null;

            if (!empty($data['create_login']) && !empty($data['email'])) {
                $user = User::create([
                    'name' => $data['name'],
                    'email' => $data['email'],
                    'password' => Hash::make($data['password'] ?: 'password123'),
                    'role' => 'member',
                    'branch_id' => $data['branch_id'] ?? null,
                    'status' => 'active',
                ]);
                $userId = $user->id;
            }

            Member::create([
                'user_id' => $userId,
                'membership_number' => Member::generateMembershipNumber(),
                'name' => $data['name'],
                'phone' => $data['phone'] ?? null,
                'email' => $data['email'] ?? null,
                'address' => $data['address'] ?? null,
                'branch_id' => $data['branch_id'] ?? null,
                'joined_date' => $data['joined_date'] ?? now()->toDateString(),
                'status' => $data['status'],
                'notes' => $data['notes'] ?? null,
            ]);
        });

        return redirect()->route('members.index')->with('success', 'Member registered successfully.');
    }

    public function edit(Member $member)
    {
        $branches = Branch::where('status', 'active')->orderBy('name')->get();

        return view('members.form', compact('member', 'branches'));
    }

    public function update(Request $request, Member $member)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:100'],
            'address' => ['nullable', 'string'],
            'branch_id' => ['nullable', 'exists:branches,id'],
            'membership_fee_paid' => ['nullable', 'boolean'],
            'joined_date' => ['nullable', 'date'],
            'status' => ['required', 'in:active,inactive'],
            'notes' => ['nullable', 'string'],
        ]);

        $data['membership_fee_paid'] = $request->boolean('membership_fee_paid');
        $member->update($data);

        return redirect()->route('members.index')->with('success', 'Member updated successfully.');
    }

    public function destroy(Member $member)
    {
        $member->delete();

        return redirect()->route('members.index')->with('success', 'Member removed.');
    }

    public function exportPdf(Request $request)
    {
        $rows = $this->filtered($request)->get()->map(fn (Member $m) => [
            $m->membership_number, $m->name, $m->phone ?? '—', $m->branch->name ?? '—',
            $m->birds_count, $m->membership_fee_paid ? 'Yes' : 'No', ucfirst($m->status),
        ]);

        return $this->exporter->pdfList(
            'Members',
            ['No.', 'Name', 'Phone', 'Branch', 'Birds', 'Fee Paid', 'Status'],
            $rows,
            'members.pdf'
        );
    }

    public function exportCsv(Request $request)
    {
        $rows = $this->filtered($request)->get()->map(fn (Member $m) => [
            $m->membership_number, $m->name, $m->phone ?? '', $m->branch->name ?? '',
            $m->birds_count, $m->membership_fee_paid ? 'Yes' : 'No', ucfirst($m->status),
        ]);

        return $this->exporter->csvList(
            'members.csv',
            ['No.', 'Name', 'Phone', 'Branch', 'Birds', 'Fee Paid', 'Status'],
            $rows
        );
    }

    protected function filtered(Request $request): Builder
    {
        $query = Member::with('branch')->withCount('birds');

        if ($request->filled('branch_id')) {
            $query->where('branch_id', $request->branch_id);
        }

        if ($request->filled('q')) {
            $q = $request->q;
            $query->where(fn ($w) => $w->where('name', 'like', "%{$q}%")
                ->orWhere('membership_number', 'like', "%{$q}%")
                ->orWhere('phone', 'like', "%{$q}%"));
        }

        return $query->orderBy('name');
    }
}
