<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Products & categories, stock, crops, farm assets, income sources (loans/grants/capital)
 * and guide videos.
 *
 * Columns pointing at the ORIGINAL tables (branches, users, sales) are plain indexed columns
 * without a foreign key, because a database imported from kemmytec_quickup.sql may use a
 * different integer type for its ids. Every step is guarded so it can safely be re-run.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('product_categories')) {
            Schema::create('product_categories', function (Blueprint $table) {
                $table->id();
                $table->string('name', 100)->unique();
                $table->string('description', 255)->nullable();
                $table->string('income_account_code', 30)->default('4020');
                $table->string('status', 20)->default('active');
                $table->timestamp('created_at')->useCurrent();
            });
        }

        if (!Schema::hasTable('products')) {
            Schema::create('products', function (Blueprint $table) {
                $table->id();
                $table->foreignId('category_id')->constrained('product_categories')->restrictOnDelete();
                $table->string('name', 120);
                $table->string('unit', 30)->default('piece');
                $table->decimal('unit_price', 14, 2)->default(0);
                $table->decimal('stock_quantity', 14, 2)->default(0);
                $table->decimal('low_stock_level', 14, 2)->default(0);
                $table->text('description')->nullable();
                $table->string('status', 20)->default('active');
                $table->timestamp('created_at')->useCurrent();
                $table->unique(['category_id', 'name']);
            });
        }

        if (!Schema::hasTable('stock_movements')) {
            Schema::create('stock_movements', function (Blueprint $table) {
                $table->id();
                $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
                $table->string('type', 30);
                $table->decimal('quantity', 14, 2); // positive = in, negative = out
                $table->date('movement_date');
                $table->string('source_type', 30)->nullable();
                $table->unsignedBigInteger('source_id')->nullable();
                $table->string('notes', 255)->nullable();
                $table->unsignedBigInteger('recorded_by')->nullable();
                $table->timestamp('created_at')->useCurrent();
                $table->index(['source_type', 'source_id']);
            });
        }

        if (!Schema::hasTable('funding_sources')) {
            Schema::create('funding_sources', function (Blueprint $table) {
                $table->id();
                $table->string('type', 30);
                $table->string('source_name', 150);
                $table->string('purpose', 255)->nullable();
                $table->decimal('amount', 14, 2);
                $table->date('received_date');
                $table->decimal('interest_rate', 6, 2)->nullable();
                $table->date('due_date')->nullable();
                $table->string('reference', 100)->nullable();
                $table->unsignedBigInteger('branch_id')->nullable()->index();
                $table->text('notes')->nullable();
                $table->unsignedBigInteger('recorded_by')->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }

        if (!Schema::hasTable('loan_repayments')) {
            Schema::create('loan_repayments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('funding_source_id')->constrained('funding_sources')->restrictOnDelete();
                $table->decimal('principal', 14, 2)->default(0);
                $table->decimal('interest', 14, 2)->default(0);
                $table->date('payment_date');
                $table->string('payment_method', 50)->default('cash');
                $table->string('reference', 100)->nullable();
                $table->unsignedBigInteger('recorded_by')->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }

        if (!Schema::hasTable('farm_assets')) {
            Schema::create('farm_assets', function (Blueprint $table) {
                $table->id();
                $table->string('name', 150);
                $table->string('category', 30);
                $table->decimal('quantity', 14, 2)->default(1);
                $table->date('acquisition_date');
                $table->decimal('acquisition_cost', 14, 2)->default(0);
                $table->decimal('current_value', 14, 2)->nullable();
                $table->string('status', 30)->default('in_use');
                $table->string('location', 150)->nullable();
                $table->string('supplier', 150)->nullable();
                $table->foreignId('funding_source_id')->nullable()->constrained('funding_sources')->nullOnDelete();
                $table->unsignedBigInteger('branch_id')->nullable()->index();
                $table->boolean('post_to_ledger')->default(true);
                $table->text('notes')->nullable();
                $table->unsignedBigInteger('recorded_by')->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }

        if (!Schema::hasTable('crop_plantings')) {
            Schema::create('crop_plantings', function (Blueprint $table) {
                $table->id();
                $table->string('crop_name', 100);
                $table->string('variety', 100)->nullable();
                $table->string('field_location', 150)->nullable();
                $table->decimal('quantity_planted', 14, 2)->default(0);
                $table->string('planting_unit', 30)->default('plants');
                $table->decimal('area_acres', 8, 2)->nullable();
                $table->date('planted_date');
                $table->date('expected_harvest_date')->nullable();
                $table->decimal('planting_cost', 14, 2)->default(0);
                $table->string('status', 20)->default('growing');
                $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
                $table->unsignedBigInteger('branch_id')->nullable()->index();
                $table->text('notes')->nullable();
                $table->unsignedBigInteger('recorded_by')->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }

        if (!Schema::hasTable('crop_harvests')) {
            Schema::create('crop_harvests', function (Blueprint $table) {
                $table->id();
                $table->foreignId('crop_planting_id')->constrained('crop_plantings')->restrictOnDelete();
                $table->date('harvest_date');
                $table->decimal('quantity', 14, 2);
                $table->string('unit', 30);
                $table->string('notes', 255)->nullable();
                $table->unsignedBigInteger('recorded_by')->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }

        if (!Schema::hasTable('guide_videos')) {
            Schema::create('guide_videos', function (Blueprint $table) {
                $table->id();
                $table->string('title', 150);
                $table->string('category', 60)->nullable();
                $table->text('description')->nullable();
                $table->string('file_path', 255)->nullable();
                $table->string('youtube_id', 20)->nullable();
                $table->string('audience', 20)->default('all');
                $table->boolean('is_published')->default(true);
                $table->unsignedBigInteger('uploaded_by')->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }

        // Missing from databases imported from the original SQL dump; without it logging out fails.
        if (!Schema::hasColumn('users', 'remember_token')) {
            Schema::table('users', fn (Blueprint $table) => $table->rememberToken());
        }

        $this->allowProductsOnSaleItems();
        $this->addStarterCatalogue();
    }

    /** A sale line can now be a bird OR a product, and product quantities can be fractional (e.g. 2.5 kg). */
    protected function allowProductsOnSaleItems(): void
    {
        if (!Schema::hasColumn('sale_items', 'product_id')) {
            Schema::table('sale_items', function (Blueprint $table) {
                $table->foreignId('product_id')->nullable()->constrained('products')->restrictOnDelete();
            });
        }

        if (DB::getDriverName() === 'mysql') {
            // Keep the column's existing integer type so its foreign key stays valid.
            $type = collect(Schema::getColumns('sale_items'))->firstWhere('name', 'bird_id')['type'];
            DB::statement("ALTER TABLE sale_items MODIFY bird_id {$type} NULL, MODIFY quantity DECIMAL(14,2) NOT NULL DEFAULT 1");

            return;
        }

        Schema::table('sale_items', function (Blueprint $table) {
            $table->unsignedBigInteger('bird_id')->nullable()->change();
            $table->decimal('quantity', 14, 2)->default(1)->change();
        });
    }

    protected function addStarterCatalogue(): void
    {
        if (DB::table('product_categories')->exists()) {
            return;
        }

        // Prices start at 0: set them on the Products page.
        $catalogue = [
            ['Eggs', 'Trays and loose eggs', '4010', [['Eggs', 'tray']]],
            ['Poultry', 'Dressed chicken, day-old chicks, manure (tagged birds are sold from Birds)', '4000', []],
            ['Bananas', 'Matooke, sweet bananas, suckers', '4020', [['Bananas', 'bunch']]],
            ['Greens & Vegetables', 'Sukuma, dodo, nakati, eggplants', '4020', [['Greens', 'bundle'], ['Eggplants', 'kg']]],
        ];

        foreach ($catalogue as [$name, $description, $account, $products]) {
            $categoryId = DB::table('product_categories')->insertGetId([
                'name' => $name, 'description' => $description, 'income_account_code' => $account,
            ]);

            foreach ($products as [$product, $unit]) {
                DB::table('products')->insert(['category_id' => $categoryId, 'name' => $product, 'unit' => $unit]);
            }
        }
    }

    public function down(): void
    {
        // bird_id / quantity stay relaxed: tightening them again could destroy product sale lines.
        if (Schema::hasColumn('sale_items', 'product_id')) {
            Schema::table('sale_items', function (Blueprint $table) {
                $table->dropConstrainedForeignId('product_id');
            });
        }

        foreach ([
            'guide_videos', 'crop_harvests', 'crop_plantings', 'farm_assets', 'loan_repayments',
            'funding_sources', 'stock_movements', 'products', 'product_categories',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
