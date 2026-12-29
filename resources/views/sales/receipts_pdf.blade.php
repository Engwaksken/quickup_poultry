<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
body{font-family:DejaVu Sans,sans-serif;font-size:12px;color:#111827;}
.header{display:flex;justify-content:space-between;border-bottom:3px solid #111827;padding-bottom:12px;}
.title h1{margin:0;font-size:24px;}
table{width:100%;border-collapse:collapse;margin-top:14px;}
th{background:#111827;color:white;padding:8px;text-align:left;}
td{padding:8px;border-bottom:1px solid #e5e7eb;}
.right{text-align:right;}
</style>
</head>
<body>

<div class="header">
    <div>
        <h2>Payment Receipts</h2>
        <p>Invoice: {{ $sale->invoice_number }} — {{ $sale->member->name ?? 'Walk-in / None' }}</p>
    </div>
    <div class="title">
        <h1>RECEIPTS</h1>
    </div>
</div>

<table>
<thead>
<tr>
    <th>Receipt No.</th>
    <th>Date</th>
    <th>Method</th>
    <th>Reference</th>
    <th class="right">Amount</th>
</tr>
</thead>
<tbody>
@foreach($sale->payments as $payment)
    <tr>
        <td>{{ $payment->receipt_number }}</td>
        <td>{{ $payment->payment_date->format('Y-m-d') }}</td>
        <td>{{ ucfirst($payment->payment_method) }}</td>
        <td>{{ $payment->reference ?? '-' }}</td>
        <td class="right">UGX {{ number_format($payment->amount) }}</td>
    </tr>
@endforeach
</tbody>
</table>

</body>
</html>
