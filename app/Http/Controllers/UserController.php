<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\RespondsWithList;
use App\Models\Branch;
use App\Models\User;
use App\Services\ExportService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    use RespondsWithList;

    public function __construct(protected ExportService $exporter) {}

    public function index(Request $request)
    {
        $users = $this->filtered($request)->paginate(15)->withQueryString();

        return $this->renderList($request, 'users.index', 'users._table', compact('users'));
    }

    public function create()
    {
        return view('users.form', [
            'user' => new User(),
            'branches' => Branch::where('status', 'active')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:100', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
            'role' => ['required', 'in:admin,branch_manager,field_officer,accountant,member'],
            'branch_id' => ['nullable', 'exists:branches,id'],
            'status' => ['required', 'in:active,inactive'],
        ]);

        $data['password'] = Hash::make($data['password']);
        User::create($data);

        return redirect()->route('users.index')->with('success', 'User created successfully.');
    }

    public function edit(User $user)
    {
        return view('users.form', [
            'user' => $user,
            'branches' => Branch::where('status', 'active')->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:100', 'unique:users,email,'.$user->id],
            'password' => ['nullable', 'string', 'min:6'],
            'role' => ['required', 'in:admin,branch_manager,field_officer,accountant,member'],
            'branch_id' => ['nullable', 'exists:branches,id'],
            'status' => ['required', 'in:active,inactive'],
        ]);

        if (!empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        $user->update($data);

        return redirect()->route('users.index')->with('success', 'User updated successfully.');
    }

    public function destroy(User $user)
    {
        $user->delete();

        return redirect()->route('users.index')->with('success', 'User deleted.');
    }

    public function exportPdf(Request $request)
    {
        $rows = $this->filtered($request)->get()->map(fn (User $u) => [
            $u->name, $u->email, ucfirst(str_replace('_', ' ', $u->role)),
            $u->branch->name ?? '—', ucfirst($u->status), $u->last_login?->format('Y-m-d H:i') ?? 'Never',
        ]);

        return $this->exporter->pdfList(
            'Users',
            ['Name', 'Email', 'Role', 'Branch', 'Status', 'Last Login'],
            $rows,
            'users.pdf'
        );
    }

    public function exportCsv(Request $request)
    {
        $rows = $this->filtered($request)->get()->map(fn (User $u) => [
            $u->name, $u->email, ucfirst(str_replace('_', ' ', $u->role)),
            $u->branch->name ?? '', ucfirst($u->status), $u->last_login?->format('Y-m-d H:i') ?? 'Never',
        ]);

        return $this->exporter->csvList(
            'users.csv',
            ['Name', 'Email', 'Role', 'Branch', 'Status', 'Last Login'],
            $rows
        );
    }

    protected function filtered(Request $request): Builder
    {
        $query = User::with('branch');

        if ($request->filled('q')) {
            $q = $request->q;
            $query->where(fn ($w) => $w->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%"));
        }

        return $query->orderBy('name');
    }
}
