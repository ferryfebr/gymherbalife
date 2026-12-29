<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\TransactionItem;

class ReceiptService
{
    public function __construct(private readonly SettingService $settings) {}

    public function render(Transaction $transaction): string
    {
        $transaction->loadMissing([
            'items.addons',
            'cashier',
            'customer',
            'memberTier',
            'gymPass',
        ]);

        $width = $this->width();
        $lines = [];

        $this->centerWrapped($lines, mb_strtoupper((string) $this->settings->get('store_name', config('app.name'))), $width);

        $address = trim((string) $this->settings->get('store_address', ''));
        $phone = trim((string) $this->settings->get('store_phone', ''));

        if ($address !== '') {
            $this->centerWrapped($lines, $address, $width);
        }

        if ($phone !== '') {
            $this->centerWrapped($lines, 'Telp '.$phone, $width);
        }

        $lines[] = str_repeat('=', $width);
        $lines[] = $this->columns('No. '.$transaction->invoice_no, $transaction->paid_at->format('d/m/Y'), $width);

        if ($transaction->isVoid()) {
            $this->centerWrapped($lines, '*** TRANSAKSI BATAL ***', $width);
        }

        $timeline = $transaction->paid_at->format('H:i');
        $this->wrap($lines, 'Kasir: '.($transaction->cashier?->name ?? '-').'  '.$timeline, $width);

        $customerLabel = $transaction->customer_label ?: 'Umum';
        $tierName = $transaction->memberTier?->discountLabel();

        $this->wrap($lines, 'Customer: '.$customerLabel.($tierName !== null ? " ({$tierName})" : ''), $width);
        $lines[] = str_repeat('-', $width);

        foreach ($transaction->items as $item) {
            $this->addItem($lines, $item, $width);
        }

        $lines[] = str_repeat('-', $width);
        $lines[] = $this->columns('Subtotal', $this->money($transaction->subtotal), $width);

        $discountPercent = (float) $transaction->discount_percent_applied;

        if ($discountPercent <= 0 && $transaction->discount_total > 0 && $transaction->subtotal > 0) {
            $discountPercent = round($transaction->discount_total / $transaction->subtotal * 100, 2);
        }

        $lines[] = $this->columns('Diskon', $this->percent($discountPercent), $width);

        $lines[] = str_repeat('-', $width);
        $lines[] = $this->columns('TOTAL', $this->money($transaction->grand_total), $width);

        if ($transaction->points_earned > 0) {
            $lines[] = $this->columns('Poin', $this->points($transaction->points_earned), $width);
        }

        $lines[] = $this->columns('Status', $transaction->payment_status->label(), $width);

        if ($transaction->isPaid() && $transaction->payment_method !== null) {
            $lines[] = $this->columns('Bayar ('.$this->upper($transaction->payment_method->label()).')', $transaction->amount_paid !== null
                ? $this->money($transaction->amount_paid)
                : '', $width);

            if ($transaction->change_amount > 0) {
                $lines[] = $this->columns('Kembali', $this->money($transaction->change_amount), $width);
            }
        } else {
            $lines[] = $this->columns('Sisa bayar', $this->money($transaction->grand_total), $width);
        }

        if ($transaction->gymPass !== null) {
            $lines[] = str_repeat('-', $width);

            if ($transaction->gymPass->status->value === 'active') {
                $pass = $transaction->gymPass;
                $label = $pass->isMonthly() ? 'Free Gym 1 bulan berlaku' : 'Free Gym 1 hari berlaku';
                $text = $label.' '.$pass->valid_date->format('d/m/Y').' s.d. '
                    .($pass->isMonthly()
                        ? $pass->expires_at->format('d/m/Y H:i')
                        : $pass->expires_at->format('H:i'));

                $this->centerWrapped($lines, $text, $width);
            } else {
                $this->centerWrapped($lines, 'Free Gym dibatalkan', $width);
            }
        }

        $lines[] = str_repeat('=', $width);

        $footer = trim((string) $this->settings->get('receipt_footer', ''));

        if ($footer !== '') {
            $this->centerWrapped($lines, $footer, $width);
        }

        $this->centerWrapped($lines, 'Created by: Masakseni', $width);

        return implode("\n", $lines);
    }

    public function renderHtml(string $receipt): string
    {
        $lines = preg_split('/\r?\n/', $receipt) ?: [];
        $storeLineCount = $this->storeNameLineCount();
        $html = [];

        foreach ($lines as $index => $line) {
            if ($index < $storeLineCount) {
                $html[] = '<span class="receipt-store-line">'.e(trim($line)).'</span>';

                continue;
            }

            $class = preg_match('/^\s*TOTAL\b/', $line) === 1 ? 'receipt-total-line' : null;
            $escaped = e($line);

            $html[] = $class === null
                ? $escaped
                : '<span class="'.$class.'">'.$escaped.'</span>';
        }

        return implode("\n", $html);
    }

    public function rawbtUrl(string $receipt): string
    {
        $width = $this->width();
        $dots = $width === 48 ? 576 : 384;
        $widthCommand = chr($dots & 0xFF).chr(($dots >> 8) & 0xFF);
        $formattedReceipt = $this->formatForRawbt($receipt);

        // ESC/POS: init, font normal, rata kiri, line spacing default, lebar area cetak.
        // Di akhir: feed 3 baris lalu GS V 66 0 = feed ke posisi pisau + potong otomatis (partial cut).
        $payload = "\x1B@"
            ."\x1B\x21\x00"
            ."\x1B\x61\x00"
            ."\x1B\x32"
            ."\x1D\x57".$widthCommand
            .$formattedReceipt
            ."\x1B\x64\x03"
            ."\x1D\x56\x42\x00";

        return 'rawbt:base64,'.base64_encode($payload);
    }

    private function formatForRawbt(string $receipt): string
    {
        $lines = preg_split('/\r?\n/', $receipt) ?: [];
        $storeLineCount = $this->storeNameLineCount();

        foreach ($lines as $index => $line) {
            if ($index < $storeLineCount) {
                // Bold + tinggi 2x untuk nama perusahaan, lebar kolom tetap.
                $lines[$index] = "\x1B!\x18".$line."\x1B!\x00";
            } elseif (preg_match('/^\s*TOTAL\b/', $line) === 1) {
                // Bold untuk baris TOTAL.
                $lines[$index] = "\x1B!\x08".$line."\x1B!\x00";
            }
        }

        return implode("\n", $lines);
    }

    private function storeNameLineCount(): int
    {
        $storeName = mb_strtoupper((string) $this->settings->get('store_name', config('app.name')));
        $wrapped = explode("\n", wordwrap($storeName, $this->width(), "\n", true));

        return max(1, count($wrapped));
    }

    public function width(): int
    {
        $width = (int) $this->settings->get('receipt_width', 48);

        return in_array($width, [32, 48], true) ? $width : 48;
    }

    /**
     * @param  array<int, string>  $lines
     */
    private function addItem(array &$lines, TransactionItem $item, int $width): void
    {
        $this->wrap($lines, $item->name_snapshot, $width);

        if ($item->variant_snapshot !== null) {
            $this->wrap($lines, '  '.$item->variant_snapshot, $width);
        }

        foreach ($item->addons as $addon) {
            $this->wrap($lines, '  + '.$addon->name_snapshot, $width);
        }

        $unitWithAddons = $item->unit_price + $item->addons->sum('price');
        $lines[] = $this->columns(
            '  '.$item->qty.' x '.$this->money($unitWithAddons),
            $this->money($item->line_subtotal),
            $width
        );

        if ($item->discount_amount > 0) {
            $lines[] = '  Diskon '.$this->percent($item->discount_percent);
        }
    }

    /**
     * @param  array<int, string>  $lines
     */
    private function wrap(array &$lines, string $text, int $width): void
    {
        $wrapped = explode("\n", wordwrap($text, $width, "\n", true));

        foreach ($wrapped as $line) {
            $lines[] = mb_substr($line, 0, $width);
        }
    }

    /**
     * @param  array<int, string>  $lines
     */
    private function centerWrapped(array &$lines, string $text, int $width): void
    {
        $wrapped = explode("\n", wordwrap($text, $width, "\n", true));

        foreach ($wrapped as $line) {
            $line = mb_substr($line, 0, $width);
            $space = max(0, intdiv($width - mb_strlen($line), 2));
            $lines[] = str_repeat(' ', $space).$line;
        }
    }

    private function columns(string $left, string $right, int $width): string
    {
        $left = rtrim($left);
        $right = trim($right);
        $available = $width - mb_strlen($right);

        if ($available < 1) {
            return mb_substr($right, 0, $width);
        }

        if (mb_strlen($left) > $available - 1) {
            $left = mb_substr($left, 0, max(0, $available - 1));
        }

        return $left.str_repeat(' ', max(1, $width - mb_strlen($left) - mb_strlen($right))).$right;
    }

    private function money(int $amount): string
    {
        return number_format($amount, 0, ',', '.');
    }

    private function upper(string $text): string
    {
        return mb_strtoupper($text);
    }

    private function points(string|int|float $value): string
    {
        $formatted = number_format((float) $value, 2, ',', '.');

        return rtrim(rtrim($formatted, '0'), ',');
    }

    private function percent(string|int|float $percent): string
    {
        $formatted = number_format((float) $percent, 2, ',', '.');
        $formatted = rtrim(rtrim($formatted, '0'), ',');

        return $formatted.'%';
    }
}
