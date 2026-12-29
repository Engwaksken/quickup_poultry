<?php

namespace App\Http\Controllers;

use App\Models\Bird;
use App\Models\Branch;
use App\Models\CropPlanting;
use App\Models\Donation;
use App\Models\Expense;
use App\Models\FarmAsset;
use App\Models\FundingSource;
use App\Models\GrazingFee;
use App\Models\Investment;
use App\Models\LoanRepayment;
use App\Models\Member;
use App\Models\MembershipFee;
use App\Models\Product;
use App\Models\Sale;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $stats = [
            'total_members'    => Member::where('status', 'active')->count(),
            'total_birds'      => Bird::where('status', 'active')->count(),
            'total_branches'   => Branch::where('status', 'active')->count(),
            'total_sales'      => Sale::where('status', 'approved')->sum('amount'),
            'total_expenses'   => Expense::sum('amount'),
            'total_donations'  => Donation::count(),
            'total_investments' => Investment::sum('amount'),
            'total_mem_fees'   => MembershipFee::sum('amount'),
            'total_grazing'    => GrazingFee::sum('amount'),
            'other_income'     => FundingSource::whereIn('type', FundingSource::INCOME_TYPES)->sum('amount'),
            'loans_owed'       => FundingSource::totalOutstanding(),
            'asset_value'      => FarmAsset::owned()->sum(DB::raw('COALESCE(current_value, acquisition_cost)')),
            'crops_growing'    => CropPlanting::inGround()->count(),
        ];

        $stats['net_income'] = ($stats['total_sales'] + $stats['total_mem_fees'] + $stats['total_grazing'] + $stats['total_investments'] + $stats['other_income'])
            - $stats['total_expenses'] - LoanRepayment::sum('interest');

        $birdStats = Bird::selectRaw('status, count(*) as cnt')->groupBy('status')->pluck('cnt', 'status');

        $recentSales = Sale::with(['member', 'branch'])->latest('created_at')->limit(5)->get();
        $recentExpenses = Expense::with('branch')->latest('created_at')->limit(5)->get();

        $lowStock = Product::lowStock()->orderBy('stock_quantity')->limit(10)->get();
        $harvestSoon = CropPlanting::inGround()->whereNotNull('expected_harvest_date')
            ->where('expected_harvest_date', '<=', today()->addDays(14)->toDateString())
            ->orderBy('expected_harvest_date')->limit(10)->get();

        return view('dashboard.index', compact('stats', 'birdStats', 'recentSales', 'recentExpenses', 'lowStock', 'harvestSoon'));
    }
}
