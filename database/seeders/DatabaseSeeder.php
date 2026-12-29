<?php

namespace Database\Seeders;

use App\Models\Bird;
use App\Models\Branch;
use App\Models\ChartOfAccount;
use App\Models\CropPlanting;
use App\Models\Expense;
use App\Models\FarmAsset;
use App\Models\FundingSource;
use App\Models\Member;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\User;
use App\Services\LedgerService;
use App\Services\StockService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Sample data for a NEW, empty database. Every person here is made up.
 *
 * All sample accounts share one password: SEED_PASSWORD from .env, or a random
 * one that is printed when seeding finishes. Never write real passwords here.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (User::exists()) {
            $this->command?->warn('This database already has users, so no sample data was added.');

            return;
        }

        $password = env('SEED_PASSWORD') ?: Str::password(16, symbols: false);

        DB::transaction(function () use ($password) {
            $this->chartOfAccounts();
            $this->sampleFarm(Hash::make($password));
        });

        $this->command?->info('Sample logins: admin@example.com, manager@example.com, member@example.com');
        $this->command?->info('Password for all three: '.$password);
    }

    /** The app posts to these account codes, so real installations need them too. */
    protected function chartOfAccounts(): void
    {
        $accounts = [
            ['1000', 'Cash at Hand', 'Current Assets', 'Asset', 1],
            ['1010', 'Bank Account', 'Current Assets', 'Asset', 2],
            ['1020', 'Mobile Money', 'Current Assets', 'Asset', 3],
            ['1100', 'Accounts Receivable', 'Current Assets', 'Asset', 4],
            ['1200', 'Bird Inventory', 'Current Assets', 'Asset', 5],
            ['1300', 'Farm Equipment', 'Fixed Assets', 'Asset', 6],
            ['2000', 'Accounts Payable', 'Current Liabilities', 'Liability', 10],
            ['2100', 'Loans Payable', 'Long Term Liabilities', 'Liability', 11],
            ['3000', 'Owner Capital', 'Equity', 'Equity', 20],
            ['3010', 'Retained Earnings', 'Equity', 'Equity', 21],
            ['4000', 'Bird Sales Revenue', 'Revenue', 'Income', 30],
            ['4010', 'Egg Sales Revenue', 'Revenue', 'Income', 31],
            ['4020', 'Other Farm Income', 'Revenue', 'Income', 32],
            ['4030', 'Membership Fee Income', 'Revenue', 'Income', 33],
            ['4040', 'Grazing Fee Income', 'Revenue', 'Income', 34],
            ['5000', 'Feed Expense', 'Operating Expenses', 'Expense', 40],
            ['5010', 'Transport Expense', 'Operating Expenses', 'Expense', 41],
            ['5020', 'Veterinary Expense', 'Operating Expenses', 'Expense', 42],
            ['5030', 'Salary Expense', 'Operating Expenses', 'Expense', 43],
            ['5040', 'Utilities Expense', 'Operating Expenses', 'Expense', 44],
            ['5050', 'Repairs & Maintenance', 'Operating Expenses', 'Expense', 45],
            ['5060', 'Loan Interest Expense', 'Operating Expenses', 'Expense', 46],
        ];

        foreach ($accounts as [$code, $name, $group, $class, $order]) {
            ChartOfAccount::firstOrCreate(['account_code' => $code], [
                'account_name' => $name,
                'account_group' => $group,
                'account_class' => $class,
                'normal_balance' => in_array($class, ['Asset', 'Expense']) ? 'Debit' : 'Credit',
                'is_mobile_money' => $code === '1020',
                'sort_order' => $order,
            ]);
        }
    }

    protected function sampleFarm(string $passwordHash): void
    {
        $ledger = app(LedgerService::class);
        $stock = app(StockService::class);
        $day = fn (int $daysAgo) => today()->subDays($daysAgo)->toDateString();

        $branch = Branch::create(['name' => 'Main Branch', 'location' => 'Sample Town', 'manager_name' => 'Sample Manager', 'status' => 'active']);

        $user = fn (string $name, string $email, string $role) => User::create([
            'name' => $name, 'email' => $email, 'password' => $passwordHash,
            'role' => $role, 'branch_id' => $branch->id, 'status' => 'active',
        ]);
        $admin = $user('Sample Admin', 'admin@example.com', 'admin');
        $user('Sample Manager', 'manager@example.com', 'branch_manager');
        $memberUser = $user('Sample Member', 'member@example.com', 'member');

        $member = Member::create([
            'user_id' => $memberUser->id, 'membership_number' => 'QU-0001', 'name' => 'Sample Member',
            'email' => 'member@example.com', 'branch_id' => $branch->id, 'membership_fee_paid' => true,
            'joined_date' => $day(90), 'status' => 'active',
        ]);

        foreach ([['001', 'hen', 1.8], ['002', 'hen', 1.7], ['003', 'rooster', 2.4], ['004', 'broiler', 2.1]] as $i => [$tag, $type, $weight]) {
            Bird::create([
                'tag_number' => $tag, 'type' => $type, 'weight' => $weight, 'status' => 'active', 'source' => 'purchased',
                'member_id' => $i === 0 ? $member->id : null, 'branch_id' => $branch->id,
                'acquisition_date' => $day(60), 'acquisition_cost' => 25000,
            ]);
        }

        // The migration already adds these; this fills in sample prices and stock.
        $product = function (string $category, string $account, string $name, string $unit, int $price, int $low) {
            $categoryId = ProductCategory::firstOrCreate(['name' => $category], ['income_account_code' => $account, 'status' => 'active'])->id;

            return Product::updateOrCreate(['category_id' => $categoryId, 'name' => $name], [
                'unit' => $unit, 'unit_price' => $price, 'low_stock_level' => $low, 'status' => 'active',
            ]);
        };
        $eggs = $product('Eggs', '4010', 'Eggs', 'tray', 12000, 5);
        $bananas = $product('Bananas', '4020', 'Bananas', 'bunch', 20000, 2);
        $product('Greens & Vegetables', '4020', 'Greens', 'bundle', 1000, 10);
        $eggplants = $product('Greens & Vegetables', '4020', 'Eggplants', 'kg', 3000, 5);
        $stock->move($eggs->id, 'production', 30, $day(1), notes: 'Sample stock', recordedBy: $admin->id);
        $stock->move($bananas->id, 'production', 8, $day(1), notes: 'Sample stock', recordedBy: $admin->id);

        $plantings = [
            ['Bananas (Matooke)', 60, 'suckers', 240, -30, $bananas->id],
            ['Eggplants', 200, 'seedlings', 60, -10, $eggplants->id],
        ];
        foreach ($plantings as [$crop, $quantity, $unit, $plantedDaysAgo, $harvestDaysAgo, $productId]) {
            CropPlanting::create([
                'crop_name' => $crop, 'quantity_planted' => $quantity, 'planting_unit' => $unit, 'field_location' => 'Lower garden',
                'planted_date' => $day($plantedDaysAgo), 'expected_harvest_date' => $day($harvestDaysAgo), 'status' => 'growing',
                'product_id' => $productId, 'branch_id' => $branch->id, 'recorded_by' => $admin->id,
            ]);
        }

        $loan = FundingSource::create([
            'type' => 'loan', 'source_name' => 'Sample SACCO', 'purpose' => 'Improve the poultry house', 'amount' => 2000000,
            'received_date' => $day(30), 'interest_rate' => 12, 'due_date' => today()->addYear()->toDateString(),
            'branch_id' => $branch->id, 'recorded_by' => $admin->id,
        ]);
        $ledger->postByCode('1000', '2100', 2000000, 'funding', $loan->id, 'FND-00001', $day(30), 'Loan: Sample SACCO', $branch->id, $admin->id);

        $asset = FarmAsset::create([
            'name' => 'Egg incubator', 'category' => 'equipment', 'quantity' => 1, 'acquisition_date' => $day(25),
            'acquisition_cost' => 800000, 'status' => 'in_use', 'funding_source_id' => $loan->id, 'branch_id' => $branch->id,
            'post_to_ledger' => true, 'recorded_by' => $admin->id,
        ]);
        $ledger->postByCode('1300', '1000', 800000, 'farm_asset', $asset->id, 'AST-00001', $day(25), 'Asset acquired: Egg incubator', $branch->id, $admin->id);

        $expense = Expense::create([
            'branch_id' => $branch->id, 'category' => 'feed', 'amount' => 150000, 'description' => 'Layers mash',
            'expense_date' => $day(10), 'recorded_by' => $admin->id,
        ]);
        $ledger->postByCode('5000', '1000', 150000, 'expense', $expense->id, 'EXP-SAMPLE-1', $day(10), 'Layers mash', $branch->id, $admin->id);
    }
}
