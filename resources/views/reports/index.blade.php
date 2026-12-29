@extends('layouts.app')
@section('title', 'Financial Reports')

@section('content')

<form method="GET" class="filter-bar">
    <input type="date" name="from" class="form-control" value="{{ $from }}">
    <input type="date" name="to" class="form-control" value="{{ $to }}">
    <button class="btn btn-primary">Apply</button>
    <a href="{{ route('reports.ledger', ['from'=>$from,'to'=>$to]) }}" class="btn btn-secondary">View Ledger</a>
    <a href="{{ route('reports.products', ['from'=>$from,'to'=>$to]) }}" class="btn btn-secondary">Sales by Product</a>
    <x-action-menu label="More options">
        <x-menu-link href="{{ route('reports.export.pdf', ['from'=>$from,'to'=>$to]) }}" icon="file-pdf">Export PDF</x-menu-link>
        <x-menu-link href="{{ route('reports.export.csv', ['from'=>$from,'to'=>$to]) }}" icon="file-csv">Export CSV</x-menu-link>
    </x-action-menu>
</form>

<div class="stats-grid">
    <div class="stat-card"><i class="fa-solid fa-arrow-trend-up"></i><div><span class="stat-value">@money($totalIncome)</span><span class="stat-label">Total Income</span></div></div>
    <div class="stat-card"><i class="fa-solid fa-arrow-trend-down"></i><div><span class="stat-value">@money($totalExpense)</span><span class="stat-label">Total Expense</span></div></div>
    <div class="stat-card"><i class="fa-solid fa-scale-balanced"></i><div><span class="stat-value">@money($netIncome)</span><span class="stat-label">Net Income</span></div></div>
</div>

<div class="tabs">
    <button type="button" class="tab-btn active" data-tab="income">Income Breakdown</button>
    <button type="button" class="tab-btn" data-tab="expenses">Expenses by Category</button>
    <button type="button" class="tab-btn" data-tab="financing">Loans, Capital & Assets</button>
    <button type="button" class="tab-btn" data-tab="trial-balance">Trial Balance</button>
</div>

<div class="tab-content active" id="tab-income">
    <table class="table">
        <thead><tr><th>Source</th><th class="num">Amount</th></tr></thead>
        <tbody>
        @foreach($income as $label => $amount)
            <tr><td>{{ $label }}</td><td class="num">@money($amount)</td></tr>
        @endforeach
        </tbody>
    </table>
</div>

<div class="tab-content" id="tab-expenses">
    <table class="table">
        <thead><tr><th>Category</th><th class="num">Amount</th></tr></thead>
        <tbody>
        @forelse($expensesByCategory as $cat => $amount)
            <tr><td>{{ ucfirst(str_replace('_',' ',$cat)) }}</td><td class="num">@money($amount)</td></tr>
        @empty
            <tr><td colspan="2">No expenses in this period.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="tab-content" id="tab-financing">
    <p class="muted">These are not profit or loss, so they are left out of net income.</p>
    <table class="table">
        <thead><tr><th>Item</th><th class="num">Amount</th></tr></thead>
        <tbody>
        @foreach($financing as $label => $amount)
            <tr><td>{{ $label }}</td><td class="num">@money($amount)</td></tr>
        @endforeach
        </tbody>
    </table>
</div>

<div class="tab-content" id="tab-trial-balance">
    <table class="table">
        <thead><tr><th>Code</th><th>Account</th><th>Class</th><th>Normal Balance</th><th class="num">Current Balance</th></tr></thead>
        <tbody>
        @foreach($trialBalance as $acc)
            <tr>
                <td>{{ $acc->account_code }}</td>
                <td>{{ $acc->account_name }}</td>
                <td>{{ $acc->account_class }}</td>
                <td>{{ $acc->normal_balance }}</td>
                <td class="num">@money($acc->current_balance)</td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>

@endsection
