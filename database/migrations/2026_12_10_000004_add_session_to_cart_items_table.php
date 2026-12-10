<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cart_items', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->change();
            $table->string('session_id', 100)->nullable()->after('user_id');
            $table->unique(['session_id', 'variant_id']);
            $table->index('session_id');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE cart_items ADD CONSTRAINT cart_items_owner_present CHECK (user_id IS NOT NULL OR session_id IS NOT NULL)');
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE cart_items DROP CONSTRAINT IF EXISTS cart_items_owner_present');
        }

        Schema::table('cart_items', function (Blueprint $table) {
            $table->dropUnique(['session_id', 'variant_id']);
            $table->dropIndex(['session_id']);
            $table->dropColumn('session_id');
        });

        Schema::table('cart_items', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable(false)->change();
        });
    }
};
