<?php

namespace App\Services;

use App\Enums\StockMovementType;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class StockService
{
    /**
     * @param  array<int, array{product_id: int, qty: int}>  $lines
     */
    public function deduct(
        array $lines,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?User $user = null
    ): void {
        $this->applyLines($lines, StockMovementType::Sale, $referenceType, $referenceId, $user, null);
    }

    /**
     * @param  array<int, array{product_id: int, qty: int}>  $lines
     */
    public function restore(
        array $lines,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?User $user = null
    ): void {
        $this->applyLines($lines, StockMovementType::VoidReturn, $referenceType, $referenceId, $user, 'Retur void');
    }

    public function adjust(
        Product $product,
        int $qty,
        string $note,
        User $user,
        StockMovementType $type = StockMovementType::Adjustment
    ): StockMovement {
        if ($qty === 0) {
            throw ValidationException::withMessages([
                'qty' => 'Jumlah penyesuaian tidak boleh nol.',
            ]);
        }

        return DB::transaction(function () use ($product, $qty, $note, $user, $type) {
            $locked = Product::query()->lockForUpdate()->findOrFail($product->getKey());
            $after = $locked->stock + $qty;

            if ($after < 0) {
                throw ValidationException::withMessages([
                    'qty' => "Stok {$locked->name} tidak boleh negatif. Stok saat ini {$locked->stock}.",
                ]);
            }

            $locked->forceFill(['stock' => $after])->save();

            $movement = StockMovement::create([
                'product_id' => $locked->id,
                'type' => $type,
                'qty' => $qty,
                'stock_after' => $after,
                'note' => $note,
                'user_id' => $user->id,
                'created_at' => now(),
            ]);

            $product->setAttribute('stock', $after);

            return $movement;
        });
    }

    /**
     * @param  array<int, array{product_id: int, qty: int}>  $lines
     */
    private function applyLines(
        array $lines,
        StockMovementType $type,
        ?string $referenceType,
        ?int $referenceId,
        ?User $user,
        ?string $note
    ): void {
        $user ??= auth()->user();

        if ($user === null) {
            throw new RuntimeException('Stock movement requires an authenticated user.');
        }

        DB::transaction(function () use ($lines, $type, $referenceType, $referenceId, $user, $note) {
            foreach ($lines as $line) {
                $product = Product::withTrashed()->lockForUpdate()->find($line['product_id']);

                if ($product === null) {
                    throw ValidationException::withMessages([
                        'items' => 'Produk tidak ditemukan.',
                    ]);
                }

                $qty = (int) $line['qty'];

                if ($qty <= 0) {
                    throw ValidationException::withMessages([
                        'items' => 'Jumlah item harus lebih dari nol.',
                    ]);
                }

                if ($type === StockMovementType::Sale && $product->stock < $qty) {
                    throw ValidationException::withMessages([
                        'items' => "Stok {$product->name} tidak mencukupi. Tersedia {$product->stock}.",
                    ]);
                }

                $delta = $type === StockMovementType::Sale ? -$qty : $qty;
                $after = $product->stock + $delta;

                $product->forceFill(['stock' => $after])->save();

                StockMovement::create([
                    'product_id' => $product->id,
                    'type' => $type,
                    'qty' => $delta,
                    'stock_after' => $after,
                    'reference_type' => $referenceType,
                    'reference_id' => $referenceId,
                    'note' => $note,
                    'user_id' => $user->id,
                    'created_at' => now(),
                ]);
            }
        });
    }
}
