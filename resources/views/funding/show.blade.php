@extends('layouts.app')
@section('title', $funding->source_name)

@section('content')
<div class="page-header">
    <div>
        <h2>{{ $funding->source_name }}</h2>
        <p class="page-subtitle">{{ \App\Models\FundingSource::TYPES[$funding->type] }} · received {{ $funding->received_date->format('d M Y') }}</p>
    </div>
    <x-action-menu :label="'Actions for '.$funding->source_name">
        <x-menu-link href="{{ route('assets.create', ['funding' => $funding->id]) }}" icon="tractor">Add asset bought with this</x-menu-link>
        <x-menu-link href="{{ route('funding.edit', $funding) }}" icon="pen">Edit</x-menu-link>
        <x-menu-link href="{{ route('funding.index') }}" icon="arrow-left" data-modal-close>All income sources</x-menu-link>
        <x-menu-delete action="{{ route('funding.destroy', $funding) }}" :confirm="'Delete this record from '.$funding->source_name.'? Its ledger entries will be removed too.'" />
    </x-action-menu>
</div>

<div class="stats-grid">
    <x-stat icon="coins" label="Amount received">@money($funding->amount)</x-stat>
    @if($funding->isLoan())
        <x-stat icon="circle-check" label="Repaid">@money($funding->repayments->sum('principal'))</x-stat>
        <x-stat icon="hourglass-half" label="Still owed">@money($funding->outstanding())</x-stat>
        <x-stat icon="percent" label="Interest paid">@money($funding->repayments->sum('interest'))</x-stat>
    @endif
    <x-stat icon="tractor" label="Spent on assets">@money($funding->assets->sum('acquisition_cost'))</x-stat>
</div>

<div class="card">
    <div class="card-body">
        <dl class="details">
            <div><dt>Status</dt><dd><span class="badge badge-{{ $funding->state() }}">{{ ucfirst($funding->state()) }}</span></dd></div>
            <div><dt>Purpose</dt><dd>{{ $funding->purpose ?? '—' }}</dd></div>
            @if($funding->isLoan())
                <div><dt>Interest rate</dt><dd>@if($funding->interest_rate !== null)@qty($funding->interest_rate)%@else — @endif</dd></div>
                <div><dt>Repay by</dt><dd>{{ $funding->due_date?->format('d M Y') ?? '—' }}</dd></div>
            @endif
            <div><dt>Reference</dt><dd>{{ $funding->reference ?? '—' }}</dd></div>
            <div><dt>Branch</dt><dd>{{ $funding->branch->name ?? '—' }}</dd></div>
        </dl>
        @if($funding->notes)<p class="notes">{{ $funding->notes }}</p>@endif
    </div>
</div>

@if($funding->isLoan())
<div class="card" id="repay">
    <div class="card-header"><h3>Repayments</h3></div>
    <div class="card-body">
        <form method="POST" action="{{ route('funding.repayments.store', $funding) }}" class="section-form">
            @csrf
            <div class="form-row">
                <x-field name="principal" label="Loan amount repaid (UGX)" type="number" step="0.01" min="0" :max="$funding->outstanding()" />
                <x-field name="interest" label="Interest paid (UGX)" type="number" step="0.01" min="0" />
                <x-field name="payment_date" label="Date" type="date" :value="now()->toDateString()" :max="now()->toDateString()" required />
                <x-select name="payment_method" label="Method" :options="['cash' => 'Cash', 'mobile_money' => 'Mobile Money', 'bank' => 'Bank Transfer']" required />
                <x-field name="reference" label="Reference" maxlength="100" />
            </div>
            <button type="submit" class="btn btn-primary">Save repayment</button>
        </form>
        <table class="table">
            <thead><tr><th>Date</th><th class="num">Loan repaid</th><th class="num">Interest</th><th>Method</th><th>Reference</th><th class="actions">Actions</th></tr></thead>
            <tbody>
            @forelse($funding->repayments as $repayment)
                <tr>
                    <td>{{ $repayment->payment_date->format('d M Y') }}</td>
                    <td class="num">@money($repayment->principal)</td>
                    <td class="num">@money($repayment->interest)</td>
                    <td>{{ ucfirst(str_replace('_', ' ', $repayment->payment_method)) }}</td>
                    <td>{{ $repayment->reference ?? '—' }}</td>
                    <td class="actions">
                        <x-action-menu label="Repayment actions">
                            <x-menu-delete action="{{ route('funding.repayments.destroy', [$funding, $repayment]) }}" confirm="Delete this repayment? Its ledger entries will be removed too." />
                        </x-action-menu>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="empty-row">No repayments yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endif

<div class="card">
    <div class="card-header"><h3>Assets Bought With This Money</h3></div>
    <div class="card-body">
        <table class="table">
            <thead><tr><th>Asset</th><th>Acquired</th><th class="num">Cost</th></tr></thead>
            <tbody>
            @forelse($funding->assets as $asset)
                <tr><td><a href="{{ route('assets.edit', $asset) }}">{{ $asset->name }}</a></td><td>{{ $asset->acquisition_date->format('d M Y') }}</td><td class="num">@money($asset->acquisition_cost)</td></tr>
            @empty
                <tr><td colspan="3" class="empty-row">No assets linked yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
