<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
body{font-family:DejaVu Sans,sans-serif;font-size:11px;color:#111827;}
.header{display:flex;justify-content:space-between;border-bottom:3px solid #111827;padding-bottom:12px;}
.logo{width:70px;height:auto;}
.title h1{margin:0;font-size:22px;}
.title p{margin:2px 0;color:#6b7280;}
table{width:100%;border-collapse:collapse;margin-top:14px;}
th{background:#111827;color:#fff;padding:6px 8px;text-align:left;font-size:10px;}
td{padding:5px 8px;border-bottom:1px solid #e5e7eb;font-size:10px;}
.right{text-align:right;}
.footer{position:fixed;bottom:16px;left:0;right:0;text-align:center;font-size:9px;color:#6b7280;}
</style>
</head>
<body>

<div class="header">
    <div><img src="{{ public_path('assets/img/logo.png') }}" class="logo"></div>
    <div class="title">
        <h1>General Ledger</h1>
        <p>Period: {{ $from }} to {{ $to }}</p>
        <p>Generated: {{ now()->format('Y-m-d H:i') }}</p>
    </div>
</div>

<table>
<thead>
<tr>
    <th>Date</th>
    <th>Reference</th>
    <th>Source</th>
    <th>Account</th>
    <th class="right">Debit</th>
    <th class="right">Credit</th>
    <th>Description</th>
</tr>
</thead>
<tbody>
@forelse($entries as $entry)
    <tr>
        <td>{{ $entry->transaction_date->format('Y-m-d') }}</td>
        <td>{{ $entry->reference_no }}</td>
        <td>{{ ucfirst($entry->source_type) }}</td>
        <td>{{ $entry->account->account_name ?? '-' }}</td>
        <td class="right">UGX {{ number_format($entry->debit) }}</td>
        <td class="right">UGX {{ number_format($entry->credit) }}</td>
        <td>{{ $entry->description }}</td>
    </tr>
@empty
    <tr><td colspan="7">No ledger entries in this period.</td></tr>
@endforelse
</tbody>
</table>

<div class="footer">Quickup Investments — system-generated general ledger.</div>

</body>
</html>
