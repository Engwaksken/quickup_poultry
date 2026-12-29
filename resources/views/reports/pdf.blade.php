<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
body{font-family:DejaVu Sans,sans-serif;font-size:12px;color:#111827;}
.header{display:flex;justify-content:space-between;border-bottom:3px solid #111827;padding-bottom:12px;}
.logo{width:80px;height:auto;}
.title h1{margin:0;font-size:24px;}
.title p{margin:2px 0;color:#6b7280;}
h2.section{font-size:14px;margin:22px 0 8px;border-bottom:1px solid #e5e7eb;padding-bottom:4px;}
table{width:100%;border-collapse:collapse;margin-top:6px;}
th{background:#111827;color:#fff;padding:6px 8px;text-align:left;font-size:11px;}
td{padding:6px 8px;border-bottom:1px solid #e5e7eb;font-size:11px;}
.right{text-align:right;}
.totals{width:50%;margin-left:auto;margin-top:10px;}
.totals td{border:0;padding:4px 8px;}
.grand{font-weight:bold;border-top:2px solid #111827;}
.footer{position:fixed;bottom:16px;left:0;right:0;text-align:center;font-size:9px;color:#6b7280;}
</style>
</head>
<body>

<div class="header">
    <div>
        <img src="{{ public_path('assets/img/logo.png') }}" class="logo">
    </div>
    <div class="title">
        <h1>Financial Report</h1>
        <p>Period: {{ $from }} to {{ $to }}</p>
        <p>Generated: {{ now()->format('Y-m-d H:i') }}</p>
    </div>
</div>

<h2 class="section">Income Breakdown</h2>
<table>
<thead><tr><th>Source</th><th class="right">Amount</th></tr></thead>
<tbody>
@foreach($income as $label => $amount)
    <tr><td>{{ $label }}</td><td class="right">UGX {{ number_format($amount) }}</td></tr>
@endforeach
</tbody>
</table>

<h2 class="section">Expenses by Category</h2>
<table>
<thead><tr><th>Category</th><th class="right">Amount</th></tr></thead>
<tbody>
@forelse($expensesByCategory as $category => $amount)
    <tr><td>{{ ucfirst(str_replace('_',' ',$category)) }}</td><td class="right">UGX {{ number_format($amount) }}</td></tr>
@empty
    <tr><td colspan="2">No expenses in this period.</td></tr>
@endforelse
</tbody>
</table>

<table class="totals">
<tr><td>Total Income</td><td class="right">UGX {{ number_format($totalIncome) }}</td></tr>
<tr><td>Total Expense</td><td class="right">UGX {{ number_format($totalExpense) }}</td></tr>
<tr class="grand"><td>Net Income</td><td class="right">UGX {{ number_format($netIncome) }}</td></tr>
</table>

<h2 class="section">Loans, Capital and Assets (not counted in net income)</h2>
<table>
<thead><tr><th>Item</th><th class="right">Amount</th></tr></thead>
<tbody>
@foreach($financing as $label => $amount)
    <tr><td>{{ $label }}</td><td class="right">UGX {{ number_format($amount) }}</td></tr>
@endforeach
</tbody>
</table>

<h2 class="section">Trial Balance (Chart of Accounts)</h2>
<table>
<thead><tr><th>Code</th><th>Account</th><th>Class</th><th>Normal Balance</th><th class="right">Current Balance</th></tr></thead>
<tbody>
@foreach($trialBalance as $acc)
    <tr>
        <td>{{ $acc->account_code }}</td>
        <td>{{ $acc->account_name }}</td>
        <td>{{ $acc->account_class }}</td>
        <td>{{ $acc->normal_balance }}</td>
        <td class="right">UGX {{ number_format($acc->current_balance) }}</td>
    </tr>
@endforeach
</tbody>
</table>

<div class="footer">Quickup Investments — system-generated financial report.</div>

</body>
</html>
