<?php

namespace App\Services;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class InvoiceNumberGenerator
{
    public function next(CarbonInterface $date): string
    {
        $key = $date->toDateString();

        DB::table('invoice_sequences')->insertOrIgnore([
            'date' => $key,
            'last_number' => 0,
        ]);

        $row = DB::table('invoice_sequences')
            ->where('date', $key)
            ->lockForUpdate()
            ->first();

        $number = ((int) $row->last_number) + 1;

        DB::table('invoice_sequences')
            ->where('date', $key)
            ->update(['last_number' => $number]);

        return 'INV-'.$date->format('Ymd').'-'.str_pad((string) $number, 4, '0', STR_PAD_LEFT);
    }
}
