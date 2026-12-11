<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("CREATE UNIQUE INDEX refunds_active_order_unique ON refunds (order_id) WHERE status IN ('requested', 'approved')");
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS refunds_active_order_unique');
    }
};
