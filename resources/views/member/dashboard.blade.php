@extends('layouts.app')
@section('title', 'My Dashboard')

@section('content')
<h2>Welcome, {{ $member->name }}</h2>
<div class="stats-grid">
    <div class="stat-card"><i class="fa-solid fa-dove"></i><div><span class="stat-value">{{ $stats['birds'] }}</span><span class="stat-label">My Birds</span></div></div>
    <div class="stat-card"><i class="fa-solid fa-egg"></i><div><span class="stat-value">{{ $stats['active_birds'] }}</span><span class="stat-label">Active Birds</span></div></div>
    <div class="stat-card"><i class="fa-solid fa-credit-card"></i><div><span class="stat-value">@money($stats['membership_fees_paid'])</span><span class="stat-label">Membership Fees Paid</span></div></div>
    <div class="stat-card"><i class="fa-solid fa-money-bill-wave"></i><div><span class="stat-value">@money($stats['grazing_fees_paid'])</span><span class="stat-label">Grazing Fees Paid</span></div></div>
    <div class="stat-card"><i class="fa-solid fa-cart-shopping"></i><div><span class="stat-value">@money($stats['sales_total'])</span><span class="stat-label">Total Sales</span></div></div>
</div>
@endsection
