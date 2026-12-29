<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\BirdController;
use App\Http\Controllers\BranchController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\CropController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DonationController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\FarmAssetController;
use App\Http\Controllers\FeeController;
use App\Http\Controllers\FundingController;
use App\Http\Controllers\GuideVideoController;
use App\Http\Controllers\InvestmentController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\MemberPortalController;
use App\Http\Controllers\ProductCategoryController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\UserController;
use App\Models\User;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('login'));

Route::get('/login', [LoginController::class, 'show'])->name('login');
Route::post('/login', [LoginController::class, 'login'])->name('login.attempt');
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

Route::middleware('auth')->group(function () {

    // Staff side: member accounts get a 403 on everything in this group
    Route::middleware('staff')->group(function () {

        // Staff / Admin dashboard
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        // Branches
        Route::get('branches/export/pdf', [BranchController::class, 'exportPdf'])->name('branches.export.pdf');
        Route::get('branches/export/csv', [BranchController::class, 'exportCsv'])->name('branches.export.csv');
        Route::resource('branches', BranchController::class)->except(['show']);

        // Members
        Route::get('members/export/pdf', [MemberController::class, 'exportPdf'])->name('members.export.pdf');
        Route::get('members/export/csv', [MemberController::class, 'exportCsv'])->name('members.export.csv');
        Route::resource('members', MemberController::class)->except(['show']);

        // Birds
        Route::get('birds/export/pdf', [BirdController::class, 'exportPdf'])->name('birds.export.pdf');
        Route::get('birds/export/csv', [BirdController::class, 'exportCsv'])->name('birds.export.csv');
        Route::resource('birds', BirdController::class)->except(['show']);
        Route::get('birds/{bird}/images', [BirdController::class, 'images'])->name('birds.images');
        Route::post('birds/{bird}/images', [BirdController::class, 'storeImage'])->name('birds.images.store');

        // Donations
        Route::get('donations/export/pdf', [DonationController::class, 'exportPdf'])->name('donations.export.pdf');
        Route::get('donations/export/csv', [DonationController::class, 'exportCsv'])->name('donations.export.csv');
        Route::resource('donations', DonationController::class)->except(['show']);

        // Expenses
        Route::get('expenses/export/pdf', [ExpenseController::class, 'exportPdf'])->name('expenses.export.pdf');
        Route::get('expenses/export/csv', [ExpenseController::class, 'exportCsv'])->name('expenses.export.csv');
        Route::resource('expenses', ExpenseController::class)->except(['show']);

        // Investments
        Route::get('investments/export/pdf', [InvestmentController::class, 'exportPdf'])->name('investments.export.pdf');
        Route::get('investments/export/csv', [InvestmentController::class, 'exportCsv'])->name('investments.export.csv');
        Route::resource('investments', InvestmentController::class)->except(['show']);

        // Fees (membership + grazing)
        Route::get('fees', [FeeController::class, 'index'])->name('fees.index');
        Route::get('fees/membership/list', [FeeController::class, 'membershipList'])->name('fees.membership.list');
        Route::get('fees/membership/create', [FeeController::class, 'createMembership'])->name('fees.membership.create');
        Route::post('fees/membership', [FeeController::class, 'storeMembership'])->name('fees.membership.store');
        Route::delete('fees/membership/{membershipFee}', [FeeController::class, 'destroyMembership'])->name('fees.membership.destroy');
        Route::get('fees/membership/export/pdf', [FeeController::class, 'exportMembershipPdf'])->name('fees.membership.export.pdf');
        Route::get('fees/membership/export/csv', [FeeController::class, 'exportMembershipCsv'])->name('fees.membership.export.csv');
        Route::get('fees/grazing/list', [FeeController::class, 'grazingList'])->name('fees.grazing.list');
        Route::get('fees/grazing/create', [FeeController::class, 'createGrazing'])->name('fees.grazing.create');
        Route::post('fees/grazing', [FeeController::class, 'storeGrazing'])->name('fees.grazing.store');
        Route::delete('fees/grazing/{grazingFee}', [FeeController::class, 'destroyGrazing'])->name('fees.grazing.destroy');
        Route::get('fees/grazing/export/pdf', [FeeController::class, 'exportGrazingPdf'])->name('fees.grazing.export.pdf');
        Route::get('fees/grazing/export/csv', [FeeController::class, 'exportGrazingCsv'])->name('fees.grazing.export.csv');

        // Sales / Invoices / Receipts
        Route::get('sales', [SaleController::class, 'index'])->name('sales.index');
        Route::get('sales/export/pdf', [SaleController::class, 'exportPdf'])->name('sales.export.pdf');
        Route::get('sales/export/csv', [SaleController::class, 'exportCsv'])->name('sales.export.csv');
        Route::get('sales/create', [SaleController::class, 'create'])->name('sales.create');
        Route::post('sales', [SaleController::class, 'store'])->name('sales.store');
        Route::get('sales/{sale}', [SaleController::class, 'show'])->name('sales.show');
        Route::delete('sales/{sale}', [SaleController::class, 'destroy'])->name('sales.destroy');
        Route::post('sales/{sale}/payments', [SaleController::class, 'addPayment'])->name('sales.payments.store');
        Route::get('sales/{sale}/invoice', [SaleController::class, 'invoicePdf'])->name('sales.invoice');
        Route::get('sales/{sale}/receipts', [SaleController::class, 'receiptsPdf'])->name('sales.receipts');
        Route::post('sales/{sale}/invoice/email', [SaleController::class, 'emailInvoice'])->name('sales.invoice.email');
        Route::post('sales/{sale}/payments/{payment}/email', [SaleController::class, 'emailReceipt'])->name('sales.payments.email');

        // Products, categories and stock
        Route::middleware(User::menuMiddleware('products'))->group(function () {
            Route::resource('product-categories', ProductCategoryController::class)->except(['show'])
                ->parameters(['product-categories' => 'category'])->names('categories');
            Route::get('products/export/{format}', [ProductController::class, 'export'])->whereIn('format', ['pdf', 'csv'])->name('products.export');
            Route::post('products/{product}/stock', [ProductController::class, 'storeStock'])->name('products.stock.store');
            Route::resource('products', ProductController::class);
        });

        // Crops and harvests
        Route::middleware(User::menuMiddleware('crops'))->group(function () {
            Route::get('crops/export/{format}', [CropController::class, 'export'])->whereIn('format', ['pdf', 'csv'])->name('crops.export');
            Route::post('crops/{crop}/harvests', [CropController::class, 'storeHarvest'])->name('crops.harvests.store');
            Route::delete('crops/{crop}/harvests/{harvest}', [CropController::class, 'destroyHarvest'])->name('crops.harvests.destroy');
            Route::resource('crops', CropController::class);
        });

        // Farm assets ("/assets" is already the public css/js folder)
        Route::middleware(User::menuMiddleware('assets'))->group(function () {
            Route::get('farm-assets/export/{format}', [FarmAssetController::class, 'export'])->whereIn('format', ['pdf', 'csv'])->name('assets.export');
            Route::resource('farm-assets', FarmAssetController::class)->except(['show'])
                ->parameters(['farm-assets' => 'asset'])->names('assets');
        });

        // Income sources: loans, grants, capital
        Route::middleware(User::menuMiddleware('funding'))->group(function () {
            Route::get('income-sources/export/{format}', [FundingController::class, 'export'])->whereIn('format', ['pdf', 'csv'])->name('funding.export');
            Route::post('income-sources/{funding}/repayments', [FundingController::class, 'storeRepayment'])->name('funding.repayments.store');
            Route::delete('income-sources/{funding}/repayments/{repayment}', [FundingController::class, 'destroyRepayment'])->name('funding.repayments.destroy');
            Route::resource('income-sources', FundingController::class)
                ->parameters(['income-sources' => 'funding'])->names('funding');
        });

        // Guide videos: only admins manage them (watching is further down)
        Route::resource('guide-videos', GuideVideoController::class)->except(['index', 'show'])
            ->parameters(['guide-videos' => 'video'])->names('videos')->middleware('role:admin,administrator');

        // Reports
        Route::middleware(User::menuMiddleware('reports'))->group(function () {
            Route::get('reports/products', [ReportController::class, 'products'])->name('reports.products');
            Route::get('reports/products/export/{format}', [ReportController::class, 'productsExport'])->whereIn('format', ['pdf', 'csv'])->name('reports.products.export');
        });
        Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('reports/export/pdf', [ReportController::class, 'exportPdf'])->name('reports.export.pdf');
        Route::get('reports/export/csv', [ReportController::class, 'exportCsv'])->name('reports.export.csv');
        Route::get('reports/ledger', [ReportController::class, 'ledger'])->name('reports.ledger');
        Route::get('reports/ledger/export/pdf', [ReportController::class, 'ledgerExportPdf'])->name('reports.ledger.export.pdf');
        Route::get('reports/ledger/export/csv', [ReportController::class, 'ledgerExportCsv'])->name('reports.ledger.export.csv');

        // Member chat (staff side)
        Route::get('chat', [ChatController::class, 'index'])->name('chat.index');
        Route::get('chat/create', [ChatController::class, 'create'])->name('chat.create');
        Route::post('chat', [ChatController::class, 'send'])->name('chat.send');

        // Users - admin only
        Route::middleware('role:admin')->group(function () {
            Route::get('users/export/pdf', [UserController::class, 'exportPdf'])->name('users.export.pdf');
            Route::get('users/export/csv', [UserController::class, 'exportCsv'])->name('users.export.csv');
            Route::resource('users', UserController::class)->except(['show']);
        });
    });

    // Guide videos: everyone signed in can watch
    Route::get('guide-videos', [GuideVideoController::class, 'index'])->name('videos.index');
    Route::get('guide-videos/{video}', [GuideVideoController::class, 'show'])->name('videos.show');

    // Member self-service portal
    Route::prefix('my')->name('member.')->group(function () {
        Route::get('dashboard', [MemberPortalController::class, 'dashboard'])->name('dashboard');
        Route::get('birds', [MemberPortalController::class, 'birds'])->name('birds');
        Route::get('payments', [MemberPortalController::class, 'payments'])->name('payments');
        Route::get('chat', [MemberPortalController::class, 'chat'])->name('chat');
        Route::post('chat', [MemberPortalController::class, 'sendChat'])->name('chat.send');
    });
});
