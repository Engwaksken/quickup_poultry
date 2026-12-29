<?php

namespace App\Services;

use App\Models\Product;
use App\Models\StockMovement;
use App\Support\Format;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** The only place product stock levels are changed, so stock always matches its history. */
class StockService
{
    /**
     * @param float $quantity positive adds stock, negative removes it
     */
    public function move(
        int $productId,
        string $type,
        float $quantity,
        string $date,
        ?string $sourceType = null,
        ?int $sourceId = null,
        ?string $notes = null,
        ?int $recordedBy = null,
        string $errorKey = 'quantity',
    ): void {
        DB::transaction(function () use ($productId, $type, $quantity, $date, $sourceType, $sourceId, $notes, $recordedBy, $errorKey) {
            $this->changeLevel(Product::lockForUpdate()->findOrFail($productId), $quantity, $errorKey);

            StockMovement::create([
                'product_id' => $productId,
                'type' => $type,
                'quantity' => $quantity,
                'movement_date' => $date,
                'source_type' => $sourceType,
                'source_id' => $sourceId,
                'notes' => $notes,
                'recorded_by' => $recordedBy,
            ]);
        });
    }

    /** Set stock to the physically counted amount. */
    public function count(int $productId, float $counted, string $date, ?string $notes, ?int $recordedBy): void
    {
        DB::transaction(function () use ($productId, $counted, $date, $notes, $recordedBy) {
            $current = (float) Product::lockForUpdate()->findOrFail($productId)->stock_quantity;

            $this->move($productId, 'count', round($counted - $current, 2), $date, notes: $notes, recordedBy: $recordedBy);
        });
    }

    /** Undo every movement made by a sale or harvest that is being deleted. */
    public function reverse(string $sourceType, int $sourceId): void
    {
        DB::transaction(function () use ($sourceType, $sourceId) {
            $movements = StockMovement::where('source_type', $sourceType)->where('source_id', $sourceId)->get();

            foreach ($movements as $movement) {
                $this->changeLevel(Product::lockForUpdate()->findOrFail($movement->product_id), -1 * (float) $movement->quantity, 'quantity');
                $movement->delete();
            }
        });
    }

    protected function changeLevel(Product $product, float $change, string $errorKey): void
    {
        $newLevel = round((float) $product->stock_quantity + $change, 2);

        if ($change < 0 && $newLevel < 0) {
            throw ValidationException::withMessages([
                $errorKey => sprintf(
                    'Only %s %s of %s in stock. Record what was collected or harvested first.',
                    Format::quantity($product->stock_quantity), $product->unit, $product->name
                ),
            ]);
        }

        $product->forceFill(['stock_quantity' => $newLevel])->save();
    }
}
