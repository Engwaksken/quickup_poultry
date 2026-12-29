<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
body{font-family:DejaVu Sans,sans-serif;font-size:11px;color:#111827;}
.header{display:flex;justify-content:space-between;align-items:flex-start;border-bottom:3px solid #111827;padding-bottom:12px;}
.logo{width:70px;height:auto;}
.title h1{margin:0;font-size:20px;}
.title p{margin:2px 0;color:#6b7280;font-size:11px;}
table{width:100%;border-collapse:collapse;margin-top:16px;}
th{background:#111827;color:#fff;padding:6px 8px;text-align:left;font-size:10px;}
td{padding:5px 8px;border-bottom:1px solid #e5e7eb;font-size:10px;}
.footer{position:fixed;bottom:16px;left:0;right:0;text-align:center;font-size:9px;color:#6b7280;}
</style>
</head>
<body>

<div class="header">
    <div><img src="{{ public_path('assets/img/logo.png') }}" class="logo"></div>
    <div class="title">
        <h1>{{ $title }}</h1>
        <p>Generated: {{ now()->format('Y-m-d H:i') }}</p>
        <p>Total records: {{ is_array($rows) ? count($rows) : $rows->count() }}</p>
    </div>
</div>

<table>
<thead>
<tr>
    @foreach($headers as $head)
        <th>{{ $head }}</th>
    @endforeach
</tr>
</thead>
<tbody>
@forelse($rows as $row)
    <tr>
        @foreach($row as $cell)
            <td>{{ $cell }}</td>
        @endforeach
    </tr>
@empty
    <tr><td colspan="{{ count($headers) }}">No records found.</td></tr>
@endforelse
</tbody>
</table>

<div class="footer">Quickup Investments — system-generated export.</div>

</body>
</html>
