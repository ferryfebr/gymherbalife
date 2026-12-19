<?php

namespace App\Services;

use App\Enums\StockMovementType;
use App\Models\Menu;
use App\Models\MenuStockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class MenuStockService
{
    /**
     * @param  array<int, array{menu_id: int, qty: int}>  $lines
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
     * @param  array<int, array{menu_id: int, qty: int}>  $lines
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
        Menu $menu,
        int $qty,
        string $note,
        User $user,
        StockMovementType $type = StockMovementType::Adjustment
    ): MenuStockMovement {
        if ($qty === 0) {
            throw ValidationException::withMessages([
                'qty' => 'Jumlah penyesuaian tidak boleh nol.',
            ]);
        }

        return DB::transaction(function () use ($menu, $qty, $note, $user, $type) {
            $locked = Menu::query()->lockForUpdate()->findOrFail($menu->getKey());
            $after = $locked->stock + $qty;

            if ($after < 0) {
                throw ValidationException::withMessages([
                    'qty' => "Stok {$locked->name} tidak boleh negatif. Stok saat ini {$locked->stock}.",
                ]);
            }

            $locked->forceFill(['stock' => $after])->save();

            $movement = MenuStockMovement::create([
                'menu_id' => $locked->id,
                'type' => $type,
                'qty' => $qty,
                'stock_after' => $after,
                'note' => $note,
                'user_id' => $user->id,
                'created_at' => now(),
            ]);

            $menu->setAttribute('stock', $after);

            return $movement;
        });
    }

    /**
     * @param  array<int, array{menu_id: int, qty: int}>  $lines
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
            throw new RuntimeException('Menu stock movement requires an authenticated user.');
        }

        DB::transaction(function () use ($lines, $type, $referenceType, $referenceId, $user, $note) {
            foreach ($lines as $line) {
                $menu = Menu::withTrashed()->lockForUpdate()->find($line['menu_id']);

                if ($menu === null) {
                    throw ValidationException::withMessages([
                        'items' => 'Menu tidak ditemukan.',
                    ]);
                }

                $qty = (int) $line['qty'];

                if ($qty <= 0) {
                    throw ValidationException::withMessages([
                        'items' => 'Jumlah item harus lebih dari nol.',
                    ]);
                }

                if ($type === StockMovementType::Sale && $menu->stock < $qty) {
                    throw ValidationException::withMessages([
                        'items' => "Stok {$menu->name} tidak mencukupi. Tersedia {$menu->stock}.",
                    ]);
                }

                $delta = $type === StockMovementType::Sale ? -$qty : $qty;
                $after = $menu->stock + $delta;

                $menu->forceFill(['stock' => $after])->save();

                MenuStockMovement::create([
                    'menu_id' => $menu->id,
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
