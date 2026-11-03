<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        // Safe for databases where the earlier checkout migration already ran.
        DB::table('orders')
            ->whereNull('order_number')
            ->orderBy('id')
            ->chunkById(500, function ($orders): void {
                foreach ($orders as $order) {
                    DB::table('orders')
                        ->where('id', $order->id)
                        ->update(['order_number' => 'SC-LEGACY-'.$order->id]);
                }
            });
    }

    public function down(): void
    {
        // Intentionally no-op: removing legacy identifiers could break order links.
    }
};
