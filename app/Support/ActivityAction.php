<?php

namespace App\Support;

class ActivityAction
{
    /**
     * @var array<string, string>
     */
    private const LABELS = [
        'auth.login' => 'Masuk aplikasi',
        'auth.logout' => 'Keluar aplikasi',
        'auth.login_failed' => 'Gagal masuk',
        'auth.password_changed' => 'Mengubah password',
        'transaction.completed' => 'Transaksi selesai',
        'transaction.voided' => 'Transaksi dibatalkan',
        'transaction.settled' => 'Transaksi dilunasi',
        'transaction.price_corrected' => 'Koreksi harga invoice (sementara)',
        'product.created' => 'Produk ditambah',
        'product.updated' => 'Produk diubah',
        'product.deleted' => 'Produk dihapus',
        'product.prices_updated' => 'Daftar harga produk diperbarui',
        'menu.created' => 'Menu ditambah',
        'menu.updated' => 'Menu diubah',
        'menu.deleted' => 'Menu dihapus',
        'menu.stock_adjusted' => 'Stok menu disesuaikan',
        'stock.adjusted' => 'Stok disesuaikan',
        'customer.created' => 'Customer ditambah',
        'customer.updated' => 'Customer diubah',
        'customer.deleted' => 'Customer dihapus',
        'customer.ktp_viewed' => 'Melihat foto KTP',
        'member.tiers_reevaluated' => 'Evaluasi tier member',
        'settings.updated' => 'Pengaturan diubah',
        'tier.created' => 'Aturan diskon ditambah',
        'tier.updated' => 'Aturan diskon diubah',
        'tier.deleted' => 'Aturan diskon dihapus',
        'cashier.created' => 'Akun kasir ditambah',
        'cashier.updated' => 'Akun kasir diubah',
        'cashier.password_reset' => 'Password kasir direset',
        'cashier.deactivated' => 'Akun kasir dinonaktifkan',
        'shift.opened' => 'Shift dibuka',
        'shift.closed' => 'Shift ditutup',
        'cash.movement' => 'Pencatatan kas',
        'export.transactions' => 'Ekspor transaksi',
        'export.members' => 'Ekspor member',
        'export.daily' => 'Ekspor penjualan harian',
        'export.top-products' => 'Ekspor produk terlaris',
        'export.activity-logs' => 'Ekspor log aktivitas',
        'export.stock' => 'Ekspor stok',
    ];

    public static function label(?string $action): string
    {
        if ($action === null || $action === '') {
            return '-';
        }

        if (isset(self::LABELS[$action])) {
            return self::LABELS[$action];
        }

        return ucfirst(str_replace(['.', '_'], ' ', $action));
    }
}
